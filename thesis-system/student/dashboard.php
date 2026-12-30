<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('student');

$user_id = $_SESSION['user_id'];

// Student information
$stmt = $conn->prepare(
  "SELECT first_name, last_name, username, email, profile_picture
     FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
  die("Student account not found.");
}

// Get student's thesis group
$stmt = $conn->prepare(
  "SELECT
        t.thesis_id,
        t.group_name,
        t.research_area,
        t.academic_year,
        t.semester,
        t.group_status,
        t.thesis_status,
        t.defense_date,
        s.first_name AS supervisor_first,
        s.last_name AS supervisor_last
     FROM thesis_students ts
     INNER JOIN theses t ON ts.thesis_id = t.thesis_id
     LEFT JOIN users s ON t.supervisor_id = s.user_id
     WHERE ts.student_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$thesis = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get group members
$members = [];

if ($thesis) {

  $stmt = $conn->prepare(
    "SELECT u.first_name, u.last_name,
                u.username, ts.is_leader
         FROM thesis_students ts
         INNER JOIN users u ON ts.student_id = u.user_id
         WHERE ts.thesis_id = ?
         ORDER BY ts.member_no ASC"
  );

  $stmt->bind_param("i", $thesis['thesis_id']);
  $stmt->execute();

  $result = $stmt->get_result();

  while ($member = $result->fetch_assoc()) {
    $members[] = $member;
  }

  $stmt->close();
}

function studentStatus($status)
{
  return ucwords(str_replace('_', ' ', $status));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Student Dashboard | UTMS</title>

  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="student-page">

  <div class="student-layout">

    <aside class="student-sidebar">

      <h2>UTMS</h2>
      <p>Student Portal</p>

      <nav><a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> 
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="dashboard.php#my-thesis">My Thesis Group</a>
        <a href="dashboard.php#members">Group Members</a>
        <a href="dashboard.php#profile">My Profile</a>
      </nav>

      <a href="../auth/logout.php" class="student-logout">
        Logout
      </a>

    </aside>

    <main class="student-main">

      <header class="student-topbar">

        <div>
          <h2>Student Dashboard</h2>
          <p>University Thesis Management System</p>
        </div>

        <div class="student-profile">

          <div class="student-avatar">

            <?php
            $picture = $student['profile_picture'];
            $picturePath = '../uploads/' . $picture;

            if (
              !empty($picture) && $picture !== 'default.png'
              && file_exists(__DIR__ . '/../uploads/' . $picture)
            ):
              ?>

              <img src="<?= e($picturePath) ?>" alt="Student Profile">

            <?php else: ?>

              <?= e(strtoupper(substr($student['first_name'], 0, 1))) ?>

            <?php endif; ?>

          </div>

          <div class="student-profile-info">
            <strong>
              <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
            </strong>
            <small>Student</small>
          </div>

        </div>

      </header>

      <section class="student-welcome">

        <h1>
          Welcome back,
          <?= e($student['first_name']) ?>!
        </h1>

        <p>
          Manage your thesis activities and monitor your progress.
        </p>

      </section>

      <section class="student-cards">

        <div class="student-card">
          <span>Thesis Group</span>
          <h3><?= $thesis ? 'Assigned' : 'Not Assigned' ?></h3>
        </div>

        <div class="student-card">
          <span>Group Members</span>
          <h3><?= $thesis ? count($members) . ' / 4' : '0 / 4' ?></h3>
        </div>

        <div class="student-card">
          <span>Group Status</span>
          <h3>
            <?= $thesis
              ? e(studentStatus($thesis['group_status']))
              : 'No Group' ?>
          </h3>
        </div>

        <div class="student-card">
          <span>Thesis Progress</span>
          <h3>
            <?= $thesis
              ? e(studentStatus($thesis['thesis_status']))
              : 'Not Started' ?>
          </h3>
        </div>

      </section>

      <section class="student-panel" id="my-thesis">

        <h2>My Thesis Group</h2>

        <?php if ($thesis): ?>

          <div class="student-details">

            <p>
              <strong>Group Name:</strong>
              <?= e($thesis['group_name']) ?>
            </p>

            <p>
              <strong>Research Area:</strong>
              <?= e($thesis['research_area'] ?? 'Not specified') ?>
            </p>

            <p>
              <strong>Academic Year:</strong>
              <?= e($thesis['academic_year']) ?>
            </p>

            <p>
              <strong>Semester:</strong>
              <?= e($thesis['semester'] ?? 'N/A') ?>
            </p>

            <p>
              <strong>Group Status:</strong>
              <?= e(studentStatus($thesis['group_status'])) ?>
            </p>

            <p>
              <strong>Thesis Status:</strong>
              <?= e(studentStatus($thesis['thesis_status'])) ?>
            </p>

            <p>
              <strong>Supervisor:</strong>

              <?php if ($thesis['supervisor_first']): ?>

                <?= e(
                  $thesis['supervisor_first'] . ' ' .
                  $thesis['supervisor_last']
                ) ?>

              <?php else: ?>

                Not Assigned Yet

              <?php endif; ?>

            </p>

            <p>
              <strong>Defense Date:</strong>
              <?= e($thesis['defense_date'] ?? 'Not Scheduled') ?>
            </p>

          </div>

        <?php else: ?>

          <p>
            You have not been assigned to a thesis group yet.
            Please contact the administrator.
          </p>

        <?php endif; ?>

      </section>

      <section class="student-panel" id="members">

        <h2>Group Members</h2>

        <?php if (!empty($members)): ?>

          <div class="student-table-wrapper">

            <table class="student-table">

              <thead>
                <tr>
                  <th>#</th>
                  <th>Student Name</th>
                  <th>Username</th>
                  <th>Role</th>
                </tr>
              </thead>

              <tbody>

                <?php foreach ($members as $index => $member): ?>

                  <tr>
                    <td><?= $index + 1 ?></td>

                    <td>
                      <?= e(
                        $member['first_name'] . ' ' .
                        $member['last_name']
                      ) ?>
                    </td>

                    <td><?= e($member['username']) ?></td>

                    <td>
                      <?= $member['is_leader']
                        ? 'Group Leader'
                        : 'Member' ?>
                    </td>
                  </tr>

                <?php endforeach; ?>

              </tbody>

            </table>

          </div>

        <?php else: ?>

          <p>No group members available.</p>

        <?php endif; ?>

      </section>

      <section class="student-panel" id="profile">

        <h2>My Profile</h2>

        <p>
          <strong>Full Name:</strong>
          <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
        </p>

        <p>
          <strong>Username:</strong>
          <?= e($student['username']) ?>
        </p>

        <p>
          <strong>Email:</strong>
          <?= e($student['email'] ?? '') ?>
        </p>

      </section>

      <footer class="student-footer">
        &copy; <?= date('Y') ?> University Thesis Management System
      </footer>

    </main>

  </div>

</body>

</html>