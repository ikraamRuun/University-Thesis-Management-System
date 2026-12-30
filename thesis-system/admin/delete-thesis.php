<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('theses.php');
}

// Get thesis ID
$id = filter_input(INPUT_POST, 'thesis_id', FILTER_VALIDATE_INT);

if (!$id) {
    redirect('theses.php?msg=invalid');
}

// Check whether thesis exists
$check = $conn->prepare(
    "SELECT thesis_id, group_name FROM theses WHERE thesis_id = ?"
);

$check->bind_param("i", $id);
$check->execute();

$thesis = $check->get_result()->fetch_assoc();
$check->close();

if (!$thesis) {
    redirect('theses.php?msg=not_found');
}

// Delete thesis
$stmt = $conn->prepare(
    "DELETE FROM theses WHERE thesis_id = ?"
);

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    redirect('theses.php?msg=deleted');
} else {
    redirect('theses.php?msg=delete_error');
}

$stmt->close();

?>