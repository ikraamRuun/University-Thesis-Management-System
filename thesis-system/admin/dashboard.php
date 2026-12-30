<?php
require '../includes/bootstrap.php';
requireRole('admin');
$one = fn($sql) => (int) $conn->query($sql)->fetch_row()[0];
$stats = [
    'Total users' => $one("SELECT COUNT(*) FROM users"),
    'Thesis groups' => $one("SELECT COUNT(*) FROM theses"),
    'Pending group requests' => $one("SELECT COUNT(*) FROM theses WHERE group_status='pending'"),
    'Pending proposals' => $one("SELECT COUNT(*) FROM topic_proposals WHERE proposal_status='pending'")
];
$unread = $one("SELECT COUNT(*) FROM notifications WHERE user_id=" . (int)$_SESSION['user_id'] . " AND is_read=0");
$pending = $conn->query("SELECT t.thesis_id,t.group_name,t.research_area,t.academic_year,t.semester,t.created_at,u.first_name,u.last_name
    FROM theses t
    LEFT JOIN thesis_students ts ON ts.thesis_id=t.thesis_id AND ts.is_leader=1
    LEFT JOIN users u ON u.user_id=ts.student_id
    WHERE t.group_status='pending'
    ORDER BY t.created_at DESC");
page_top('Dashboard', []);
echo '<div class="page-heading"><div><h2>Welcome, ' . e($_SESSION['username']) . '</h2><p>Review new group requests and manage thesis activities.</p></div><a class="btn" href="../notifications.php">Notifications (' . $unread . ' unread)</a></div>';
echo '<div class="stats">';
foreach ($stats as $k => $v) echo '<article><strong>' . $v . '</strong>' . e($k) . '</article>';
echo '</div>';
echo '<article><div class="section-head"><div><h3>Pending group requests</h3><p>New student groups waiting for administrator approval.</p></div><a class="btn btn-light" href="theses.php">Manage all groups</a></div>';
if ($pending && $pending->num_rows) {
    echo '<div class="table-wrap"><table><thead><tr><th>Group</th><th>Research area</th><th>Group leader</th><th>Academic year</th><th>Submitted</th><th>Action</th></tr></thead><tbody>';
    while ($r = $pending->fetch_assoc()) {
        $leader = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: 'Not available';
        echo '<tr><td>' . e($r['group_name']) . '</td><td>' . e($r['research_area']) . '</td><td>' . e($leader) . '</td><td>' . e($r['academic_year']) . ' / ' . e($r['semester']) . '</td><td>' . e($r['created_at']) . '</td><td><a class="btn btn-primary" href="edit-thesis.php?id=' . (int)$r['thesis_id'] . '">Review request</a></td></tr>';
    }
    echo '</tbody></table></div>';
} else {
    echo '<p class="empty-state">There are no pending group requests.</p>';
}
echo '</article>';
page_bottom();
