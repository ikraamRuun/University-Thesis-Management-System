<?php
// Login, cookie, CSRF and logging helpers.
function redirect(string $path): never { header('Location: ' . BASE_URL . '/' . $path); exit; }

function post(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }

function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        exit('This form expired. Go back, reload the page and try again.');
    }
}
function log_activity(mysqli $conn, int $userId, string $action, string $text): void {
    $stmt = $conn->prepare('INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $userId, $action, $text);
    $stmt->execute();
}
function remember_cookie(string $value, int $expires): void {
    setcookie('remember', $value, ['expires' => $expires, 'path' => BASE_URL, 'httponly' => true, 'samesite' => 'Lax']);
}
function create_remember(mysqli $conn, int $userId): void {
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $hash = hash('sha256', $validator);          // only the hash is stored
    $stmt = $conn->prepare('INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
                            VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
    $stmt->bind_param('iss', $userId, $selector, $hash);
    $stmt->execute();
    remember_cookie("$selector:$validator", time() + 7 * 86400);
}
function forget_remember(mysqli $conn): void {
    $selector = explode(':', (string) ($_COOKIE['remember'] ?? ''))[0];
    $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE selector = ?');
    $stmt->bind_param('s', $selector);
    $stmt->execute();
    remember_cookie('', time() - 3600);
}
function sign_in(array $user): void {
    session_regenerate_id(true);                 // prevents session fixation
    $_SESSION = ['user_id' => (int) $user['user_id'], 'user_type' => $user['user_type'],
                 'name' => $user['first_name'], 'last_activity' => time()];
}
function restore_login(mysqli $conn): void {
    [$selector, $validator] = array_pad(explode(':', (string) $_COOKIE['remember']), 2, '');
    $stmt = $conn->prepare("SELECT u.user_id, u.user_type, u.first_name, t.validator_hash
        FROM remember_tokens t JOIN users u ON u.user_id = t.user_id
        WHERE t.selector = ? AND t.expires_at > NOW() AND u.status = 'active'");
    $stmt->bind_param('s', $selector);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && hash_equals($user['validator_hash'], hash('sha256', $validator))) {
        forget_remember($conn);                  // each token works once
        sign_in($user);
        create_remember($conn, (int) $user['user_id']);
    } else {
        forget_remember($conn);
    }
}
function end_session(): void {
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}
function require_login(): void { if (empty($_SESSION['user_id'])) redirect('login.php'); }
