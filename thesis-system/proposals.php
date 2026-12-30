<?php
// Topic proposal management for students, administrators and supervisors.
require __DIR__ . '/includes/bootstrap.php';
requireLogin();

$me = (int) $_SESSION['user_id'];
$role = $_SESSION['user_type'];
$fields = [
    'title' => 'Proposal title',
    'research_area' => 'Research area',
    'problem_statement' => 'Problem statement',
    'objectives' => 'Objectives',
    'methodology' => 'Proposed methodology',
    'abstract' => 'Description / abstract'
];
$where = [
    'admin' => '1=1',
    'supervisor' => 't.supervisor_id=' . $me,
    'student' => 't.thesis_id IN (SELECT thesis_id FROM thesis_students WHERE student_id=' . $me . ')'
][$role] ?? '1=0';

$group = null;
if ($role === 'student') {
    $group = q("SELECT t.*, ts.is_leader
                FROM theses t JOIN thesis_students ts USING(thesis_id)
                WHERE ts.student_id=? LIMIT 1", [$me])->fetch_assoc();
}
$canManage = $role === 'student' && $group
    && !empty($group['is_leader'])
    && in_array($group['group_status'], ['approved', 'assigned'], true);
$msg = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $note = trim($_POST['note'] ?? '');

    if ($role === 'student' && $canManage && $action === 'save_proposal') {
        $values = [];
        foreach ($fields as $key => $label) $values[$key] = trim($_POST[$key] ?? '');
        foreach ($values as $key => $value) {
            if ($value === '') $msg = 'Please complete every field.';
        }
        if (!$msg && (mb_strlen($values['title']) > 255 || mb_strlen($values['research_area']) > 100)) {
            $msg = 'The proposal title must be 255 characters or fewer and research area 100 characters or fewer.';
        }

        if (!$msg && $id > 0) {
            // A group leader may edit only their own group's pending/rejected proposal.
            $owned = q("SELECT p.proposal_id, p.proposal_status
                        FROM topic_proposals p
                        JOIN thesis_students ts ON ts.thesis_id=p.thesis_id
                        WHERE p.proposal_id=? AND p.thesis_id=? AND ts.student_id=?
                          AND ts.is_leader=1 AND p.proposal_status IN ('pending','rejected')
                        LIMIT 1", [$id, $group['thesis_id'], $me])->fetch_assoc();
            if (!$owned) {
                $msg = 'This proposal cannot be edited. Approved proposals are locked.';
            } else {
                q("UPDATE topic_proposals
                   SET title=?, research_area=?, problem_statement=?, objectives=?, methodology=?, abstract=?,
                       proposal_status='pending', feedback=NULL, reviewed_by=NULL, reviewed_at=NULL
                   WHERE proposal_id=?",
                   [$values['title'], $values['research_area'], $values['problem_statement'], $values['objectives'], $values['methodology'], $values['abstract'], $id]);
                notifyRole('admin', 'Topic proposal updated', 'A group updated/resubmitted its topic proposal: ' . $values['title'], '/thesis-system/proposals.php');
            }
        } elseif (!$msg) {
            $existing = q("SELECT proposal_id, proposal_status FROM topic_proposals
                           WHERE thesis_id=? ORDER BY revision_no DESC LIMIT 1", [$group['thesis_id']])->fetch_assoc();
            if ($existing && $existing['proposal_status'] !== 'rejected') {
                $msg = 'Your group already has a pending or approved proposal. Edit the pending proposal or wait for the admin decision.';
            } else {
                $nextRevision = (int) (q("SELECT COALESCE(MAX(revision_no),0)+1 AS next_revision FROM topic_proposals WHERE thesis_id=?", [$group['thesis_id']])->fetch_assoc()['next_revision'] ?? 1);
                q("INSERT INTO topic_proposals
                   (thesis_id, revision_no, title, research_area, problem_statement, objectives, methodology, abstract, submitted_by)
                   VALUES (?,?,?,?,?,?,?,?,?)",
                   [$group['thesis_id'], $nextRevision, $values['title'], $values['research_area'], $values['problem_statement'], $values['objectives'], $values['methodology'], $values['abstract'], $me]);
                notifyRole('admin', 'New topic proposal', 'A group submitted a topic proposal: ' . $values['title'], '/thesis-system/proposals.php');
            }
        }
    } elseif ($role === 'student' && $canManage && $action === 'delete_proposal') {
        $deleted = q("DELETE p FROM topic_proposals p
                      JOIN thesis_students ts ON ts.thesis_id=p.thesis_id
                      WHERE p.proposal_id=? AND p.thesis_id=? AND ts.student_id=?
                        AND ts.is_leader=1 AND p.proposal_status IN ('pending','rejected')",
                     [$id, $group['thesis_id'], $me]);
        // q() returns a result object for SELECT; check the affected rows directly.
        $check = q("SELECT proposal_id FROM topic_proposals WHERE proposal_id=?", [$id]);
        if ($check->num_rows === 0) $msg = 'Proposal deleted.';
        else $msg = 'The proposal could not be deleted. Approved proposals cannot be deleted.';
    } elseif ($role === 'admin' && in_array($_POST['choice'] ?? '', ['approved', 'rejected'], true)) {
        $choice = $_POST['choice'];
        if ($choice === 'rejected' && $note === '') {
            $msg = 'Please provide a reason for rejection.';
        } else {
            $owner = q("SELECT thesis_id, title FROM topic_proposals WHERE proposal_id=? AND proposal_status='pending'", [$id])->fetch_assoc();
            if ($owner) {
                q("UPDATE topic_proposals SET proposal_status=?, feedback=?, reviewed_by=?, reviewed_at=NOW()
                   WHERE proposal_id=? AND proposal_status='pending'", [$choice, $note, $me, $id]);
                $members = q("SELECT student_id FROM thesis_students WHERE thesis_id=?", [$owner['thesis_id']]);
                foreach ($members as $member) {
                    notifyUser((int)$member['student_id'], 'Proposal ' . ucfirst($choice),
                        'Your group topic proposal “' . $owner['title'] . '” was ' . $choice . '. ' . ($note ? 'Feedback: ' . $note : ''),
                        '/thesis-system/proposals.php');
                }
            }
        }
    } elseif ($role === 'supervisor' && $note !== '') {
        q("UPDATE topic_proposals p JOIN theses t USING(thesis_id)
           SET p.supervisor_comment=? WHERE p.proposal_id=? AND t.supervisor_id=?", [$note, $id, $me]);
    } else {
        http_response_code(403);
        exit('Action not allowed');
    }

    if (!$msg || $msg === 'Proposal deleted.') redirect('proposals.php');
}

if ($role === 'student' && $canManage && isset($_GET['edit'])) {
    $editing = q("SELECT p.* FROM topic_proposals p
                  JOIN thesis_students ts ON ts.thesis_id=p.thesis_id
                  WHERE p.proposal_id=? AND p.thesis_id=? AND ts.student_id=? AND ts.is_leader=1
                    AND p.proposal_status IN ('pending','rejected') LIMIT 1",
                 [(int)$_GET['edit'], $group['thesis_id'], $me])->fetch_assoc();
}

$filter = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['status'] : '';
$rows = q("SELECT p.*, t.group_name, CONCAT(u.first_name,' ',u.last_name) AS student
           FROM topic_proposals p
           JOIN theses t USING(thesis_id)
           JOIN users u ON u.user_id=p.submitted_by
           WHERE $where AND (?='' OR p.proposal_status=?)
           ORDER BY p.submitted_at DESC", [$filter, $filter]);

page_top('Topic Proposals', app_links());
echo '<div class="page-heading"><div><h2>My Topic Proposals</h2><p>Create, edit and track your group topic submission.</p></div></div>';
if ($msg) echo '<div class="alert">' . e($msg) . '</div>';

if ($role === 'student') {
    if (!$group) {
        echo '<article><h3>Create your group first</h3><p>You need an approved group before submitting a topic proposal.</p><a class="btn btn-primary" href="student/create-group.php">Create group</a></article>';
    } elseif (!$canManage) {
        echo '<article><h3>Waiting for group approval</h3><p>Your group must be approved by the administrator. Only the group leader can manage the proposal.</p><a class="btn btn-primary" href="student/create-group.php">View my group</a></article>';
    } else {
        $formValues = $editing ?: [];
        echo '<article class="proposal-form"><h3>' . ($editing ? 'Edit / Resubmit Proposal' : 'Submit a New Topic') . '</h3>';
        if ($editing && $editing['proposal_status'] === 'rejected') echo '<p class="alert">Your previous proposal was rejected. Review the admin feedback below, make corrections, then submit again.</p>';
        if ($editing && !empty($editing['feedback'])) echo '<p><b>Admin feedback:</b> ' . e($editing['feedback']) . '</p>';
        echo '<form method="POST"><input type="hidden" name="action" value="save_proposal"><input type="hidden" name="id" value="' . (int)($editing['proposal_id'] ?? 0) . '">';
        foreach ($fields as $key => $label) {
            $value = e($_POST[$key] ?? ($formValues[$key] ?? ''));
            echo '<label>' . e($label);
            if (in_array($key, ['title', 'research_area'], true)) echo '<input name="' . $key . '" maxlength="' . ($key === 'title' ? '255' : '100') . '" value="' . $value . '" required>';
            else echo '<textarea name="' . $key . '" rows="3" required>' . $value . '</textarea>';
            echo '</label>';
        }
        echo '<div class="form-actions"><button class="btn btn-primary" type="submit">' . ($editing ? 'Save changes & resubmit' : 'Submit proposal') . '</button>';
        if ($editing) echo ' <a class="btn" href="proposals.php">Cancel</a>';
        echo '</div></form></article>';
    }
}

echo '<div class="filters"><a href="proposals.php">All</a><a href="?status=pending">Pending</a><a href="?status=approved">Approved</a><a href="?status=rejected">Rejected</a></div>';
if (!$rows->num_rows) echo '<article><h3>No proposals yet</h3><p>Your submitted topic proposals will appear here. Use the form above to submit your group topic.</p></article>';
foreach ($rows as $p) {
    echo '<article class="proposal-card"><div class="proposal-card-head"><span class="badge ' . e($p['proposal_status']) . '">' . e(ucfirst($p['proposal_status'])) . '</span><small>Revision ' . (int)$p['revision_no'] . ' · ' . e($p['submitted_at']) . '</small></div>';
    echo '<h3>' . e($p['title']) . '</h3><p><b>Group:</b> ' . e($p['group_name']) . ' · <b>Submitted by:</b> ' . e($p['student']) . '</p>';
    echo '<details><summary>View proposal details</summary>';
    foreach (array_slice($fields, 1, null, true) as $key => $label) echo '<h4>' . e($label) . '</h4><p>' . nl2br(e($p[$key])) . '</p>';
    echo '</details>';
    if (!empty($p['feedback'])) echo '<p class="alert"><b>Admin feedback:</b> ' . e($p['feedback']) . '</p>';
    if (!empty($p['supervisor_comment'])) echo '<p><b>Supervisor comment:</b> ' . e($p['supervisor_comment']) . '</p>';

    if ($role === 'student' && $canManage && in_array($p['proposal_status'], ['pending', 'rejected'], true)) {
        echo '<div class="form-actions"><a class="btn btn-primary" href="?edit=' . (int)$p['proposal_id'] . '">Edit / Resubmit</a>';
        echo '<form method="POST" onsubmit="return confirm(\'Delete this proposal? This cannot be undone.\')"><input type="hidden" name="action" value="delete_proposal"><input type="hidden" name="id" value="' . (int)$p['proposal_id'] . '"><button class="btn btn-danger" type="submit">Delete</button></form></div>';
    }
    $start = '<form method="POST" class="review-form"><input type="hidden" name="id" value="' . (int)$p['proposal_id'] . '"><textarea name="note" placeholder="Feedback or comment"></textarea>';
    if ($role === 'admin' && $p['proposal_status'] === 'pending') echo $start . '<button class="btn btn-primary" name="choice" value="approved">Approve</button> <button class="btn btn-danger" name="choice" value="rejected">Reject</button></form>';
    if ($role === 'supervisor') echo $start . '<button class="btn btn-primary">Save comment</button></form>';
    echo '</article>';
}
page_bottom();
