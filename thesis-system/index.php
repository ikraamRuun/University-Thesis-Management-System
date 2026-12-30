<?php
require 'includes/bootstrap.php';
$slug = in_array($_GET['p'] ?? '', ['about', 'guidelines']) ? $_GET['p'] : 'home';
$page = q("SELECT title, content FROM pages WHERE slug=?", [$slug])->fetch_assoc();
$news = $conn->query("SELECT title, message, created_at FROM announcements WHERE status='published' AND target_role='all' ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
page_top(['home' => 'Home', 'about' => 'About', 'guidelines' => 'Guidelines'][$slug], []);
$stages = [
    'Group' => 'Form a group of four students and wait for approval.',
    'Topic' => 'Propose your research topic.',
    'Supervisor' => 'A supervisor is assigned to your group.',
    'Submissions' => 'Upload your thesis and improve it using the feedback.',
    'Defense' => 'Present and defend your finished work.',
]; ?>
<div class="lp">
<?php if ($slug === 'home'): ?>
  <section class="lp-hero">
    <h1>University Thesis Management System</h1>
    <p>Form your group, submit your topic, upload your thesis and follow it until defense.</p>
    <a class="btn" href="auth/register.php">Create an account</a>
    <a class="btn light" href="auth/login.php">Login</a>
  </section>
  <article class="steps">
    <?php $n = 0; foreach ($stages as $name => $text): ?>
      <div class="now"><i><?= ++$n ?></i> <?= $name ?></div>
    <?php endforeach; ?>
  </article>
  <article>
    <h2><?= e($page['title'] ?? 'Welcome') ?></h2>
    <p><?= nl2br(e($page['content'] ?? '')) ?></p>
  </article>
  <section id="news">
    <h2>Announcements</h2>
    <?php if (!$news): ?><article><p>No announcements yet.</p></article><?php endif; ?>
    <?php foreach ($news as $item): ?>
      <article>
        <h3><?= e($item['title']) ?></h3>
        <p><?= nl2br(e($item['message'])) ?></p>
        <small><?= e(date('j M Y', strtotime($item['created_at']))) ?></small>
      </article>
    <?php endforeach; ?>
  </section>
<?php elseif ($slug === 'about'): ?>
  <section class="lp-hero">
    <h1>About UTMS</h1>
    <p><?= nl2br(e($page['content'] ?? 'UTMS manages thesis groups for the Faculty of Computer Science and IT.')) ?></p>
  </section>
  <h2>Who uses it</h2>
  <div class="cards">
    <article><h3>Students</h3><p>Create a group, propose a topic, upload thesis files and read feedback.</p></article>
    <article><h3>Supervisors</h3><p>Review topic proposals and submissions from the groups they guide.</p></article>
    <article><h3>Administrators</h3><p>Manage users, theses, defense files, announcements and reports.</p></article>
  </div>
  <h2>How it works</h2>
  <article>
    <?php $n = 0; foreach ($stages as $name => $text): ?>
      <div class="lp-step"><em><?= ++$n ?></em><div><h3><?= $name ?></h3><p><?= $text ?></p></div></div>
    <?php endforeach; ?>
  </article>
<?php else: ?>
  <article>
    <h2><?= e($page['title'] ?? 'Guidelines') ?></h2>
    <p><?= nl2br(e($page['content'] ?? '')) ?></p>
  </article>
<?php endif; ?>
</div>
<?php page_bottom();
