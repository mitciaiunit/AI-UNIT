<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;

final class GoogleRequestsController extends AdminController
{
    private const CSV_HEADERS = [
        'Email*',
        'Full Name*',
        'External Id',
        'Manager Name',
        'Manager Email',
        'Job Title',
        'Job Type',
        'Business Unit',
        'Business Unit 2',
        'Location City',
        'Location Country',
        'Location Region',
    ];

    public static function permitted(string $username): bool
    {
        return $username !== '' && in_array(
            $username,
            array_map('trim', explode(',', (string) env('GOOGLE_INTAKE_EXPORT_USERS', ''))),
            true
        );
    }

    /**
     * Returns license pool and request totals for the admin dashboard, or null
     * if the intake tables have not been created yet.
     *
     * @return array{
     *   pool: int,
     *   total: int,
     *   pending: int,
     *   assigned: int,
     *   reviewHold: int,
     *   blocked: int,
     *   remaining: int,
     *   usedPercent: int,
     *   courseraJoined: ?int,
     *   courseraPending: ?int,
     *   courseraSyncedAt: ?string
     * }|null
     */
    public static function summary(): ?array
    {
        try {
            $db = Database::connection();
            $counts = $db->query(
                "SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN batch_id IS NULL OR batch_id = 'approved-queue' THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN batch_id = 'review-hold' THEN 1 ELSE 0 END), 0) AS review_hold,
                    COALESCE(SUM(CASE WHEN batch_id LIKE 'blocked%' OR batch_id LIKE 'revoked%' OR batch_id LIKE 'rejected%' THEN 1 ELSE 0 END), 0) AS blocked,
                    COALESCE(SUM(CASE
                        WHEN batch_id IS NOT NULL
                         AND batch_id <> 'approved-queue'
                         AND batch_id <> 'review-hold'
                         AND batch_id NOT LIKE 'blocked%'
                         AND batch_id NOT LIKE 'revoked%'
                         AND batch_id NOT LIKE 'rejected%'
                         AND batch_id NOT LIKE 'expired%'
                        THEN 1 ELSE 0 END), 0) AS assigned
                 FROM google_invitation_requests"
            )->fetch();

            $defaultPool = max(1, (int) env('GOOGLE_LICENSE_POOL', 5000));
            $pool = $defaultPool;
            $courseraJoined = null;
            $courseraPending = null;
            $courseraSyncedAt = null;

            try {
                $statusRow = $db->query(
                    'SELECT license_pool, coursera_joined, coursera_pending, coursera_synced_at
                     FROM google_license_status WHERE id = 1'
                )->fetch();
                if (is_array($statusRow)) {
                    $pool = max(1, (int) ($statusRow['license_pool'] ?? $defaultPool));
                    $courseraJoined = $statusRow['coursera_joined'] !== null ? (int) $statusRow['coursera_joined'] : null;
                    $courseraPending = $statusRow['coursera_pending'] !== null ? (int) $statusRow['coursera_pending'] : null;
                    $courseraSyncedAt = is_string($statusRow['coursera_synced_at'] ?? null) ? $statusRow['coursera_synced_at'] : null;
                }
            } catch (\PDOException $ignored) {
            }

            $total = (int) ($counts['total'] ?? 0);
            $pending = (int) ($counts['pending'] ?? 0);
            $reviewHold = (int) ($counts['review_hold'] ?? 0);
            $blocked = (int) ($counts['blocked'] ?? 0);
            $assigned = (int) ($counts['assigned'] ?? 0);
            $utilized = $courseraJoined !== null ? $courseraJoined : $assigned;
            $remaining = max(0, $pool - $utilized);
            $usedPercent = min(100, (int) round(($utilized / max(1, $pool)) * 100));

            return [
                'pool' => $pool,
                'total' => $total,
                'pending' => $pending,
                'assigned' => $assigned,
                'reviewHold' => $reviewHold,
                'blocked' => $blocked,
                'remaining' => $remaining,
                'usedPercent' => $usedPercent,
                'courseraJoined' => $courseraJoined,
                'courseraPending' => $courseraPending,
                'courseraSyncedAt' => $courseraSyncedAt,
            ];
        } catch (\Throwable $error) {
            return null;
        }
    }

    private function allowed(): bool
    {
        $user = $this->guard();
        if (!$user) {
            return false;
        }
        header('Cache-Control: no-store');
        if (!self::permitted($user->username)) {
            $this->flash('error', 'Your account is not authorised to access Google license requests.');
            redirect(url('admin'));

            return false;
        }

        return true;
    }

    public function index(): void
    {
        if (!$this->allowed()) {
            return;
        }

        $summary = self::summary();
        if ($summary === null) {
            $this->flash('error', 'Google license tables are not initialised in the database yet.');
            redirect(url('admin'));

            return;
        }

        $db = Database::connection();
        $_SESSION['google_prepare_token'] ??= bin2hex(random_bytes(16));

        $heldRequests = $db->query(
            "SELECT id, full_name, email, requested_at
             FROM google_invitation_requests
             WHERE batch_id = 'review-hold'
             ORDER BY id ASC"
        )->fetchAll();

        $batches = $db->query(
            "SELECT
                batch_id,
                COUNT(*) AS total,
                MIN(id) AS first_id,
                MAX(id) AS last_id,
                MAX(batched_at) AS batched_at
             FROM google_invitation_requests
             WHERE batch_id IS NOT NULL
               AND (batch_id LIKE 'cf-%' OR batch_id LIKE 'api-%' OR batch_id LIKE 'csv-%')
             GROUP BY batch_id
             ORDER BY last_id DESC"
        )->fetchAll();

        $recentRequests = $db->query(
            'SELECT id, full_name, email, requested_at, batch_id
             FROM google_invitation_requests
             ORDER BY id DESC
             LIMIT 30'
        )->fetchAll();

        $this->adminView('google-requests', [
            'title' => 'Google Licenses',
            'section' => 'google-requests',
            'prepareToken' => $_SESSION['google_prepare_token'],
            'summary' => $summary,
            'heldRequests' => $heldRequests,
            'batches' => $batches,
            'recentRequests' => $recentRequests,
        ]);
    }

