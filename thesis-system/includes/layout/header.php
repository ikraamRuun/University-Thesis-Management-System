<?php $siteName = setting($conn, 'site_name', 'Thesis System'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Home') ?> | <?= e($siteName) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <h1><?= e($siteName) ?></h1>
    <p><?= e(setting($conn, 'header_text')) ?></p>
</header>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="layout">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="content">
