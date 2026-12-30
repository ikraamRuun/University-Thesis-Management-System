<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
requireLogin();

$me = (int) $_SESSION['user_id'];
$role = (string) $_SESSION['user_type'];
$where = [
    'admin' => '1=1',
    'supervisor' => 't.supervisor_id=' . $me,
    'student' => 't.thesis_id IN (SELECT thesis_id FROM thesis_students WHERE student_id=' . $me . ')',
][$role] ?? '1=0';
$mine = q("SELECT t.* FROM theses t WHERE $where ORDER BY t.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$byId = array_column($mine, null, 'thesis_id');
$error = '';

function workForm(int $tid, string $action, int $id = 0): void {
    echo '<form method="post" enctype="multipart/form-data" class="work-form">';
    echo '<input type="hidden" name="tid" value="' . $tid . '">';
    echo '<input type="hidden" name="do" value="' . e($action) . '">';
    echo '<input type="hidden" name="id" value="' . $id . '">';
}
function workNotifyMembers(int $tid, string $title, string $message): void {
    foreach (q("SELECT student_id FROM thesis_students WHERE thesis_id=?", [$tid]) as $member) {
        notifyUser((int)$member['student_id'], $title, $message, '/thesis-system/work.php');
    }
}
function workUploadError(?array $file, array $extensions, int $maxBytes): string {
    if (!$file || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return 'Choose a file and try uploading again.';
    if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) return 'The selected file is empty or exceeds the allowed file size.';
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensions, true)) return 'The file type is not supported.';
    if (!is_uploaded_file($file['tmp_name'])) return 'The uploaded file could not be verified.';
    $head = file_get_contents($file['tmp_name'], false, null, 0, 4);
    $valid = ($ext === 'pdf' && $head === '%PDF') || (in_array($ext, ['docx','pptx'], true) && str_starts_with((string)$head, 'PK'));
    return $valid ? '' : 'The file content does not match its extension. Please choose a valid document.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid = (int)($_POST['tid'] ?? 0);
    $t = $byId[$tid] ?? null;
    $action = (string)($_POST['do'] ?? '');
    $recordId = (int)($_POST['id'] ?? 0);
    $comment = trim((string)($_POST['text'] ?? ''));
    if (!$t) { http_response_code(403); exit('Access denied.'); }

    if ($action === 'upload' && $role === 'student') {
        $topicApproved = q("SELECT 1 FROM topic_proposals WHERE thesis_id=? AND proposal_status='approved'", [$tid])->num_rows > 0;
        if (!in_array($t['group_status'], ['approved','assigned'], true)) $error = 'Your group must be approved before uploading the thesis.';
        elseif (!$topicApproved) $error = 'Your topic proposal must be approved before uploading the thesis.';
        elseif ($t['thesis_status'] === 'completed') $error = 'This thesis is already completed.';
        else {
            $file = $_FILES['doc'] ?? null;
            $error = workUploadError($file, ['pdf','docx'], 10 * 1024 * 1024);
            if ($error === '') {
                $dir = __DIR__ . '/uploads/theses';
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) $error = 'Upload folder could not be created.';
                else {
                    $stored = bin2hex(random_bytes(16)) . '.' . strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
                        $next = (int)(q("SELECT COALESCE(MAX(version_number),0)+1 AS n FROM submissions WHERE thesis_id=?", [$tid])->fetch_assoc()['n'] ?? 1);
                        q("INSERT INTO submissions (thesis_id,version_number,uploaded_by,file_name,file_path) VALUES (?,?,?,?,?)", [$tid,$next,$me,mb_substr(basename((string)$file['name']),0,255),$stored]);
                        q("UPDATE theses SET thesis_status='in_progress' WHERE thesis_id=? AND thesis_status='not_started'", [$tid]);
                        if (!empty($t['supervisor_id'])) notifyUser((int)$t['supervisor_id'], 'New thesis submission', 'A student group uploaded thesis version ' . $next . ' for your review.', '/thesis-system/work.php');
                        redirect('work.php?uploaded=1');
                    }
                    $error = 'The uploaded file could not be saved. Check uploads/theses folder permissions.';
                }
            }
        }
    } elseif ($action === 'defense_upload' && $role === 'student') {
        if ($t['thesis_status'] !== 'ready_for_defense') $error = 'You can upload defense materials after the supervisor approves your thesis submission.';
        else {
            $file = $_FILES['doc'] ?? null;
            $error = workUploadError($file, ['pdf','pptx','docx'], 20 * 1024 * 1024);
            if ($error === '') {
                $dir = __DIR__ . '/uploads/theses';
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) $error = 'Upload folder could not be created.';
                else {
                    $stored = 'def_' . bin2hex(random_bytes(16)) . '.' . strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
                        q("INSERT INTO defense_files (thesis_id,uploaded_by,file_name,file_path) VALUES (?,?,?,?)", [$tid,$me,mb_substr(basename((string)$file['name']),0,255),$stored]);
                        if (!empty($t['supervisor_id'])) notifyUser((int)$t['supervisor_id'], 'Defense file needs review', 'A group uploaded new defense material. Please review it in Thesis Work & Defense.', '/thesis-system/work.php');
                        redirect('work.php?defense_uploaded=1');
                    }
                    $error = 'The defense file could not be saved. Check uploads/theses folder permissions.';
                }
            }
        }
    } elseif ($action === 'review' && $role === 'supervisor') {
        $decision = (string)($_POST['choice'] ?? '');
        if (!in_array($decision, ['approved','revision_required','rejected'], true)) $error = 'Select a valid thesis review decision.';
        elseif (!q("SELECT 1 FROM submissions WHERE submission_id=? AND thesis_id=?", [$recordId,$tid])->num_rows) $error = 'The thesis submission was not found.';
        elseif ($comment === '' && $decision !== 'approved') $error = 'Please write feedback when requesting changes or rejecting a submission.';
        else {
            q("INSERT INTO reviews (submission_id,reviewer_id,decision,comments) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reviewer_id=VALUES(reviewer_id),decision=VALUES(decision),comments=VALUES(comments),reviewed_at=NOW()", [$recordId,$me,$decision,$comment]);
            q("UPDATE theses SET thesis_status=? WHERE thesis_id=? AND thesis_status<>'completed'", [$decision === 'approved' ? 'ready_for_defense' : 'in_progress', $tid]);
            workNotifyMembers($tid, 'Thesis submission reviewed', 'Your thesis version review decision is: ' . str_replace('_',' ',$decision) . ($comment ? '. Feedback: ' . $comment : ''));
            redirect('work.php?reviewed=1');
        }
    } elseif ($action === 'defense_review' && $role === 'supervisor') {
        $decision = (string)($_POST['choice'] ?? '');
        if (!in_array($decision, ['approved','revision_required','rejected'], true)) $error = 'Select a valid defense review decision.';
        elseif (!q("SELECT 1 FROM defense_files WHERE defense_file_id=? AND thesis_id=?", [$recordId,$tid])->num_rows) $error = 'The defense file was not found.';
        elseif ($comment === '' && $decision !== 'approved') $error = 'Please explain what the student must change.';
        else {
            q("UPDATE defense_files SET review_status=?, feedback=?, reviewed_by=?, reviewed_at=NOW() WHERE defense_file_id=? AND thesis_id=?", [$decision,$comment,$me,$recordId,$tid]);
            // The newest defense file decides: approved = Completed, otherwise back to Defense.
            $latest = q("SELECT review_status FROM defense_files WHERE thesis_id=? ORDER BY created_at DESC, defense_file_id DESC LIMIT 1", [$tid])->fetch_assoc();
            $done = $latest['review_status'] === 'approved';
            q("UPDATE theses SET thesis_status=? WHERE thesis_id=? AND thesis_status=? AND defense_outcome IS NULL", [$done ? 'completed' : 'ready_for_defense', $tid, $done ? 'ready_for_defense' : 'completed']);
            workNotifyMembers($tid, 'Defense material reviewed', 'Your defense file review decision is: ' . str_replace('_',' ',$decision) . ($comment ? '. Supervisor feedback: ' . $comment : ''));
            redirect('work.php?defense_reviewed=1');
        }
    } elseif ($action === 'defense' && $role === 'admin') {
        $choice = (string)($_POST['choice'] ?? '');
        $date = (string)($_POST['date'] ?? '');
        $when = $date !== '' ? strtotime($date) : false;
        $latestDefense = q("SELECT review_status FROM defense_files WHERE thesis_id=? ORDER BY created_at DESC, defense_file_id DESC LIMIT 1", [$tid])->fetch_assoc();
        $approvedDefense = $latestDefense && $latestDefense['review_status'] === 'approved';
        if (!in_array($t['thesis_status'], ['ready_for_defense','completed'], true) || !$approvedDefense) $error = 'The thesis and latest defense file must be approved before recording the final result.';
        elseif (!in_array($choice, ['passed','failed'], true) || $when === false) $error = 'Enter a valid defense date and select Passed or Failed.';
        else {
            $newStatus = $choice === 'passed' ? 'completed' : 'ready_for_defense';
            q("UPDATE theses SET defense_date=?, defense_outcome=?, defense_remarks=?, thesis_status=? WHERE thesis_id=?", [date('Y-m-d H:i:s',$when),$choice,$comment,$newStatus,$tid]);
            workNotifyMembers($tid, 'Final defense result recorded', 'Your defense result is: ' . ucfirst($choice) . ($comment ? '. Remarks: ' . $comment : '') . ($choice === 'passed' ? '. Congratulations! Your thesis is now marked Completed.' : '. Please follow the committee feedback.'));
            redirect('work.php?defense_saved=1');
        }
    } else { http_response_code(403); exit('Action not allowed.'); }
}

