<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

$invoice = new Invoice();

if (! empty($_POST['companyName'])) {
    csrf_verify();
    $invoice->saveInvoice($_POST, current_user_id());
    header('Location: invoice_list.php');
    exit;
}

$mode = 'create';
$invoiceValues = null;
$invoiceItems = [];

include __DIR__ . '/../inc/header.php';
?>
<title>New invoice · Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<main class="page">
    <?php include __DIR__ . '/../inc/invoice_form.php'; ?>
</main>
<?php include __DIR__ . '/../inc/footer.php'; ?>
