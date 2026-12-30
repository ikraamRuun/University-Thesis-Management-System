</main>
</div>
<footer class="site-footer"><?= e(setting($conn, 'footer_text')) ?></footer>
<?php if (!empty($_SESSION['user_id'])): ?>
<script>
// Reload just after the time limit so PHP can show the "session expired" message.
setTimeout(() => location.replace(location.href), <?= (SESSION_TIMEOUT + 2) * 1000 ?>);
</script>
<?php endif; ?>
</body>
</html>
