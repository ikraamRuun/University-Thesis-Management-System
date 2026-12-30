<?php
require '../includes/bootstrap.php';
require_once '../includes/layout.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $text = trim($_POST['text'] ?? '');
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        $q = $conn->prepare("DELETE FROM announcements WHERE announcement_id=?");
        $q->execute([$id]);
    } elseif ($title !== '' && $text !== '' && mb_strlen($title) <= 150) {
        if ($do === 'home') {
            $q = $conn->prepare("INSERT INTO pages (title,content,slug,updated_by) VALUES (?,?,'home',?) ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), updated_by=VALUES(updated_by)");
            $q->execute([$title, $text, $_SESSION['user_id']]);
        } elseif ($id) {
            $q = $conn->prepare("UPDATE announcements SET title=?, message=? WHERE announcement_id=?");
            $q->execute([$title, $text, $id]);
        } else {
            $q = $conn->prepare("INSERT INTO announcements (title,message,status,created_by) VALUES (?,?,'published',?)");
            $q->execute([$title, $text, $_SESSION['user_id']]);
        }
    }
    redirect('content.php');
}
function editor($do, $id, $title, $text, $button) { ?>
<form method="POST"><input type="hidden" name="id" value="<?= (int) $id ?>">
<input name="title" maxlength="150" required placeholder="Title" value="<?= e($title) ?>">
<textarea name="text" required placeholder="Text"><?= e($text) ?></textarea>
<button class="btn btn-primary" name="do" value="<?= $do ?>"><?= $button ?></button>
<?php if ($id): ?><button class="btn btn-danger" name="do" value="delete">Delete</button><?php endif; ?></form>
<?php }
$home = $conn->query("SELECT title, content FROM pages WHERE slug='home'")->fetch_assoc();
page_top('Content', app_links('../'));
echo '<h2>Home page</h2>';
editor('home', 0, $home['title'] ?? '', $home['content'] ?? '', 'Save');
echo '<h2>New announcement</h2>';
editor('save', 0, '', '', 'Publish');
echo '<h2>Existing</h2>';
foreach ($conn->query("SELECT * FROM announcements ORDER BY created_at DESC") as $a) editor('save', $a['announcement_id'], $a['title'], $a['message'], 'Update');
page_bottom();
