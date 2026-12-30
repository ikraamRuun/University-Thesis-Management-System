<?php
require 'includes/bootstrap.php';
require_once 'includes/layout.php';
requireLogin();
$me = (int) $_SESSION['user_id'];
$u = q("SELECT * FROM users WHERE user_id=?", [$me])->fetch_assoc();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = array_map('trim', array_intersect_key($_POST, array_flip(['first_name', 'last_name', 'email', 'phone']))) + $u;
    $new = $_POST['new_password'] ?? '';
    $pic = $u['profile_picture'];
    $f = $_FILES['picture'] ?? null;
    if ($v['first_name'] === '' || $v['last_name'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $msg = 'Name and a valid email are required.';
    elseif (q("SELECT 1 FROM users WHERE email=? AND user_id<>?", [$v['email'], $me])->num_rows) $msg = 'That email is already used.';
    elseif ($new !== '' && (strlen($new) < 8 || !password_verify($_POST['current'] ?? '', $u['password']))) $msg = 'Check the current password. New one needs 8 characters.';
    elseif ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        $info = $f['error'] === 0 ? getimagesize($f['tmp_name']) : false;
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$info['mime'] ?? ''] ?? '';
        if (!$ext || $f['size'] > 2097152) $msg = 'Picture must be JPG or PNG up to 2 MB.';
        else { $pic = bin2hex(random_bytes(16)) . ".$ext"; move_uploaded_file($f['tmp_name'], "uploads/profiles/$pic"); }
    }
    if (!$msg) {
        q("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, profile_picture=?, password=? WHERE user_id=?", [$v['first_name'], $v['last_name'], $v['email'], $v['phone'], $pic, $new === '' ? $u['password'] : password_hash($new, PASSWORD_DEFAULT), $me]);
        redirect('profile.php');
    }
}
page_top('Profile', app_links());
echo '<h2>My profile</h2><p>' . e($msg) . '</p>';
if ($u['profile_picture'] !== 'default.png') echo '<img class="avatar" src="uploads/profiles/' . e($u['profile_picture']) . '" alt="Profile picture">';
echo '<form method="POST" enctype="multipart/form-data">';
foreach (['first_name', 'last_name', 'email', 'phone'] as $k) echo '<label>' . ucwords(str_replace('_', ' ', $k)) . "<input name=\"$k\" value=\"" . e($u[$k]) . '"></label>';
echo '<label>Picture<input type="file" name="picture" accept="image/*"></label><label>Current password<input type="password" name="current"></label><label>New password (optional)<input type="password" name="new_password"></label><button class="btn btn-primary">Save</button></form>';
page_bottom();

?>
