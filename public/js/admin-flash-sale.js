(function () {
  'use strict';

  const form = document.querySelector('form[action^="/admin/flash-sale/"]');
  const table = document.querySelector('[data-flash-lines]');
  const template = document.querySelector('[data-flash-line-template]');
  const picker = document.querySelector('[data-flash-picker]');
  const bulk = document.querySelector('[data-flash-bulk]');
  if (!form || !table || !template || !picker || !bulk) return;

  const body = table.tBodies[0];
  const emptyRow = body.querySelector('[data-flash-empty]');
  const selectAllLines = table.querySelector('[data-lines-select-all]');
  const modeInput = bulk.querySelector('[data-bulk-mode]');
  const valueInput = bulk.querySelector('[data-bulk-value]');
  const valueLabel = bulk.querySelector('[data-bulk-value-label]');
  const valueAddon = bulk.querySelector('[data-bulk-addon]');
  const quantityInput = bulk.querySelector('[data-bulk-quantity]');
  const limitInput = bulk.querySelector('[data-bulk-limit]');
  const currency = new Intl.NumberFormat('vi-VN');

  function lines() {
    return Array.from(body.querySelectorAll('[data-flash-line]'));
  }

  function renumber() {
    lines().forEach((row, index) => {
      row.querySelectorAll('[name]').forEach(field => {
        field.name = field.name.replace(/items\[\d+\]/, 'items[' + index + ']');
      });
    });
  }

  function setMode(row, clearValue) {
    const mode = row.querySelector('[data-line-mode]');
    const value = row.querySelector('[data-line-value]');
    const addon = row.querySelector('[data-line-addon]');
    if (!mode || !value || !addon) return;
    addon.textContent = mode.value === 'percent' ? '%' : '₫';
    value.max = mode.value === 'percent' ? '99' : '100000000';
    value.placeholder = mode.value === 'percent' ? 'Ví dụ: 20' : '';
    if (clearValue) value.value = '';
    updatePreview(row);
  }

  function calculatedPrice(row, mode, value) {
    const basePrice = Number(row.dataset.basePrice);
    if (!Number.isInteger(basePrice) || basePrice <= 0 || !Number.isInteger(value) || value <= 0) return null;
    let price = value;
    if (mode === 'percent') {
      if (value > 99) return null;
      price = Math.round(basePrice * (100 - value) / 100 / 1000) * 1000;
    } else if (mode === 'amount') {
      price = Math.round((basePrice - value) / 1000) * 1000;
    }
    return price > 0 && price < basePrice ? price : null;
  }

  function updatePreview(row) {
    const preview = row.querySelector('[data-line-preview]');
    const mode = row.querySelector('[data-line-mode]');
    const value = row.querySelector('[data-line-value]');
    if (!preview || !mode || !value) return;
    const price = calculatedPrice(row, mode.value, Number(value.value));
    preview.textContent = price === null ? '—' : currency.format(price) + ' ₫';
    preview.classList.toggle('is-invalid', value.value !== '' && price === null);
  }

  function updateEmptyState() {
    if (emptyRow) emptyRow.hidden = lines().length > 0;
    const selected = table.querySelectorAll('[data-line-select]:checked').length;
    selectAllLines.checked = lines().length > 0 && selected === lines().length;
    selectAllLines.indeterminate = selected > 0 && selected < lines().length;
  }

  function syncPicker() {
    const existing = new Set(lines().map(row => row.querySelector('[name$="[product_id]"]').value));
    picker.querySelectorAll('[data-picker-product]').forEach(input => {
      if (existing.has(input.value)) {
        input.checked = true;
        input.disabled = true;
      } else if (input.dataset.available === 'false') {
        input.checked = false;
        input.disabled = true;
      } else {
        if (input.disabled) input.checked = false;
        input.disabled = false;
      }
    });

    picker.querySelectorAll('[data-picker-category]').forEach(toggle => {
      const members = Array.from(picker.querySelectorAll('[data-picker-product]'))
        .filter(input => input.dataset.category === toggle.dataset.pickerCategory && !input.disabled);
      toggle.disabled = members.length === 0;
      toggle.checked = members.length > 0 && members.every(input => input.checked);
      toggle.indeterminate = members.some(input => input.checked) && !toggle.checked;
    });
    const available = Array.from(picker.querySelectorAll('[data-picker-product]:not(:disabled)'));
    const all = picker.querySelector('[data-picker-all]');
    if (all) {
      all.checked = available.length > 0 && available.every(input => input.checked);
      all.indeterminate = available.some(input => input.checked) && !all.checked;
    }
  }

  function bulkSettings(required) {
    const mode = modeInput.value;
    const rawValue = valueInput.value.trim();
    const quantity = Number(quantityInput.value);
    const limitRaw = limitInput.value.trim();
    const value = Number(rawValue);
    const limit = limitRaw === '' ? null : Number(limitRaw);

    if (!required && (rawValue === '' || !Number.isInteger(quantity) || quantity < 1)) return null;
    if (!Number.isInteger(value) || value < 1 || (mode === 'percent' && value > 99) || (mode !== 'percent' && value > 100000000)) {
      if (required) window.alert(mode === 'percent'
        ? 'Phần trăm giảm phải là số nguyên từ 1 đến 99.'
        : 'Nhập mức giảm hoặc giá đồng giá hợp lệ.');
      return false;
    }
    if (!Number.isInteger(quantity) || quantity < 1 || quantity > 100000) {
      if (required) window.alert('Số suất mỗi món phải từ 1 đến 100.000.');
      return false;
    }
    if (limit !== null && (!Number.isInteger(limit) || limit < 1 || limit > quantity)) {
      if (required) window.alert('Giới hạn mỗi khách phải từ 1 đến số suất mỗi món.');
      return false;
    }
    return { mode, value, quantity, limit };
  }

  function setRowValues(row, settings) {
    const mode = row.querySelector('[data-line-mode]');
    mode.value = settings.mode;
    setMode(row, false);
    row.querySelector('[data-line-value]').value = String(settings.value);
    row.querySelector('[name$="[quantity]"]').value = String(settings.quantity);
    row.querySelector('[name$="[limit]"]').value = settings.limit === null ? '' : String(settings.limit);
    updatePreview(row);
  }

  form.querySelector('[data-flash-add]').addEventListener('click', () => {
    syncPicker();
    picker.showModal();
  });

  picker.querySelectorAll('[data-picker-close]').forEach(button => {
    button.addEventListener('click', () => picker.close());
  });
  picker.addEventListener('click', event => {
    if (event.target === picker) picker.close();
  });
  picker.addEventListener('change', event => {
    const target = event.target;
    if (target.matches('[data-picker-all]')) {
      picker.querySelectorAll('[data-picker-product]:not(:disabled)').forEach(input => {
        input.checked = target.checked;
      });
      syncPicker();
      return;
    }
    if (target.matches('[data-picker-category]')) {
      picker.querySelectorAll('[data-picker-product]:not(:disabled)').forEach(input => {
        if (input.dataset.category === target.dataset.pickerCategory) input.checked = target.checked;
      });
      syncPicker();
      return;
    }
    if (target.matches('[data-picker-product]')) syncPicker();
  });

  picker.querySelector('[data-picker-add]')?.addEventListener('click', () => {
    const selected = Array.from(picker.querySelectorAll('[data-picker-product]:checked:not(:disabled)'));
    if (!selected.length) {
      window.alert('Chọn ít nhất một món để thêm.');
      return;
    }
    const preset = bulkSettings(false);
    selected.forEach(product => {
      const row = template.content.firstElementChild.cloneNode(true);
      row.dataset.basePrice = product.dataset.price;
      row.querySelector('[name$="[product_id]"]').value = product.value;
      row.querySelector('[data-line-name]').textContent = product.dataset.name;
      row.querySelector('[data-line-base]').textContent = currency.format(Number(product.dataset.price)) + ' ₫';
      row.querySelector('[data-line-select]').checked = true;
      if (preset) setRowValues(row, preset);
      body.append(row);
    });
    renumber();
    updateEmptyState();
    syncPicker();
    picker.close();
  });

  bulk.querySelector('[data-bulk-apply]').addEventListener('click', () => {
    const selectedRows = lines().filter(row => row.querySelector('[data-line-select]').checked);
    if (!selectedRows.length) {
      window.alert('Chọn món trong bảng trước khi áp dụng hàng loạt.');
      return;
    }
    const settings = bulkSettings(true);
    if (!settings) return;
    selectedRows.forEach(row => setRowValues(row, settings));
  });

  modeInput.addEventListener('change', () => {
    valueLabel.textContent = modeInput.value === 'percent'
      ? 'Mức giảm (%)'
      : modeInput.value === 'amount' ? 'Số tiền giảm' : 'Giá đồng giá';
    valueAddon.textContent = modeInput.value === 'percent' ? '%' : '₫';
    valueInput.max = modeInput.value === 'percent' ? '99' : '100000000';
    valueInput.placeholder = modeInput.value === 'percent' ? 'Ví dụ: 20' : '';
    valueInput.value = '';
  });

  table.addEventListener('change', event => {
    if (event.target.matches('[data-line-mode]')) setMode(event.target.closest('[data-flash-line]'), true);
    if (event.target.matches('[data-line-value]')) updatePreview(event.target.closest('[data-flash-line]'));
    if (event.target.matches('[data-line-select]')) updateEmptyState();
  });
  table.addEventListener('input', event => {
    if (event.target.matches('[data-line-value]')) updatePreview(event.target.closest('[data-flash-line]'));
  });
  table.addEventListener('click', event => {
    const button = event.target.closest('[data-flash-remove]');
    if (!button) return;
    button.closest('[data-flash-line]').remove();
    renumber();
    updateEmptyState();
    syncPicker();
  });
  selectAllLines.addEventListener('change', () => {
    table.querySelectorAll('[data-line-select]').forEach(input => {
      input.checked = selectAllLines.checked;
    });
    updateEmptyState();
  });

  lines().forEach(row => setMode(row, false));
  updateEmptyState();
  syncPicker();
})();
