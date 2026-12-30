<?php
require 'includes/bootstrap.php'; requireLogin();
$me=(int)$_SESSION['user_id']; $role=$_SESSION['user_type'];
if(isset($_GET['defense'])){
 $f=q("SELECT d.file_name,d.file_path FROM defense_files d JOIN theses t USING(thesis_id) WHERE d.defense_file_id=? AND (?='admin' OR t.supervisor_id=? OR EXISTS(SELECT 1 FROM thesis_students m WHERE m.thesis_id=t.thesis_id AND m.student_id=?))",[(int)$_GET['defense'],$role,$me,$me])->fetch_assoc();
}else{
 $f=q("SELECT s.file_name,s.file_path FROM submissions s JOIN theses t USING(thesis_id) WHERE s.submission_id=? AND (?='admin' OR t.supervisor_id=? OR EXISTS(SELECT 1 FROM thesis_students m WHERE m.thesis_id=t.thesis_id AND m.student_id=?))",[(int)($_GET['id']??0),$role,$me,$me])->fetch_assoc();
}
$path=$f?__DIR__.'/uploads/theses/'.basename($f['file_path']):'';
if(!$f || !is_file($path)){http_response_code(404);exit('File not found or access denied.');}
while(ob_get_level()) ob_end_clean();
header('Content-Type: application/octet-stream'); header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="'.preg_replace('/[^\w. -]/','_', $f['file_name']).'"');
header('Content-Length: '.filesize($path)); readfile($path); exit;
