<?php
// Local development config. Copy this file to config.php (gitignored) and
// fill in real values. Production does NOT use this file — the PHP-FPM
// pool sets these as real environment variables instead (see deploy/).

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'invoice_system');
define('DB_USER', 'root');
define('DB_PASS', '');

define('MAIL_ENABLED', false); // true only once SMTP_* below are real
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', '465');
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');

define('APP_URL', 'http://localhost:8002');
