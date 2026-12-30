<?php
// ==========================================
// SHARED HEADER AND FOOTER
// ==========================================

function page_top($title, $links = []) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title><?= e($title) ?> | UTMS</title>

        <link rel="stylesheet" href="/thesis-system/assets/css/style.css">
    </head>

    <body>
        <header>
            <h1>University Thesis Management System</h1>
        </header>

        <nav>
            <?php foreach ($links as $text => $url): ?>
                <a href="<?= e($url) ?>">
                    <?= e($text) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="container ui">
    <?php
}

// ==========================================
// SHARED FOOTER
// ==========================================

function page_bottom() {
    echo '</div>';
    echo '<footer><p>&copy; ' . date('Y') . ' UTMS</p></footer>';
    echo '</body></html>';
}

// ==========================================
// DATABASE QUERY FUNCTION
// ==========================================

function q($sql, $params = []) {
    global $conn;

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException(
            'Database query preparation failed: ' . $conn->error
        );
    }

    $stmt->execute($params);

    return $stmt->get_result();
}

// ==========================================
// APPLICATION NAVIGATION
// ==========================================

function app_links($up = '') {

    $role = $_SESSION['user_type'] ?? '';

    $top = [
        'Dashboard' => ['⌂', "{$up}{$role}/dashboard.php"]
    ];

    $end = [
        'Notifications' => ['●', "{$up}notifications.php"],
        'Profile'       => ['☺', "{$up}profile.php"],
        'Logout'        => ['↩', "{$up}auth/logout.php"]
    ];

    $props = [
        'Topic Proposals' => ['▤', "{$up}proposals.php"]
    ];

    $menus = [

        'admin' => [
            'Users'        => ['👥', "{$up}admin/users.php"],
            'Theses'       => ['🎓', "{$up}admin/theses.php"],
            'Group members' => ['♙', "{$up}admin/thesis-students.php"]
        ] + $props + [
            'Defense & files' => ['✓', "{$up}work.php"],
            'Content'         => ['✎', "{$up}admin/content.php"],
            'Reports'         => ['▦', "{$up}admin/reports.php"]
        ],

        'supervisor' => $props + [
            'Review submissions' => ['✓', "{$up}work.php"]
        ],

        'student' => [
            'My group' => ['👥', "{$up}student/create-group.php"]
        ] + $props + [
            'Upload thesis' => ['⇪', "{$up}work.php"]
        ]
    ];

    $mid = $menus[$role] ?? [];

    return $top + $mid + $end;
}

// ==========================================
// STUDENT PROGRESS STEPS
// ==========================================

function student_steps() {

    $me = (int) ($_SESSION['user_id'] ?? 0);

    if ($me <= 0) {
        return '';
    }

    // Get student's thesis
    $t = q(
        "SELECT t.*
         FROM theses t
         JOIN thesis_students s USING (thesis_id)
         WHERE s.student_id = ?
         LIMIT 1",
        [$me]
    )->fetch_assoc();

    // Student has not joined an approved thesis group yet
    if (!$t) {

        return '
        <article class="steps">
            <div class="now">
                <i>1</i> Group
            </div>
        </article>

        <article>
            <h3>Next step: Create your group</h3>
            <a class="btn" href="/thesis-system/student/create-group.php">
                Continue
            </a>
        </article>';
    }

    $id = (int) $t['thesis_id'];

    // Check whether a record exists
    $has = function ($sql) use ($id) {
        return q($sql, [$id])->num_rows > 0;
    };

    // Check completed steps
    $done = [

        'Group' => in_array(
            $t['group_status'] ?? '',
            ['approved', 'assigned'],
            true
        ),

        'Topic' => $has(
            "SELECT 1
             FROM topic_proposals
             WHERE thesis_id = ?
             AND proposal_status = 'approved'"
        ),

        'Supervisor' => !empty($t['supervisor_id']),

        'Submissions' => $has(
            "SELECT 1
             FROM submissions s
             JOIN reviews r USING (submission_id)
             WHERE s.thesis_id = ?
             AND r.decision = 'approved'"
        ),

        'Defense' => ($t['thesis_status'] ?? '') === 'completed',

        'Completed' => ($t['thesis_status'] ?? '') === 'completed'
    ];

    // Find the next incomplete step
    $next = array_search(false, $done, true);

    // Build progress bar
    $html = '<article class="steps">';

    $n = 0;

    foreach ($done as $name => $ok) {

        $n++;

        $class = $ok
            ? 'ok'
            : ($name === $next ? 'now' : '');

        $icon = $ok ? '✓' : $n;

        $html .= '
            <div class="' . $class . '">
                <i>' . $icon . '</i>
                ' . e($name) . '
            </div>';
    }

    $html .= '</article>';

    // Next action for student
    $hints = [

        'Group' => [
            'Create your group and wait for approval',
            'student/create-group.php'
        ],

        'Topic' => [
            'Submit your topic proposal',
            'proposals.php'
        ],

        'Supervisor' => [
            'Wait for a supervisor to be assigned',
            'student/dashboard.php'
        ],

        'Submissions' => [
            'Upload your thesis and read feedback',
            'work.php'
        ],

        'Defense' => [
            'Prepare for your defense',
            'work.php'
        ]
    ];

    if ($next !== false && isset($hints[$next])) {

        [$message, $url] = $hints[$next];

        $html .= '
        <article>
            <h3>Next step: ' . e($message) . '</h3>

            <a class="btn" href="/thesis-system/' . e($url) . '">
                Continue
            </a>
        </article>';
    }

    return $html;
}