<header class="adm-page-head">
  <div>
    <h1>Google Career Certificates licenses</h1>
    <p>Automated hourly Coursera sync, manual review queue, and CSV batch backups for sponsored seats.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn" href="<?= e(url('admin')) ?>">Back to dashboard</a>
  </div>
</header>

<section class="adm-stats" aria-label="License and request totals">
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['pool'])) ?></div>
    <div class="adm-stat__label">Total license pool</div>
  </div>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['courseraJoined'] !== null ? $summary['courseraJoined'] : $summary['assigned'])) ?></div>
    <div class="adm-stat__label"><?= $summary['courseraJoined'] !== null ? 'Active / joined on Coursera' : 'Assigned / exported' ?></div>
  </div>
  <?php if ($summary['courseraPending'] !== null): ?>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['courseraPending'])) ?></div>
    <div class="adm-stat__label">Invited (awaiting join)</div>
  </div>
  <?php endif; ?>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['remaining'])) ?></div>
    <div class="adm-stat__label">Remaining licenses</div>
  </div>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['pending'])) ?></div>
    <div class="adm-stat__label">Waiting for next sync</div>
  </div>
  <?php if (!empty($summary['reviewHold']) || !empty($summary['blocked'])): ?>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format((int) ($summary['reviewHold'] ?? 0))) ?></div>
    <div class="adm-stat__label">Held for review (<?= (int) ($summary['blocked'] ?? 0) ?> blocked)</div>
  </div>
  <?php endif; ?>
</section>

<section class="adm-card" aria-labelledby="pool-progress-heading">
  <div class="adm-card__head">
    <h2 id="pool-progress-heading">License pool utilization</h2>
    <?php if ($summary['courseraSyncedAt'] !== null): ?>
      <span class="adm-badge adm-badge--on">Hourly sync active · last synced <?= e($summary['courseraSyncedAt']) ?> UTC</span>
    <?php else: ?>
      <span class="adm-badge adm-badge--off">Awaiting first Coursera API sync</span>
    <?php endif; ?>
  </div>
  <div class="adm-progress-wrap">
    <div class="adm-progress-meta">
      <span><?= (int) $summary['usedPercent'] ?>% utilized (<?= e(number_format($summary['remaining'])) ?> of <?= e(number_format($summary['pool'])) ?> seats remaining)</span>
      <span><?= e(number_format($summary['assigned'])) ?> valid requests invited · <?= e(number_format((int) ($summary['blocked'] ?? 0))) ?> duplicates/bots blocked</span>
    </div>
    <div class="adm-progress" role="progressbar" aria-label="Google license pool utilization" aria-valuenow="<?= (int) $summary['usedPercent'] ?>" aria-valuemin="0" aria-valuemax="100">
      <div class="adm-progress__bar" style="width: <?= (int) $summary['usedPercent'] ?>%"></div>
    </div>
  </div>

  <form method="post" action="<?= e(url('admin/google-requests/pool')) ?>" class="adm-inline-controls">
    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
    <div class="adm-field adm-field--inline">
      <label for="license-pool">Sponsored license cap</label>
      <input id="license-pool" name="license_pool" type="number" min="1" max="50000" value="<?= (int) $summary['pool'] ?>" required>
    </div>
    <button class="adm-btn" type="submit">Update cap</button>
  </form>
</section>

<?php if (!empty($heldRequests)): ?>
<section class="adm-card" aria-labelledby="held-review-heading">
  <div class="adm-card__head">
    <h2 id="held-review-heading">Held for manual review (<?= count($heldRequests) ?>)</h2>
    <span class="adm-badge adm-badge--off">Paused by automated screening</span>
  </div>
  <p class="adm-table__sub">These entries had unusual name characters (such as digits, URLs, or test patterns) and were held instead of auto-invited. Approve genuine entries to send them on the next hourly sync.</p>
  <div class="adm-table-wrap" tabindex="0" role="region" aria-labelledby="held-review-heading">
    <table class="adm-table">
      <thead>
        <tr>
          <th scope="col">External ID</th>
          <th scope="col">Full name</th>
          <th scope="col">Email</th>
          <th scope="col">Requested (UTC)</th>
          <th scope="col">Decision</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($heldRequests as $hr): ?>
          <tr>
            <td><code><?= e(sprintf('AI4AI-%06d', (int) $hr['id'])) ?></code></td>
            <td class="adm-table__title"><?= e((string) $hr['full_name']) ?></td>
            <td><?= e((string) $hr['email']) ?></td>
            <td><?= e((string) $hr['requested_at']) ?></td>
            <td>
              <div class="adm-actions">
                <form method="post" action="<?= e(url('admin/google-requests/review')) ?>" class="adm-inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                  <input type="hidden" name="request_id" value="<?= (int) $hr['id'] ?>">
                  <input type="hidden" name="decision" value="approve">
                  <button class="adm-btn adm-btn--primary adm-btn--quiet" type="submit">Approve</button>
                </form>
                <form method="post" action="<?= e(url('admin/google-requests/review')) ?>" class="adm-inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                  <input type="hidden" name="request_id" value="<?= (int) $hr['id'] ?>">
                  <input type="hidden" name="decision" value="reject">
                  <button class="adm-btn adm-btn--danger adm-btn--quiet" type="submit">Reject</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<section class="adm-card" aria-labelledby="prepare-batch-heading">
  <div class="adm-card__head">
    <h2 id="prepare-batch-heading">Manual CSV batch backup</h2>
    <span class="adm-badge <?= $summary['pending'] > 0 ? 'adm-badge--on' : 'adm-badge--off' ?>">
      <?= (int) $summary['pending'] ?> waiting for next hourly sync
    </span>
  </div>
  <p class="adm-table__sub">
    Clean requests are invited automatically every hour via the Cloudflare Worker Cron. You can still export Coursera's 12-column CSV template manually below anytime if needed.
  </p>

  <?php if ($summary['pending'] > 0): ?>
    <?php $suggestedSize = min(500, max(1, min((int) $summary['pending'], (int) ($summary['remaining'] > 0 ? $summary['remaining'] : $summary['pending'])))); ?>
    <form method="post" action="<?= e(url('admin/google-requests/prepare')) ?>" class="adm-inline-controls">
      <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
      <input type="hidden" name="prepare_token" value="<?= e($prepareToken) ?>">
      <div class="adm-field adm-field--inline">
        <label for="batch-size">Number of learners (1 to 500)</label>
        <input id="batch-size" name="size" type="number" min="1" max="500" value="<?= (int) $suggestedSize ?>" required>
      </div>
      <button class="adm-btn" type="submit">Prepare manual CSV batch</button>
    </form>
  <?php else: ?>
    <p class="adm-empty-inline">Queue is clear. New clean signups are dispatched automatically every hour.</p>
  <?php endif; ?>
