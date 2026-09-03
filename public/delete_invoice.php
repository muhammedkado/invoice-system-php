<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

csrf_verify();

$invoiceId = (int) ($_POST['invoice_id'] ?? 0);

if ($invoiceId) {
    $invoice = new Invoice();
    $invoice->deleteInvoice($invoiceId, current_user_id());
}

header('Location: invoice_list.php');
