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

    $loginError = 'Invalid email or password.';
}

include __DIR__ . '/../inc/header.php';
?>
<title>Sign in &middot; Invoice System</title>
<?php include __DIR__ . '/../inc/container.php'; ?>
<div class="row">
	<div class="demo-heading">
		<h2>Invoice System</h2>
	</div>
	<div class="login-form">
		<h4>Sign in</h4>
		<form method="post" action="">
			<?php echo csrf_field(); ?>
			<div class="form-group">
			<?php if ($loginError) { ?>
				<div class="alert alert-warning"><?php echo e($loginError); ?></div>
			<?php } ?>
			</div>
			<div class="form-group">
				<input name="email" id="email" type="email" class="form-control" placeholder="Email address" autofocus required>
			</div>
			<div class="form-group">
				<input type="password" class="form-control" name="pwd" placeholder="Password" required>
			</div>
			<div class="form-group">
				<button type="submit" class="btn btn-info">Sign in</button>
			</div>
		</form>
		<br>
		<p><b>Demo account</b> &mdash; Email: <code>demo@invoice.mkado.dev</code> &middot; Password: <code>demo1234</code></p>
	</div>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