    public function review(): void
    {
        if (!$this->allowed() || !$this->guardCsrf()) {
            return;
        }

        $id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $decision = (string) ($_POST['decision'] ?? '');

        if ($id === false || $id === null || !in_array($decision, ['approve', 'reject'], true)) {
            $this->flash('error', 'Invalid review action.');
            redirect(url('admin/google-requests'));

            return;
        }

        $nextStatus = $decision === 'approve' ? 'approved-queue' : 'rejected-manual';
        $stmt = Database::connection()->prepare(
            "UPDATE google_invitation_requests
             SET batch_id = ?, batched_at = CURRENT_TIMESTAMP
             WHERE id = ? AND batch_id = 'review-hold'"
        );
        $stmt->execute([$nextStatus, $id]);

        if ($stmt->rowCount() > 0) {
            $label = sprintf('AI4AI-%06d', $id);
            $this->flash(
                'success',
                $decision === 'approve'
                    ? "Approved $label. It will be invited automatically on the next hourly Coursera sync."
                    : "Rejected $label."
            );
        }

        redirect(url('admin/google-requests'));
    }

    public function prepare(): void
    {
        if (!$this->allowed() || !$this->guardCsrf()) {
            return;
        }

        $size = filter_input(INPUT_POST, 'size', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 500],
        ]);
        $token = $_SESSION['google_prepare_token'] ?? null;

        if ($size === false || $size === null) {
            $this->flash('error', 'Enter a batch size between 1 and 500 learners.');
            redirect(url('admin/google-requests'));

            return;
        }

        if (!is_string($token) || !hash_equals($token, (string) ($_POST['prepare_token'] ?? ''))) {
            $this->flash('error', 'That batch request was already processed. Check the prepared batches list below.');
            redirect(url('admin/google-requests'));

            return;
        }

        $batchId = 'csv-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(2));
        $stmt = Database::connection()->prepare(
            "UPDATE google_invitation_requests
             SET batch_id = ?, batched_at = CURRENT_TIMESTAMP
             WHERE batch_id IS NULL OR batch_id = 'approved-queue'
             ORDER BY id
             LIMIT ?"
        );
        $stmt->bindValue(1, $batchId);
        $stmt->bindValue(2, $size, \PDO::PARAM_INT);
        $stmt->execute();
        unset($_SESSION['google_prepare_token']);

        $updated = $stmt->rowCount();
        if ($updated > 0) {
            $this->flash(
                'success',
                sprintf(
                    'Prepared batch %s (%d %s). Download the CSV below and upload it in Coursera under Invite learners.',
                    $batchId,
                    $updated,
                    $updated === 1 ? 'learner' : 'learners'
                )
            );
        } else {
            $this->flash('error', 'No waiting requests were available to add to a batch.');
        }

        redirect(url('admin/google-requests'));
    }

    public function updatePool(): void
    {
        if (!$this->allowed() || !$this->guardCsrf()) {
            return;
        }

        $pool = filter_input(INPUT_POST, 'license_pool', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 50000],
        ]);

        if ($pool === false || $pool === null) {
            $this->flash('error', 'Enter a valid license pool size between 1 and 50,000.');
            redirect(url('admin/google-requests'));

            return;
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO google_license_status (id, license_pool)
             VALUES (1, ?)
             ON DUPLICATE KEY UPDATE license_pool = VALUES(license_pool)'
        );
        $stmt->execute([$pool]);

        $this->flash('success', sprintf('Updated total Google license pool to %s seats.', number_format($pool)));
        redirect(url('admin/google-requests'));
    }

    public function download(): void
    {
        if (!$this->allowed()) {
            return;
        }

        $batch = $_GET['batch'] ?? '';
        if (!is_string($batch) || !preg_match('/^(?:[a-f0-9]{32}|(?:csv|api|cf)-\d{8}-\d{6}(?:-[a-f0-9]{4})?)$/D', $batch)) {
            $this->flash('error', 'Invalid batch identifier.');
            redirect(url('admin/google-requests'));

            return;
        }

        $stmt = Database::connection()->prepare(
            'SELECT id, email, full_name
             FROM google_invitation_requests
             WHERE batch_id = ?
             ORDER BY id'
        );
        $stmt->execute([$batch]);
        $rows = $stmt->fetchAll();

        if (!$rows) {
            $this->flash('error', 'No learners found for that batch.');
            redirect(url('admin/google-requests'));

            return;
        }

        $safeCell = static fn (string $value): string => preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'" . $value : $value;

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="coursera-' . $batch . '.csv"');
        $out = fopen('php://output', 'wb');
        fwrite($out, implode(',', self::CSV_HEADERS) . "\n");
        foreach ($rows as $row) {
            fputcsv($out, [
                $safeCell((string) $row['email']),
                $safeCell((string) $row['full_name']),
                sprintf('AI4AI-%06d', (int) $row['id']),
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Mauritius',
                '',
            ], ',', '"', '');
        }
        fclose($out);
    }
}
