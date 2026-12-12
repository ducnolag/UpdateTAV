// JS nhỏ cho các màn hình quản trị QT-6 (khuyến mãi và nội dung). Máy chủ vẫn kiểm tra lại mọi thứ khi lưu.
//  - Form banner (UC-6.5): gợi ý kích thước ảnh đổi theo ô "Loại" (phần tử data-banner-type-hint).
//  - Form đợt flash sale (UC-6.4): kiểm tra ngay giá flash < giá thường, hiện "Giảm x%" và dòng xem trước
//    "Khách thấy: …", nút "Thêm dòng món" (tối đa data-max dòng).
(function () {
  const typeSelect = document.querySelector('select#type');
  const typeHints = Array.from(document.querySelectorAll('[data-banner-type-hint]'));
  if (!typeSelect || !typeHints.length) return;
  const sync = () => typeHints.forEach((el) => { el.hidden = el.dataset.bannerTypeHint !== typeSelect.value; });
  typeSelect.addEventListener('change', sync);
  sync();
})();

(function () {
  const table = document.querySelector('[data-flash-items]');
  if (!table) return;
  const body = table.tBodies[0];
  const max = Number(table.dataset.max) || 50;
  const addBtn = document.querySelector('[data-flash-add]');
  const addHint = document.querySelector('[data-flash-add-hint]');
  const money = (n) => n.toLocaleString('vi-VN') + '₫';
  const method = document.querySelector('[data-flash-method]');
  const categoryPanel = document.querySelector('[data-flash-category-panel]');
  const individualPanel = document.querySelector('[data-flash-individual-panel]');
  if (method && categoryPanel && individualPanel) {
    const syncMethod = () => {
      const byCategory = method.querySelector('input:checked').value === 'category';
      categoryPanel.hidden = !byCategory;
      individualPanel.hidden = byCategory;
    };
    method.hidden = false;
    method.addEventListener('change', () => {
      syncMethod();
    });
    individualPanel.addEventListener('invalid', () => {
      if (individualPanel.hidden) {
        method.querySelector('input[value="individual"]').checked = true;
        syncMethod();
      }
    }, true);
    syncMethod();
  }

  const rows = () => Array.from(body.querySelectorAll('[data-flash-row]'));
  const field = (row, name) => row.querySelector('[name$="[' + name + ']"]');
  const saleForm = table.closest('form');
  const overlapNotice = saleForm.querySelector('[data-flash-overlap]');
  let busyWindows = {};
  try { busyWindows = JSON.parse(saleForm.dataset.flashWindows || '{}'); } catch (error) { busyWindows = {}; }
  const dateValue = input => {
    const value = input.value;
    return value.length === 16 ? value + ':00' : value;
  };
  function overlaps() {
    const start = dateValue(saleForm.querySelector('#starts_at'));
    const end = dateValue(saleForm.querySelector('#ends_at'));
    if (!start || !end || start >= end) return [];
    const clashes = [];
    rows().forEach(row => {
      const select = field(row, 'product_id');
      if (!select.value) return;
      (busyWindows[select.value] || []).forEach(window => {
        if (start < window.end && end > window.start) {
          const option = select.selectedOptions[0];
          clashes.push((option ? option.textContent.trim() : 'Món') + ' — đợt “' + window.name + '” (' + window.start.replace('T', ' ') + ' đến ' + window.end.replace('T', ' ') + ')');
        }
      });
    });
    return clashes;
  }
  function productOverlaps(productId) {
    const start = dateValue(saleForm.querySelector('#starts_at'));
    const end = dateValue(saleForm.querySelector('#ends_at'));
    if (!start || !end || start >= end) return [];
    return (busyWindows[productId] || []).filter(window => start < window.end && end > window.start);
  }
  function showOverlaps() {
    const clashes = overlaps();
    overlapNotice.hidden = clashes.length === 0;
    overlapNotice.textContent = clashes.length ? 'Có món trùng thời gian với đợt Flash sale khác: ' + clashes.join('; ') + '. Hãy đổi giờ hoặc bỏ món trùng trước khi lưu.' : '';
    document.querySelectorAll('[data-flash-product-overlap]').forEach(element => {
      const windows = productOverlaps(element.dataset.flashProductOverlap);
      element.hidden = windows.length === 0;
      element.textContent = windows.map(window => 'Trùng đợt “' + window.name + '” (' + window.start.replace('T', ' ') + ' đến ' + window.end.replace('T', ' ') + ')').join('; ');
    });
    return clashes;
  }
  saleForm.querySelector('#starts_at').addEventListener('input', showOverlaps);
  saleForm.querySelector('#ends_at').addEventListener('input', showOverlaps);

  function update(row) {
    const select = field(row, 'product_id');
    const priceInput = field(row, 'flash_price');
    const rateInput = row.querySelector('[data-flash-rate]');
    const qtyInput = field(row, 'quantity');
    const percentHint = row.querySelector('[data-flash-percent]');
    const preview = row.querySelector('[data-flash-preview]');
    row.querySelector('[data-flash-product-overlap]').dataset.flashProductOverlap = select.value;
    const option = select.selectedOptions[0];
    const regular = option ? Number(option.dataset.price) || 0 : 0;
    const flash = Number(priceInput.value) || 0;
    const qty = Number(qtyInput.value) || 0;
    const taken = Number(row.dataset.taken) || 0;

    let message = '';
    if (select.value && flash > 0 && regular > 0 && flash >= regular) {
      message = 'Giá flash phải nhỏ hơn giá bán thường (' + money(regular) + ').';
    }
    const rateMode = row.dataset.priceMode === 'percent';
    if (rateMode && select.value && rateInput.value && flash <= 0) message = 'Giá sau giảm phải lớn hơn 0 đồng.';
    priceInput.setCustomValidity(rateMode ? '' : message);
    rateInput.setCustomValidity(rateMode ? message : '');
    rateInput.required = rateMode && !!select.value;

    if (select.value && flash > 0 && regular > 0) {
      percentHint.hidden = false;
      percentHint.textContent = message || (rateMode ? 'Giá flash: ' + money(flash) : 'Giảm ' + Math.floor((regular - flash) * 100 / regular) + '%');
    } else {
      percentHint.hidden = true;
      percentHint.textContent = '';
    }

    if (select.value && flash > 0 && flash < regular) {
      const left = Math.max(0, qty - taken);
      preview.hidden = false;
      preview.textContent = 'Khách thấy: ' + money(flash) + ' (giá gốc ' + money(regular) + ') · -'
        + Math.floor((regular - flash) * 100 / regular) + '%' + (qty > 0 ? ' · còn ' + left + ' suất' : '');
    } else {
      preview.hidden = true;
      preview.textContent = '';
    }
  }

  function calculateRate(row) {
    const select = field(row, 'product_id');
    const rate = row.querySelector('[data-flash-rate]');
    const regular = Number(select.selectedOptions[0]?.dataset.price) || 0;
    const value = regular && rate.value && rate.validity.valid ? Math.floor(regular * (100 - Number(rate.value)) / 100) : 0;
    field(row, 'flash_price').value = value > 0 ? String(value) : '';
  }

  function resetPriceMode(row) {
    delete row.dataset.priceMode;
    const rate = row.querySelector('[data-flash-rate]');
    rate.value = ''; rate.hidden = true; rate.disabled = true; rate.required = false; rate.setCustomValidity('');
    field(row, 'flash_price').hidden = false;
    const button = row.querySelector('[data-flash-price-mode]');
    button.textContent = '₫';
    button.setAttribute('aria-label', 'Đang nhập giá bằng đồng, bấm để chuyển sang phần trăm');
  }

  function refreshAdd() {
    if (!addBtn) return;
    const count = rows().filter(row => !row.hidden).length;
    addBtn.hidden = false;
    addBtn.disabled = count >= max;
    if (addHint) addHint.textContent = count >= max ? 'Mỗi đợt tối đa ' + max + ' món.' : 'Còn thêm được ' + (max - count) + ' dòng.';
  }

  body.addEventListener('input', (e) => {
    const row = e.target.closest('[data-flash-row]');
    if (row) {
      if (e.target.matches('[data-flash-rate]')) { e.target.setCustomValidity(''); calculateRate(row); delete row.dataset.autoPrice; }
      if (e.target === field(row, 'flash_price')) delete row.dataset.autoPrice;
      if (e.target === field(row, 'quantity')) delete row.dataset.autoQuantity;
      update(row);
    }
  });
  body.addEventListener('change', (e) => {
    const row = e.target.closest('[data-flash-row]');
    if (row) {
      if (e.target === field(row, 'product_id') && row.dataset.priceMode === 'percent') { row.querySelector('[data-flash-rate]').setCustomValidity(''); calculateRate(row); }
      update(row); showOverlaps();
    }
  });

  function addRow() {
      const list = rows();
      if (list.filter(row => !row.hidden).length >= max) return null;
      const blank = list.find(row => row.hidden && ['product_id', 'flash_price', 'quantity', 'limit'].every(name => !field(row, name).value));
      if (blank) { resetPriceMode(blank); blank.hidden = false; refreshAdd(); return blank; }
      if (!list.length || list.length >= max) return null;
      const source = list[list.length - 1];
      const index = Math.max(...list.map((r) => Number(r.dataset.index) || 0)) + 1;
      const row = source.cloneNode(true);
      row.hidden = false;
      delete row.dataset.priceMode;
      row.dataset.index = String(index);
      row.dataset.taken = '0';
      delete row.dataset.autoPrice;
      delete row.dataset.autoQuantity;
      row.querySelectorAll('[name]').forEach((el) => {
        el.name = el.name.replace(/^items\[\d+\]/, 'items[' + index + ']');
        if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = '';
        el.setCustomValidity('');
      });
      row.querySelectorAll('[aria-label]').forEach((el) => {
        el.setAttribute('aria-label', el.getAttribute('aria-label').replace(/\d+$/, String(list.length + 1)));
      });
      resetPriceMode(row);
      const takenCell = row.cells[row.cells.length - 2];
      if (takenCell) takenCell.innerHTML = '<span class="muted">—</span>';
      body.appendChild(row);
      update(row);
      refreshAdd();
      return row;
  }
  if (addBtn) {
    addBtn.addEventListener('click', () => {
      const row = addRow();
      if (row) field(row, 'product_id').focus();
    });
  }

  const categoryRows = document.querySelector('[data-flash-category-rows]');
  const categoryTemplate = categoryRows.firstElementChild.cloneNode(true);
  categoryRows.firstElementChild.hidden = true;
  const groups = () => Array.from(field(rows()[0], 'product_id').querySelectorAll('optgroup'));
  const selectedIds = () => new Set(rows().map(row => field(row, 'product_id').value).filter(Boolean));
  const configFields = '[data-flash-category], [data-flash-category-mode], [data-flash-category-price], [data-flash-category-quantity]';
  const groupFor = config => groups().find(group => group.dataset.categoryId === config.querySelector('[data-flash-category]').value);
  const availableFor = config => {
    const group = groupFor(config);
    return group ? Array.from(group.querySelectorAll('option')).filter(option => option.dataset.available === '1') : [];
  };
  function syncChoices() {
    const selects = Array.from(categoryRows.querySelectorAll('[data-flash-category]'));
    const chosen = new Set(selects.map(select => select.value).filter(Boolean));
    selects.forEach(select => Array.from(select.options).forEach(option => {
      option.disabled = !!option.value && option.value !== select.value && chosen.has(option.value);
    }));
  }
  function syncMode(config) {
    const percent = config.querySelector('[data-flash-category-mode]').value === 'percent';
    const price = config.querySelector('[data-flash-category-price]');
    config.querySelector('[data-flash-category-price-label]').textContent = percent ? 'Mức giảm (%)' : 'Giá flash mỗi món (₫)';
    config.querySelector('[data-flash-category-price-hint]').textContent = percent
      ? 'Giảm từ 1% đến 99% giá thường của từng món; giá làm tròn xuống đến đồng.'
      : 'Nhập cùng một giá flash cho mỗi món.';
    if (percent) price.max = '99'; else price.removeAttribute('max');
  }
  function fail(config, message) {
    config.querySelector('[data-flash-category-result]').textContent = message;
    if (window.AdminUI) window.AdminUI.toast(message, true);
    return false;
  }
  function renderCategory(config) {
    const category = config.querySelector('[data-flash-category]').value;
    const group = groupFor(config);
    const ids = new Set(group ? Array.from(group.querySelectorAll('option'), option => option.value) : []);
    const matching = rows().filter(row => ids.has(field(row, 'product_id').value));
    const tbody = config.querySelector('[data-flash-category-items]');
    tbody.replaceChildren();
    matching.forEach(row => {
      const tr = document.createElement('tr');
      const title = document.createElement('td');
      title.textContent = field(row, 'product_id').selectedOptions[0].textContent.trim();
      const customerPreview = document.createElement('small');
      customerPreview.className = 'field__hint';
      const customStatus = document.createElement('small');
      customStatus.className = 'field__hint';
      const syncCustomStatus = () => {
        const changed = [];
        if (row.dataset.autoPrice !== '1') changed.push('giá');
        if (row.dataset.autoQuantity !== '1') changed.push('số suất');
        customStatus.textContent = changed.length
          ? 'Đã chỉnh riêng ' + changed.join(' và ') + ' · không theo thiết lập chung cho mục này.'
          : 'Đang theo giá và số suất chung của danh mục.';
        customStatus.classList.toggle('flash-custom-status', changed.length > 0);
      };
      const overlapStatus = document.createElement('small');
      overlapStatus.className = 'field__hint flash-overlap-status';
      overlapStatus.dataset.flashProductOverlap = field(row, 'product_id').value;
      const windows = productOverlaps(overlapStatus.dataset.flashProductOverlap);
      overlapStatus.hidden = windows.length === 0;
      overlapStatus.textContent = windows.map(window => 'Trùng đợt “' + window.name + '” (' + window.start.replace('T', ' ') + ' đến ' + window.end.replace('T', ' ') + ')').join('; ');
      const syncCustomerPreview = () => {
        const option = field(row, 'product_id').selectedOptions[0];
        const regular = Number(option?.dataset.price) || 0;
        const price = Number(field(row, 'flash_price').value) || 0;
        const quantity = Number(field(row, 'quantity').value) || 0;
        const taken = Number(row.dataset.taken) || 0;
        customerPreview.textContent = price > 0 && price < regular
          ? 'Khách thấy: ' + money(price) + ' (giá gốc ' + money(regular) + ') · -' + Math.floor((regular - price) * 100 / regular) + '%' + (quantity > 0 ? ' · còn ' + Math.max(0, quantity - taken) + ' suất' : '')
          : '';
      };
      title.appendChild(customerPreview);
      title.appendChild(customStatus);
      title.appendChild(overlapStatus);
      tr.appendChild(title);
      ['flash_price', 'quantity', 'limit'].forEach(name => {
        const cell = document.createElement('td');
        const original = field(row, name);
        const input = document.createElement('input');
        input.type = 'text'; input.inputMode = 'numeric'; input.className = 'input input--num';
        const priceRate = row.querySelector('[data-flash-rate]');
        const isPercent = () => name === 'flash_price' && row.dataset.priceMode === 'percent';
        input.value = isPercent() ? priceRate.value : original.value;
        input.setAttribute('aria-label', (name === 'flash_price' ? 'Giá flash' : name === 'quantity' ? 'Số suất' : 'Giới hạn mỗi khách') + ' - ' + title.textContent);
        const hint = document.createElement('small');
        hint.className = 'field__hint';
        const syncHint = () => {
          const regular = Number(field(row, 'product_id').selectedOptions[0]?.dataset.price) || 0;
          const value = Number(original.value);
          hint.textContent = regular > value && value > 0
            ? (isPercent() ? 'Giá flash: ' + money(value) : 'Giảm ' + Math.floor((regular - value) * 100 / regular) + '%') : '';
        };
        input.addEventListener('input', () => {
          if (isPercent()) {
            priceRate.value = input.value;
            priceRate.dispatchEvent(new Event('input', { bubbles: true }));
          } else {
            original.value = input.value;
            if (name === 'flash_price') delete row.dataset.autoPrice;
            if (name === 'quantity') delete row.dataset.autoQuantity;
            update(row);
          }
          if (name === 'flash_price') syncHint();
          syncCustomStatus();
          syncCustomerPreview();
        });
        if (name === 'flash_price') {
          const group = document.createElement('div');
          group.className = 'input-group';
          const button = document.createElement('button');
          button.type = 'button'; button.className = 'input-group__addon';
          const syncButton = () => {
            button.textContent = isPercent() ? '%' : '₫';
            button.setAttribute('aria-label', isPercent() ? 'Đang nhập phần trăm, bấm để chuyển sang đồng' : 'Đang nhập giá bằng đồng, bấm để chuyển sang phần trăm');
          };
          button.addEventListener('click', () => {
            row.querySelector('[data-flash-price-mode]').click();
            input.value = isPercent() ? priceRate.value : original.value;
            syncButton(); syncHint(); syncCustomerPreview(); input.focus();
          });
          syncButton(); group.append(input, button); cell.appendChild(group);
        } else {
          cell.appendChild(input);
        }
        if (name === 'flash_price') { cell.appendChild(hint); syncHint(); }
        tr.appendChild(cell);
      });
      syncCustomerPreview();
      syncCustomStatus();
      tr.appendChild(row.cells[row.cells.length - 2].cloneNode(true));
      const cell = document.createElement('td');
      const remove = document.createElement('button');
      remove.type = 'button'; remove.className = 'btn btn--sm'; remove.textContent = 'Xóa';
      remove.addEventListener('click', () => {
        if (!window.confirm('Bỏ món này khỏi đợt Flash sale?')) return;
        ['product_id', 'flash_price', 'quantity', 'limit'].forEach(name => { field(row, name).value = ''; });
        delete row.dataset.autoPrice; delete row.dataset.autoQuantity;
        resetPriceMode(row);
        row.hidden = true;
        update(row); refreshAdd(); renderAllCategories();
      });
      cell.appendChild(remove); tr.appendChild(cell); tbody.appendChild(tr);
    });
    const missing = config.querySelector('[data-flash-missing]');
    const chosen = selectedIds();
    const options = availableFor(config).filter(option => !chosen.has(option.value));
    missing.replaceChildren();
    options.forEach(option => missing.add(new Option(option.textContent.trim(), option.value)));
    config.querySelector('[data-flash-missing-controls]').hidden = !category || options.length === 0;
    config.querySelector('[data-flash-category-apply]').hidden = !!category && options.length === 0;
  }
  function renderAllCategories() {
    Array.from(categoryRows.children).forEach(renderCategory);
    showOverlaps();
  }
  function categoryConversion(config) {
    const output = config.querySelector('[data-flash-category-conversion]');
    const input = config.querySelector('[data-flash-category-price]');
    const options = availableFor(config);
    if (!input.value || !input.validity.valid || !options.length) { output.textContent = ''; return; }
    const amount = Number(input.value);
    const percent = config.querySelector('[data-flash-category-mode]').value === 'percent';
    const values = options.map(option => {
      const price = Number(option.dataset.price);
      return percent ? Math.floor(price * (100 - amount) / 100) : Math.floor((price - amount) * 100 / price);
    });
    if ((percent && values.some(value => value <= 0)) || (!percent && options.some(option => amount >= Number(option.dataset.price)))) {
      output.textContent = 'Mức này không hợp lệ với ít nhất một món trong danh mục.';
      return;
    }
    const low = Math.min(...values), high = Math.max(...values);
    output.textContent = percent
      ? 'Giá flash theo từng món: ' + money(low) + (low === high ? '' : ' – ' + money(high)) + '.'
      : 'Mức giảm theo từng món: ' + low + '%' + (low === high ? '' : ' – ' + high + '%') + '.';
  }
  function syncAutomaticValues(config) {
    categoryConversion(config);
    const ids = new Set(availableFor(config).map(option => option.value));
    const price = config.querySelector('[data-flash-category-price]');
    const quantity = config.querySelector('[data-flash-category-quantity]');
    const percent = config.querySelector('[data-flash-category-mode]').value === 'percent';
    rows().forEach(row => {
      const product = field(row, 'product_id');
      if (!ids.has(product.value)) return;
      if (row.dataset.autoPrice === '1') {
        const amount = Number(price.value);
        const regular = Number(product.selectedOptions[0].dataset.price);
        field(row, 'flash_price').value = price.value && price.validity.valid ? String(percent ? Math.floor(regular * (100 - amount) / 100) : amount) : '';
      }
      if (row.dataset.autoQuantity === '1') field(row, 'quantity').value = quantity.value && quantity.validity.valid ? quantity.value : '';
      update(row);
    });
    renderCategory(config);
  }
  function selectCategory(config) {
    const category = config.querySelector('[data-flash-category]');
    if (!category.value) return;
    const selected = selectedIds();
    const candidates = availableFor(config).filter(option => !selected.has(option.value));
    const empty = rows().filter(row => ['product_id', 'flash_price', 'quantity', 'limit'].every(name => !field(row, name).value));
    if (candidates.length > max - (rows().length - empty.length)) {
      category.value = '';
      syncChoices();
      fail(config, 'Danh mục có quá nhiều món; mỗi đợt tối đa ' + max + ' món.');
      return;
    }
    candidates.forEach(option => {
      const row = empty.shift() || addRow();
      resetPriceMode(row);
      row.hidden = false;
      field(row, 'product_id').value = option.value;
      row.dataset.autoPrice = '1';
      row.dataset.autoQuantity = '1';
    });
    config.dataset.applied = '1';
    category.disabled = true;
    config.querySelector('[data-flash-category-customize]').checked = true;
    config.querySelector('[data-flash-category-preview]').hidden = false;
    config.querySelector('[data-flash-category-result]').textContent = 'Đã chọn ' + candidates.length + ' món đang bán. Nhập giá và số suất để điền vào bảng.';
    syncAutomaticValues(config);
    syncChoices();
    refreshAdd();
    showOverlaps();
  }
  function applyCategory(config, onlyId) {
    const category = config.querySelector('[data-flash-category]');
    const price = config.querySelector('[data-flash-category-price]');
    const quantity = config.querySelector('[data-flash-category-quantity]');
    if (!category.value || !price.value || !price.checkValidity() || !quantity.value || !quantity.checkValidity()) return fail(config, 'Hãy chọn danh mục và nhập giá hoặc mức giảm, số suất hợp lệ.');
    const selected = selectedIds();
    const candidates = availableFor(config).filter(option => !selected.has(option.value) && (!onlyId || option.value === onlyId));
    if (!candidates.length) return fail(config, 'Không còn món đang bán chưa tham gia trong danh mục này.');
    const percent = config.querySelector('[data-flash-category-mode]').value === 'percent';
    const items = candidates.map(option => ({ option, price: percent ? Math.floor(Number(option.dataset.price) * (100 - Number(price.value)) / 100) : Number(price.value) }));
    if (items.some(item => item.price < 1 || item.price >= Number(item.option.dataset.price))) return fail(config, 'Giá flash phải lớn hơn 0 và nhỏ hơn giá thường của tất cả món được thêm.');
    const empty = rows().filter(row => ['product_id', 'flash_price', 'quantity', 'limit'].every(name => !field(row, name).value));
    if (items.length > max - (rows().length - empty.length)) return fail(config, 'Mỗi đợt tối đa ' + max + ' món.');
    items.forEach(item => {
      const row = empty.shift() || addRow();
      resetPriceMode(row);
      row.hidden = false;
      field(row, 'product_id').value = item.option.value;
      field(row, 'flash_price').value = String(item.price);
      field(row, 'quantity').value = quantity.value;
      row.dataset.autoPrice = '1'; row.dataset.autoQuantity = '1';
      update(row);
    });
    config.dataset.applied = '1';
    category.disabled = true;
    config.querySelector('[data-flash-category-result]').textContent = 'Đã thêm ' + items.length + ' món. Các món đã chọn trước đó được giữ nguyên.';
    renderAllCategories();
    refreshAdd();
    return true;
  }
  categoryRows.addEventListener('change', event => {
    const config = event.target.closest('[data-flash-category-row]');
    if (!config) return;
    if (event.target.matches('[data-flash-category-mode]')) { syncMode(config); syncAutomaticValues(config); }
    if (event.target.matches('[data-flash-category]')) selectCategory(config);
    if (event.target.matches('[data-flash-category-customize]')) config.querySelector('[data-flash-category-preview]').hidden = !event.target.checked;
  });
  categoryRows.addEventListener('click', event => {
    const config = event.target.closest('[data-flash-category-row]');
    if (!config) return;
    if (event.target.closest('[data-flash-category-apply]')) applyCategory(config);
    if (event.target.closest('[data-flash-missing-add]')) applyCategory(config, config.querySelector('[data-flash-missing]').value);
    if (event.target.closest('[data-flash-category-remove]')) {
      const group = groupFor(config);
      const ids = new Set(group ? Array.from(group.querySelectorAll('option'), option => option.value) : []);
      const matching = rows().filter(row => ids.has(field(row, 'product_id').value));
      if (!window.confirm(matching.length ? 'Xóa dòng danh mục và bỏ ' + matching.length + ' món thuộc danh mục khỏi đợt?' : 'Xóa dòng danh mục này?')) return;
      matching.forEach(row => { ['product_id', 'flash_price', 'quantity', 'limit'].forEach(name => { field(row, name).value = ''; }); delete row.dataset.autoPrice; delete row.dataset.autoQuantity; resetPriceMode(row); row.hidden = true; update(row); });
      if (categoryRows.children.length === 1) { const blank = categoryTemplate.cloneNode(true); blank.hidden = true; categoryRows.replaceChildren(blank); } else config.remove();
      syncChoices(); refreshAdd(); renderAllCategories();
    }
  });
  document.querySelector('[data-flash-category-row-add]').addEventListener('click', () => {
    let config = Array.from(categoryRows.children).find(row => row.hidden);
    if (!config) { config = categoryTemplate.cloneNode(true); categoryRows.appendChild(config); }
    config.hidden = false;
    syncChoices(); config.querySelector('[data-flash-category]').focus();
  });
  body.addEventListener('change', renderAllCategories);
  body.addEventListener('click', event => {
    const modeButton = event.target.closest('[data-flash-price-mode]');
    if (modeButton) {
      const row = modeButton.closest('[data-flash-row]');
      const rate = row.querySelector('[data-flash-rate]');
      const price = field(row, 'flash_price');
      const select = field(row, 'product_id');
      const regular = Number(select.selectedOptions[0]?.dataset.price) || 0;
      const byPercent = row.dataset.priceMode !== 'percent';
      row.dataset.priceMode = byPercent ? 'percent' : 'amount';
      if (byPercent) {
        const amount = Number(price.value);
        rate.value = regular > amount && amount > 0 ? String(Math.max(1, Math.min(99, Math.round((regular - amount) * 100 / regular)))) : '';
      } else {
        rate.required = false;
        rate.setCustomValidity('');
      }
      price.hidden = byPercent;
      rate.hidden = !byPercent;
      rate.disabled = !byPercent;
      modeButton.textContent = byPercent ? '%' : '₫';
      modeButton.setAttribute('aria-label', byPercent ? 'Đang nhập phần trăm, bấm để chuyển sang đồng' : 'Đang nhập giá bằng đồng, bấm để chuyển sang phần trăm');
      update(row);
      (byPercent ? rate : price).focus();
      return;
    }
    const button = event.target.closest('[data-flash-remove]');
    if (!button) return;
    const row = button.closest('[data-flash-row]');
    if (!field(row, 'product_id').value && !field(row, 'flash_price').value && !field(row, 'quantity').value && !field(row, 'limit').value) return;
    if (!window.confirm('Bỏ món này khỏi đợt Flash sale?')) return;
    ['product_id', 'flash_price', 'quantity', 'limit'].forEach(name => { field(row, name).value = ''; });
    delete row.dataset.autoPrice; delete row.dataset.autoQuantity;
    resetPriceMode(row);
    row.hidden = true;
    update(row); refreshAdd(); renderAllCategories();
  });
  categoryRows.addEventListener('input', event => {
    if (event.target.matches('[data-flash-category-price], [data-flash-category-quantity]')) syncAutomaticValues(event.target.closest('[data-flash-category-row]'));
  });
  table.closest('form').addEventListener('submit', event => {
    for (const config of categoryRows.children) {
      const pending = Array.from(config.querySelectorAll(configFields)).some(input => !input.matches('[data-flash-category-mode]') && input.value);
      if (pending && !config.dataset.applied && !applyCategory(config)) { event.preventDefault(); return; }
      if (config.dataset.applied && (!config.querySelector('[data-flash-category-price]').value || !config.querySelector('[data-flash-category-quantity]').value)) {
        event.preventDefault();
        fail(config, 'Hãy nhập giá hoặc mức giảm và số suất cho danh mục.');
        return;
      }
    }
    const clashes = showOverlaps();
    if (clashes.length) {
      event.preventDefault();
      const message = 'Không thể lưu vì các món sau trùng thời gian với Flash sale khác:\n\n' + clashes.join('\n') + '\n\nHãy đổi giờ hoặc bỏ món trùng.';
      if (window.AdminUI) window.AdminUI.toast(message, true); else window.alert(message);
    }
  });
  syncChoices();
  rows().forEach(row => {
    if (['product_id', 'flash_price', 'quantity', 'limit'].every(name => !field(row, name).value)) row.hidden = true;
    update(row);
  });
  refreshAdd();
  showOverlaps();
})();
