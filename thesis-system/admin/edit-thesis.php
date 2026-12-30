<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

$errors = [];
$success = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    redirect('theses.php');
}

// Get existing thesis
$stmt = $conn->prepare(
    "SELECT * FROM theses WHERE thesis_id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();

$thesis = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$thesis) {
    redirect('theses.php');
}

// Load active supervisors
$supervisors = $conn->query(
    "SELECT user_id, first_name, last_name
     FROM users
     WHERE user_type = 'supervisor'
     AND status = 'active'
     ORDER BY first_name"
);

$group_name = $thesis['group_name'];
$research_area = $thesis['research_area'];
$academic_year = $thesis['academic_year'];
$semester = $thesis['semester'];
$supervisor_id = $thesis['supervisor_id'];
$group_status = $thesis['group_status'];
$thesis_status = $thesis['thesis_status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $group_name = trim($_POST['group_name'] ?? '');
    $research_area = trim($_POST['research_area'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester = $_POST['semester'] ?? '';
    $supervisor_id = $_POST['supervisor_id'] ?? '';
    $group_status = $_POST['group_status'] ?? '';
    $thesis_status = $_POST['thesis_status'] ?? '';

    if ($group_name === '') {
        $errors[] = "Group name is required.";
    }

    if ($research_area === '') {
        $errors[] = "Research area is required.";
    }

    if ($academic_year === '') {
        $errors[] = "Academic year is required.";
    }

    if (!in_array($semester, ['Semester 1', 'Semester 2'], true)) {
        $errors[] = "Invalid semester.";
    }

    if (!in_array($group_status,
        ['pending', 'approved', 'rejected', 'assigned'], true)) {
        $errors[] = "Invalid group status.";
    }

    if (!in_array($thesis_status,
        ['not_started', 'in_progress', 'ready_for_defense', 'completed'], true)) {
        $errors[] = "Invalid thesis status.";
    }

    $supervisorValue = null;
    if ($supervisor_id !== '' && in_array($group_status, ['pending','rejected'], true)) $errors[] = 'Approve the group before assigning a supervisor.';

    if ($supervisor_id !== '') {

        if (!ctype_digit($supervisor_id)) {
            $errors[] = "Invalid supervisor.";
        } else {

            $supervisorValue = (int)$supervisor_id;

            $check = $conn->prepare(
                "SELECT user_id FROM users
                 WHERE user_id = ?
                 AND user_type = 'supervisor'
                 AND status = 'active'"
            );

            $check->bind_param("i", $supervisorValue);
            $check->execute();

            if ($check->get_result()->num_rows === 0) {
                $errors[] = "Selected supervisor is not valid.";
            }

            $check->close();
        }
    }

    if ($supervisorValue && $group_status === 'approved') $group_status = 'assigned';
    if (!$supervisorValue && $group_status === 'assigned') $group_status = 'approved';

    if (empty($errors)) {

        $stmt = $conn->prepare(
            "UPDATE theses SET
                group_name = ?,
                research_area = ?,
                academic_year = ?,
                semester = ?,
                supervisor_id = ?,
                group_status = ?,
                thesis_status = ?
             WHERE thesis_id = ?"
        );

        $stmt->bind_param(
            "ssssissi",
            $group_name,
            $research_area,
            $academic_year,
            $semester,
            $supervisorValue,
            $group_status,
            $thesis_status,
            $id
        );

        if ($stmt->execute()) {
            if ($supervisorValue) notifyUser($supervisorValue, 'New thesis group assigned', 'You have been assigned to supervise group “' . $group_name . '”.', '/thesis-system/supervisor/dashboard.php');
            foreach (q("SELECT student_id FROM thesis_students WHERE thesis_id=?",[$id]) as $member) { notifyUser((int)$member['student_id'], 'Group status updated', 'Your group is now '.str_replace('_',' ',$group_status).'.', '/thesis-system/student/dashboard.php'); if($supervisorValue) notifyUser((int)$member['student_id'], 'Supervisor assigned', 'Your supervisor has been assigned. Check your dashboard for details.', '/thesis-system/student/dashboard.php'); }
            redirect('theses.php?msg=updated');
        } else {
            $errors[] = "Unable to update thesis group.";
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
    <title>Edit Thesis | UTMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<header>
    <h1>University Thesis Management System</h1>
    <p>Admin: <?= e($_SESSION['username']) ?></p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="users.php">Manage Users</a>
    <a href="theses.php">Manage Theses</a>
    <a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> <a href="../auth/logout.php">Logout</a>
</nav>

<main class="container">

    <h2>Edit Thesis Group</h2>
    <p>Update thesis group information.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Group Name</label>
            <input type="text" name="group_name"
                   value="<?= e($group_name) ?>" required>
        </div>

        <div class="form-group">
            <label>Research Area</label>
            <input type="text" name="research_area"
                   value="<?= e($research_area) ?>" required>
        </div>

        <div class="form-group">
            <label>Academic Year</label>
            <input type="text" name="academic_year"
                   value="<?= e($academic_year) ?>" required>
        </div>

        <div class="form-group">
            <label>Semester</label>
            <select name="semester" required>
                <option value="Semester 1"
                    <?= $semester === 'Semester 1' ? 'selected' : '' ?>>
                    Semester 8
                </option>
                <option value="Semester 2"
                    <?= $semester === 'Semester 2' ? 'selected' : '' ?>>
                    Semester 12
                </option>
            </select>
        </div>

        <div class="form-group">
            <label>Assign Supervisor</label>
            <select name="supervisor_id">
                <option value="">Not Assigned</option>

                <?php while ($s = $supervisors->fetch_assoc()): ?>
                    <option value="<?= e($s['user_id']) ?>"
                        <?= (string)$supervisor_id === (string)$s['user_id'] ? 'selected' : '' ?>>
                        <?= e($s['first_name'] . ' ' . $s['last_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Group Status</label>
            <select name="group_status">
                <?php foreach (['pending','approved','rejected','assigned'] as $status): ?>
                    <option value="<?= e($status) ?>"
                        <?= $group_status === $status ? 'selected' : '' ?>>
                        <?= e(ucfirst($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Thesis Status</label>
            <select name="thesis_status">
                <?php foreach (['not_started','in_progress','ready_for_defense','completed'] as $status): ?>
                    <option value="<?= e($status) ?>"
                        <?= $thesis_status === $status ? 'selected' : '' ?>>
                        <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            Update Thesis
        </button>

        <a href="theses.php" class="btn">Cancel</a>

    </form>

</main>

<footer>
    <p>&copy; <?= date('Y') ?> University Thesis Management System</p>
</footer>

</body>
</html>