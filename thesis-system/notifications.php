<?php
require 'includes/bootstrap.php'; requireLogin();
$me=(int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['read_all'])) { q("UPDATE notifications SET is_read=1 WHERE user_id=?",[$me]); redirect('notifications.php'); }
if (isset($_GET['read'])) { q("UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?",[(int)$_GET['read'],$me]); }
$rows=q("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100",[$me]);
page_top('Notifications', app_links());
echo '<div class="page-heading"><div><h2>Notifications</h2><p>Updates about your thesis activities.</p></div><form method="post"><button class="btn btn-light" name="read_all" value="1">Mark all as read</button></form></div>';
if(!$rows->num_rows) echo '<article><h3>You are all caught up</h3><p>New group, proposal and review updates will appear here.</p></article>';
foreach($rows as $n){ echo '<article class="notification '.(!$n['is_read']?'unread':'').'"><div><b>'.e($n['title']).'</b><p>'.nl2br(e($n['message'])).'</p><small>'.e($n['created_at']).'</small></div><div>'; if($n['link']) echo '<a class="btn btn-light" href="'.e($n['link']).'">Open</a>'; if(!$n['is_read']) echo '<a href="?read='.(int)$n['notification_id'].'">Mark read</a>'; echo '</div></article>'; }
page_bottom();

?>
