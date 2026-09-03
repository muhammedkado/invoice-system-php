<?php

require __DIR__ . '/../src/bootstrap.php';

use App\Invoice;

$loginError = '';

if (! empty($_SESSION['user_id'])) {
    header('Location: invoice_list.php');
    exit;
}

if (! empty($_POST['email']) && ! empty($_POST['pwd'])) {
    csrf_verify();

    $invoice = new Invoice();
    $user = $invoice->login((string) $_POST['email'], (string) $_POST['pwd']);

    if ($user) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_address'] = $user['address'];
        $_SESSION['user_mobile'] = $user['mobile'];
        header('Location: invoice_list.php');
        exit;
    }

    $loginError = 'That email and password don\'t match. Try the demo account below.';
}

include __DIR__ . '/../inc/header.php';
?>
<title>Sign in · Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<main class="login">
    <div class="sheet">
        <a class="brand" href="index.php"><span class="brand-mark">IN</span>Invoice System</a>
        <h1>Sign in</h1>
        <p class="lead">Create, print and track invoices.</p>

        <?php if ($loginError) { ?>
            <div class="alert error" role="alert"><?php echo e($loginError); ?></div>
        <?php } ?>

        <form method="post" action="">
            <?php echo csrf_field(); ?>
            <div class="field">
                <label for="email">Email</label>
                <input name="email" id="email" type="email" value="<?php echo e($_POST['email'] ?? 'demo@invoice.mkado.dev'); ?>" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="pwd">Password</label>
                <input type="password" name="pwd" id="pwd" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <p class="callout" style="margin:20px 0 0">
            Demo account: <code>demo@invoice.mkado.dev</code> with password <code>demo1234</code>. Everything you change is reset overnight.
        </p>
    </div>
</main>
<?php include __DIR__ . '/../inc/footer.php'; ?>
