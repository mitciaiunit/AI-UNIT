<header class="adm-page-head">
  <div>
    <h1>Google Career Certificates licenses</h1>
    <p>Track sponsored Coursera seats, export learner CSV batches, and monitor incoming AI4AI requests.</p>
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
    <div class="adm-stat__label">Invited (pending join)</div>
  </div>
  <?php endif; ?>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['remaining'])) ?></div>
    <div class="adm-stat__label">Remaining licenses</div>
  </div>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['pending'])) ?></div>
    <div class="adm-stat__label">Waiting in queue</div>
  </div>
  <div class="adm-stat">
    <div class="adm-stat__value"><?= e(number_format($summary['total'])) ?></div>
    <div class="adm-stat__label">Total citizen requests</div>
  </div>
</section>

<section class="adm-card" aria-labelledby="pool-progress-heading">
  <div class="adm-card__head">
    <h2 id="pool-progress-heading">License pool utilization</h2>
    <?php if ($summary['courseraSyncedAt'] !== null): ?>
      <span class="adm-badge adm-badge--on">Coursera synced <?= e($summary['courseraSyncedAt']) ?> UTC</span>
    <?php else: ?>
      <span class="adm-badge adm-badge--off">Awaiting first Coursera API sync</span>
    <?php endif; ?>
  </div>
  <div class="adm-progress-wrap">
    <div class="adm-progress-meta">
      <span><?= (int) $summary['usedPercent'] ?>% utilized (<?= e(number_format($summary['remaining'])) ?> of <?= e(number_format($summary['pool'])) ?> seats remaining)</span>
      <span><?= e(number_format($summary['assigned'])) ?> total website applicants batched or invited</span>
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

<section class="adm-card" aria-labelledby="prepare-batch-heading">
  <div class="adm-card__head">
    <h2 id="prepare-batch-heading">Prepare Coursera CSV batch</h2>
    <span class="adm-badge <?= $summary['pending'] > 0 ? 'adm-badge--on' : 'adm-badge--off' ?>">
      <?= (int) $summary['pending'] ?> awaiting assignment
    </span>
  </div>
  <p class="adm-table__sub">
    Exports Coursera's exact 12-column template (<code>Email*, Full Name*, External Id, ...</code>) in arrival order. Check remaining Coursera seats before preparing a manual CSV batch, or run <code>Sync-Coursera-Invitations.ps1</code> from your laptop to send invitations directly via the Coursera API.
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
      <button class="adm-btn adm-btn--primary" type="submit">Prepare CSV batch</button>
    </form>
  <?php else: ?>
    <p class="adm-empty-inline">All current requests have been assigned to a batch.</p>
  <?php endif; ?>
</section>

<section class="adm-card" aria-labelledby="prepared-batches-heading">
  <div class="adm-card__head">
    <h2 id="prepared-batches-heading">Prepared &amp; synced batches</h2>
  </div>
  <p class="adm-table__sub">Upload CSV batches in Coursera under <strong>Program &gt; Invite learners &gt; Upload CSV</strong>. If an upload fails, you can re-download the exact same batch below.</p>

  <?php if (!empty($batches)): ?>
    <div class="adm-table-wrap" tabindex="0" role="region" aria-labelledby="prepared-batches-heading">
      <table class="adm-table">
        <thead>
          <tr>
            <th scope="col">Batch ID</th>
            <th scope="col">Method</th>
            <th scope="col">Request range</th>
            <th scope="col">Learners</th>
            <th scope="col">Prepared (UTC)</th>
            <th scope="col">CSV file</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($batches as $batch): ?>
            <?php $isApi = str_starts_with((string) $batch['batch_id'], 'api-'); ?>
            <tr>
              <td class="adm-table__title"><code><?= e((string) $batch['batch_id']) ?></code></td>
              <td>
                <span class="adm-badge <?= $isApi ? 'adm-badge--on' : 'adm-badge--off' ?>">
                  <?= $isApi ? 'Coursera API' : 'CSV batch' ?>
                </span>
              </td>
              <td><?= e(sprintf('AI4AI-%06d to AI4AI-%06d', (int) $batch['first_id'], (int) $batch['last_id'])) ?></td>
              <td><?= (int) $batch['total'] ?></td>
              <td><?= e((string) ($batch['batched_at'] ?? 'Recorded')) ?></td>
              <td>
                <a class="adm-btn adm-btn--quiet" href="<?= e(url('admin/google-requests/download') . '?batch=' . rawurlencode((string) $batch['batch_id'])) ?>">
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
    <h2 id="recent-requests-heading">Recent citizen requests (latest 25)</h2>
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
            <tr>
              <td><code><?= e(sprintf('AI4AI-%06d', (int) $req['id'])) ?></code></td>
              <td class="adm-table__title"><?= e((string) $req['full_name']) ?></td>
              <td><?= e((string) $req['email']) ?></td>
              <td><?= e((string) $req['requested_at']) ?></td>
              <td>
                <?php if ($req['batch_id'] === null): ?>
                  <span class="adm-badge adm-badge--off">Waiting in queue</span>
                <?php elseif (str_starts_with((string) $req['batch_id'], 'api-')): ?>
                  <span class="adm-badge adm-badge--on">Invited via API</span>
                <?php else: ?>
                  <span class="adm-badge adm-badge--on">Batched (<?= e((string) $req['batch_id']) ?>)</span>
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
