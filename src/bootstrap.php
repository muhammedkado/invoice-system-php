<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Local dev: copy config.example.php to config.php (gitignored) and fill it in.
// Production: config.php is never deployed — the PHP-FPM pool sets these as
// real env vars (see deploy/php-fpm-pool.conf) and we read them with getenv().
$configFile = dirname(__DIR__) . '/config.php';
if (is_file($configFile)) {
    require $configFile;
} else {
    foreach ([
        'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS',
        'SMTP_HOST', 'SMTP_PORT', 'SMTP_USERNAME', 'SMTP_PASSWORD',
        'MAIL_ENABLED', 'APP_URL',
    ] as $key) {
        if (! defined($key)) {
            // MAIL_ENABLED is a switch: the pool file sets the string "false",
            // which is truthy in PHP, so parse it instead of casting it.
            define($key, $key === 'MAIL_ENABLED'
                ? filter_var(getenv($key), FILTER_VALIDATE_BOOLEAN)
                : (getenv($key) ?: ''));
        }
    }
}

// The single seeded demo account (database/seed.sql); used by public/demo.php.
if (! defined('DEMO_EMAIL')) {
    define('DEMO_EMAIL', getenv('DEMO_EMAIL') ?: 'demo@invoice.mkado.dev');
    define('DEMO_PASSWORD', getenv('DEMO_PASSWORD') ?: 'demo1234');
}

session_name('invoice_session');
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['_token'] ?? '';
    if (! is_string($token) || ! hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(419);
        echo 'Your session has expired. Please go back and try again.';
        exit;
    }
}

/** Escape for HTML output. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}
