<?php

require_once __DIR__ . '/../includes/bootstrap.php';
// 1. Get Remember Me cookie
if (isset($_COOKIE['utms_remember'])) {

    $parts = explode(':', $_COOKIE['utms_remember']);

    // 2. Delete token from database
    if (count($parts) === 2) {

        $selector = $parts[0];

        if (ctype_xdigit($selector) && strlen($selector) === 32) {

            $stmt = $conn->prepare(
                "DELETE FROM remember_tokens WHERE selector = ?"
            );

            $stmt->bind_param("s", $selector);
            $stmt->execute();
            $stmt->close();
        }
    }

    // 3. Delete Remember Me cookie
    setcookie(
        'utms_remember',
        '',
        [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS'])
                && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );
}

// 4. Clear session data
$_SESSION = [];

// 5. Delete PHP session cookie
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax'
        ]
    );
}

// 6. Destroy session
session_destroy();

// 7. Redirect to login
header("Location: login.php?msg=logged_out");
exit;

?>