<?php
/**
 * Shared invoice editor. Expects:
 *   $mode          'create' | 'edit'
 *   $invoiceValues array|null (invoice_order row when editing)
 *   $invoiceItems  array (invoice_order_item rows when editing)
 */
$v = $invoiceValues ?? [];
$items = $invoiceItems ?? [];
$isEdit = $mode === 'edit';
$number = $isEdit ? 'INV-' . str_pad((string) $v['order_id'], 4, '0', STR_PAD_LEFT) : 'New invoice';
$val = fn (string $key, $default = '') => e((string) ($v[$key] ?? $default));
?>
<form action="" method="post" class="editor" id="invoice-form" novalidate>
    <?php echo csrf_field(); ?>
    <?php if ($isEdit) { ?>
        <input type="hidden" name="invoiceId" id="invoiceId" value="<?php echo (int) $v['order_id']; ?>">
    <?php } ?>

    <section class="sheet" aria-label="Invoice">
        <div class="sheet-title">
            <h1><?php echo $isEdit ? 'Invoice' : 'New invoice'; ?></h1>
            <span class="invoice-no"><?php echo e($number); ?></span>
        </div>

        <div class="sheet-head">
            <div class="party">
                <span class="label">From</span>
                <address>
                    <strong><?php echo e($_SESSION['user_name'] ?? ''); ?></strong>
                    <?php echo e($_SESSION['user_address'] ?? ''); ?><br>
                    <?php echo e((string) ($_SESSION['user_mobile'] ?? '')); ?><br>
                    <?php echo e($_SESSION['user_email'] ?? ''); ?>
                </address>
            </div>
            <div class="party party-fields">
                <span class="label">Bill to</span>
                <input type="text" name="companyName" id="companyName" placeholder="Customer or company name" value="<?php echo $val('order_receiver_name'); ?>" required>
                <input type="email" name="email" id="email" placeholder="Customer email" value="<?php echo $val('email'); ?>">
                <textarea name="address" id="address" rows="2" placeholder="Billing address"><?php echo $val('order_receiver_address'); ?></textarea>
            </div>
        </div>

        <div class="meta-grid">
            <div class="field">
                <label for="billing_Date">Billing date</label>
                <input type="date" name="billing_Date" id="billing_Date" value="<?php echo $val('billing_Date', date('Y-m-d')); ?>">
            </div>
            <div class="field">
                <label for="due_date">Due date</label>
                <input type="date" name="due_date" id="due_date" value="<?php echo $val('due_date', date('Y-m-d', strtotime('+30 days'))); ?>">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <?php foreach (['Outstanding', 'Paid', 'Late'] as $status) { ?>
                        <option value="<?php echo $status; ?>" <?php echo ($v['status'] ?? 'Outstanding') === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <table class="items" id="invoiceItem">
            <thead>
                <tr>
                    <th><input id="checkAll" type="checkbox" aria-label="Select all rows"></th>
                    <th style="width:18%">Code</th>
                    <th>Description</th>
                    <th class="num" style="width:12%">Qty</th>
                    <th class="num" style="width:16%">Price</th>
                    <th class="num" style="width:16%">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $rows = $items ?: [['item_code' => '', 'item_name' => '', 'order_item_quantity' => '', 'order_item_price' => '', 'order_item_final_amount' => '']];
            foreach ($rows as $i => $item) { $n = $i + 1; ?>
                <tr>
                    <td><input class="itemRow" type="checkbox" aria-label="Select row"></td>
                    <td><input type="text" name="productCode[]" id="productCode_<?php echo $n; ?>" placeholder="Code" value="<?php echo e($item['item_code']); ?>" autocomplete="off"></td>
                    <td><input type="text" name="productName[]" id="productName_<?php echo $n; ?>" placeholder="Description" value="<?php echo e($item['item_name']); ?>" autocomplete="off"></td>
                    <td class="num"><input type="number" name="quantity[]" id="quantity_<?php echo $n; ?>" class="quantity" min="0" step="1" placeholder="1" value="<?php echo e($item['order_item_quantity'] !== '' ? (string) (0 + $item['order_item_quantity']) : ''); ?>" autocomplete="off"></td>
                    <td class="num"><input type="number" name="price[]" id="price_<?php echo $n; ?>" class="price" min="0" step="0.01" placeholder="0.00" value="<?php echo e($item['order_item_price']); ?>" autocomplete="off"></td>
                    <td class="num"><input type="number" name="total[]" id="total_<?php echo $n; ?>" class="total" value="<?php echo e($item['order_item_final_amount']); ?>" readonly tabindex="-1"></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <div class="items-actions">
            <button class="btn btn-sm" id="addRows" type="button">Add line</button>
            <button class="btn btn-sm btn-danger" id="removeRows" type="button">Remove selected</button>
        </div>

        <div class="field notes">
            <label for="notes">Notes to customer</label>
            <textarea name="notes" id="notes" rows="3" placeholder="Payment terms, thank-you note, bank details…"><?php echo $val('customer_note'); ?></textarea>
        </div>
    </section>

    <aside class="totals" aria-label="Totals">
        <h2>Totals</h2>
        <div class="row">
            <label for="subTotal">Subtotal</label>
            <div class="input-money"><span>$</span><input type="number" name="subTotal" id="subTotal" value="<?php echo $val('order_total_before_tax'); ?>" readonly tabindex="-1"></div>
        </div>
        <div class="row">
            <label for="taxRate">Tax rate</label>
            <div class="input-money suffix"><input type="number" name="taxRate" id="taxRate" min="0" step="0.1" value="<?php echo $val('order_tax_per', '0'); ?>"><span>%</span></div>
        </div>
        <div class="row">
            <label for="taxAmount">Tax</label>
            <div class="input-money"><span>$</span><input type="number" name="taxAmount" id="taxAmount" value="<?php echo $val('order_total_tax'); ?>" readonly tabindex="-1"></div>
        </div>
        <div class="row grand">
            <label for="totalAftertax">Total</label>
            <div class="input-money"><span>$</span><input type="number" name="totalAftertax" id="totalAftertax" value="<?php echo $val('order_total_after_tax'); ?>" readonly tabindex="-1"></div>
        </div>
        <div class="row">
            <label for="amountPaid">Amount paid</label>
            <div class="input-money"><span>$</span><input type="number" name="amountPaid" id="amountPaid" min="0" step="0.01" value="<?php echo $val('order_amount_paid', '0'); ?>"></div>
        </div>
        <div class="row due">
            <label for="amountDue">Amount due</label>
            <div class="input-money"><span>$</span><input type="number" name="amountDue" id="amountDue" value="<?php echo $val('order_total_amount_due'); ?>" readonly tabindex="-1"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?php echo $isEdit ? 'Save changes' : 'Save invoice'; ?></button>
        <?php if ($isEdit) { ?>
            <a class="btn btn-block" href="print_invoice.php?invoice_id=<?php echo (int) $v['order_id']; ?>" target="_blank">Open PDF</a>
        <?php } ?>
        <p class="hint">Line totals, tax and the amount due update as you type.</p>
    </aside>
</form>
