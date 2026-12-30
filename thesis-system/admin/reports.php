<?php
require '../includes/bootstrap.php';
require_once '../includes/layout.php';
requireRole('admin');
page_top('Reports', app_links('../'));
echo '<h2>Reports</h2><button class="btn btn-primary" onclick="print()">Print</button>';
require '../includes/charts.php';
echo '<table><tr><th>Group</th><th>Year</th><th>Supervisor</th><th>Members</th><th>Documents</th><th>Status</th></tr>';
foreach ($conn->query("SELECT t.group_name, t.academic_year, t.thesis_status, CONCAT(u.first_name,' ',u.last_name) sup, (SELECT COUNT(*) FROM thesis_students m WHERE m.thesis_id=t.thesis_id) m, (SELECT COUNT(*) FROM submissions s WHERE s.thesis_id=t.thesis_id) d FROM theses t LEFT JOIN users u ON u.user_id=t.supervisor_id") as $r) echo '<tr><td>' . implode('</td><td>', array_map('e', [$r['group_name'], $r['academic_year'], $r['sup'] ?? 'None', $r['m'], $r['d'], $r['thesis_status']])) . '</td></tr>';
echo '</table><h3>Recent activity</h3>';
foreach ($conn->query("SELECT description, created_at FROM activity_logs ORDER BY log_id DESC LIMIT 10") as $a) echo '<p>' . e($a['created_at'] . ' ' . $a['description']) . '</p>';
page_bottom();
