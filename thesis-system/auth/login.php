<?php

require_once __DIR__ . '/../includes/bootstrap.php';

$message = '';

// Display messages
if (isset($_GET['msg'])) {
  if ($_GET['msg'] === 'expired') {
    $message = "Your session expired after 5 minutes of inactivity. Please log in again.";
  } elseif ($_GET['msg'] === 'unauthorized') {
    $message = "Please log in to access the dashboard.";
  } elseif ($_GET['msg'] === 'logged_out') {
    $message = "You have been logged out securely.";
  } elseif ($_GET['msg'] === 'registered') {
    $message = "Registration successful! Please log in.";
  }
}

$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  $remember = isset($_POST['remember_me']);

  if ($username === '' || $password === '') {

    $message = "Username and password are required.";

  } else {

    $stmt = $conn->prepare(
      "SELECT user_id, username, password,
                    user_type, status
             FROM users
             WHERE username = ?
             LIMIT 1"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    $stmt->close();

    if (!$user || !password_verify($password, $user['password'])) {

      $message = "Invalid username or password.";

    } elseif ($user['status'] !== 'active') {

      $message = "Your account is Not Active. Contact Admin.";

    } else {

      session_regenerate_id(true);

      $_SESSION['user_id'] = $user['user_id'];
      $_SESSION['username'] = $user['username'];
      $_SESSION['user_type'] = $user['user_type'];
      $_SESSION['last_activity'] = time();

      // Remember Me: create secure 7-day token
      if ($remember) {

        // Generate selector and validator
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));

        // Hash validator before storing in database
        $validator_hash = hash('sha256', $validator);

        // Token expires after 7 days
        $expires = date('Y-m-d H:i:s', time() + (7 * 24 * 60 * 60));

        // Save token in database
        $token_stmt = $conn->prepare(
          "INSERT INTO remember_tokens
        (user_id, selector, validator_hash, expires_at)
        VALUES (?, ?, ?, ?)"
        );

        $token_stmt->bind_param(
          "isss",
          $user['user_id'],
          $selector,
          $validator_hash,
          $expires
        );

        $token_stmt->execute();
        $token_stmt->close();

        // Save selector and validator in browser cookie
        $cookie_value = $selector . ':' . $validator;

        setcookie(
          'utms_remember',
          $cookie_value,
          [
            'expires' => time() + (7 * 24 * 60 * 60),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
          ]
        );
      }
      switch ($user['user_type']) {

        case 'admin':
          redirect('../admin/dashboard.php');
          break;

        case 'supervisor':
          redirect('../supervisor/dashboard.php');
          break;

        case 'student':
          redirect('../student/dashboard.php');
          break;

        default:
          session_unset();
          session_destroy();
          redirect('login.php?msg=unauthorized');
      }
    }
  }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Login - UTMS</title>

  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

  <header>
    <h1>University Thesis Management System</h1>
  </header>

  <div class="container">

    <main class="content-area" style="max-width:450px; margin:auto;">

      <h2>Login to Your Account</h2>

      <?php if ($message): ?>
        <div class="alert">
          <?= e($message) ?>
        </div>
      <?php endif; ?>

      <form method="POST">

        <div class="form-group">

          <label>Username</label>

          <input type="text" name="username" value="<?= e($username) ?>" required>

        </div>

        <div class="form-group">

          <label>Password</label>

          <input type="password" name="password" required>

        </div>

        <div class="form-group">

          <input type="checkbox" name="remember_me" id="remember_me" style="width:auto;">

          <label for="remember_me">
            Remember Me
          </label>

        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">

          Login

        </button>

        <div style="margin-top:15px;
                        display:flex;
                        justify-content:space-between;">

          <a href="register.php">Sign Up</a>

          <a href="forgot-password.php">
            Forgot Password?
          </a>

        </div>

      </form>

    </main>

  </div>

</body>

</html>