<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

$errors = [];
$success = '';

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$user_id) {
    redirect('users.php');
}

// Get existing user
$stmt = $conn->prepare(
    "SELECT * FROM users WHERE user_id = ? LIMIT 1"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    redirect('users.php');
}

$first_name = $user['first_name'];
$last_name = $user['last_name'];
$sex = $user['sex'];
$username = $user['username'];
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$user_type = $user['user_type'];
$status = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $sex = $_POST['sex'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $user_type = $_POST['user_type'] ?? '';
    $status = $_POST['status'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if ($first_name === '' || $last_name === '') {
        $errors[] = "First name and last name are required.";
    }

    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors[] = "Invalid sex selected.";
    }

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = "Username must be 3-30 characters.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email.";
    }

    if (!in_array($user_type, ['admin', 'supervisor', 'student'], true)) {
        $errors[] = "Invalid user type.";
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = "Invalid status.";
    }

    if ($password !== '' && strlen($password) < 8) {
        $errors[] = "New password must contain at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Prevent admin from deactivating or demoting own account
    if ($user_id == $_SESSION['user_id']) {
        if ($status !== 'active' || $user_type !== 'admin') {
            $errors[] = "You cannot deactivate or change your own admin role.";
        }
    }

    // Check duplicate username/email
    if (empty($errors)) {

        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE (username = ? OR email = ?)
             AND user_id != ?
             LIMIT 1"
        );

        $check->bind_param("ssi", $username, $email, $user_id);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        }

        $check->close();
    }

    // Handle profile picture
    $profile_picture = $user['profile_picture'];
    $new_picture_path = '';

    if (
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Profile picture upload failed.";
        } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
            $errors[] = "Profile picture must not exceed 2MB.";
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['profile_picture']['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = "Only JPG, PNG and WEBP are allowed.";
            } else {

                $directory = __DIR__ . '/../uploads/profiles/';

                if (!is_dir($directory) &&
                    !mkdir($directory, 0755, true)) {

                    $errors[] = "Cannot create upload directory.";

                } else {

                    $filename = bin2hex(random_bytes(16))
                              . '.' . $allowed[$mime];

                    $new_picture_path = $directory . $filename;
                    $profile_picture = 'uploads/profiles/' . $filename;
                }
            }
        }
    }

    if (empty($errors)) {

        $new_hash = $user['password'];

        if ($password !== '') {
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
        }

        $stmt = $conn->prepare(
            "UPDATE users SET
                first_name = ?,
                last_name = ?,
                sex = ?,
                username = ?,
                email = ?,
                phone = ?,
                user_type = ?,
                status = ?,
                profile_picture = ?,
                password = ?
             WHERE user_id = ?"
        );

        $stmt->bind_param(
            "ssssssssssi",
            $first_name,
            $last_name,
            $sex,
            $username,
            $email,
            $phone,
            $user_type,
            $status,
            $profile_picture,
            $new_hash,
            $user_id
        );

        if ($new_picture_path !== '') {

            if (!move_uploaded_file(
                $_FILES['profile_picture']['tmp_name'],
                $new_picture_path
            )) {
                $errors[] = "Could not save new profile picture.";
            }
        }

        if (empty($errors) && $stmt->execute()) {

            if ($new_picture_path !== '' &&
                $user['profile_picture'] !== 'default.png') {

                $old_file = __DIR__ . '/../' . $user['profile_picture'];

                if (is_file($old_file)) {
                    unlink($old_file);
                }
            }

            $success = "User updated successfully!";

            // Reload updated user
            $user['profile_picture'] = $profile_picture;

        } else {

            if ($new_picture_path !== '' && file_exists($new_picture_path)) {
                unlink($new_picture_path);
            }

            if (empty($errors)) {
                $errors[] = "Update failed. Please try again.";
            }
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User | UTMS</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<header>
    <h1>University Thesis Management System</h1>
    <p>Admin Control Panel</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="users.php">Manage Users</a>
    <a href="add-user.php">Add User</a>
    <a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> <a href="../auth/logout.php">Logout</a>
</nav>

<main class="container">

    <h2>Edit User</h2>

    <?php if ($errors): ?>
        <div class="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>User ID</label>
        <input type="text" value="<?= e($user_id) ?>" disabled>

        <div class="form-group">
            <label>First Name</label>
            <input type="text" name="first_name"
                   value="<?= e($first_name) ?>" required>
        </div>

        <div class="form-group">
            <label>Last Name</label>
            <input type="text" name="last_name"
                   value="<?= e($last_name) ?>" required>
        </div>

        <div class="form-group">
            <label>Sex</label>
            <select name="sex" required>
                <option value="Male" <?= $sex === 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $sex === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
        </div>

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username"
                   value="<?= e($username) ?>" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email"
                   value="<?= e($email) ?>" required>
        </div>

        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone"
                   value="<?= e($phone) ?>">
        </div>

        <div class="form-group">
            <label>New Password (Optional)</label>
            <input type="password" name="password"
                   minlength="8">
        </div>

        <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password">
        </div>

        <div class="form-group">
            <label>Profile Picture</label>
            <input type="file" name="profile_picture"
                   accept=".jpg,.jpeg,.png,.webp">
            <small>Maximum 2MB.</small>
        </div>

        <div class="form-group">
            <label>User Type</label>
            <select name="user_type" required>
                <option value="admin" <?= $user_type === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="supervisor" <?= $user_type === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
                <option value="student" <?= $user_type === 'student' ? 'selected' : '' ?>>Student</option>
            </select>
        </div>

        <div class="form-group">
            <label>User Status</label>
            <select name="status" required>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Not Active</option>
            </select>
        </div>

        <button type="submit">Update User</button>

        <a href="users.php">Cancel</a>

    </form>

</main>

</body>
</html>