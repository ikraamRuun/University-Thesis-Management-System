<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

// Only POST requests are allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('users.php');
}

// Get user ID
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

// Validate ID
if (!$user_id) {
    redirect('users.php?msg=invalid');
}

// Prevent admin from deleting own account
if ($user_id == $_SESSION['user_id']) {
    redirect('users.php?msg=self_delete');
}

// Check whether user exists
$stmt = $conn->prepare(
    "SELECT first_name, last_name
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    redirect('users.php?msg=not_found');
}

// Delete user
$stmt = $conn->prepare(
    "DELETE FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);

// A user linked to a group or files is protected by foreign keys (error 1451)
try {
    $deleted = $stmt->execute() && $stmt->affected_rows === 1;
} catch (mysqli_sql_exception $ex) {
    if ($ex->getCode() !== 1451) {
        throw $ex;
    }
    $deleted = false;
}

if ($deleted) {

    // Record activity
    $action = "DELETE_USER";
    $description = "Deleted user: "
        . $user['first_name'] . " "
        . $user['last_name'];

    $log = $conn->prepare(
        "INSERT INTO activity_logs
         (user_id, action, description)
         VALUES (?, ?, ?)"
    );

    $log->bind_param(
        "iss",
        $_SESSION['user_id'],
        $action,
        $description
    );

    $log->execute();
    $log->close();

    redirect('users.php?msg=deleted');

} else {

    // Related records may prevent deletion
    redirect('users.php?msg=delete_failed');
}

$stmt->close();

?>