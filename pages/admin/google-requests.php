<h1>Google invitation requests</h1>
<p><?= (int) $pending ?> requests awaiting export. Check the available places in Coursera before preparing a batch.</p>
<?php if ($pending): ?>
<form method="post" action="<?= e(url('admin/google-requests/prepare')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
  <input type="hidden" name="prepare_token" value="<?= e($prepareToken) ?>">
  <label>Number of learners <input name="size" type="number" min="1" max="500" required></label>
  <button class="adm-btn" type="submit">Prepare batch</button>
</form>
<?php endif; ?>
<h2>Prepared batches</h2>
<p>Download the CSV and upload it in Coursera under Invite learners. If an upload fails, download the same batch again.</p>
<ul><?php foreach ($batches as $batch): ?>
  <li><a href="<?= e(url('admin/google-requests/download') . '?batch=' . $batch['batch_id']) ?>">Download batch ending at request <?= (int) $batch['last_id'] ?> (<?= (int) $batch['total'] ?> learners)</a></li>
<?php endforeach; ?></ul>