page_top('Thesis Work & Defense', app_links());
echo '<main class="work-page">';
echo '<section class="work-hero"><div><span class="work-eyebrow">UTMS • ACADEMIC WORKFLOW</span><h2>Thesis Work &amp; Defense</h2><p>Manage thesis submissions, supervisor feedback, defense materials and final results in one place.</p></div><div class="work-hero-mark">✦</div></section>';
foreach (['uploaded'=>'Thesis document uploaded successfully.','defense_uploaded'=>'Defense file uploaded successfully.','reviewed'=>'Thesis review saved and students notified.','defense_reviewed'=>'Defense review saved and students notified.','defense_saved'=>'Final defense result saved and students notified.'] as $key=>$message) if (isset($_GET[$key])) echo '<div class="work-alert work-alert-success">✓ ' . e($message) . '</div>';
if ($error !== '') echo '<div class="work-alert work-alert-error">' . e($error) . '</div>';
if (!$mine) echo '<section class="work-empty"><div class="work-empty-icon">▤</div><h3>No thesis groups found</h3><p>There are no thesis groups available for your account yet.</p></section>';

foreach ($mine as $t) {
    $tid = (int)$t['thesis_id'];
    $topicApproved = q("SELECT 1 FROM topic_proposals WHERE thesis_id=? AND proposal_status='approved'", [$tid])->num_rows > 0;
    $statusClass = preg_replace('/[^a-z_]/','', (string)$t['thesis_status']);
    echo '<section class="work-card"><div class="work-card-head"><div><span class="work-eyebrow">THESIS GROUP</span><h3>' . e($t['group_name']) . '</h3><p>Academic year: ' . e($t['academic_year']) . ' · Group status: ' . e(ucfirst((string)$t['group_status'])) . '</p></div><div class="work-statuses"><span class="work-pill ' . ($topicApproved ? 'is-approved' : 'is-pending') . '">' . ($topicApproved ? '✓ Topic approved' : '◷ Topic pending') . '</span><span class="work-pill status-' . e($statusClass) . '">' . e(ucwords(str_replace('_',' ',$t['thesis_status']))) . '</span></div></div>';

    echo '<div class="work-section"><div class="work-section-title"><span class="work-number">01</span><div><h4>Thesis submissions</h4><p>Upload a thesis document or review submitted versions.</p></div></div>';
    $subs = q("SELECT s.*, r.decision, r.comments, r.reviewed_at FROM submissions s LEFT JOIN reviews r USING(submission_id) WHERE s.thesis_id=? ORDER BY s.version_number DESC", [$tid]);
    if (!$subs->num_rows) echo '<p class="work-muted">No thesis documents uploaded yet.</p>';
    foreach ($subs as $s) {
        $status = $s['decision'] ? str_replace('_',' ',$s['decision']) : 'Awaiting supervisor review';
        echo '<div class="work-file"><div class="work-file-icon">PDF</div><div class="work-file-info"><strong>Version ' . (int)$s['version_number'] . ' · ' . e($s['file_name']) . '</strong><small>' . e($s['uploaded_at']) . ' · ' . e(ucwords($status)) . '</small>';
        if (!empty($s['comments'])) echo '<p class="work-feedback"><b>Supervisor feedback:</b> ' . nl2br(e($s['comments'])) . '</p>';
        echo '</div><a class="work-download" href="download.php?id=' . (int)$s['submission_id'] . '">Download <span>↓</span></a></div>';
        if ($role === 'supervisor') {
            workForm($tid,'review',(int)$s['submission_id']);
            echo '<div class="work-review-form"><label>Review decision<select name="choice"><option value="approved">Approve thesis</option><option value="revision_required">Request revision</option><option value="rejected">Reject submission</option></select></label><label>Feedback<textarea name="text" placeholder="Write clear feedback for the student group"></textarea></label><button class="work-button" type="submit">Save thesis review</button></div></form>';
        }
    }
    if ($role === 'student' && $topicApproved && in_array($t['group_status'],['approved','assigned'],true) && $t['thesis_status'] !== 'completed') {
        workForm($tid,'upload');
        echo '<div class="work-upload-form"><label>Thesis document <span>PDF or DOCX · Maximum 10 MB</span><input type="file" name="doc" accept=".pdf,.docx" required></label><button class="work-button" type="submit">↑ Upload thesis / revised version</button></div></form>';
    }
    echo '</div>';

    echo '<div class="work-section"><div class="work-section-title"><span class="work-number">02</span><div><h4>Defense materials</h4><p>Presentation files and supervisor review decisions.</p></div></div>';
    $defenseFilesSql = "
        SELECT d.*,
               u.first_name,
               u.last_name,
               rv.first_name AS reviewer_first,
               rv.last_name AS reviewer_last
        FROM defense_files d
        JOIN users u ON u.user_id = d.uploaded_by
        LEFT JOIN users rv ON rv.user_id = d.reviewed_by
        WHERE d.thesis_id = ?
        ORDER BY d.created_at DESC, d.defense_file_id DESC
    ";
    $dfs = q($defenseFilesSql, [$tid]);
    if (!$dfs->num_rows) echo '<p class="work-muted">No defense files uploaded yet.</p>';
    foreach ($dfs as $df) {
        $reviewStatus = $df['review_status'] ?: 'pending';
        echo '<div class="work-file"><div class="work-file-icon work-file-icon-defense">DEF</div><div class="work-file-info"><strong>' . e($df['file_name']) . '</strong><small>Uploaded by ' . e($df['first_name'] . ' ' . $df['last_name']) . ' · ' . e($df['created_at']) . ' · <b>' . e(ucwords(str_replace('_',' ',$reviewStatus))) . '</b></small>';
        if (!empty($df['feedback'])) echo '<p class="work-feedback"><b>Supervisor feedback:</b> ' . nl2br(e($df['feedback'])) . '</p>';
        if (!empty($df['reviewer_first'])) echo '<small>Reviewed by ' . e($df['reviewer_first'] . ' ' . $df['reviewer_last']) . '</small>';
        echo '</div><a class="work-download" href="download.php?defense=' . (int)$df['defense_file_id'] . '">Download <span>↓</span></a></div>';
        if ($role === 'supervisor') {
            workForm($tid,'defense_review',(int)$df['defense_file_id']);
            echo '<div class="work-review-form"><label>Defense file decision<select name="choice"><option value="approved">Approve defense file</option><option value="revision_required">Request changes</option><option value="rejected">Reject file</option></select></label><label>Feedback<textarea name="text" placeholder="Explain what is acceptable or what needs correction"></textarea></label><button class="work-button" type="submit">Save defense review</button></div></form>';
        }
    }
    if ($role === 'student' && $t['thesis_status'] === 'ready_for_defense') {
        workForm($tid,'defense_upload');
        echo '<div class="work-upload-form"><label>Defense presentation / document <span>PDF, PPTX or DOCX · Maximum 20 MB</span><input type="file" name="doc" accept=".pdf,.pptx,.docx" required></label><button class="work-button work-button-secondary" type="submit">↑ Upload / resubmit defense file</button></div></form>';
    }
    echo '</div>';

    if ($role === 'admin') {
        $latestDefense = q("SELECT review_status FROM defense_files WHERE thesis_id=? ORDER BY created_at DESC, defense_file_id DESC LIMIT 1", [$tid])->fetch_assoc();
        $approvedDefense = $latestDefense && $latestDefense['review_status'] === 'approved';
        echo '<div class="work-section"><div class="work-section-title"><span class="work-number">03</span><div><h4>Final defense result</h4><p>Record the official committee outcome after approvals.</p></div></div>';
        if (in_array($t['thesis_status'], ['ready_for_defense','completed'], true) && $approvedDefense) {
            workForm($tid,'defense');
            $dateValue = !empty($t['defense_date']) ? date('Y-m-d\\TH:i',strtotime($t['defense_date'])) : '';
            echo '<div class="work-review-form"><label>Defense date and time<input type="datetime-local" name="date" value="' . e($dateValue) . '" required></label><label>Final result<select name="choice"><option value="passed">Passed</option><option value="failed">Failed</option></select></label><label>Committee remarks<textarea name="text" placeholder="Optional defense remarks"></textarea></label><button class="work-button" type="submit">Save final result</button></div></form>';
        } elseif (empty($t['defense_outcome'])) echo '<p class="work-muted">Waiting for supervisor approval of the thesis and the latest defense file before the final result can be recorded.</p>';
        if (!empty($t['defense_outcome'])) echo '<p class="work-result">Recorded result: <b>' . e(ucfirst($t['defense_outcome'])) . '</b> · ' . e((string)$t['defense_date']) . '</p>';
        echo '</div>';
    }
    echo '</section>';
}
echo '</main>';
page_bottom();