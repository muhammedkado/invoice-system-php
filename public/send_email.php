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

$number = $invoiceValues ? 'INV-' . str_pad((string) $invoiceValues['order_id'], 4, '0', STR_PAD_LEFT) : '';
$subject = $invoiceValues ? sprintf('Invoice %s from %s', $number, $_SESSION['user_name'] ?? 'Invoice System') : '';
$bodyText = $invoiceValues
    ? sprintf("Hi %s,\n\nInvoice %s for $%s is currently %s. The PDF is attached.\n\nThank you,\n%s",
        $invoiceValues['order_receiver_name'], $number, number_format((float) $invoiceValues['order_total_after_tax'], 2),
        strtolower(Invoice::statusOf($invoiceValues)), $_SESSION['user_name'] ?? '')
    : '';

$result = null;

if ($invoiceValues && MAIL_ENABLED && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = 'ssl';
        $mail->Port = (int) (SMTP_PORT ?: 465);
        $mail->Host = SMTP_HOST ?: 'smtp.gmail.com';
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->setFrom($mail->Username, $_SESSION['user_name'] ?? 'Invoice System');
        $mail->addAddress($invoiceValues['email'], $invoiceValues['order_receiver_name']);
        $mail->Subject = $subject;
        $mail->Body = $bodyText;
        $mail->send();
        $result = ['ok' => true, 'message' => 'Sent to ' . $invoiceValues['email'] . '.'];
    } catch (MailException $e) {
        $result = ['ok' => false, 'message' => 'Could not send: ' . $mail->ErrorInfo];
    }
}

include __DIR__ . '/../inc/header.php';
?>
<title>Send invoice · Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<main class="page notice">
    <?php if (! $invoiceValues) { ?>
        <div class="alert error">That invoice doesn't exist or belongs to another account.</div>
        <a class="btn" href="invoice_list.php">Back to invoices</a>
    <?php } else { ?>
        <div class="page-head">
            <div>
                <h1>Send <?php echo e($number); ?></h1>
                <p>Emails the customer a copy of the invoice as PDF.</p>
            </div>
        </div>

        <div class="sheet">
            <?php if ($result) { ?>
                <div class="alert <?php echo $result['ok'] ? 'info' : 'error'; ?>"><?php echo e($result['message']); ?></div>
            <?php } elseif (! MAIL_ENABLED) { ?>
                <div class="alert info">Sending is switched off on this public demo, so nothing leaves the server. This is the message that would go out:</div>
            <?php } ?>

            <dl>
                <dt>To</dt><dd><?php echo e($invoiceValues['order_receiver_name']); ?> &lt;<?php echo e($invoiceValues['email']); ?>&gt;</dd>
                <dt>Subject</dt><dd><?php echo e($subject); ?></dd>
                <dt>Attachment</dt><dd><a href="print_invoice.php?invoice_id=<?php echo (int) $invoiceValues['order_id']; ?>" target="_blank"><?php echo e(strtolower($number)); ?>.pdf</a></dd>
                <dt>Message</dt><dd style="white-space:pre-line"><?php echo e($bodyText); ?></dd>
            </dl>

            <div style="display:flex;gap:10px;margin-top:22px">
                <?php if (MAIL_ENABLED && ! $result) { ?>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-primary">Send email</button>
                    </form>
                <?php } ?>
                <a class="btn" href="invoice_list.php">Back to invoices</a>
            </div>
        </div>
    <?php } ?>
</main>
<?php include __DIR__ . '/../inc/footer.php'; ?>
