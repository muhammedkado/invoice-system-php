-- Invoice System schema (MySQL / MariaDB)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_user (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL DEFAULT '',
    mobile VARCHAR(30) NOT NULL DEFAULT '',
    address TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY invoice_user_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_order (
    order_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    order_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_receiver_name VARCHAR(250) NOT NULL,
    order_receiver_address MEDIUMTEXT NOT NULL,
    order_total_before_tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_total_tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_tax_per VARCHAR(20) NOT NULL DEFAULT '0',
    order_total_after_tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_total_amount_due DECIMAL(10,2) NOT NULL DEFAULT 0,
    customer_note MEDIUMTEXT NOT NULL,
    payment_information MEDIUMTEXT NOT NULL,
    billing_Date DATE NOT NULL,
    due_date DATE NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Outstanding',
    email VARCHAR(100) NOT NULL DEFAULT '',
    PRIMARY KEY (order_id),
    KEY invoice_order_user_id_index (user_id),
    CONSTRAINT invoice_order_user_id_foreign FOREIGN KEY (user_id) REFERENCES invoice_user (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_order_item (
    order_item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    item_code VARCHAR(250) NOT NULL DEFAULT '',
    item_name VARCHAR(250) NOT NULL DEFAULT '',
    order_item_quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_item_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_item_final_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (order_item_id),
    KEY invoice_order_item_order_id_index (order_id),
    CONSTRAINT invoice_order_item_order_id_foreign FOREIGN KEY (order_id) REFERENCES invoice_order (order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
