<?php

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireRole('admin');

// Retrieve users
$sql = "SELECT user_id, first_name, last_name, username,
               email, phone, profile_picture,
               user_type, status, created_at
        FROM users
        ORDER BY user_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Database error: " . $conn->error);
}

$total_users = $result->num_rows;

$message = '';
$message_type = 'success';

if (isset($_GET['msg'])) {

    $messages = [
        'deleted' => 'User deleted successfully!',
        'self_delete' => 'You cannot delete your own account.',
        'not_found' => 'User was not found.',
        'invalid' => 'Invalid user ID.',
        'delete_failed' => 'Qofkan lama tirtiri karo, sababtoo ah koox ama files ayaa ku xiran. Halkii aad ka tirtiri lahayd, status-kiisa ka dhig Not Active.'
    ];

    if (isset($messages[$_GET['msg']])) {
        $message = $messages[$_GET['msg']];

        if ($_GET['msg'] !== 'deleted') {
            $message_type = 'error';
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

    <title>Manage Users | UTMS</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <style>

        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .users-count {
            background: #f1f5f9;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .users-table th,
        .users-table td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }

        .users-table th {
            background: #f8fafc;
            color: #334155;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background: #e2e8f0;
        }

        .avatar-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #334155;
        }

        .role-badge,
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .role-admin {
            background: #ede9fe;
            color: #6d28d9;
        }

        .role-supervisor {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .role-student {
            background: #fef3c7;
            color: #92400e;
        }

        .status-active {
            background: #dcfce7;
            color: #166534;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .action-buttons a,
        .action-buttons button {
            padding: 7px 11px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            font-size: 12px;
        }

        .edit-btn {
            background: #2563eb;
            color: white;
        }

        .delete-btn {
            background: #dc2626;
            color: white;
        }

        .view-btn {
            background: #e2e8f0;
            color: #1e293b;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .add-user-btn {
            background: #2563eb;
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
        }

    </style>

</head>

<body>

<header>

    <h1>University Thesis Management System</h1>

    <p>Admin: <?= e($_SESSION['username']) ?></p>

</header>

<nav>

    <a href="dashboard.php">Dashboard</a>

    <a href="users.php">Manage Users</a>

    <a href="add-user.php">Add User</a>

    <a href="../work.php">Thesis Work</a> <a href="../profile.php">Profile</a> <a href="../auth/logout.php">Logout</a>

</nav>

<main class="container">

    <div class="users-header">

        <div>
            <h2>User Management</h2>
            <p>Manage all registered system users.</p>
        </div>

        <a href="add-user.php" class="add-user-btn">
            + Add New User
        </a>

    </div>

    <?php if ($message): ?>

        <div class="<?= $message_type === 'success'
            ? 'alert-success'
            : 'alert-error' ?>">

            <?= e($message) ?>

        </div>

    <?php endif; ?>

    <div class="users-count">

        <strong>Total Registered Users:</strong>

        <?= $total_users ?>

    </div>

    <div class="table-wrapper">

        <table class="users-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>User</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if ($total_users > 0): ?>

                    <?php while ($user = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= e($user['user_id']) ?>
                            </td>

                            <td>

                                <div class="user-profile">

                                    <?php
                                    $picture = $user['profile_picture'];

                                    $picture_path = __DIR__ . '/../' . $picture;
                                    ?>

                                    <?php if (
                                        $picture &&
                                        $picture !== 'default.png' &&
                                        is_file($picture_path)
                                    ): ?>

                                        <img
                                            src="../<?= e($picture) ?>"
                                            alt="Profile"
                                            class="user-avatar"
                                        >

                                    <?php else: ?>

                                        <div class="user-avatar avatar-placeholder">

                                            <?= e(
                                                strtoupper(
                                                    substr($user['first_name'], 0, 1)
                                                )
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                    <div>

                                        <strong>
                                            <?= e(
                                                $user['first_name'] . ' ' .
                                                $user['last_name']
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small>
                                            <?= e($user['email'] ?? '') ?>
                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>
                                <?= e($user['username']) ?>
                            </td>

                            <td>
                                <?= e($user['phone'] ?? 'N/A') ?>
                            </td>

                            <td>

                                <span class="role-badge role-<?= e($user['user_type']) ?>">

                                    <?= e(ucfirst($user['user_type'])) ?>

                                </span>

                            </td>

                            <td>

                                <span class="status-badge status-<?= e($user['status']) ?>">

                                    <?= e(ucfirst($user['status'])) ?>

                                </span>

                            </td>

                            <td>
                                <?= e(date('d M Y', strtotime($user['created_at']))) ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a
                                        href="edit-user.php?id=<?= e($user['user_id']) ?>"
                                        class="edit-btn">

                                        Edit

                                    </a>

                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>

                                        <form
                                            method="POST"
                                            action="delete-user.php"
                                            onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= e($user['user_id']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="delete-btn">

                                                Delete

                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span>Current Admin</span>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8">
                            No registered users found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

<footer>

    <p>
        &copy; <?= date('Y') ?>
        University Thesis Management System
    </p>

</footer>

</body>

</html>