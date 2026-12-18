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
                <button type="submit" class="btn btn-quiet btn-sm signout" aria-label="Sign out" title="Sign out">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span class="signout-text">Sign out</span>
                </button>
            </form>
        </div>
    </div>
</header>
<?php } ?>
