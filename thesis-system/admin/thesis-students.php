<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

$message = '';
$error = '';

// Display messages
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $message = 'Student successfully assigned to thesis group.';
    } elseif ($_GET['msg'] === 'deleted') {
        $message = 'Student removed from thesis group successfully.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Assign student
    if (isset($_POST['assign_student'])) {

        $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
        $thesis_id = filter_input(INPUT_POST, 'thesis_id', FILTER_VALIDATE_INT);
        $member_no = filter_input(INPUT_POST, 'member_no', FILTER_VALIDATE_INT);
        $is_leader = isset($_POST['is_leader']) ? 1 : 0;

        if (!$student_id || !$thesis_id || !$member_no || $member_no < 1 || $member_no > 4) {

            $error = 'Please provide a valid student, thesis group and member number (1–4).';

        } else {

            // Verify student
            $check = $conn->prepare(
                "SELECT user_id FROM users
                 WHERE user_id = ? AND user_type = 'student'
                 AND status = 'active'"
            );

            $check->bind_param("i", $student_id);
            $check->execute();
            $studentExists = $check->get_result()->num_rows > 0;
            $check->close();

            // Verify thesis
            $check = $conn->prepare(
                "SELECT thesis_id FROM theses WHERE thesis_id = ?"
            );

            $check->bind_param("i", $thesis_id);
            $check->execute();
            $thesisExists = $check->get_result()->num_rows > 0;
            $check->close();

            if (!$studentExists) {

                $error = 'Selected student does not exist or is inactive.';

            } elseif (!$thesisExists) {

                $error = 'Selected thesis group does not exist.';

            } elseif ($conn->query("SELECT COUNT(*) FROM thesis_students WHERE thesis_id=" . (int)$thesis_id)->fetch_row()[0] >= 4) {
                $error = 'A thesis group can contain no more than four students.';
            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO thesis_students
                    (thesis_id, student_id, member_no, is_leader)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iiii",
                    $thesis_id,
                    $student_id,
                    $member_no,
                    $is_leader
                );

                try {
                    $saved = $stmt->execute();
                } catch (mysqli_sql_exception $ex) {
                    $saved = false;
                }

                if ($saved) {
                    $stmt->close();
                    redirect('thesis-students.php?msg=added');
                } else {
                    $error = 'Assignment failed. Student may already belong to a group, or the member number is already used.';
                }

                $stmt->close();
            }
        }
    }

    // Remove student from group
    if (isset($_POST['remove_student'])) {

        $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
        $thesis_id = filter_input(INPUT_POST, 'thesis_id', FILTER_VALIDATE_INT);

        if ($student_id && $thesis_id) {

            $stmt = $conn->prepare(
                "DELETE FROM thesis_students
                 WHERE student_id = ? AND thesis_id = ?"
            );

            $stmt->bind_param("ii", $student_id, $thesis_id);

            try {
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    redirect('thesis-students.php?msg=deleted');
                }
                $error = 'Unable to remove student.';
            } catch (mysqli_sql_exception $ex) {
                // 1451 = other records (thesis submissions) still depend on this member
                $error = $ex->getCode() === 1451
                    ? 'Ardaygan lama saari karo, sababtoo ah wuxuu soo diray thesis file.'
                    : 'Unable to remove student.';
            }

            $stmt->close();
        }
    }
}

// Get available students
$students = $conn->query(
    "SELECT user_id, first_name, last_name, username
     FROM users
     WHERE user_type = 'student'
     AND status = 'active'
     AND user_id NOT IN (
         SELECT student_id FROM thesis_students
     )
     ORDER BY first_name ASC"
);

// Get thesis groups
$theses = $conn->query(
    "SELECT thesis_id, group_name
     FROM theses
     ORDER BY group_name ASC"
);

// Get assigned students
$assignments = $conn->query(
    "SELECT
        ts.thesis_id,
        ts.student_id,
        ts.member_no,
        ts.is_leader,
        t.group_name,
        u.first_name,
        u.last_name,
        u.username
     FROM thesis_students ts
     JOIN theses t ON ts.thesis_id = t.thesis_id
     JOIN users u ON ts.student_id = u.user_id
     ORDER BY t.group_name, ts.member_no"
);

if (!$students || !$theses || !$assignments) {
    die('Database error: ' . $conn->error);
}

$totalAssignments = $assignments->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Thesis Students | UTMS</title>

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
    <a href="thesis-students.php">Thesis Students</a>
    <a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> <a href="../auth/logout.php">Logout</a>
</nav>

<main class="container">

    <h2>Manage Thesis Students</h2>

    <p>Assign registered students to their thesis groups.</p>

    <?php if ($message): ?>
        <div class="alert"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="content-area">

        <h3>Assign Student to Thesis Group</h3>

        <form method="POST">

            <div class="form-group">
                <label>Select Student</label>

                <select name="student_id" required>
                    <option value="">Choose Student</option>

                    <?php while ($student = $students->fetch_assoc()): ?>
                        <option value="<?= e($student['user_id']) ?>">
                            <?= e($student['first_name'] . ' ' .
                                $student['last_name'] . ' (' .
                                $student['username'] . ')') ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Select Thesis Group</label>

                <select name="thesis_id" required>
                    <option value="">Choose Thesis Group</option>

                    <?php while ($thesis = $theses->fetch_assoc()): ?>
                        <option value="<?= e($thesis['thesis_id']) ?>">
                            <?= e($thesis['group_name']) ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Member Number</label>

                <input type="number"
                       name="member_no"
                       min="1"
                       max="255"
                       required>
            </div>

            <div class="form-group">
                <input type="checkbox"
                       name="is_leader"
                       id="is_leader"
                       style="width:auto;">

                <label for="is_leader">
                    Assign as Group Leader
                </label>
            </div>

            <button type="submit"
                    name="assign_student"
                    class="btn btn-primary">
                Assign Student
            </button>

        </form>

    </section>

    <h3>Assigned Students</h3>

    <div style="overflow-x:auto;">

        <table border="1" cellpadding="10"
               cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>Group</th>
                    <th>Member No.</th>
                    <th>Student Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($totalAssignments > 0): ?>

                    <?php while ($row = $assignments->fetch_assoc()): ?>

                        <tr>

                            <td><?= e($row['group_name']) ?></td>

                            <td><?= e($row['member_no']) ?></td>

                            <td>
                                <?= e($row['first_name'] . ' ' .
                                    $row['last_name']) ?>
                            </td>

                            <td><?= e($row['username']) ?></td>

                            <td>
                                <?= $row['is_leader'] ? 'Group Leader' : 'Member' ?>
                            </td>

                            <td>

                                <form method="POST"
                                      onsubmit="return confirm('Remove this student from the group?');">

                                    <input type="hidden"
                                           name="student_id"
                                           value="<?= e($row['student_id']) ?>">

                                    <input type="hidden"
                                           name="thesis_id"
                                           value="<?= e($row['thesis_id']) ?>">

                                    <button type="submit"
                                            name="remove_student"
                                            class="btn btn-danger">
                                        Remove
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" style="text-align:center;">
                            No students assigned yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p>
        Total Assigned Students:
        <strong><?= e($totalAssignments) ?></strong>
    </p>

</main>

<footer>
    <p>
        &copy; <?= date('Y') ?>
        University Thesis Management System
    </p>
</footer>

</body>
</html>