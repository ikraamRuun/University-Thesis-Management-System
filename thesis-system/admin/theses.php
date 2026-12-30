<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

// Retrieve thesis groups and supervisor names
$sql = "SELECT
            t.thesis_id,
            t.group_name,
            t.research_area,
            t.academic_year,
            t.semester,
            t.group_status,
            t.thesis_status,
            t.defense_date,
            u.first_name,
            u.last_name
        FROM theses t
        LEFT JOIN users u
            ON t.supervisor_id = u.user_id
        ORDER BY t.thesis_id DESC";

$result = $conn->query($sql);

if (!$result) {
  die("Database error: " . $conn->error);
}

$totalTheses = $result->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">

  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Manage Theses | UTMS</title>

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

    <h2>Thesis Management</h2>

    <p>Manage all registered thesis groups and their progress.</p>

    <div style="margin:20px 0;">

      

    </div>

    <h3>Registered Thesis Groups</h3>

    <div style="overflow-x:auto;">

      <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
          <tr>
            <th>ID</th>
            <th>Group Name</th>
            <th>Research Area</th>
            <th>Academic Year</th>
            <th>Semester</th>
            <th>Supervisor</th>
            <th>Group Status</th>
            <th>Thesis Status</th>
            <th>Defense Date</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>

          <?php if ($totalTheses > 0): ?>

            <?php while ($thesis = $result->fetch_assoc()): ?>

              <tr>

                <td>
                  <?= e($thesis['thesis_id']) ?>
                </td>

                <td>
                  <?= e($thesis['group_name']) ?>
                </td>

                <td>
                  <?= e($thesis['research_area'] ?? 'Not specified') ?>
                </td>

                <td>
                  <?= e($thesis['academic_year']) ?>
                </td>

                <td>
                  <?= e($thesis['semester'] ?? 'N/A') ?>
                </td>

                <td>
                  <?php
                  if ($thesis['first_name']) {
                    echo e(
                      $thesis['first_name'] . ' ' .
                      $thesis['last_name']
                    );
                  } else {
                    echo 'Not Assigned';
                  }
                  ?>
                </td>

                <td>
                  <?= e(ucwords(str_replace('_', ' ', $thesis['group_status']))) ?>
                </td>

                <td>
                  <?= e(ucwords(str_replace('_', ' ', $thesis['thesis_status']))) ?>
                </td>

                <td>
                  <?= e($thesis['defense_date'] ?? 'Not scheduled') ?>
                </td>

                
                <td>

                  <a href="edit-thesis.php?id=<?= e($thesis['thesis_id']) ?>" class="btn btn-primary">
                    Edit
                  </a>

                  <form method="POST" action="delete-thesis.php" style="display:inline;"
                    onsubmit="return confirm('Are you sure you want to delete this thesis group?');">

                    <input type="hidden" name="thesis_id" value="<?= e($thesis['thesis_id']) ?>">

                    <button type="submit" class="btn btn-danger">
                      Delete
                    </button>

                  </form>

                </td>

              </tr>

            <?php endwhile; ?>

          <?php else: ?>

            <tr>
              <td colspan="10" style="text-align:center;">
                No thesis groups found.
              </td>
            </tr>

          <?php endif; ?>

        </tbody>

      </table>

    </div>

    <p>
      Total Thesis Groups:
      <strong><?= e($totalTheses) ?></strong>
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