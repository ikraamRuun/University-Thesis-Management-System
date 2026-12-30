<?php
// Bar charts built from live database counts
$charts = ['Users by role' => "SELECT user_type k, COUNT(*) n FROM users GROUP BY k", 'Group status' => "SELECT group_status k, COUNT(*) n FROM theses GROUP BY k", 'Thesis status' => "SELECT thesis_status k, COUNT(*) n FROM theses GROUP BY k", 'Review decisions' => "SELECT COALESCE(decision,'awaiting') k, COUNT(*) n FROM submissions LEFT JOIN reviews USING (submission_id) GROUP BY k"];
echo '<div class="charts">';
foreach ($charts as $name => $sql) {
    $rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    $max = max(array_column($rows, 'n') ?: [1]);
    echo "<article><h3>$name</h3>" . ($rows ? '' : '<p>No data yet.</p>');
    foreach ($rows as $r) echo '<p>' . e(str_replace('_', ' ', $r['k'])) . ': ' . (int) $r['n'] . '<span class="bar" style="width:' . round($r['n'] / $max * 100) . '%"></span></p>';
    echo '</article>';
}
echo '</div>';
