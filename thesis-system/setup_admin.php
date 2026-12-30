<?php
// One-time page: sets the first admin password. DELETE THIS FILE afterwards.
require_once __DIR__ . '/includes/bootstrap.php';
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) exit('Local use only.');
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        $message = 'Use at least 8 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin' AND password = '!'");
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $message = $stmt->affected_rows ? 'Password set. Now delete setup_admin.php.' : 'Already set.';
    }
}
?>
<p><?= e($message) ?></p>
<form method="post"><?= csrf_field() ?>
    <label>New admin password <input type="password" name="password" minlength="8" required></label>
    <button>Save</button>
</form>
