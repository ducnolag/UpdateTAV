// Màn hình Bán tại quầy (UC-3.1). Chỉ lo phần hiển thị và soạn đơn: trình duyệt chỉ gửi id món, id lựa chọn, số lượng, ghi chú;
// máy chủ kiểm tra lựa chọn và tính lại toàn bộ tiền theo giá niêm yết sau mỗi thay đổi (/admin/ban-hang/tinh-tien) và khi lưu.
// Nhiều tab đơn cùng lúc (Đơn 1, Bàn 3...): mỗi tab một giỏ riêng, lưu ở localStorage theo nhân viên;
// lưu xong một tab thì chỉ tab đó đóng, lỗi thì giỏ đang soạn còn nguyên.
(function () {
  'use strict';

  const root = document.getElementById('pos');
  if (!root) return;

  const data = JSON.parse(document.getElementById('posData').textContent);
  const menu = new Map(data.menu.map(item => [item.id, item]));
  const channels = new Map(data.channels.map(c => [String(c.id), c]));
  const MAX_QTY = data.limits.quantity;
  const MAX_LINES = data.limits.lines;
  const MAX_TOTAL = data.limits.total;
  const MAX_TABS = data.limits.tabs;
  const STORE_KEY = 'pos.tabs.' + data.staffId;

  const el = id => document.getElementById(id);
  const grid = el('posGrid'), linesBox = el('posLines'), itemsField = el('posItems');
  const channelSelect = el('posChannel'), form = el('posForm'), tabsBox = el('posTabs');
  const dialog = el('posDialog');
  const toast = (message, isError) => window.AdminUI && window.AdminUI.toast(message, isError);
  const csrf = () => form.querySelector('input[name="_csrf"]').value;

  const money = n => n.toLocaleString('vi-VN') + '₫';
  // Bỏ dấu để tìm "mi tron" ra "Mì trộn"
  const plain = text => text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd');
  const node = (tag, className, text) => {
    const n = document.createElement(tag);
    if (className) n.className = className;
    if (text !== undefined) n.textContent = text;
    return n;
  };

  // ---------- Các tab đơn ----------
  /**
   * state.tabs[]: { id, name, channelId, externalCode, lines: [{ productId, choiceIds, quantity, note }],
   *                 customer: { id, name, email, points, phone } | null, customerName, customerPhone, note }
   */
  let state = { active: '', seq: 0, tabs: [] };

  function newTabId() {
    return 't' + Date.now().toString(36) + Math.floor(Math.random() * 1679616).toString(36);
  }
  function blankTab(name) {
    return {
      id: newTabId(), name: name, channelId: String(data.channels[0].id), externalCode: '',
      lines: [], customer: null, customerName: '', customerPhone: '', note: '',
    };
  }
  function cleanLines(rows) {
    const lines = [];
    (Array.isArray(rows) ? rows : []).forEach(row => {
      const productId = row && (row.productId !== undefined ? row.productId : row.product_id);
      const choiceIds = row && (row.choiceIds !== undefined ? row.choiceIds : row.choice_ids);
      if (row && menu.has(productId) && Number.isInteger(row.quantity) && lines.length < MAX_LINES) {
        lines.push({
          productId: productId,
          choiceIds: Array.isArray(choiceIds) ? choiceIds.filter(Number.isInteger) : [],
          quantity: Math.min(Math.max(row.quantity, 1), MAX_QTY),
          note: typeof row.note === 'string' && row.note ? row.note.slice(0, 255) : null,
        });
      }
    });
    return lines;
  }
  const text = (value, max) => (typeof value === 'string' ? value.slice(0, max) : '');
  function cleanTab(raw) {
    if (!raw || typeof raw.id !== 'string' || !/^[a-z0-9]{1,24}$/.test(raw.id)) return null;
    const customer = raw.customer && Number.isInteger(raw.customer.id) ? {
      id: raw.customer.id, name: text(raw.customer.name, 150), email: text(raw.customer.email, 150),
      points: Number.isInteger(raw.customer.points) ? raw.customer.points : 0, phone: text(raw.customer.phone, 10),
    } : null;
    return {
      id: raw.id,
      name: text(raw.name, 30) || 'Đơn',
      channelId: channels.has(String(raw.channelId)) ? String(raw.channelId) : String(data.channels[0].id),
      externalCode: text(raw.externalCode, 50),
      lines: cleanLines(raw.lines),
      customer: customer,
      customerName: text(raw.customerName, 100),
      customerPhone: text(raw.customerPhone, 10),
      note: text(raw.note, 500),
    };
  }
  function loadState() {
    try {
      const saved = JSON.parse(window.localStorage.getItem(STORE_KEY) || 'null');
      if (saved && Array.isArray(saved.tabs)) {
        state.tabs = saved.tabs.map(cleanTab).filter(Boolean).slice(0, MAX_TABS);
        state.seq = Number.isInteger(saved.seq) ? saved.seq : state.tabs.length;
        state.active = typeof saved.active === 'string' ? saved.active : '';
      }
    } catch (err) { /* trình duyệt chặn lưu trữ hoặc dữ liệu cũ hỏng: bắt đầu một tab trống */ }
  }
  function saveState() {
    try { window.localStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (err) { /* không lưu được thì tab chỉ sống trong trang này */ }
  }
  const tab = () => state.tabs.find(t => t.id === state.active);

  function addTab() {
    if (state.tabs.length >= MAX_TABS) { toast('Chỉ mở được tối đa ' + MAX_TABS + ' đơn cùng lúc. Hãy lưu hoặc đóng bớt đơn.', true); return; }
    state.seq++;
    const created = blankTab('Đơn ' + state.seq);
    state.tabs.push(created);
    state.active = created.id;
    showTab();
  }
  function closeTab(id) {
    const index = state.tabs.findIndex(t => t.id === id);
    if (index < 0) return;
    const closing = state.tabs[index];
    if (closing.lines.length && !window.confirm('Đóng "' + closing.name + '"? Các món đang chọn trong đơn này sẽ mất.')) return;
    state.tabs.splice(index, 1);
    if (!state.tabs.length) { state.seq = 0; addTab(); return; }
    if (state.active === id) state.active = state.tabs[Math.min(index, state.tabs.length - 1)].id;
    showTab();
  }
  function renderTabs() {
    tabsBox.textContent = '';
    state.tabs.forEach(t => {
      const item = node('div', 'pos-tab' + (t.id === state.active ? ' is-active' : ''));
      const open = node('button', 'pos-tab__open');
      open.type = 'button';
      open.setAttribute('role', 'tab');
      open.setAttribute('aria-selected', t.id === state.active ? 'true' : 'false');
      open.append(node('span', '', t.name));
      const count = t.lines.reduce((sum, l) => sum + l.quantity, 0);
      if (count) open.append(node('small', 'pos-tab__count', String(count)));
      open.addEventListener('click', () => { state.active = t.id; showTab(); });
      const close = node('button', 'pos-tab__close', '×');
      close.type = 'button';
      close.setAttribute('aria-label', 'Đóng ' + t.name);
      close.addEventListener('click', () => closeTab(t.id));
      item.append(open, close);
      tabsBox.append(item);
    });
    const add = node('button', 'btn btn--sm pos-tabs__add');
    add.type = 'button';
    add.append(node('i', 'fa-solid fa-plus'), document.createTextNode(' Đơn mới'));
    add.addEventListener('click', addTab);
    tabsBox.append(add);
  }
  /** Đổ tab đang chọn vào form rồi vẽ lại giỏ. */
  function showTab() {
    const t = tab();
    el('posTabId').value = t.id;
    el('posTabName').value = t.name;
    channelSelect.value = t.channelId;
    el('posExternal').value = t.externalCode;
    el('posPhone').value = t.customerPhone;
    el('posName').value = t.customerName;
    el('posNote').value = t.note;
    found = null;
    renderTabs();
    renderMenu();
    renderCustomer();
    renderCart();
  }

  // ---------- Giá hiển thị tạm (máy chủ tính lại ngay sau đó) ----------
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
      card.dataset.id = item.id;
      if (!item.available) card.setAttribute('aria-disabled', 'true');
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
    if (!card) return;
    const item = menu.get(Number(card.dataset.id));
    if (!item.available) { toast('Món "' + item.name + '" đang tạm hết hàng.', true); return; }
    if (item.groups.length) openDialog(item);
    else addLine(item.id, [], null);
  });
  el('posSearch').addEventListener('input', renderMenu);
  el('posCategory').addEventListener('change', renderMenu);

  // ---------- Đơn đang soạn ----------
  function addLine(productId, choiceIds, note) {
    const lines = tab().lines;
    choiceIds = choiceIds.slice().sort((a, b) => a - b);
    const same = lines.find(l => l.productId === productId && l.choiceIds.join(',') === choiceIds.join(',') && (l.note || '') === (note || ''));
    if (same) {
      if (same.quantity >= MAX_QTY) { toast('Mỗi dòng món tối đa ' + MAX_QTY + ' phần.', true); return; }
      same.quantity++;
    } else {
      if (lines.length >= MAX_LINES) { toast('Mỗi đơn tối đa ' + MAX_LINES + ' dòng món.', true); return; }
      lines.push({ productId, choiceIds, quantity: 1, note: note || null });
    }
    renderCart();
  }

  function renderCart() {
    const t = tab(), lines = t.lines, current = channel();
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
        if (line.quantity < MAX_QTY) line.quantity++; else toast('Mỗi dòng món tối đa ' + MAX_QTY + ' phần.', true);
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

    const isPlatform = !!(current && current.platform);
    el('posEmpty').hidden = lines.length > 0;
    el('posCount').textContent = count ? '(' + count + ' phần)' : '';
    el('posSubmit').disabled = lines.length === 0;
    el('posSubmitLabel').textContent = isPlatform ? 'Lưu đơn ' + current.name : 'Thu tiền và lưu đơn';
    el('posExternalField').hidden = !isPlatform;
    el('posCustomer').hidden = isPlatform;
    el('posChannelHint').textContent = !isPlatform
      ? 'Bán theo giá niêm yết: quầy không áp khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm.'
      : (current.connected
        ? 'Sàn này đang kết nối tự động: đơn tự về ở Quản lý đơn hàng. Chỉ ghi tay ở đây những đơn còn thiếu. Giá sàn, không giảm giá, không tích điểm.'
        : 'Sàn chưa kết nối tự động: ghi tay đơn kèm mã đơn sàn. Giá sàn, không giảm giá, không tích điểm.');
    showTotals(total, isPlatform ? Math.round(total * current.rate / 100) : 0, null);
    showError(total > MAX_TOTAL ? 'Tổng tiền đơn vượt quá ' + money(MAX_TOTAL) + '. Vui lòng kiểm tra lại số lượng.' : '');
    sync();
    renderTabs();
    schedulePreview();
  }

  function showTotals(total, fee, points) {
    const current = channel(), t = tab();
    el('posTotal').textContent = money(total);
    const note = el('posFee');
    if (current && current.platform && total > 0) {
      note.textContent = 'Phí sàn ' + current.rate + '%: ' + money(fee) + ' · tiệm nhận ' + money(total - fee);
      note.hidden = false;
    } else if (current && !current.platform && t.customer && points !== null && total > 0) {
      note.textContent = points > 0
        ? 'Đơn này cộng ' + points + ' điểm cho ' + t.customer.name + '.'
        : 'Đơn này chưa đủ để cộng điểm cho ' + t.customer.name + '.';
      note.hidden = false;
    } else {
      note.hidden = true;
    }
  }
  function showError(message) {
    const box = el('posError');
    box.textContent = message;
    box.hidden = !message;
  }

  /** Ghi tab đang soạn vào các ô ẩn để gửi đi (không có giá) và lưu lại các tab. */
  function sync() {
    const t = tab(), current = channel();
    itemsField.value = JSON.stringify(t.lines.map(l => ({
      product_id: l.productId, choice_ids: l.choiceIds, quantity: l.quantity, note: l.note,
    })));
    el('posCustomerId').value = t.customer && current && !current.platform ? String(t.customer.id) : '';
    saveState();
  }

  // ---------- Tính lại tiền ở máy chủ sau mỗi thay đổi (mọi kênh) ----------
  let previewTimer = null, previewSeq = 0;
  function schedulePreview() {
    clearTimeout(previewTimer);
    previewSeq++;                              // kết quả của lần tính cũ không còn đúng với giỏ hiện tại
    if (!tab().lines.length) return;
    previewTimer = setTimeout(runPreview, 250);
  }
  function runPreview() {
    const body = new FormData();
    body.append('_csrf', csrf());
    body.append('channel_id', channelSelect.value);
    body.append('items_json', itemsField.value);
    const seq = previewSeq;
    fetch('/admin/ban-hang/tinh-tien', { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (seq !== previewSeq) return;        // giỏ đã đổi tiếp: chờ lần tính mới hơn
        if (!res.ok) { showError(res.message || 'Không tính được tiền. Vui lòng thử lại.'); return; }
        showError('');
        // Thay số tạm tính bằng số máy chủ vừa tính
        Array.from(linesBox.children).forEach((row, index) => {
          const line = res.lines[index], shown = tab().lines[index];
          if (!line || !shown) return;
          const sum = row.querySelector('.pos-line__sum');
          sum.querySelector('strong').textContent = money(line.total);
          sum.querySelector('small').textContent = money(line.unit) + ' × ' + shown.quantity;
        });
        showTotals(res.total, res.fee, res.points);
      })
      .catch(() => { /* mất mạng: vẫn hiện tổng tạm tính, máy chủ tính lại khi lưu */ });
  }

  // ---------- Tìm và gắn tài khoản khách để tích điểm (chỉ kênh Tại quầy) ----------
  /** Kết quả tìm gần nhất của tab đang mở: { message, state, accounts } hoặc null. */
  let found = null;

  function renderCustomer() {
    const t = tab(), box = el('posFound'), attached = el('posAttached');
    box.textContent = '';
    attached.textContent = '';
    attached.hidden = !t.customer;
    if (t.customer) {
      const info = node('div', 'pos-customer__info');
      info.append(node('strong', '', t.customer.name));
      info.append(node('small', '', t.customer.email + ' · ' + t.customer.points.toLocaleString('vi-VN') + ' điểm'));
      const off = node('button', 'btn btn--sm', 'Bỏ gắn');
      off.type = 'button';
      off.addEventListener('click', () => { t.customer = null; found = null; renderCustomer(); renderCart(); });
      attached.append(node('span', 'badge badge--green', 'Đã gắn khách'), info, off);
    }
    box.hidden = !found || !!t.customer;
    if (!found || t.customer) return;
    box.className = 'pos-customer__result' + (found.accounts.length ? '' : ' is-empty');
    box.append(node('p', 'pos-customer__message', found.message));
    found.accounts.forEach(account => {
      const row = node('div', 'pos-customer__account');
      const info = node('div', 'pos-customer__info');
      info.append(node('strong', '', account.name));
      info.append(node('small', '', account.email + ' · ' + account.points.toLocaleString('vi-VN') + ' điểm'));
      const pick = node('button', 'btn btn--sm btn--primary', 'Gắn khách');
      pick.type = 'button';
      pick.addEventListener('click', () => {
        t.customer = { id: account.id, name: account.name, email: account.email, points: account.points, phone: found.phone };
        t.customerPhone = found.phone;
        el('posPhone').value = found.phone;
        found = null;
        renderCustomer();
        renderCart();
      });
      row.append(info, pick);
      box.append(row);
    });
  }

  function findCustomer() {
    const phone = el('posPhone').value.trim();
    if (!phone) { toast('Nhập số điện thoại của khách để tìm tài khoản.', true); el('posPhone').focus(); return; }
    const button = el('posFind'), forTab = state.active;
    const body = new FormData();
    body.append('_csrf', csrf());
    body.append('phone', phone);
    button.disabled = true;
    fetch('/admin/ban-hang/tim-khach', { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (forTab !== state.active) return;   // đã chuyển sang tab khác trong lúc chờ
        found = res.ok
          ? { message: res.message, state: res.state, accounts: res.accounts, phone: phone }
          : { message: res.message || 'Không tìm được tài khoản. Vui lòng thử lại.', state: 'error', accounts: [], phone: phone };
        renderCustomer();
      })
      .catch(() => toast('Không kết nối được máy chủ. Vui lòng thử lại.', true))
      .then(() => { button.disabled = false; });
  }
  el('posFind').addEventListener('click', findCustomer);
  el('posPhone').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); findCustomer(); } });
  el('posPhone').addEventListener('input', () => {
    const t = tab();
    t.customerPhone = el('posPhone').value.trim();
    // Đổi số điện thoại sau khi đã gắn: tài khoản chỉ tìm qua số điện thoại nên phải tìm và gắn lại
    if (t.customer && t.customer.phone !== t.customerPhone) {
      t.customer = null;
      toast('Đã bỏ gắn khách vì số điện thoại thay đổi. Bấm "Tìm tài khoản" để gắn lại.');
      renderCart();
    }
    found = null;
    renderCustomer();
    sync();
  });

  // ---------- Các ô của form: ghi vào tab đang mở ----------
  el('posTabName').addEventListener('input', () => { tab().name = el('posTabName').value.trim() || 'Đơn'; saveState(); renderTabs(); });
  el('posExternal').addEventListener('input', () => { tab().externalCode = el('posExternal').value.trim(); saveState(); });
  el('posName').addEventListener('input', () => { tab().customerName = el('posName').value; saveState(); });
  el('posNote').addEventListener('input', () => { tab().note = el('posNote').value; saveState(); });
  channelSelect.addEventListener('change', () => { tab().channelId = channelSelect.value; renderMenu(); renderCart(); });
  el('posClear').addEventListener('click', () => {
    const t = tab();
    if (t.lines.length && !window.confirm('Xoá hết món trong "' + t.name + '"?')) return;
    t.lines = [];
    renderCart();
  });
  form.addEventListener('submit', e => {
    const t = tab(), current = channel();
    if (!t.lines.length) { e.preventDefault(); toast('Đơn chưa có món nào.', true); return; }
    if (current && current.platform && !el('posExternal').value.trim()) {
      e.preventDefault();
      toast('Vui lòng nhập mã đơn trên sàn ' + current.name + '.', true);
      el('posExternal').focus();
      return;
    }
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

  // ---------- Khởi động ----------
  loadState();
  // Tab vừa lưu thành đơn: đóng đúng tab đó, các tab khác giữ nguyên
  if (data.savedTab) {
    state.tabs = state.tabs.filter(t => t.id !== data.savedTab);
  }
  // Lần lưu trước bị lỗi mà trình duyệt không giữ được tab: dựng lại đơn đang soạn từ dữ liệu form máy chủ gửi về
  if (data.retry && /^[a-z0-9]{1,24}$/.test(data.retry.tabId || '') && !state.tabs.some(t => t.id === data.retry.tabId)) {
    let items = [];
    try { items = JSON.parse(data.retry.items || '[]'); } catch (err) { items = []; }
    const rebuilt = cleanTab({
      id: data.retry.tabId, name: 'Đơn đang soạn', channelId: data.retry.channelId, externalCode: data.retry.externalCode,
      lines: items, customer: null, customerName: data.retry.name, customerPhone: data.retry.phone, note: data.retry.note,
    });
    if (rebuilt && state.tabs.length < MAX_TABS) state.tabs.push(rebuilt);
  }
  if (data.retry && state.tabs.some(t => t.id === data.retry.tabId)) {
    state.active = data.retry.tabId;
  }
  if (!state.tabs.length) {
    state.seq = 1;
    state.tabs.push(blankTab('Đơn 1'));
  }
  if (!state.tabs.some(t => t.id === state.active)) {
    state.active = state.tabs[0].id;
  }
  showTab();
})();
