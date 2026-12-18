<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

$invoice = new Invoice();
$invoiceList = $invoice->getInvoiceList(current_user_id());

// Status comes from the amounts and dates (Invoice::statusOf), not from the
// stored column. Outstanding = everything still unpaid (open + late), counted
// by what is left to pay; Paid = invoice totals that are settled.
$today = date('Y-m-d');
$totals = ['Outstanding' => 0.0, 'Late' => 0.0, 'Paid' => 0.0];
$counts = ['Outstanding' => 0, 'Late' => 0, 'Paid' => 0];
foreach ($invoiceList as $i => $row) {
    $status = Invoice::statusOf($row, $today);
    $invoiceList[$i]['derived_status'] = $status;

    if ($status === Invoice::STATUS_PAID) {
        $totals['Paid'] += (float) $row['order_total_after_tax'];
        $counts['Paid']++;
        continue;
    }

    $totals['Outstanding'] += (float) $row['order_total_amount_due'];
    $counts['Outstanding']++;
    if ($status === Invoice::STATUS_LATE) {
        $totals['Late'] += (float) $row['order_total_amount_due'];
        $counts['Late']++;
    }
}

function money(float|string|null $value): string
{
    return '$' . number_format((float) $value, 2);
}

include __DIR__ . '/../inc/header.php';
?>
<title>Invoices · Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<main class="page">
    <div class="page-head">
        <div>
            <h1>Invoices</h1>
            <p><?php echo count($invoiceList); ?> invoice<?php echo count($invoiceList) === 1 ? '' : 's'; ?> for <?php echo e($_SESSION['user_name'] ?? ''); ?></p>
        </div>
        <a href="create_invoice.php" class="btn btn-primary">New invoice</a>
    </div>

    <section class="summary" aria-label="Totals by status">
        <div>
            <span class="label">Outstanding</span>
            <span class="figure"><?php echo money($totals['Outstanding']); ?><small><?php echo $counts['Outstanding']; ?> unpaid</small></span>
        </div>
        <div>
            <span class="label">Late</span>
            <span class="figure"<?php echo $counts['Late'] > 0 ? ' style="color:var(--red)"' : ''; ?>><?php echo money($totals['Late']); ?><small><?php echo $counts['Late']; ?> overdue</small></span>
        </div>
        <div>
            <span class="label">Paid</span>
            <span class="figure" style="color:var(--green-ink)"><?php echo money($totals['Paid']); ?><small><?php echo $counts['Paid']; ?> settled</small></span>
        </div>
    </section>

    <div class="ledger-wrap">
        <?php if (! $invoiceList) { ?>
            <div class="empty">
                <p>No invoices yet.</p>
                <a href="create_invoice.php" class="btn btn-primary">Create your first invoice</a>
            </div>
        <?php } else { ?>
        <table class="ledger">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Billed</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th class="num">Total</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($invoiceList as $row) {
                $id = (int) $row['order_id'];
                $status = $row['derived_status'];
            ?>
                <tr>
                    <td class="invoice-no">INV-<?php echo str_pad((string) $id, 4, '0', STR_PAD_LEFT); ?></td>
                    <td>
                        <div class="customer"><?php echo e($row['order_receiver_name']); ?></div>
                        <div class="muted"><?php echo e($row['email']); ?></div>
                    </td>
                    <td class="muted date"><?php echo e(date('j M Y', strtotime($row['billing_Date']))); ?></td>
                    <td class="muted date"><?php echo e(date('j M Y', strtotime($row['due_date']))); ?></td>
                    <td><span class="pill <?php echo e(strtolower($status)); ?>"><?php echo e($status); ?></span></td>
                    <td class="num"><?php echo money($row['order_total_after_tax']); ?></td>
                    <td>
                        <div class="actions">
                            <a class="icon-btn" href="print_invoice.php?invoice_id=<?php echo $id; ?>" target="_blank" title="Open PDF" aria-label="Open PDF">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6M9 11h2"/></svg>
                            </a>
                            <a class="icon-btn" href="send_email.php?invoice_id=<?php echo $id; ?>" title="Send by email" aria-label="Send by email">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/></svg>
                            </a>
                            <a class="icon-btn" href="edit_invoice.php?update_id=<?php echo $id; ?>" title="Edit" aria-label="Edit">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            </a>
                            <form action="delete_invoice.php" method="post" onsubmit="return confirm('Delete invoice INV-<?php echo str_pad((string) $id, 4, '0', STR_PAD_LEFT); ?>? This cannot be undone.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="invoice_id" value="<?php echo $id; ?>">
                                <button type="submit" class="icon-btn danger" title="Delete" aria-label="Delete">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</main>
<?php include __DIR__ . '/../inc/footer.php'; ?>
