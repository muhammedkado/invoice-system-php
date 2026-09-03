<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

$invoice = new Invoice();
$invoiceList = $invoice->getInvoiceList(current_user_id());

include __DIR__ . '/../inc/header.php';
?>
<title>Invoices &middot; Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<div class="container">
	<h2 class="title">Invoice System</h2>
	<?php include __DIR__ . '/../inc/menu.php'; ?>
	<table id="data-table" class="table table-condensed table-striped">
		<thead>
			<tr>
				<th>Invoice No.</th>
				<th>Create Date</th>
				<th>Customer Name</th>
				<th>Invoice Total</th>
				<th>Invoice Status</th>
				<th>Send via Email</th>
				<th>Print</th>
				<th>Edit</th>
				<th>Delete</th>
			</tr>
		</thead>
		<tbody>
		<?php if (! $invoiceList) { ?>
			<tr><td colspan="9" class="text-muted">No invoices yet &mdash; <a href="create_invoice.php">create one</a>.</td></tr>
		<?php } ?>
		<?php foreach ($invoiceList as $invoiceDetails) {
			$invoiceDate = date('d/M/Y, H:i:s', strtotime($invoiceDetails['order_date']));
		?>
			<tr>
				<td><?php echo (int) $invoiceDetails['order_id']; ?></td>
				<td><?php echo e($invoiceDate); ?></td>
				<td><?php echo e($invoiceDetails['order_receiver_name']); ?></td>
				<td><?php echo e($invoiceDetails['order_total_after_tax']); ?></td>
				<td><?php echo e($invoiceDetails['status']); ?></td>
				<td><a href="send_email.php?invoice_id=<?php echo (int) $invoiceDetails['order_id']; ?>" target="_blank" title="Send invoice"><span class="glyphicon glyphicon-send"></span></a></td>
				<td><a href="print_invoice.php?invoice_id=<?php echo (int) $invoiceDetails['order_id']; ?>" target="_blank" title="Print invoice"><span class="glyphicon glyphicon-print"></span></a></td>
				<td><a href="edit_invoice.php?update_id=<?php echo (int) $invoiceDetails['order_id']; ?>" title="Edit invoice"><span class="glyphicon glyphicon-edit"></span></a></td>
				<td>
					<form action="delete_invoice.php" method="post" onsubmit="return confirm('Delete this invoice?');" style="display:inline;">
						<?php echo csrf_field(); ?>
						<input type="hidden" name="invoice_id" value="<?php echo (int) $invoiceDetails['order_id']; ?>">
						<button type="submit" class="btn btn-link" style="padding:0;border:0;" title="Delete invoice"><span class="glyphicon glyphicon-remove"></span></button>
					</form>
				</td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
