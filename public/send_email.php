<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

$invoice = new Invoice();
$userId = current_user_id();

$invoiceId = (int) ($_GET['invoice_id'] ?? 0);
$invoiceValues = $invoiceId ? $invoice->getInvoice($invoiceId, $userId) : null;

include __DIR__ . '/../inc/header.php';
?>
<title>Send invoice &middot; Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<div class="container" style="padding-top:20px;">
<?php
if (! $invoiceValues) {
    http_response_code(404);
    echo '<div class="alert alert-warning">Invoice not found.</div>';
} elseif (! MAIL_ENABLED) {
    ?>
    <div class="alert alert-info">
        <p><b>Email sending is disabled in this demo.</b> Here is what would have been sent:</p>
        <p>
            <b>To:</b> <?php echo e($invoiceValues['email']); ?><br>
            <b>Subject:</b> Invoice #<?php echo (int) $invoiceValues['order_id']; ?> &mdash; <?php echo e($invoiceValues['status']); ?>
        </p>
        <p>Hi <?php echo e($invoiceValues['order_receiver_name']); ?>, your invoice #<?php echo (int) $invoiceValues['order_id']; ?> for
        <?php echo e($invoiceValues['order_total_after_tax']); ?> is currently marked as <?php echo e($invoiceValues['status']); ?>.
        A PDF copy is attached to the real email when this app runs with SMTP configured.</p>
    </div>
    <?php
} else {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = 'ssl';
        $mail->Port = (int) (SMTP_PORT ?: 465);
        $mail->Host = SMTP_HOST ?: 'smtp.gmail.com';
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;

        $mail->setFrom($mail->Username, 'Invoice System');
        $mail->addAddress($invoiceValues['email'], $invoiceValues['order_receiver_name']);

        $mail->isHTML(true);
        $mail->Subject = 'Invoice #' . $invoiceValues['order_id'] . ' — ' . $invoiceValues['status'];
        $mail->Body = '<p>Hi ' . e($invoiceValues['order_receiver_name']) . ',</p>'
            . '<p>Invoice #' . (int) $invoiceValues['order_id'] . ' is currently <b>' . e($invoiceValues['status']) . '</b>.</p>';

        $mail->send();
        echo '<div class="alert alert-success">Email sent.</div>';
    } catch (MailException $e) {
        echo '<div class="alert alert-danger">Could not send the email: ' . e($mail->ErrorInfo) . '</div>';
    }
}
?>
<p><a href="invoice_list.php">&larr; Back to invoices</a></p>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
