<nav class="navbar">
    <a href="<?= BASE_URL ?>/index.php">Home</a>
    <?php foreach (menu_pages($conn, 'nav') as $item): ?>
        <a href="<?= BASE_URL ?>/page.php?slug=<?= urlencode($item['slug']) ?>"><?= e($item['title']) ?></a>
    <?php endforeach; ?>
    <?php $links = empty($_SESSION['user_id'])
        ? ['register.php' => 'Register', 'login.php' => 'Login']
        : ['dashboard/index.php' => 'Dashboard', 'logout.php' => 'Logout']; ?>
    <?php foreach ($links as $url => $label): ?>
        <a href="<?= BASE_URL ?>/<?= $url ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
