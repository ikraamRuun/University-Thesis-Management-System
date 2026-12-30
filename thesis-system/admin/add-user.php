<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

$errors = [];
$success = '';

$first_name = '';
$last_name = '';
$sex = '';
$username = '';
$email = '';
$phone = '';
$user_type = '';
$status = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect form data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $sex        = $_POST['sex'] ?? '';
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_type  = $_POST['user_type'] ?? '';
    $status     = $_POST['status'] ?? '';

    // Validate first and last name
    if ($first_name === '') {
        $errors[] = "First name is required.";
    }

    if ($last_name === '') {
        $errors[] = "Last name is required.";
    }

    // Validate sex
    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors[] = "Please select a valid sex.";
    }

    // Validate username
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = "Username must be 3-30 characters.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email.";
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Validate user type
    if (!in_array($user_type, ['admin', 'supervisor', 'student'], true)) {
        $errors[] = "Invalid user type.";
    }

    // Validate status
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = "Invalid user status.";
    }

    // Check duplicate username or email
    if (empty($errors)) {

        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        $check->bind_param("ss", $username, $email);
        $check->execute();

        $duplicate = $check->get_result();

        if ($duplicate->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        }

        $check->close();
    }

    // Profile picture upload
    $profile_picture = 'default.png';
    $uploaded_file = '';

    if (
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = "Profile picture upload failed.";

        } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {

            $errors[] = "Profile picture must not exceed 2MB.";

        } else {

            $tmp_name = $_FILES['profile_picture']['tmp_name'];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp_name);

            $allowed_types = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed_types[$mime])) {

                $errors[] = "Only JPG, PNG and WEBP images are allowed.";

            } else {

                $upload_directory = __DIR__ . '/../uploads/profiles/';

                if (
                    !is_dir($upload_directory) &&
                    !mkdir($upload_directory, 0755, true)
                ) {
                    $errors[] = "Could not create upload directory.";
                } else {

                    $filename = bin2hex(random_bytes(16))
                              . '.' . $allowed_types[$mime];

                    $destination = $upload_directory . $filename;

                    $profile_picture = 'uploads/profiles/' . $filename;

                    $uploaded_file = $destination;
                }
            }
        }
    }

    // Insert user into database
    if (empty($errors)) {

        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $conn->prepare(
            "INSERT INTO users
            (first_name, last_name, sex, username,
             email, password, profile_picture, phone,
             user_type, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssssssssss",
            $first_name,
            $last_name,
            $sex,
            $username,
            $email,
            $hashed_password,
            $profile_picture,
            $phone,
            $user_type,
            $status
        );

        if ($uploaded_file !== '') {

            if (!move_uploaded_file(
                $_FILES['profile_picture']['tmp_name'],
                $uploaded_file
            )) {
                $errors[] = "Could not save profile picture.";
            }
        }

        if (empty($errors)) {

            if ($stmt->execute()) {

                $success = "User registered successfully!";

                $first_name = '';
                $last_name = '';
                $sex = '';
                $username = '';
                $email = '';
                $phone = '';
                $user_type = '';
                $status = 'active';

            } else {

                if ($uploaded_file !== '' && file_exists($uploaded_file)) {
                    unlink($uploaded_file);
                }

                $errors[] = "Registration failed. Please try again.";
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

    <title>Add User | UTMS</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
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

    <h2>Add New User</h2>

    <p>Register a new system user.</p>

    <?php if (!empty($errors)): ?>

        <div class="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>

        <div class="alert">
            <?= e($success) ?>
        </div>

    <?php endif; ?>

    <form method="POST"
          enctype="multipart/form-data">

        <div class="form-group">

            <label>First Name</label>

            <input type="text"
                   name="first_name"
                   value="<?= e($first_name) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>Last Name</label>

            <input type="text"
                   name="last_name"
                   value="<?= e($last_name) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>Sex</label>

            <select name="sex" required>

                <option value="">Select Sex</option>

                <option value="Male"
                    <?= $sex === 'Male' ? 'selected' : '' ?>>
                    Male
                </option>

                <option value="Female"
                    <?= $sex === 'Female' ? 'selected' : '' ?>>
                    Female
                </option>

            </select>

        </div>

        <div class="form-group">

            <label>Username</label>

            <input type="text"
                   name="username"
                   value="<?= e($username) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>Email</label>

            <input type="email"
                   name="email"
                   value="<?= e($email) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>Phone</label>

            <input type="text"
                   name="phone"
                   value="<?= e($phone) ?>">

        </div>

        <div class="form-group">

            <label>Password</label>

            <input type="password"
                   name="password"
                   minlength="8"
                   required>

        </div>

        <div class="form-group">

            <label>Confirm Password</label>

            <input type="password"
                   name="confirm_password"
                   minlength="8"
                   required>

        </div>

        <div class="form-group">

            <label>Profile Picture</label>

            <input type="file"
                   name="profile_picture"
                   accept=".jpg,.jpeg,.png,.webp">

            <small>JPG, PNG or WEBP. Maximum size: 2MB.</small>

        </div>

        <div class="form-group">

            <label>User Type</label>

            <select name="user_type" required>

                <option value="">Select User Type</option>

                <option value="admin"
                    <?= $user_type === 'admin' ? 'selected' : '' ?>>
                    Admin
                </option>

                <option value="supervisor"
                    <?= $user_type === 'supervisor' ? 'selected' : '' ?>>
                    Supervisor
                </option>

                <option value="student"
                    <?= $user_type === 'student' ? 'selected' : '' ?>>
                    Student
                </option>

            </select>

        </div>

        <div class="form-group">

            <label>User Status</label>

            <select name="status" required>

                <option value="active"
                    <?= $status === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="inactive"
                    <?= $status === 'inactive' ? 'selected' : '' ?>>
                    Not Active
                </option>

            </select>

        </div>

        <button type="reset">Reset</button>

        <button type="submit">
            Register User
        </button>

    </form>

    <p>
        <a href="users.php">Back to Users</a>
    </p>

</main>

<footer>
    <p>&copy; <?= date('Y') ?> University Thesis Management System</p>
</footer>

</body>
</html>