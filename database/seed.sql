-- Demo data for the public invoice.mkado.dev demo.
-- Re-run this (via deploy/reseed.sh) to wipe visitor changes every night.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE invoice_order_item;
TRUNCATE TABLE invoice_order;
TRUNCATE TABLE invoice_user;
SET FOREIGN_KEY_CHECKS = 1;

-- password: demo1234
INSERT INTO invoice_user (id, email, password, first_name, last_name, mobile, address) VALUES
(1, 'demo@invoice.mkado.dev', '$2y$10$ymFDeXu35ElzQiFNRYqXw.PBHRsfNgmCTpSX46Lqg0f9d684UCw6G', 'Demo', 'Account', '+90 500 000 0000', 'Istanbul, Turkey');

-- `status` is only a stored snapshot: the app derives Paid / Late / Open from
-- order_total_amount_due and due_date (App\Invoice::statusOf). Keep it in
-- line with those columns: INV-0002 is unpaid and due in 3 days, so Open.
INSERT INTO invoice_order (order_id, user_id, order_date, order_receiver_name, order_receiver_address, order_total_before_tax, order_total_tax, order_tax_per, order_total_after_tax, order_amount_paid, order_total_amount_due, customer_note, payment_information, billing_Date, due_date, status, email) VALUES
(1, 1, NOW(), 'Kado Jobs', 'Hatay, Turkey', 506.00, 0.00, '0', 506.00, 506.00, 0.00, 'Thanks for your business.', '', CURDATE(), CURDATE() + INTERVAL 28 DAY, 'Paid', 'billing@kadojobs.example'),
(2, 1, NOW(), 'Islava Trading', 'Istanbul, Turkey', 484.00, 0.00, '0', 484.00, 0.00, 484.00, 'Please settle within terms.', '', CURDATE(), CURDATE() + INTERVAL 3 DAY, 'Open', 'accounts@islava.example');

INSERT INTO invoice_order_item (order_id, item_code, item_name, order_item_quantity, order_item_price, order_item_final_amount) VALUES
(1, 'RFID-01', 'UHF RFID reader — installation & setup', 22, 23.00, 506.00),
(2, 'DEV-02', 'Custom API integration work', 22, 22.00, 484.00);
