// Invoice editor: line-item rows and live totals. No dependencies.
(function () {
  var table = document.getElementById('invoiceItem');
  if (!table) return;

  var body = table.tBodies[0] || table;
  var count = table.querySelectorAll('.itemRow').length;

  function money(n) {
    return Math.round((Number(n) || 0) * 100) / 100;
  }

  // Computed fields always show two decimals ("0.00"), like the list and PDF.
  function fixed(n) {
    return money(n).toFixed(2);
  }

  function todayIso() {
    var d = new Date();
    var pad = function (x) { return (x < 10 ? '0' : '') + x; };
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function rowTemplate(n) {
    return '' +
      '<tr>' +
      '<td><label class="check"><input class="itemRow" type="checkbox" aria-label="Select line ' + n + '"></label></td>' +
      '<td><input type="text" name="productCode[]" id="productCode_' + n + '" placeholder="Code" aria-label="Line ' + n + ' code" autocomplete="off"></td>' +
      '<td><input type="text" name="productName[]" id="productName_' + n + '" placeholder="Description" aria-label="Line ' + n + ' description" autocomplete="off"></td>' +
      '<td class="num"><input type="number" name="quantity[]" id="quantity_' + n + '" class="quantity" min="0" step="1" placeholder="1" aria-label="Line ' + n + ' quantity" autocomplete="off"></td>' +
      '<td class="num"><input type="number" name="price[]" id="price_' + n + '" class="price" min="0" step="0.01" placeholder="0.00" aria-label="Line ' + n + ' price" autocomplete="off"></td>' +
      '<td class="num"><input type="text" name="total[]" id="total_' + n + '" class="total computed" value="0.00" aria-label="Line ' + n + ' total" readonly tabindex="-1"></td>' +
      '</tr>';
  }

  // Keep "Line N ..." labels in visual order after rows are removed.
  function relabelRows() {
    var fields = { productCode: 'code', productName: 'description', quantity: 'quantity', price: 'price', total: 'total' };
    Array.prototype.forEach.call(body.rows, function (tr, i) {
      var n = i + 1;
      var cb = tr.querySelector('.itemRow');
      if (cb) cb.setAttribute('aria-label', 'Select line ' + n);
      Object.keys(fields).forEach(function (name) {
        var input = tr.querySelector('[name="' + name + '[]"]');
        if (input) input.setAttribute('aria-label', 'Line ' + n + ' ' + fields[name]);
      });
    });
  }

  // Mirrors App\Invoice::statusOf(): Paid when nothing is owed, Late when
  // money is owed after the due date, otherwise Open. A blank invoice
  // (nothing entered yet) previews as Open.
  function updateStatus(total, paid, due) {
    var out = document.getElementById('status');
    var dueDate = document.getElementById('due_date');
    var dueRow = document.querySelector('.totals .row.due');
    var late = due > 0 && dueDate && dueDate.value !== '' && dueDate.value < todayIso();
    var status = (due <= 0 && (total > 0 || paid > 0)) ? 'Paid' : (late ? 'Late' : 'Open');

    if (out) {
      out.textContent = status;
      out.className = 'pill ' + status.toLowerCase();
    }
    // Red only when something is actually overdue, not for a zero balance.
    if (dueRow) dueRow.classList.toggle('is-overdue', late);
  }

  function calculateTotal() {
    var subtotal = 0;
    document.querySelectorAll('[id^="price_"]').forEach(function (priceInput) {
      var n = priceInput.id.replace('price_', '');
      var qtyInput = document.getElementById('quantity_' + n);
      var totalInput = document.getElementById('total_' + n);
      var qty = qtyInput && qtyInput.value !== '' ? Number(qtyInput.value) : 1;
      var lineTotal = money((Number(priceInput.value) || 0) * qty);
      if (totalInput) totalInput.value = fixed(lineTotal);
      subtotal += lineTotal;
    });

    var subtotalEl = document.getElementById('subTotal');
    var taxRateEl = document.getElementById('taxRate');
    var taxAmountEl = document.getElementById('taxAmount');
    var totalEl = document.getElementById('totalAftertax');
    var paidEl = document.getElementById('amountPaid');
    var dueEl = document.getElementById('amountDue');

    subtotal = money(subtotal);
    subtotalEl.value = fixed(subtotal);

    var taxAmount = money(subtotal * (Number(taxRateEl.value) || 0) / 100);
    taxAmountEl.value = fixed(taxAmount);

    var total = money(subtotal + taxAmount);
    totalEl.value = fixed(total);

    var paid = Number(paidEl.value) || 0;
    var due = money(total - paid);
    dueEl.value = fixed(due);

    updateStatus(total, paid, due);
  }

  document.addEventListener('change', function (e) {
    if (e.target.id === 'checkAll') {
      document.querySelectorAll('.itemRow').forEach(function (cb) { cb.checked = e.target.checked; });
    } else if (e.target.classList.contains('itemRow')) {
      var all = document.querySelectorAll('.itemRow');
      var checked = document.querySelectorAll('.itemRow:checked');
      var checkAll = document.getElementById('checkAll');
      if (checkAll) checkAll.checked = all.length > 0 && all.length === checked.length;
    } else if (e.target.id === 'due_date') {
      calculateTotal();
    }
  });

  document.getElementById('addRows').addEventListener('click', function () {
    count++;
    body.insertAdjacentHTML('beforeend', rowTemplate(count));
    relabelRows();
    document.getElementById('productCode_' + count).focus();
  });

  document.getElementById('removeRows').addEventListener('click', function () {
    document.querySelectorAll('.itemRow:checked').forEach(function (cb) {
      cb.closest('tr').remove();
    });
    var checkAll = document.getElementById('checkAll');
    if (checkAll) checkAll.checked = false;
    relabelRows();
    calculateTotal();
  });

  document.addEventListener('input', function (e) {
    var id = e.target.id || '';
    if (id.indexOf('quantity_') === 0 || id.indexOf('price_') === 0 || id === 'taxRate' || id === 'amountPaid' || id === 'due_date') {
      calculateTotal();
    }
  });

  calculateTotal();
})();
