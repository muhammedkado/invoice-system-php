</head>
<body>
<?php if (! empty($_SESSION['user_id'])) {
    $current = basename($_SERVER['SCRIPT_NAME']);
    $isList = in_array($current, ['invoice_list.php', 'edit_invoice.php', 'send_email.php'], true);
?>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="invoice_list.php"><span class="brand-mark">IN</span>Invoice System</a>
        <nav class="nav" aria-label="Main">
            <a href="invoice_list.php" class="<?php echo $isList ? 'is-active' : ''; ?>">Invoices</a>
            <a href="create_invoice.php" class="<?php echo $current === 'create_invoice.php' ? 'is-active' : ''; ?>">New invoice</a>
        </nav>
        <div class="topbar-user">
            <span class="name"><?php echo e($_SESSION['user_name'] ?? ''); ?></span>
            <form action="logout.php" method="post">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-quiet btn-sm">Sign out</button>
            </form>
        </div>
    </div>
</header>
<?php } ?>
