// Invoice editor: line-item rows and live totals. No dependencies.
(function () {
  var table = document.getElementById('invoiceItem');
  if (!table) return;

  var body = table.tBodies[0] || table;
  var count = table.querySelectorAll('.itemRow').length;

  function money(n) {
    return Math.round((Number(n) || 0) * 100) / 100;
  }

  function rowTemplate(n) {
    return '' +
      '<tr>' +
      '<td><input class="itemRow" type="checkbox" aria-label="Select row"></td>' +
      '<td><input type="text" name="productCode[]" id="productCode_' + n + '" placeholder="Code" autocomplete="off"></td>' +
      '<td><input type="text" name="productName[]" id="productName_' + n + '" placeholder="Description" autocomplete="off"></td>' +
      '<td class="num"><input type="number" name="quantity[]" id="quantity_' + n + '" class="quantity" min="0" step="1" placeholder="1" autocomplete="off"></td>' +
      '<td class="num"><input type="number" name="price[]" id="price_' + n + '" class="price" min="0" step="0.01" placeholder="0.00" autocomplete="off"></td>' +
      '<td class="num"><input type="number" name="total[]" id="total_' + n + '" class="total" readonly tabindex="-1"></td>' +
      '</tr>';
  }

  function calculateTotal() {
    var subtotal = 0;
    document.querySelectorAll('[id^="price_"]').forEach(function (priceInput) {
      var n = priceInput.id.replace('price_', '');
      var qtyInput = document.getElementById('quantity_' + n);
      var totalInput = document.getElementById('total_' + n);
      var qty = qtyInput && qtyInput.value !== '' ? Number(qtyInput.value) : 1;
      var lineTotal = money((Number(priceInput.value) || 0) * qty);
      if (totalInput) totalInput.value = lineTotal;
      subtotal += lineTotal;
    });

    var subtotalEl = document.getElementById('subTotal');
    var taxRateEl = document.getElementById('taxRate');
    var taxAmountEl = document.getElementById('taxAmount');
    var totalEl = document.getElementById('totalAftertax');
    var paidEl = document.getElementById('amountPaid');
    var dueEl = document.getElementById('amountDue');

    subtotal = money(subtotal);
    subtotalEl.value = subtotal;

    var taxAmount = money(subtotal * (Number(taxRateEl.value) || 0) / 100);
    taxAmountEl.value = taxAmount;

    var total = money(subtotal + taxAmount);
    totalEl.value = total;

    var paid = Number(paidEl.value) || 0;
    dueEl.value = money(total - paid);
  }

  document.addEventListener('change', function (e) {
    if (e.target.id === 'checkAll') {
      document.querySelectorAll('.itemRow').forEach(function (cb) { cb.checked = e.target.checked; });
    } else if (e.target.classList.contains('itemRow')) {
      var all = document.querySelectorAll('.itemRow');
      var checked = document.querySelectorAll('.itemRow:checked');
      var checkAll = document.getElementById('checkAll');
      if (checkAll) checkAll.checked = all.length > 0 && all.length === checked.length;
    }
  });

  document.getElementById('addRows').addEventListener('click', function () {
    count++;
    body.insertAdjacentHTML('beforeend', rowTemplate(count));
    document.getElementById('productCode_' + count).focus();
  });

  document.getElementById('removeRows').addEventListener('click', function () {
    document.querySelectorAll('.itemRow:checked').forEach(function (cb) {
      cb.closest('tr').remove();
    });
    var checkAll = document.getElementById('checkAll');
    if (checkAll) checkAll.checked = false;
    calculateTotal();
  });

  document.addEventListener('input', function (e) {
    var id = e.target.id || '';
    if (id.indexOf('quantity_') === 0 || id.indexOf('price_') === 0 || id === 'taxRate' || id === 'amountPaid') {
      calculateTotal();
    }
  });

  calculateTotal();
})();
