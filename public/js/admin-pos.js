// Màn hình Bán tại quầy. Chỉ lo phần hiển thị và soạn đơn: giá in ở đây lấy từ dữ liệu máy chủ gửi kèm trang,
// còn khi lưu, máy chủ kiểm tra lựa chọn và tính lại toàn bộ giá từ CSDL (trình duyệt chỉ gửi id món, id lựa chọn, số lượng, ghi chú).
(function () {
  'use strict';

  const root = document.getElementById('pos');
  if (!root) return;

  const data = JSON.parse(document.getElementById('posData').textContent);
  const menu = new Map(data.menu.map(item => [item.id, item]));
  const channels = new Map(data.channels.map(c => [String(c.id), c]));
  const MAX_QTY = 50;
  const MAX_LINES = 50;

  const el = id => document.getElementById(id);
  const grid = el('posGrid'), linesBox = el('posLines'), itemsField = el('posItems');
  const channelSelect = el('posChannel'), form = el('posForm');
  const dialog = el('posDialog');
  const toast = (message, isError) => window.AdminUI && window.AdminUI.toast(message, isError);

  const money = n => n.toLocaleString('vi-VN') + '₫';
  // Bỏ dấu để tìm "mi tron" ra "Mì trộn"
  const plain = text => text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd');
  const node = (tag, className, text) => {
    const n = document.createElement(tag);
    if (className) n.className = className;
    if (text !== undefined) n.textContent = text;
    return n;
  };

  /** Các dòng của đơn: { productId, choiceIds: number[], quantity, note } */
  let lines = [];

  const channel = () => channels.get(channelSelect.value);
  /** Giá gốc của món theo kênh đang chọn: giá riêng của kênh nếu có, không thì giá website. */
  function basePrice(item) {
    const own = data.prices && data.prices[channelSelect.value];
    return own && own[item.id] !== undefined ? own[item.id] : item.price;
  }
  function choiceOf(item, choiceId) {
    for (const group of item.groups) {
      const found = group.choices.find(c => c.id === choiceId);
      if (found) return { group, choice: found };
    }
    return null;
  }
  function unitPrice(line) {
    const item = menu.get(line.productId);
    let price = basePrice(item);
    line.choiceIds.forEach(id => { const c = choiceOf(item, id); if (c) price += c.choice.delta; });
    return Math.max(0, price);
  }
  function optionsText(line) {
    const item = menu.get(line.productId);
    return item.groups.map(group => {
      const names = group.choices.filter(c => line.choiceIds.includes(c.id)).map(c => c.name);
      return names.length ? group.name + ': ' + names.join(', ') : null;
    }).filter(Boolean).join('; ');
  }

  // ---------- Thực đơn ----------
  function renderMenu() {
    const keyword = plain(el('posSearch').value.trim());
    const category = el('posCategory').value;
    grid.textContent = '';
    let shown = 0;
    data.menu.forEach(item => {
      if (category && item.category !== category) return;
      if (keyword && !plain(item.name).includes(keyword)) return;
      shown++;
      const card = node('button', 'pos-item' + (item.available ? '' : ' is-off'));
      card.type = 'button';
      card.disabled = !item.available;
      card.dataset.id = item.id;
      const img = node('img');
      img.src = item.image; img.alt = ''; img.loading = 'lazy';
      const body = node('span', 'pos-item__body');
      body.append(node('span', 'pos-item__name', item.name));
      body.append(node('span', 'pos-item__price', item.available ? money(basePrice(item)) : 'Tạm hết'));
      if (item.groups.length) body.append(node('span', 'pos-item__opt', 'Có lựa chọn'));
      card.append(img, body);
      grid.append(card);
    });
    el('posNoMatch').hidden = shown > 0;
  }

  grid.addEventListener('click', e => {
    const card = e.target.closest('.pos-item');
    if (!card || card.disabled) return;
    const item = menu.get(Number(card.dataset.id));
    if (item.groups.length) openDialog(item);
    else addLine(item.id, [], null);
  });
  el('posSearch').addEventListener('input', renderMenu);
  el('posCategory').addEventListener('change', renderMenu);

  // ---------- Đơn đang tạo ----------
  function addLine(productId, choiceIds, note) {
    choiceIds = choiceIds.slice().sort((a, b) => a - b);
    const same = lines.find(l => l.productId === productId && l.choiceIds.join(',') === choiceIds.join(',') && (l.note || '') === (note || ''));
    if (same) {
      if (same.quantity >= MAX_QTY) { toast('Mỗi món tối đa ' + MAX_QTY + ' phần.', true); return; }
      same.quantity++;
    } else {
      if (lines.length >= MAX_LINES) { toast('Mỗi đơn tối đa ' + MAX_LINES + ' dòng món.', true); return; }
      lines.push({ productId, choiceIds, quantity: 1, note: note || null });
    }
    renderCart();
  }

  function renderCart() {
    linesBox.textContent = '';
    let total = 0, count = 0;
    lines.forEach((line, index) => {
      const item = menu.get(line.productId);
      const price = unitPrice(line);
      total += price * line.quantity;
      count += line.quantity;

      const row = node('div', 'pos-line');
      const info = node('div', 'pos-line__info');
      info.append(node('strong', '', item.name));
      const opts = optionsText(line);
      if (opts) info.append(node('small', '', opts));
      const note = node('input', 'input input--sm pos-line__note');
      note.type = 'text'; note.maxLength = 255; note.placeholder = 'Ghi chú món'; note.value = line.note || '';
      note.setAttribute('aria-label', 'Ghi chú cho ' + item.name);
      note.addEventListener('change', () => { line.note = note.value.trim() || null; sync(); });
      info.append(note);

      const qty = node('div', 'pos-line__qty');
      const minus = node('button', 'btn btn--sm btn--icon', '−');
      const plus = node('button', 'btn btn--sm btn--icon', '+');
      minus.type = plus.type = 'button';
      minus.setAttribute('aria-label', 'Giảm số lượng ' + item.name);
      plus.setAttribute('aria-label', 'Tăng số lượng ' + item.name);
      minus.addEventListener('click', () => {
        if (line.quantity > 1) line.quantity--; else lines.splice(index, 1);
        renderCart();
      });
      plus.addEventListener('click', () => {
        if (line.quantity < MAX_QTY) line.quantity++; else toast('Mỗi món tối đa ' + MAX_QTY + ' phần.', true);
        renderCart();
      });
      qty.append(minus, node('span', 'pos-line__count', String(line.quantity)), plus);

      const sum = node('div', 'pos-line__sum');
      sum.append(node('strong', '', money(price * line.quantity)));
      sum.append(node('small', '', money(price) + ' × ' + line.quantity));
      const remove = node('button', 'pos-line__remove', '×');
      remove.type = 'button';
      remove.setAttribute('aria-label', 'Bỏ ' + item.name + ' khỏi đơn');
      remove.addEventListener('click', () => { lines.splice(index, 1); renderCart(); });

      row.append(info, qty, sum, remove);
      linesBox.append(row);
    });

    const current = channel();
    el('posEmpty').hidden = lines.length > 0;
    el('posTotal').textContent = money(total);
    el('posPromo').hidden = !!(current && current.platform);
    schedulePreview();
    el('posCount').textContent = count ? '(' + count + ' phần)' : '';
    el('posSubmit').disabled = lines.length === 0;
    el('posSubmitLabel').textContent = current && current.platform ? 'Lưu đơn ' + current.name : 'Thu tiền mặt và lưu đơn';
    el('posExternalField').hidden = !(current && current.platform);

    const fee = el('posFee');
    if (current && current.platform && total > 0) {
      const amount = Math.round(total * current.rate / 100);
      fee.textContent = 'Phí sàn ' + current.rate + '%: ' + money(amount) + ' · tiệm nhận ' + money(total - amount);
      fee.hidden = false;
    } else {
      fee.hidden = true;
    }
    sync();
  }

  /** Ghi đơn đang soạn vào ô ẩn để gửi đi (không có giá). */
  function sync() {
    itemsField.value = JSON.stringify(lines.map(l => ({
      product_id: l.productId, choice_ids: l.choiceIds, quantity: l.quantity, note: l.note,
    })));
  }

  // ---------- Khuyến mãi và mã giảm giá (kênh Tại quầy) ----------
  // Máy chủ tính bằng đúng PricingService như lúc lưu đơn; ở đây chỉ hiện kết quả để nhân viên đọc cho khách.
  let previewTimer = null, previewSeq = 0;
  function schedulePreview() {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(runPreview, 250);
  }
  function runPreview() {
    const current = channel();
    const box = el('posDiscounts'), err = el('posCouponError');
    if (!lines.length || !current || current.platform) {
      box.hidden = true; err.hidden = true;
      return;
    }
    sync();
    const body = new FormData();
    body.append('_csrf', form.querySelector('input[name="_csrf"]').value);
    body.append('channel_id', channelSelect.value);
    body.append('items_json', itemsField.value);
    body.append('coupon_code', el('posCoupon').value.trim());
    const seq = ++previewSeq;
    fetch('/admin/ban-hang/tinh-tien', { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (seq !== previewSeq) return;        // đã có lần tính mới hơn
        if (!res.ok) { err.textContent = res.message || 'Không tính được tiền.'; err.hidden = false; return; }
        box.textContent = '';
        res.rows.forEach(row => {
          if (row.kind !== 'discount') return;
          const div = node('div', 'pos__discount');
          div.append(node('dt', '', row.label), node('dd', '', row.amount));
          box.append(div);
        });
        box.hidden = !box.children.length;
        el('posTotal').textContent = res.total;
        err.textContent = res.coupon_error || '';
        err.hidden = !res.coupon_error;
      })
      .catch(() => { /* mất mạng: vẫn hiện tổng tạm tính, máy chủ tính lại khi lưu */ });
  }
  el('posCouponApply').addEventListener('click', runPreview);
  el('posCoupon').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); runPreview(); } });

  channelSelect.addEventListener('change', () => { renderMenu(); renderCart(); });
  el('posClear').addEventListener('click', () => { lines = []; renderCart(); });
  form.addEventListener('submit', e => {
    if (!lines.length) { e.preventDefault(); toast('Đơn chưa có món nào.', true); return; }
    sync();
    el('posSubmit').disabled = true;       // chống bấm hai lần tạo hai đơn
  });

  // ---------- Hộp chọn lựa chọn ----------
  let dialogItem = null;
  function openDialog(item) {
    dialogItem = item;
    el('posDialogTitle').textContent = item.name;
    el('posDialogNote').value = '';
    el('posDialogError').hidden = true;
    const box = el('posDialogGroups');
    box.textContent = '';
    item.groups.forEach(group => {
      const field = node('fieldset', 'pos-group');
      let hint = group.max === 1 ? (group.min ? 'chọn 1' : 'không bắt buộc') : 'chọn ' + (group.min ? group.min + ' - ' : 'tối đa ') + group.max;
      const legend = node('legend', '', group.name + ' ');
      legend.append(node('small', '', '(' + hint + ')'));
      field.append(legend);
      group.choices.forEach(choice => {
        const label = node('label', 'check pos-choice' + (choice.available ? '' : ' is-off'));
        const input = node('input');
        input.type = group.max === 1 ? 'radio' : 'checkbox';
        input.name = 'g' + group.id;
        input.value = choice.id;
        input.disabled = !choice.available;
        label.append(input, node('span', '', choice.name + (choice.available ? '' : ' (hết)')));
        if (choice.delta) label.append(node('small', '', (choice.delta > 0 ? '+' : '−') + money(Math.abs(choice.delta))));
        field.append(label);
      });
      box.append(field);
    });
    if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
  }
  function closeDialog() {
    if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open');
  }
  el('posDialogCancel').addEventListener('click', closeDialog);
  el('posDialogForm').addEventListener('submit', e => {
    e.preventDefault();
    const picked = [];
    // Cùng luật với giỏ hàng: mỗi nhóm phải chọn đủ số mục tối thiểu và không quá tối đa (máy chủ kiểm tra lại)
    for (const group of dialogItem.groups) {
      const ids = Array.from(dialog.querySelectorAll('input[name="g' + group.id + '"]:checked')).map(i => Number(i.value));
      let error = null;
      if (ids.length < group.min) error = group.min === 1 ? 'Vui lòng chọn ' + group.name + '.' : 'Chọn ít nhất ' + group.min + ' mục cho "' + group.name + '".';
      else if (ids.length > group.max) error = 'Chỉ được chọn tối đa ' + group.max + ' mục cho "' + group.name + '".';
      if (error) {
        el('posDialogError').textContent = error;
        el('posDialogError').hidden = false;
        return;
      }
      picked.push(...ids);
    }
    addLine(dialogItem.id, picked, el('posDialogNote').value.trim() || null);
    closeDialog();
  });

  // ---------- Khởi động: dựng lại đơn đang soạn nếu lần lưu trước bị lỗi ----------
  try {
    const saved = itemsField.value ? JSON.parse(itemsField.value) : [];
    if (Array.isArray(saved)) {
      saved.forEach(row => {
        if (row && menu.has(row.product_id) && Number.isInteger(row.quantity)) {
          lines.push({
            productId: row.product_id,
            choiceIds: Array.isArray(row.choice_ids) ? row.choice_ids.filter(Number.isInteger) : [],
            quantity: Math.min(Math.max(row.quantity, 1), MAX_QTY),
            note: typeof row.note === 'string' && row.note ? row.note : null,
          });
        }
      });
    }
  } catch (err) { /* dữ liệu cũ hỏng: bắt đầu đơn trống */ }

  renderMenu();
  renderCart();
})();
