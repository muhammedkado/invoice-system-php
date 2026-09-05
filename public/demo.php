<?php
// One-click demo sign-in used by the portfolio (mkado.dev): signs into the
// single seeded demo account and opens the invoice list. The credentials are
// printed on the login page anyway; this only removes the typing. It goes
// through the normal password check, so nothing here bypasses authentication.
// Rate-limited at nginx (see deploy/nginx.conf, `location = /demo.php`).

require __DIR__ . '/../src/bootstrap.php';

use App\Invoice;

$user = (new Invoice())->login(DEMO_EMAIL, DEMO_PASSWORD);

if (! $user) {
    // Seed missing or password changed: fall back to the login form.
    header('Location: index.php');
    exit;
}

// Same session setup as the login form in index.php.
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_address'] = $user['address'];
$_SESSION['user_mobile'] = $user['mobile'];

header('Location: invoice_list.php');
exit;
