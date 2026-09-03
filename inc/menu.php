<ul class="nav navbar-nav">
<li class="dropdown">
	<button class="btn btn-info dropdown-toggle" type="button" data-toggle="dropdown">Invoice
	<span class="caret"></span></button>
	<ul class="dropdown-menu">
		<li><a href="invoice_list.php">Invoice List</a></li>
		<li><a href="create_invoice.php">Create Invoice</a></li>
	</ul>
</li>
<?php if (! empty($_SESSION['user_id'])) { ?>
	<li class="dropdown">
		<button class="btn btn-info dropdown-toggle" type="button" data-toggle="dropdown">Logged in as <?php echo e($_SESSION['user_name'] ?? ''); ?>
		<span class="caret"></span></button>
		<ul class="dropdown-menu">
			<li>
				<form action="logout.php" method="post" style="margin:0;">
					<?php echo csrf_field(); ?>
					<button type="submit" class="btn btn-link" style="width:100%;text-align:left;">Logout</button>
				</form>
			</li>
		</ul>
	</li>
<?php } ?>
</ul>
<br><br><br><br>
