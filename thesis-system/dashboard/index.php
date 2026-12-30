<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/layout/header.php';
?>
<h2>Welcome, <?= e($_SESSION['name']) ?></h2>
<p>You are logged in as: <?= e($_SESSION['user_type']) ?>.</p>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
