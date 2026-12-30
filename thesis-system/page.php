<?php
// Shows one published page, chosen by ?slug=
require_once __DIR__ . '/includes/bootstrap.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$stmt = $conn->prepare("SELECT title, content FROM pages WHERE slug = ? AND page_status = 'published'");
$stmt->bind_param('s', $slug);
$stmt->execute();
$page = $stmt->get_result()->fetch_assoc();

if (!$page) {
    http_response_code(404);
}
$pageTitle = $page['title'] ?? 'Page not found';
require __DIR__ . '/includes/layout/header.php';
?>
<h2><?= e($pageTitle) ?></h2>
<p><?= nl2br(e($page['content'] ?? 'That page does not exist.')) ?></p>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
