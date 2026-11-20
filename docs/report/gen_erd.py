# -*- coding: utf-8 -*-
"""Sinh mã nguồn PlantUML cho các sơ đồ thực thể - liên kết từ docs/report/schema.json (cấu trúc CSDL thật).
Chạy:  python docs/report/gen_erd.py   rồi vẽ:  java -jar docs/tools/plantuml.jar -charset UTF-8 -tpng docs/diagrams/erd-*.puml
Mỗi sơ đồ là một nhóm bảng; bảng thuộc nhóm khác chỉ hiện tên và khoá chính để thấy liên kết."""
import io
import json
import os

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(os.path.dirname(HERE), 'diagrams')

GROUPS = {
    'erd-tai-khoan': {
        'title': 'Tài khoản – thành viên',
        'tables': ['users', 'user_identities', 'password_reset_codes', 'membership_tiers',
                   'point_transactions', 'addresses', 'delivery_zones'],
        'refs': ['orders'],
    },
    'erd-san-pham': {
        'title': 'Sản phẩm – khuyến mãi – giỏ hàng',
        'tables': ['categories', 'products', 'product_options', 'product_option_choices',
                   'product_channel_prices', 'promotions', 'cart_items'],
        'refs': ['sales_channels', 'users'],
    },
    'erd-ban-hang': {
        'title': 'Đơn hàng – thanh toán – kênh bán',
        'tables': ['orders', 'order_items', 'order_status_history', 'payments', 'bank_transactions',
                   'coupons', 'coupon_usages', 'user_coupons', 'sales_channels', 'channel_daily_summaries'],
        'refs': ['users', 'products', 'delivery_zones'],
    },
    'erd-noi-dung': {
        'title': 'Nội dung – đánh giá',
        'tables': ['posts', 'post_comments', 'banners', 'contacts', 'reviews'],
        'refs': ['users', 'products', 'orders'],
    },
    'erd-kho': {
        'title': 'Kho – nhập hàng',
        'tables': ['suppliers', 'ingredients', 'product_ingredients', 'purchase_orders', 'purchase_order_items',
                   'stock_counts', 'stock_count_items', 'stock_movements'],
        'refs': ['products', 'users'],
    },
}

# Khoá ngoại ghi người thao tác (nhân viên xác nhận, người tạo...): vẫn ghi <<FK>> trong bảng nhưng không vẽ đường nối
# để sơ đồ không rối; liên kết này được nêu trong phần mô tả bảng.
AUDIT_FKS = {('orders', 'staff_id'), ('payments', 'confirmed_by'), ('order_status_history', 'changed_by'),
             ('channel_daily_summaries', 'created_by'), ('purchase_orders', 'staff_id'), ('stock_counts', 'staff_id'),
             ('stock_movements', 'staff_id'), ('posts', 'author_id')}

HEADER = '''!pragma layout smetana
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam classBackgroundColor White
skinparam classBorderColor Black
skinparam classAttributeIconSize 0
skinparam linetype ortho
hide circle
hide empty members
'''


def main():
    schema = json.load(io.open(os.path.join(HERE, 'schema.json'), encoding='utf-8'))
    for name, group in GROUPS.items():
        shown = set(group['tables']) | set(group['refs'])
        lines = ['@startuml ' + name, HEADER]
        for table in group['tables']:
            lines.append(f'entity {table} {{')
            cols = schema[table]
            for col in cols:
                if col['key'] == 'PRI':
                    lines.append(f'  * {col["name"]} <<PK>>')
            lines.append('  --')
            for col in cols:
                if col['key'] == 'PRI':
                    continue
                mark = ' <<FK>>' if col['fk'] else ''
                req = '* ' if not col['nullable'] else ''
                lines.append(f'  {req}{col["name"]}{mark}')
            lines.append('}')
        for table in group['refs']:
            lines.append(f'entity {table} #EEEEEE {{\n  * id <<PK>>\n}}')
        # Quan hệ: bảng cha ||--o{ bảng con (|o khi khoá ngoại cho phép NULL)
        for table in group['tables'] + group['refs']:
            if table in group['refs']:
                continue
            for col in schema[table]:
                if not col['fk'] or (table, col['name']) in AUDIT_FKS:
                    continue
                parent = col['fk'].split('.')[0]
                if parent not in shown:
                    continue
                one = '|o' if col['nullable'] else '||'
                many = 'o{'
                if table == parent:
                    continue        # quan hệ cha - con trong cùng bảng (categories.parent_id) ghi chú ở văn bản
                lines.append(f'{parent} {one}--{many} {table}')
        lines.append('@enduml')
        io.open(os.path.join(OUT, name + '.puml'), 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
        print('->', name + '.puml')


if __name__ == '__main__':
    main()
