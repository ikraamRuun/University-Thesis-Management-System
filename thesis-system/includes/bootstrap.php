<?php

// 1. Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Database connection
require_once __DIR__ . '/../config/database.php';

// 3. Remember Me helper
function restoreRememberedUser($conn) {

    if (empty($_COOKIE['utms_remember'])) {
        return false;
    }

    $parts = explode(':', $_COOKIE['utms_remember']);

    if (count($parts) !== 2) {
        return false;
    }

    [$selector, $validator] = $parts;

    // Validate token format
    if (
        !ctype_xdigit($selector) ||
        strlen($selector) !== 32 ||
        !ctype_xdigit($validator) ||
        strlen($validator) !== 64
    ) {
        return false;
    }

    // Find token and user
    $stmt = $conn->prepare(
        "SELECT rt.token_id,
                rt.user_id,
                rt.validator_hash,
                rt.expires_at,
                u.username,
                u.user_type,
                u.status
         FROM remember_tokens rt
         JOIN users u ON rt.user_id = u.user_id
         WHERE rt.selector = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $selector);
    $stmt->execute();

    $result = $stmt->get_result();
    $token = $result->fetch_assoc();

    $stmt->close();

    if (!$token) {
        return false;
    }

    // Check expiration and validator
    if (
        strtotime($token['expires_at']) <= time() ||
        !hash_equals(
            $token['validator_hash'],
            hash('sha256', $validator)
        ) ||
        $token['status'] !== 'active'
    ) {
        return false;
    }

    // Rotate token after successful verification
    $new_selector = bin2hex(random_bytes(16));
    $new_validator = bin2hex(random_bytes(32));

    $new_hash = hash('sha256', $new_validator);

    $expires = date(
        'Y-m-d H:i:s',
        time() + (7 * 24 * 60 * 60)
    );

    $update = $conn->prepare(
        "UPDATE remember_tokens
         SET selector = ?,
             validator_hash = ?,
             expires_at = ?
         WHERE token_id = ?"
    );

    $update->bind_param(
        "sssi",
        $new_selector,
        $new_hash,
        $expires,
        $token['token_id']
    );

    $success = $update->execute();

    $update->close();

    if (!$success) {
        return false;
    }

    // Create new cookie
    setcookie(
        'utms_remember',
        $new_selector . ':' . $new_validator,
        [
            'expires' => time() + (7 * 24 * 60 * 60),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS'])
                && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );

    // Restore session
    session_regenerate_id(true);

    $_SESSION['user_id'] = $token['user_id'];
    $_SESSION['username'] = $token['username'];
    $_SESSION['user_type'] = $token['user_type'];
    $_SESSION['last_activity'] = time();

    return true;
}

// 4. Session timeout: 5 minutes
$timeout = 300;

$expired = false;

if (isset($_SESSION['last_activity'])) {

    if (time() - $_SESSION['last_activity'] > $timeout) {

        $_SESSION = [];

        session_regenerate_id(true);

        $expired = true;
    }
}

// 5. Automatic Remember Me login
if (!isset($_SESSION['user_id'])) {

    $restored = restoreRememberedUser($conn);

    if (!$restored && $expired) {

        session_unset();
        session_destroy();

        header(
            "Location: /thesis-system/auth/login.php?msg=expired"
        );

        exit;
    }
}

// 6. Update activity time
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

// 7. Escape output safely
function e($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// 8. Redirect function
function redirect($url) {

    header("Location: " . $url);
    exit;
}

// 9. Check login
function isLoggedIn() {

    return isset($_SESSION['user_id']);
}

// Send an in-app notification to a user.
function notifyUser($userId, $title, $message, $link = null) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id,title,message,link) VALUES (?,?,?,?)");
    $stmt->bind_param("isss", $userId, $title, $message, $link);
    $stmt->execute();
    $stmt->close();
}
function notifyRole($role, $title, $message, $link = null) {
    global $conn;
    // Insert one notification for every active account with the requested role.
    // INSERT ... SELECT avoids a separate query for each recipient.
    $stmt = $conn->prepare(
        "INSERT INTO notifications (user_id, title, message, link)
         SELECT user_id, ?, ?, ?
         FROM users
         WHERE user_type = ? AND status = 'active'"
    );
    if (!$stmt) {
        error_log('UTMS notification prepare failed: ' . $conn->error);
        return 0;
    }
    $stmt->bind_param('ssss', $title, $message, $link, $role);
    if (!$stmt->execute()) {
        error_log('UTMS notification insert failed: ' . $stmt->error);
        $stmt->close();
        return 0;
    }
    $sent = $stmt->affected_rows;
    $stmt->close();
    if ($sent === 0) {
        error_log("UTMS notification not sent: no active users found for role {$role}.");
    }
    return $sent;
}

