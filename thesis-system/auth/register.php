<?php

require_once __DIR__ . '/../includes/bootstrap.php';

$errors = [];
$success = '';
$registered_id = null;

$first_name = '';
$last_name = '';
$sex = '';
$username = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect form data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $sex = $_POST['sex'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate first name
    if ($first_name === '' || strlen($first_name) > 50) {
        $errors[] = "First name is required (maximum 50 characters).";
    }

    // Validate last name
    if ($last_name === '' || strlen($last_name) > 50) {
        $errors[] = "Last name is required (maximum 50 characters).";
    }

    // Validate sex
    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors[] = "Please select a valid sex.";
    }

    // Validate username
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = "Username must be 3-30 characters using letters, numbers or underscores.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 100) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate phone
    if (strlen($phone) > 20) {
        $errors[] = "Phone number must not exceed 20 characters.";
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Check profile picture
    $profile_picture = 'default.png';
    $upload_dir = __DIR__ . '/../uploads/profiles/';

    if (
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Profile picture upload failed.";

        } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
            $errors[] = "Profile picture must not exceed 2MB.";

        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);

            $mime = finfo_file(
                $finfo,
                $_FILES['profile_picture']['tmp_name']
            );

            finfo_close($finfo);

            $allowed_types = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed_types[$mime])) {
                $errors[] = "Only JPG, PNG and WEBP images are allowed.";
            }
        }
    }

    // Check duplicate username and email
    if (empty($errors)) {

        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        $check->bind_param("ss", $username, $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        }

        $check->close();
    }

    // Upload profile picture
    if (
        empty($errors) &&
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK
    ) {

        if (!is_dir($upload_dir)) {
            $errors[] = "Profile upload folder is missing.";
        } else {

            $extension = $allowed_types[$mime];

            $profile_picture = bin2hex(random_bytes(16))
                             . '.' . $extension;

            if (!move_uploaded_file(
                $_FILES['profile_picture']['tmp_name'],
                $upload_dir . $profile_picture
            )) {
                $errors[] = "Unable to save profile picture.";
            }
        }
    }

    // Insert student into database
    if (empty($errors)) {

        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Public registration is Student only
        $user_type = 'student';
        $status = 'active';

        $stmt = $conn->prepare(
            "INSERT INTO users
            (first_name, last_name, sex, username,
             email, password, profile_picture,
             phone, user_type, status)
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

        if ($stmt->execute()) {

            $registered_id = $conn->insert_id;

            $success = "Registration successful! You can now login.";

            $first_name = '';
            $last_name = '';
            $sex = '';
            $username = '';
            $email = '';
            $phone = '';

        } else {

            $errors[] = "Registration failed. Please try again.";

            if ($profile_picture !== 'default.png') {
                @unlink($upload_dir . $profile_picture);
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

    <title>Student Registration | UTMS</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-page">

<header>
    <h1>University Thesis Management System</h1>
</header>

<div class="container">

    <main class="content-area registration-page">

        <h2>Student Registration</h2>

        <p>Create your student account below.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert">
                <p><?= e($success) ?></p>
                <p>Your User ID: <?= e($registered_id) ?></p>
                <a href="login.php">Login Here</a>
            </div>
        <?php endif; ?>

        <form method="POST"
              action=""
              enctype="multipart/form-data">

            <div class="form-group">
                <label>Auto User ID</label>
                <input type="text"
                       value="Automatically generated"
                       disabled>
            </div>

            <div class="form-group">
                <label>First Name</label>
                <input type="text"
                       name="first_name"
                       maxlength="50"
                       value="<?= e($first_name) ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Last Name</label>
                <input type="text"
                       name="last_name"
                       maxlength="50"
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
                       maxlength="30"
                       value="<?= e($username) ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email"
                       name="email"
                       maxlength="100"
                       value="<?= e($email) ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="text"
                       name="phone"
                       maxlength="20"
                       value="<?= e($phone) ?>">
            </div>

            <div class="form-group">
                <label>Profile Picture</label>
                <input type="file"
                       name="profile_picture"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                <small>JPG, PNG or WEBP. Maximum size: 2MB.</small>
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
                <label>User Type</label>
                <input type="text"
                       value="Student"
                       disabled>
            </div>

            <div class="form-group">
                <label>User Status</label>
                <input type="text"
                       value="Active"
                       disabled>
            </div>

            <button type="reset" class="btn">
                Reset
            </button>

            <button type="submit" class="btn btn-primary">
                Create Account
            </button>

        </form>

        <p>
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </main>

</div>

</body>
</html>