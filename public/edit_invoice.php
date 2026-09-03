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
    echo '<title>Not found · Invoice System</title>';
    include __DIR__ . '/../inc/container.php';
    echo '<main class="page"><div class="alert error">That invoice doesn\'t exist or belongs to another account.</div><a class="btn" href="invoice_list.php">Back to invoices</a></main>';
    include __DIR__ . '/../inc/footer.php';
    exit;
}

$invoiceItems = $invoice->getInvoiceItems($invoiceId);
$mode = 'edit';

include __DIR__ . '/../inc/header.php';
?>
<title>Edit invoice · Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<main class="page">
    <?php include __DIR__ . '/../inc/invoice_form.php'; ?>
</main>
<?php include __DIR__ . '/../inc/footer.php'; ?>
