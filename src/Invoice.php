<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Invoice
{
    public const STATUS_PAID = 'Paid';
    public const STATUS_LATE = 'Late';
    public const STATUS_OPEN = 'Open';

    private PDO $db;

    /**
     * Status is derived from the numbers and the dates, never typed in:
     * Paid when nothing is left to pay, Late when money is still owed after
     * the due date, otherwise Open. Computed on every render so an invoice
     * turns Late on its own once the due date passes. An empty invoice
     * (no total, nothing paid) counts as Open, same as public/js/invoice.js.
     *
     * @param array{order_total_amount_due?:mixed,order_total_after_tax?:mixed,order_amount_paid?:mixed,due_date?:mixed} $row
     */
    public static function statusOf(array $row, ?string $today = null): string
    {
        $due = round((float) ($row['order_total_amount_due'] ?? 0), 2);
        $total = (float) ($row['order_total_after_tax'] ?? 0);
        $paid = (float) ($row['order_amount_paid'] ?? 0);

        if ($due <= 0 && ($total > 0 || $paid > 0)) {
            return self::STATUS_PAID;
        }

        if ($due <= 0) {
            return self::STATUS_OPEN;
        }

        $today ??= date('Y-m-d');
        $dueDate = substr((string) ($row['due_date'] ?? ''), 0, 10); // Y-m-d compares as a string

        return ($dueDate !== '' && $dueDate < $today) ? self::STATUS_LATE : self::STATUS_OPEN;
    }

    public function __construct()
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT ?: '3306', DB_NAME);

        try {
            $this->db = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Could not connect to the database.');
        }
    }

    /**
     * @return array{id:int,email:string,first_name:string,last_name:string,address:string,mobile:string}|null
     */
    public function login(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoice_user WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (! $user || ! password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    /** Cheap round-trip used by public/health.php. Throws if the database is unreachable. */
    public function ping(): void
    {
        $this->db->query('SELECT 1');
    }

    public function getInvoiceList(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoice_order WHERE user_id = :uid ORDER BY order_date DESC');
        $stmt->execute(['uid' => $userId]);

        return $stmt->fetchAll();
    }

    public function getInvoice(int $invoiceId, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoice_order WHERE order_id = :id AND user_id = :uid LIMIT 1');
        $stmt->execute(['id' => $invoiceId, 'uid' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getInvoiceItems(int $invoiceId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM invoice_order_item WHERE order_id = :id ORDER BY order_item_id');
        $stmt->execute(['id' => $invoiceId]);

        return $stmt->fetchAll();
    }

    public function saveInvoice(array $post, int $userId): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO invoice_order (
                user_id, order_receiver_name, order_receiver_address,
                order_total_before_tax, order_total_tax, order_tax_per, order_total_after_tax,
                order_amount_paid, order_total_amount_due, customer_note, payment_information,
                billing_Date, due_date, email, status
            ) VALUES (
                :user_id, :name, :address,
                :subtotal, :tax_amount, :tax_rate, :total,
                :paid, :due, :notes, :payment_info,
                :billing_date, :due_date, :email, :status
            )
        ');

        $stmt->execute($this->invoiceParams($post, $userId));
        $invoiceId = (int) $this->db->lastInsertId();

        $this->saveInvoiceItems($invoiceId, $post);

        return $invoiceId;
    }

    public function updateInvoice(int $invoiceId, array $post, int $userId): bool
    {
        if (! $this->getInvoice($invoiceId, $userId)) {
            return false; // not found, or belongs to someone else
        }

        $stmt = $this->db->prepare('
            UPDATE invoice_order SET
                order_receiver_name = :name,
                order_receiver_address = :address,
                order_total_before_tax = :subtotal,
                order_total_tax = :tax_amount,
                order_tax_per = :tax_rate,
                order_total_after_tax = :total,
                order_amount_paid = :paid,
                order_total_amount_due = :due,
                customer_note = :notes,
                payment_information = :payment_info,
                billing_Date = :billing_date,
                due_date = :due_date,
                email = :email,
                status = :status
            WHERE order_id = :order_id AND user_id = :user_id
        ');

        $params = $this->invoiceParams($post, $userId);
        $params['order_id'] = $invoiceId;

        // One transaction: a rejected value must not leave the invoice without its lines.
        $this->db->beginTransaction();
        try {
            $stmt->execute($params);
            $this->deleteInvoiceItems($invoiceId);
            $this->saveInvoiceItems($invoiceId, $post);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return true;
    }

    public function deleteInvoice(int $invoiceId, int $userId): bool
    {
        // invoice_order_item rows go with the invoice (ON DELETE CASCADE); do
        // not delete them first, that would skip the user_id check below.
        $stmt = $this->db->prepare('DELETE FROM invoice_order WHERE order_id = :id AND user_id = :uid');
        $stmt->execute(['id' => $invoiceId, 'uid' => $userId]);

        return $stmt->rowCount() > 0;
    }

    private function deleteInvoiceItems(int $invoiceId): void
    {
        $stmt = $this->db->prepare('DELETE FROM invoice_order_item WHERE order_id = :id');
        $stmt->execute(['id' => $invoiceId]);
    }

    private function saveInvoiceItems(int $invoiceId, array $post): void
    {
        $stmt = $this->db->prepare('
            INSERT INTO invoice_order_item (order_id, item_code, item_name, order_item_quantity, order_item_price, order_item_final_amount)
            VALUES (:order_id, :code, :name, :qty, :price, :total)
        ');

        foreach ($this->lineItems($post) as $item) {
            $stmt->execute([
                'order_id' => $invoiceId,
                'code' => $item['code'],
                'name' => $item['name'],
                'qty' => $item['qty'],
                'price' => $item['price'],
                'total' => $item['total'],
            ]);
        }
    }

    /**
     * Line items with their totals recomputed from quantity x price. The
     * browser shows the same numbers live, but the posted totals are never
     * trusted. Same rule as public/js/invoice.js: an empty quantity means 1.
     *
     * @return list<array{code:string,name:string,qty:float,price:float,total:float}>
     */
    private function lineItems(array $post): array
    {
        $codes = (array) ($post['productCode'] ?? []);
        $names = (array) ($post['productName'] ?? []);
        $quantities = (array) ($post['quantity'] ?? []);
        $prices = (array) ($post['price'] ?? []);

        $str = static fn ($value): string => is_scalar($value) ? trim((string) $value) : '';
        $nonNegative = static fn (string $value): float => is_finite($f = (float) $value) ? max(0.0, $f) : 0.0; // "1e999" is INF

        $items = [];
        foreach (array_keys($codes + $names) as $i) {
            $code = $str($codes[$i] ?? '');
            $name = $str($names[$i] ?? '');
            if ($code === '' && $name === '') {
                continue;
            }

            $rawQty = $str($quantities[$i] ?? '');
            $qty = $rawQty === '' ? 1.0 : $nonNegative($rawQty);
            $price = $nonNegative($str($prices[$i] ?? ''));

            $items[] = [
                'code' => $code,
                'name' => $name,
                'qty' => $qty,
                'price' => $price,
                'total' => round($qty * $price, 2),
            ];
        }

        return $items;
    }

    private function invoiceParams(array $post, int $userId): array
    {
        $subtotal = round(array_sum(array_column($this->lineItems($post), 'total')), 2);
        $num = static fn ($value): float => is_scalar($value) && is_finite($f = (float) $value) ? max(0.0, $f) : 0.0;
        $taxRate = $num($post['taxRate'] ?? 0);
        $taxAmount = round($subtotal * $taxRate / 100, 2);
        $total = round($subtotal + $taxAmount, 2);
        $paid = round($num($post['amountPaid'] ?? 0), 2);
        $due = round($total - $paid, 2);
        $dueDate = $this->toDate($post['due_date'] ?? null);

        return [
            'user_id' => $userId,
            'name' => (string) ($post['companyName'] ?? ''),
            'address' => (string) ($post['address'] ?? ''),
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'tax_rate' => (string) $taxRate,
            'total' => $total,
            'paid' => $paid,
            'due' => $due,
            'notes' => (string) ($post['notes'] ?? ''),
            'payment_info' => '',
            'billing_date' => $this->toDate($post['billing_Date'] ?? null),
            'due_date' => $dueDate,
            'email' => trim((string) ($post['email'] ?? '')),
            // Stored as a snapshot for anything reading the table directly;
            // the UI always re-derives it with statusOf().
            'status' => self::statusOf([
                'order_total_amount_due' => $due,
                'order_total_after_tax' => $total,
                'order_amount_paid' => $paid,
                'due_date' => $dueDate,
            ]),
        ];
    }

    private function toDate(mixed $value): string
    {
        $timestamp = is_string($value) && $value !== '' ? strtotime($value) : false;

        return $timestamp ? date('Y-m-d', $timestamp) : date('Y-m-d');
    }
}
