<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Invoice
{
    private PDO $db;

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
        $stmt->execute($params);

        $this->deleteInvoiceItems($invoiceId);
        $this->saveInvoiceItems($invoiceId, $post);

        return true;
    }

    public function deleteInvoice(int $invoiceId, int $userId): bool
    {
        $this->deleteInvoiceItems($invoiceId);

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
        $codes = $post['productCode'] ?? [];
        $names = $post['productName'] ?? [];
        $quantities = $post['quantity'] ?? [];
        $prices = $post['price'] ?? [];
        $totals = $post['total'] ?? [];

        $stmt = $this->db->prepare('
            INSERT INTO invoice_order_item (order_id, item_code, item_name, order_item_quantity, order_item_price, order_item_final_amount)
            VALUES (:order_id, :code, :name, :qty, :price, :total)
        ');

        for ($i = 0; $i < count($codes); $i++) {
            if (($codes[$i] ?? '') === '' && ($names[$i] ?? '') === '') {
                continue;
            }

            $stmt->execute([
                'order_id' => $invoiceId,
                'code' => (string) ($codes[$i] ?? ''),
                'name' => (string) ($names[$i] ?? ''),
                'qty' => (float) ($quantities[$i] ?? 0),
                'price' => (float) ($prices[$i] ?? 0),
                'total' => (float) ($totals[$i] ?? 0),
            ]);
        }
    }

    private function invoiceParams(array $post, int $userId): array
    {
        return [
            'user_id' => $userId,
            'name' => (string) ($post['companyName'] ?? ''),
            'address' => (string) ($post['address'] ?? ''),
            'subtotal' => (float) ($post['subTotal'] ?? 0),
            'tax_amount' => (float) ($post['taxAmount'] ?? 0),
            'tax_rate' => (string) ($post['taxRate'] ?? '0'),
            'total' => (float) ($post['totalAftertax'] ?? 0),
            'paid' => (float) ($post['amountPaid'] ?? 0),
            'due' => (float) ($post['amountDue'] ?? 0),
            'notes' => (string) ($post['notes'] ?? ''),
            'payment_info' => '',
            'billing_date' => $this->toDate($post['billing_Date'] ?? null),
            'due_date' => $this->toDate($post['due_date'] ?? null),
            'email' => trim((string) ($post['email'] ?? '')),
            'status' => (string) ($post['status'] ?? 'Outstanding'),
        ];
    }

    private function toDate(?string $value): string
    {
        $timestamp = $value ? strtotime($value) : false;

        return $timestamp ? date('Y-m-d', $timestamp) : date('Y-m-d');
    }
}
