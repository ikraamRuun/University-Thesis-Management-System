<?php
require '../includes/bootstrap.php';
require_once '../includes/layout.php';
requireRole('supervisor');
$me = (int) $_SESSION['user_id'];
$states = ['not_started', 'in_progress', 'ready_for_defense'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['status'] ?? '', $states, true)) {
    // supervisor_id check stops access to other groups
    $q = $conn->prepare("UPDATE theses SET thesis_status=? WHERE thesis_id=? AND supervisor_id=?");
    $q->execute([$_POST['status'], (int) ($_POST['id'] ?? 0), $me]);
    redirect('dashboard.php');
}
page_top('Supervisor', app_links('../'));
$n = fn($w) => (int) $conn->query("SELECT COUNT(*) FROM $w")->fetch_row()[0];
$mine = "submissions s JOIN theses t USING (thesis_id) LEFT JOIN reviews r USING (submission_id) WHERE t.supervisor_id=$me AND";
echo '<h2>Welcome, ' . e($_SESSION['username']) . '</h2><div class="stats">';
foreach (['My theses' => $n("theses WHERE supervisor_id=$me"), 'Pending reviews' => $n("$mine r.review_id IS NULL"), 'Approved' => $n("$mine r.decision='approved'")] as $k => $v) echo "<article><strong>$v</strong>$k</article>";
echo '</div><article><h3>Pending reviews</h3><table><tr><th>Group</th><th>File</th><th>Action</th></tr>';
foreach ($conn->query("SELECT t.group_name, s.file_name FROM $mine r.review_id IS NULL") as $p) echo '<tr><td>' . e($p['group_name']) . '</td><td>' . e($p['file_name']) . '</td><td><a class="btn" href="../work.php">Review</a></td></tr>';
echo '</table></article>';
echo '<h2>My assigned groups</h2>';
$groups = $conn->query("SELECT * FROM theses WHERE supervisor_id=$me");
if (!$groups->num_rows) echo '<p>No groups assigned yet.</p>';
foreach ($groups as $g): ?>
<article><h3><?= e($g['group_name']) ?></h3><p><?= e($g['research_area']) ?> · <?= e($g['academic_year']) ?></p><ul>
<?php foreach ($conn->query("SELECT u.first_name, u.last_name, s.is_leader FROM thesis_students s JOIN users u ON u.user_id=s.student_id WHERE s.thesis_id=" . (int) $g['thesis_id']) as $m): ?>
<li><?= e($m['first_name'] . ' ' . $m['last_name']) ?><?= $m['is_leader'] ? ' (Leader)' : '' ?></li><?php endforeach; ?></ul>
<form method="POST"><input type="hidden" name="id" value="<?= (int) $g['thesis_id'] ?>"><select name="status">
<?php foreach ($states as $s): ?><option value="<?= $s ?>" <?= $s === $g['thesis_status'] ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?>
</select><button class="btn btn-primary">Update status</button></form></article>
<?php endforeach;
echo '<h2>Announcements</h2>';
foreach ($conn->query("SELECT title, message FROM announcements WHERE status='published' AND target_role IN ('all','supervisor')") as $a) echo '<article><h4>' . e($a['title']) . '</h4><p>' . e($a['message']) . '</p></article>';
page_bottom();
