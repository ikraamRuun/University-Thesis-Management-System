<aside class="sidebar">
    <h2>Quick links</h2>
    <ul>
    <?php foreach (menu_pages($conn, 'sidebar') as $item): ?>
        <li><a href="<?= BASE_URL ?>/page.php?slug=<?= urlencode($item['slug']) ?>"><?= e($item['title']) ?></a></li>
    <?php endforeach; ?>
    </ul>
</aside>
