<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

$invoice = new Invoice();
$userId = current_user_id();

$invoiceId = (int) ($_GET['update_id'] ?? $_POST['invoiceId'] ?? 0);

if (! empty($_POST['companyName']) && $invoiceId) {
    csrf_verify();

    if ($invoice->updateInvoice($invoiceId, $_POST, $userId)) {
        header('Location: invoice_list.php');
        exit;
    }

    http_response_code(404);
    exit('Invoice not found.');
}

$invoiceValues = $invoiceId ? $invoice->getInvoice($invoiceId, $userId) : null;

if (! $invoiceValues) {
    http_response_code(404);
    include __DIR__ . '/../inc/header.php';
    include __DIR__ . '/../inc/container.php';
    echo '<div class="alert alert-warning" style="margin-top:20px;">Invoice not found.</div>';
    include __DIR__ . '/../inc/footer.php';
    exit;
}

$invoiceItems = $invoice->getInvoiceItems($invoiceId);

include __DIR__ . '/../inc/header.php';
?>
<title>Edit invoice &middot; Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<div class="container content-invoice">
	<form action="" id="invoice-form" method="post" class="invoice-form" role="form" novalidate>
		<?php echo csrf_field(); ?>
		<div class="load-animate animated fadeInUp">
			<div class="row">
				<div class="col-xs-8 col-sm-8 col-md-8 col-lg-8">
					<h1 class="title">Invoice System</h1>
					<?php include __DIR__ . '/../inc/menu.php'; ?>
				</div>
			</div>
			<input id="currency" type="hidden" value="$">
			<div class="row">
				<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
					<h3>From,</h3>
					<?php echo e($_SESSION['user_name'] ?? ''); ?><br>
					<?php echo e($_SESSION['user_address'] ?? ''); ?><br>
					<?php echo e((string) ($_SESSION['user_mobile'] ?? '')); ?><br>
					<?php echo e($_SESSION['user_email'] ?? ''); ?><br>
				</div>
				<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 pull-right">
					<label for="lang">Invoice Status:</label>
					<select name="status" class="dropdown" id="lang">
						<?php foreach (['Outstanding', 'Paid', 'Late'] as $status) { ?>
							<option value="<?php echo e($status); ?>" <?php echo $invoiceValues['status'] === $status ? 'selected' : ''; ?>><?php echo e($status); ?></option>
						<?php } ?>
					</select>
					<h3>To,</h3>
					<div class="form-group">
						<input value="<?php echo e($invoiceValues['order_receiver_name']); ?>" type="text" class="form-control" name="companyName" id="companyName" placeholder="Company Name" autocomplete="off">
					</div>
					<h3>Email,</h3>
					<div class="form-group">
						<input type="email" value="<?php echo e($invoiceValues['email']); ?>" class="form-control" name="email" id="email" placeholder="Email Address" autocomplete="off">
					</div>
					<div class="form-group">
						<textarea class="form-control" rows="3" name="address" id="address" placeholder="Your Address"><?php echo e($invoiceValues['order_receiver_address']); ?></textarea>
					</div>
					<h3>Billing Date</h3>
					<div class="form-group">
						<input type="date" class="form-control" name="billing_Date" value="<?php echo e($invoiceValues['billing_Date']); ?>">
					</div>
					<h3>Due Date</h3>
					<div class="form-group">
						<input type="date" class="form-control" name="due_date" value="<?php echo e($invoiceValues['due_date']); ?>">
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
					<table class="table table-bordered table-hover" id="invoiceItem">
						<tr>
							<th width="2%"><input id="checkAll" class="formcontrol" type="checkbox"></th>
							<th width="15%">Item No</th>
							<th width="38%">Item Name</th>
							<th width="15%">Quantity</th>
							<th width="15%">Price</th>
							<th width="15%">Total</th>
						</tr>
						<?php $count = 0; foreach ($invoiceItems as $invoiceItem) { $count++; ?>
						<tr>
							<td><input class="itemRow" type="checkbox"></td>
							<td><input type="text" value="<?php echo e($invoiceItem['item_code']); ?>" name="productCode[]" id="productCode_<?php echo $count; ?>" class="form-control" autocomplete="off"></td>
							<td><input type="text" value="<?php echo e($invoiceItem['item_name']); ?>" name="productName[]" id="productName_<?php echo $count; ?>" class="form-control" autocomplete="off"></td>
							<td><input type="number" value="<?php echo e($invoiceItem['order_item_quantity']); ?>" name="quantity[]" id="quantity_<?php echo $count; ?>" class="form-control quantity" autocomplete="off"></td>
							<td><input type="number" value="<?php echo e($invoiceItem['order_item_price']); ?>" name="price[]" id="price_<?php echo $count; ?>" class="form-control price" autocomplete="off"></td>
							<td><input type="number" value="<?php echo e($invoiceItem['order_item_final_amount']); ?>" name="total[]" id="total_<?php echo $count; ?>" class="form-control total" autocomplete="off"></td>
						</tr>
						<?php } ?>
					</table>
				</div>
			</div>
			<div class="row">
				<div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
					<button class="btn btn-danger delete" id="removeRows" type="button">- Delete</button>
					<button class="btn btn-success" id="addRows" type="button">+ Add More</button>
				</div>
			</div>
			<div class="row">
				<div class="col-xs-12 col-sm-8 col-md-8 col-lg-8">
					<h3>Customer Notes: </h3>
					<div class="form-group">
						<textarea class="form-control txt" rows="5" name="notes" id="notes" placeholder="Your Notes"><?php echo e($invoiceValues['customer_note']); ?></textarea>
					</div>
					<br>
					<div class="form-group">
						<input type="hidden" value="<?php echo (int) $invoiceValues['order_id']; ?>" name="invoiceId" id="invoiceId">
						<input data-loading-text="Updating Invoice..." type="submit" name="invoice_btn" value="Update Invoice" class="btn btn-success submit_btn invoice-save-btm">
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
					<span class="form-inline">
						<div class="form-group">
							<label>Subtotal: &nbsp;</label>
							<div class="input-group">
								<div class="input-group-addon currency">$</div>
								<input value="<?php echo e($invoiceValues['order_total_before_tax']); ?>" type="number" class="form-control" name="subTotal" id="subTotal" placeholder="Subtotal">
							</div>
						</div>
						<div class="form-group">
							<label>Tax Rate: &nbsp;</label>
							<div class="input-group">
								<input value="<?php echo e($invoiceValues['order_tax_per']); ?>" type="number" class="form-control" name="taxRate" id="taxRate" placeholder="Tax Rate">
								<div class="input-group-addon">%</div>
							</div>
						</div>
						<div class="form-group">
							<label>Tax Amount: &nbsp;</label>
							<div class="input-group">
								<div class="input-group-addon currency">$</div>
								<input value="<?php echo e($invoiceValues['order_total_tax']); ?>" type="number" class="form-control" name="taxAmount" id="taxAmount" placeholder="Tax Amount">
							</div>
						</div>
						<div class="form-group">
							<label>Total: &nbsp;</label>
							<div class="input-group">
								<div class="input-group-addon currency">$</div>
								<input value="<?php echo e($invoiceValues['order_total_after_tax']); ?>" type="number" class="form-control" name="totalAftertax" id="totalAftertax" placeholder="Total">
							</div>
						</div>
						<div class="form-group">
							<label>Amount Paid: &nbsp;</label>
							<div class="input-group">
								<div class="input-group-addon currency">$</div>
								<input value="<?php echo e($invoiceValues['order_amount_paid']); ?>" type="number" class="form-control" name="amountPaid" id="amountPaid" placeholder="Amount Paid">
							</div>
						</div>
						<div class="form-group">
							<label>Amount Due: &nbsp;</label>
							<div class="input-group">
								<div class="input-group-addon currency">$</div>
								<input value="<?php echo e($invoiceValues['order_total_amount_due']); ?>" type="number" class="form-control" name="amountDue" id="amountDue" placeholder="Amount Due">
							</div>
						</div>
					</span>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</form>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
