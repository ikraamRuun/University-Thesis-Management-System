<?php
require '../includes/bootstrap.php';
require_once '../includes/layout.php';
// No mail server on XAMPP: the reset link is shown only on this computer
$local = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);
$token = $_GET['token'] ?? '';
$msg = $link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token) {
    $q = $conn->prepare("SELECT user_id FROM password_resets WHERE token=? AND expires_at > ?");
    $q->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
    $row = $q->get_result()->fetch_assoc();
    $pass = $_POST['password'] ?? '';
    if (!$row || strlen($pass) < 8) $msg = 'Invalid or expired link, or password under 8 characters.';
    else {
        $uid = (int) $row['user_id'];
        $q = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        $q->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
        $conn->query("DELETE FROM password_resets WHERE user_id=$uid");
        $conn->query("DELETE FROM remember_tokens WHERE user_id=$uid");
        $msg = 'Password changed. You can now log in.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $conn->prepare("SELECT user_id FROM users WHERE email=? AND status='active'");
    $q->execute([trim($_POST['email'] ?? '')]);
    $row = $q->get_result()->fetch_assoc();
    if ($row && $local) {
        $new = bin2hex(random_bytes(32));
        $q = $conn->prepare("INSERT INTO password_resets (user_id,token,expires_at) VALUES (?,?,?)");
        $q->execute([$row['user_id'], hash('sha256', $new), date('Y-m-d H:i:s', time() + 900)]);
        $link = "forgot-password.php?token=$new";
    } else $msg = 'No reset link available. Contact the admin.';
}
page_top('Reset password', ['Login' => 'login.php']); ?>
<h2>Reset password</h2><p><?= e($msg) ?></p>
<?php if ($link): ?><p><a href="<?= e($link) ?>">Set a new password (valid 15 minutes)</a></p><?php endif; ?>
<?php if ($msg === 'Password changed. You can now log in.'): ?>
<p><a href="login.php">Go to login</a></p>
<?php elseif (!$link): ?>
<form method="POST"><?php if ($token): ?><input type="password" name="password" minlength="8" required placeholder="New password"><?php else: ?><input type="email" name="email" required placeholder="Your email"><?php endif; ?><button class="btn btn-primary">Continue</button></form>
<?php endif; ?>
<?php page_bottom();
