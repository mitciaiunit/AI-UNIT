<header class="adm-page-head">
  <div>
    <h1>Dashboard</h1>
    <p>Overview of public Highlights content and sponsored Google Career Certificates licenses.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn adm-btn--primary" href="<?= e(url('admin/images/new')) ?>">Add image</a>
    <a class="adm-btn" href="<?= e(url('admin/categories/new')) ?>">Add category</a>
    <?php if (!empty($googleSummary)): ?>
      <a class="adm-btn" href="<?= e(url('admin/google-requests')) ?>">Google licenses</a>
    <?php endif; ?>
  </div>
</header>

<?php if (!empty($googleSummary)): ?>
<section class="adm-card adm-license-panel" aria-labelledby="google-licenses-heading">
  <div class="adm-card__head">
    <div>
      <h2 id="google-licenses-heading">Google Career Certificates (Coursera)</h2>
      <p class="adm-table__sub">
        <?php if ($googleSummary['courseraSyncedAt'] !== null): ?>
          Coursera API synced <?= e($googleSummary['courseraSyncedAt']) ?> UTC · <?= (int) $googleSummary['courseraJoined'] ?> joined · <?= (int) ($googleSummary['courseraPending'] ?? 0) ?> pending invite(s)
        <?php else: ?>
          Tracking website requests and exported batches against the <?= e(number_format($googleSummary['pool'])) ?>-seat license pool.
        <?php endif; ?>
      </p>
    </div>
    <a class="adm-btn adm-btn--primary" href="<?= e(url('admin/google-requests')) ?>">Manage batches &amp; CSV</a>
  </div>

  <div class="adm-stats adm-stats--compact">
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e(number_format($googleSummary['pool'])) ?></div>
      <div class="adm-stat__label">Total license pool</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e(number_format($googleSummary['courseraJoined'] !== null ? $googleSummary['courseraJoined'] : $googleSummary['assigned'])) ?></div>
      <div class="adm-stat__label"><?= $googleSummary['courseraJoined'] !== null ? 'Active / joined on Coursera' : 'Assigned / exported' ?></div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e(number_format($googleSummary['remaining'])) ?></div>
      <div class="adm-stat__label">Remaining licenses</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e(number_format($googleSummary['pending'])) ?></div>
      <div class="adm-stat__label">Waiting in queue</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e(number_format($googleSummary['total'])) ?></div>
      <div class="adm-stat__label">Total citizen requests</div>
    </div>
  </div>

  <div class="adm-progress-wrap">
    <div class="adm-progress-meta">
      <span>Pool utilization (<?= (int) $googleSummary['usedPercent'] ?>%)</span>
      <span><?= e(number_format($googleSummary['assigned'])) ?> invited via website batches/API</span>
    </div>
    <div class="adm-progress" role="progressbar" aria-label="Google license pool utilization" aria-valuenow="<?= (int) $googleSummary['usedPercent'] ?>" aria-valuemin="0" aria-valuemax="100">
      <div class="adm-progress__bar" style="width: <?= (int) $googleSummary['usedPercent'] ?>%"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<section aria-labelledby="highlights-overview-heading" class="adm-section-block">
  <h2 id="highlights-overview-heading" class="adm-section-title">Highlights content</h2>
  <div class="adm-stats">
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e((string) $categoryCount) ?></div>
      <div class="adm-stat__label">Categories</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e((string) $visibleCategoryCount) ?></div>
      <div class="adm-stat__label">Visible categories</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e((string) $imageCount) ?></div>
      <div class="adm-stat__label">Gallery images</div>
    </div>
    <div class="adm-stat">
      <div class="adm-stat__value"><?= e((string) $visibleImageCount) ?></div>
      <div class="adm-stat__label">Visible images</div>
    </div>
  </div>

  <div class="adm-grid">
    <div class="adm-card">
      <div class="adm-card__head">
        <h3>Categories</h3>
        <a class="adm-btn adm-btn--quiet" href="<?= e(url('admin/categories')) ?>">Manage</a>
      </div>
      <p class="adm-table__sub">Create reusable sections such as internships, workshops, conferences and outreach events.</p>
    </div>

    <div class="adm-card">
      <div class="adm-card__head">
        <h3>Gallery</h3>
        <a class="adm-btn adm-btn--quiet" href="<?= e(url('admin/images')) ?>">Manage</a>
      </div>
      <p class="adm-table__sub">Upload, replace, reorder, hide and caption images shown on the public page.</p>
    </div>
  </div>
</section>
