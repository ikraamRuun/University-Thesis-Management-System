<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('student');

$student_id = (int) $_SESSION['user_id'];

$errors = [];
$success = '';

// Release members of rejected groups
$conn->query("DELETE ts FROM thesis_students ts JOIN theses t USING (thesis_id) WHERE t.group_status='rejected'");

// Check whether student already belongs to a group
$check = $conn->prepare(
    "SELECT thesis_id FROM thesis_students
     WHERE student_id = ? LIMIT 1"
);

$check->bind_param("i", $student_id);
$check->execute();

$existingGroup = $check->get_result()->fetch_assoc();
$check->close();

// Get available students
$students = $conn->query(
    "SELECT user_id, first_name, last_name, username
     FROM users
     WHERE user_type = 'student'
     AND status = 'active'
     AND user_id != $student_id
     AND user_id NOT IN (
         SELECT student_id FROM thesis_students
     )
     ORDER BY first_name ASC"
);

// Process group creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingGroup) {

    $group_name = trim($_POST['group_name'] ?? '');
    $research_area = trim($_POST['research_area'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester = trim($_POST['semester'] ?? '');

    $selected_students = $_POST['members'] ?? [];

    // Validate group name
    if (strlen($group_name) < 3 || strlen($group_name) > 100) {
        $errors[] = "Group name must be between 3 and 100 characters.";
    }

    // Validate research area
    if (empty($research_area)) {
        $errors[] = "Research area is required.";
    }

    // Validate academic year
    if (empty($academic_year)) {
        $errors[] = "Academic year is required.";
    }

    // Validate members
    if (!is_array($selected_students) ||
        count($selected_students) !== 3) {

        $errors[] = "You must select exactly 3 other students.";
    }

    // Validate selected IDs
    if (is_array($selected_students)) {

        $selected_students = array_map(
            'intval',
            $selected_students
        );

        $selected_students = array_unique($selected_students);

        if (count($selected_students) !== 3 ||
            in_array(0, $selected_students, true) ||
            in_array($student_id, $selected_students, true)) {

            $errors[] = "Please select 3 different valid students.";
        }
    }

    // Verify all selected students are available
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM users u
             WHERE u.user_type = 'student'
             AND u.status = 'active'
             AND u.user_id IN (?, ?, ?)
             AND NOT EXISTS (
                 SELECT 1
                 FROM thesis_students ts
                 WHERE ts.student_id = u.user_id
             )"
        );

        $stmt->bind_param(
            "iii",
            $selected_students[0],
            $selected_students[1],
            $selected_students[2]
        );

        $stmt->execute();

        $available = $stmt->get_result()->fetch_assoc()['total'];

        $stmt->close();

        if ((int)$available !== 3) {
            $errors[] = "One or more selected students are unavailable or already belong to a group.";
        }
    }

    // Create thesis group
    if (empty($errors)) {

        $conn->begin_transaction();

        try {

            // Insert thesis group
            $stmt = $conn->prepare(
                "INSERT INTO theses
                (group_name, research_area, academic_year,
                 semester, group_status)
                VALUES (?, ?, ?, ?, 'pending')"
            );

            $stmt->bind_param(
                "ssss",
                $group_name,
                $research_area,
                $academic_year,
                $semester
            );

            $stmt->execute();

            $thesis_id = $conn->insert_id;

            $stmt->close();

            // Add group leader
            $member_no = 1;
            $is_leader = 1;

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

            $stmt->execute();

            // Add the other three members
            $is_leader = 0;

            foreach ($selected_students as $index => $member_id) {

                $member_no = $index + 2;

                $stmt->bind_param(
                    "iiii",
                    $thesis_id,
                    $member_id,
                    $member_no,
                    $is_leader
                );

                $stmt->execute();
            }

            $stmt->close();

            $conn->commit();

            // Notify every active administrator after the group is safely saved.
            $sent = notifyRole(
                'admin',
                'New thesis group awaiting approval',
                'A new group ' . $group_name . ' was created and needs your review.',
                '/thesis-system/admin/theses.php'
            );
            if ($sent < 1) {
                error_log('UTMS: group #' . $thesis_id . ' was created, but no active admin received a notification. Check users.user_type/status.');
            }
            redirect('dashboard.php?msg=group_created');

        } catch (Throwable $e) {

            $conn->rollback();

            $errors[] = "Group creation failed. Please check your selected members and try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Thesis Group | UTMS</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body>

<header>
    <h1>University Thesis Management System</h1>
    <p>Student Portal</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="create-group.php">Create Group</a>
    <a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> <a href="../auth/logout.php">Logout</a>
</nav>

<main class="container">

    <section class="content-area">

        <h2>Create Your Thesis Group</h2>

        <p>
            Create your group and select three other students.
            You will automatically become the Group Leader.
        </p>

        <?php if (!empty($errors)): ?>

            <div class="alert">

                <?php foreach ($errors as $error): ?>

                    <p><?= e($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <?php if ($existingGroup): ?>

            <div class="alert">
                You already belong to a thesis group.
                You cannot create another group.
            </div>

        <?php else: ?>

            <form method="POST">

                <div class="form-group">

                    <label>Group Name</label>

                    <input type="text"
                           name="group_name"
                           maxlength="100"
                           value="<?= e($_POST['group_name'] ?? '') ?>"
                           placeholder="Enter your group name"
                           required>

                </div>

                <div class="form-group">

                    <label>Research Area</label>

                    <input type="text"
                           name="research_area"
                           value="<?= e($_POST['research_area'] ?? '') ?>"
                           placeholder="e.g. Artificial Intelligence"
                           required>

                </div>

                <div class="form-group">

                    <label>Academic Year</label>

                    <input type="text"
                           name="academic_year"
                           value="<?= e($_POST['academic_year'] ?? '') ?>"
                           placeholder="e.g. 2026-2027"
                           required>

                </div>

                <div class="form-group">

                    <label>Semester</label>

                    <select name="semester" required>

                        <option value="">Select Semester</option>

                        <option value="Semester 1"
                            <?= ($_POST['semester'] ?? '') === 'Semester 1' ? 'selected' : '' ?>>
                            Semester 1
                        </option>

                        <option value="Semester 2"
                            <?= ($_POST['semester'] ?? '') === 'Semester 2' ? 'selected' : '' ?>>
                            Semester 2
                        </option>

                    </select>

                </div>

                <h3>Select Your Three Group Members</h3>

                <p>
                    <strong>Group Leader:</strong>
                    You (Automatically Assigned)
                </p>

                <div class="form-group">

                    <label>Choose 3 Students</label>

                    <?php if ($students->num_rows > 0): ?>

                        <?php while ($student = $students->fetch_assoc()): ?>

                            <div style="margin:12px 0;">

                                <label style="font-weight:normal;">

                                    <input type="checkbox"
                                           name="members[]"
                                           value="<?= e($student['user_id']) ?>"
                                           style="width:auto;"
                                           <?= in_array(
                                               (string)$student['user_id'],
                                               $_POST['members'] ?? [],
                                               true
                                           ) ? 'checked' : '' ?>>

                                    <?= e(
                                        $student['first_name'] . ' ' .
                                        $student['last_name']
                                    ) ?>

                                    (<?= e($student['username']) ?>)

                                </label>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <p>No available students found.</p>

                    <?php endif; ?>

                </div>

                <button type="submit"
                        class="btn btn-primary"
                        <?= $students->num_rows < 3 ? 'disabled' : '' ?>>

                    Create Thesis Group

                </button>

            </form>

        <?php endif; ?>

    </section>

</main>

<footer>

    <p>
        &copy; <?= date('Y') ?>
        University Thesis Management System
    </p>

</footer>

</body>
</html>