// 10. Protect pages
function requireLogin() {

    if (!isLoggedIn()) {

        redirect('/thesis-system/auth/login.php');
    }
}

// 11. Check user role
function requireRole($role) {

    requireLogin();

    if ($_SESSION['user_type'] !== $role) {

        http_response_code(403);
        exit('Access denied!');
    }
}


// 12. CSRF protection for every POST form
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Form expired. Go back, refresh and try again.');
}
ob_start(fn($html) => utms_shell(preg_replace('/<form[^>]*method="post"[^>]*>/i', '$0<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">', $html)));

// 13. One shared layout (stylesheet and sidebar) for every page
require_once __DIR__ . '/layout.php';
function utms_shell($html) {
    $html = str_replace('</head>', '<link rel="stylesheet" href="/thesis-system/assets/css/app.css?v=4"></head>', $html);
    return preg_replace_callback('~<body([^>]*)>(.*)</body>~s', function ($m) {
        $script = $_SERVER['SCRIPT_NAME'];
        $public = !isLoggedIn() || preg_match('~/(auth/|index\.php)~', $script);
        $content = preg_replace(['~<aside class="(admin|student)-sidebar.*?</aside>~s', '~<header\b.*?</header>~s', '~<nav\b.*?</nav>~s', '~<footer\b.*?</footer>~s'], '', $m[2]);
        $u = '/thesis-system/';
        $logo = '<b class="logo"><i>🎓</i>UTMS</b>';
        if ($public) return '<body class="public"><div class="bar">' . $logo . "<span><a href=\"{$u}index.php\">Home</a><a href=\"{$u}index.php?p=about\">About</a><a href=\"{$u}index.php#news\">Announcements</a><a href=\"{$u}auth/login.php\">Login</a><a class=\"btn\" href=\"{$u}auth/register.php\">Register</a></span></div><div{$m[1]}>$content</div><div class=\"foot\"><div>$logo<p>University Thesis Management System<br>Faculty of Computer Science and IT</p></div><div><b>Quick links</b><a href=\"{$u}index.php?p=about\">About</a><a href=\"{$u}index.php?p=guidelines\">Guidelines</a><a href=\"{$u}index.php#news\">Announcements</a></div></div></body>";
        $role = ucfirst($_SESSION['user_type']);
        $menu = ''; $current = 'Page';
        foreach (app_links($u) as $text => [$icon, $url]) {
            $pathOnly = parse_url($url, PHP_URL_PATH) ?: $url; $on = str_ends_with($script, basename($pathOnly));
            if ($on) $current = $text;
            $menu .= "<a href=\"$url\"" . ($on ? ' class="on"' : '') . "><i>$icon</i>$text</a>";
        }
        $av = '<em>' . e(strtoupper($_SESSION['username'][0])) . '</em>';
        $steps = $role === 'Student' && preg_match('~(student/dashboard|proposals)\.php~', $script) ? student_steps() : '';
        return "<body class=\"app\"><aside class=\"side\">$logo$menu<div class=\"who\">$av" . e($_SESSION['username']) . "</div></aside><div class=\"page\"><div class=\"top\"><span>$role / <b>$current</b></span><a href=\"{$u}profile.php\">$av$role</a></div><div class=\"content\">$steps$content</div><div class=\"end\"><span>© " . date('Y') . " UTMS. All rights reserved.</span><span>Faculty of Computer Science and IT</span></div></div></body>";
    }, $html);
}
register_shutdown_function(function () { if (ob_get_level()) ob_end_flush(); });