</section>

<section class="adm-card" aria-labelledby="prepared-batches-heading">
  <div class="adm-card__head">
    <h2 id="prepared-batches-heading">Synced &amp; exported batches</h2>
  </div>
  <p class="adm-table__sub">History of automated hourly sync runs and manual CSV exports.</p>

  <?php if (!empty($batches)): ?>
    <div class="adm-table-wrap" tabindex="0" role="region" aria-labelledby="prepared-batches-heading">
      <table class="adm-table">
        <thead>
          <tr>
            <th scope="col">Batch ID</th>
            <th scope="col">Method</th>
            <th scope="col">Request range</th>
            <th scope="col">Learners</th>
            <th scope="col">Synced (UTC)</th>
            <th scope="col">CSV backup</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($batches as $batch): ?>
            <?php
            $bid = (string) $batch['batch_id'];
            $isCf = str_starts_with($bid, 'cf-');
            $isApi = str_starts_with($bid, 'api-');
            $methodLabel = $isCf ? 'Hourly auto-sync' : ($isApi ? 'Laptop API' : 'Manual CSV');
            ?>
            <tr>
              <td class="adm-table__title"><code><?= e($bid) ?></code></td>
              <td>
                <span class="adm-badge <?= ($isCf || $isApi) ? 'adm-badge--on' : 'adm-badge--off' ?>">
                  <?= e($methodLabel) ?>
                </span>
              </td>
              <td><?= e(sprintf('AI4AI-%06d to AI4AI-%06d', (int) $batch['first_id'], (int) $batch['last_id'])) ?></td>
              <td><?= (int) $batch['total'] ?></td>
              <td><?= e((string) ($batch['batched_at'] ?? 'Recorded')) ?></td>
              <td>
                <a class="adm-btn adm-btn--quiet" href="<?= e(url('admin/google-requests/download') . '?batch=' . rawurlencode($bid)) ?>">
                  Download CSV
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="adm-empty">No batches have been prepared yet.</div>
  <?php endif; ?>
</section>

<section class="adm-card" aria-labelledby="recent-requests-heading">
  <div class="adm-card__head">
    <h2 id="recent-requests-heading">Recent citizen requests (latest 30)</h2>
  </div>
  <?php if (!empty($recentRequests)): ?>
    <div class="adm-table-wrap" tabindex="0" role="region" aria-labelledby="recent-requests-heading">
      <table class="adm-table">
        <thead>
          <tr>
            <th scope="col">External ID</th>
            <th scope="col">Full name</th>
            <th scope="col">Email</th>
            <th scope="col">Requested (UTC)</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentRequests as $req): ?>
            <?php $rb = $req['batch_id']; ?>
            <tr>
              <td><code><?= e(sprintf('AI4AI-%06d', (int) $req['id'])) ?></code></td>
              <td class="adm-table__title"><?= e((string) $req['full_name']) ?></td>
              <td><?= e((string) $req['email']) ?></td>
              <td><?= e((string) $req['requested_at']) ?></td>
              <td>
                <?php if ($rb === null || $rb === 'approved-queue'): ?>
                  <span class="adm-badge adm-badge--off"><?= $rb === 'approved-queue' ? 'Approved (queued)' : 'Waiting for hourly sync' ?></span>
                <?php elseif ($rb === 'review-hold'): ?>
                  <span class="adm-badge adm-badge--off">Held for review</span>
                <?php elseif (str_starts_with((string) $rb, 'blocked-') || str_starts_with((string) $rb, 'revoked-') || str_starts_with((string) $rb, 'rejected-')): ?>
                  <span class="adm-badge adm-badge--off"><?= e((string) $rb) ?></span>
                <?php elseif (str_starts_with((string) $rb, 'cf-')): ?>
                  <span class="adm-badge adm-badge--on">Auto-invited (hourly)</span>
                <?php elseif (str_starts_with((string) $rb, 'api-')): ?>
                  <span class="adm-badge adm-badge--on">Invited via API</span>
                <?php elseif ($rb === 'sandbox-500-joined'): ?>
                  <span class="adm-badge adm-badge--on">Sandbox (500 pool)</span>
                <?php else: ?>
                  <span class="adm-badge adm-badge--on">Batched (<?= e((string) $rb) ?>)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="adm-empty">No invitation requests have been submitted yet.</div>
  <?php endif; ?>
</section>
