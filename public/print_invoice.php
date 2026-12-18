<?php

require __DIR__ . '/../src/bootstrap.php';
require_login();

use App\Invoice;

$invoice = new Invoice();
$userId = current_user_id();

$invoiceId = (int) ($_GET['invoice_id'] ?? 0);

if (! $invoiceId) {
    http_response_code(400);
    exit('Missing invoice id.');
}

$invoiceValues = $invoice->getInvoice($invoiceId, $userId);

if (! $invoiceValues) {
    http_response_code(404);
    exit('Invoice not found.');
}

$invoiceItems = $invoice->getInvoiceItems($invoiceId);

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Invoice System — ' . APP_URL);
$pdf->SetAuthor('Invoice System');
$pdf->SetTitle('Invoice #' . $invoiceValues['order_id']);
$pdf->SetSubject('Invoice');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(true, 15);
$pdf->setFontSubsetting(true);
$pdf->SetFont('dejavusans', '', 12, '', true);
$pdf->AddPage();

$esc = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$html = '<table width="100%" border="1" cellpadding="1" cellspacing="0">
	<tr><td colspan="2" align="center" style="font-size:18px"><b>Invoice</b></td></tr>
	<tr><td colspan="2">
	<table width="100%" cellpadding="5">
	<tr>
	<td width="60%">
	To,<br />
	<b>RECEIVER (BILL TO)</b><br />
	Name : ' . $esc($invoiceValues['order_receiver_name']) . '<br />
	Billing Address : ' . $esc($invoiceValues['order_receiver_address']) . '<br />
	</td>
	<td width="50%">
	Invoice No : ' . (int) $invoiceValues['order_id'] . '<br /><br />
	Billing Date : ' . $esc($invoiceValues['billing_Date']) . '<br />
	Due Date : ' . $esc($invoiceValues['due_date']) . '<br /><br />
	Status : ' . $esc(Invoice::statusOf($invoiceValues)) . '<br />
	</td>
	</tr>
	</table>
	<br />
	<table width="100%" border="1" cellpadding="5" cellspacing="0">
	<tr>
	<th align="left">Sr No.</th>
	<th align="left">Product code</th>
	<th align="left">Product description</th>
	<th align="left">Quantity</th>
	<th align="left">Price</th>
	<th align="left">Actual Amt.</th>
	</tr>';

$count = 0;
foreach ($invoiceItems as $item) {
    $count++;
    $html .= '<tr>
	<td align="left">' . $count . '</td>
	<td align="left">' . $esc($item['item_code']) . '</td>
	<td align="left">' . $esc($item['item_name']) . '</td>
	<td align="left">' . $esc($item['order_item_quantity']) . '</td>
	<td align="left">' . $esc($item['order_item_price']) . '</td>
	<td align="left">' . $esc($item['order_item_final_amount']) . '</td>
	</tr>';
}

$html .= '<tr>
	<td align="right" colspan="5"><b>Sub Total</b></td>
	<td align="left"><b>' . $esc($invoiceValues['order_total_before_tax']) . '</b></td>
	</tr>';

if ((float) $invoiceValues['order_tax_per'] > 0) {
    $html .= '<tr>
	<td align="right" colspan="5"><b>Tax Rate :</b></td>
	<td align="left">' . $esc($invoiceValues['order_tax_per']) . '%</td>
	</tr>';
}

if ((float) $invoiceValues['order_total_tax'] > 0) {
    $html .= '<tr>
	<td align="right" colspan="5">Tax Amount: </td>
	<td align="left">' . $esc($invoiceValues['order_total_tax']) . '</td>
	</tr>';
}

$html .= '<tr>
	<td align="right" colspan="5">Total: </td>
	<td align="left">' . $esc($invoiceValues['order_total_after_tax']) . '</td>
	</tr>
	<tr>
	<td align="right" colspan="5">Amount Paid:</td>
	<td align="left">' . $esc($invoiceValues['order_amount_paid']) . '</td>
	</tr>
	<tr>
	<td align="right" colspan="5"><b>Amount Due:</b></td>
	<td align="left">' . $esc($invoiceValues['order_total_amount_due']) . '</td>
	</tr>
	</table>
	</td></tr>
	</table>';

if ($invoiceValues['customer_note'] !== '') {
    $html .= '<h4>Customer Notes</h4><hr><p>' . nl2br($esc($invoiceValues['customer_note'])) . '</p>';
}

$pdf->writeHTML($html);
$pdf->Output('invoice-' . $invoiceValues['order_id'] . '.pdf', 'I');
