<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\View;

/**
 * Signed machine-to-machine endpoint for the scheduled Cloudflare Worker that
 * screens queued Google Career Certificates requests and dispatches Coursera
 * invitations over HTTPS.
 *
 * Every request must carry a fresh timestamp (within 60 seconds), a one-time
 * 128-bit hex nonce, and a constant-time verified 256-bit HMAC-SHA256 signature
 * computed with GOOGLE_SYNC_HMAC_KEY. Any invalid, unsigned, or replayed request
 * renders the standard 404 page so the endpoint exposes no surface to scanners.
 */
final class GoogleSyncApiController
{
    public static function canonicalEmail(string $email): string
    {
        $clean = strtolower(trim($email));
        $at = strrpos($clean, '@');
        if ($at === false || $at < 1) {
            return $clean;
        }
        $local = substr($clean, 0, $at);
        $domain = substr($clean, $at + 1);
        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }
        $plus = strpos($local, '+');
        if ($plus !== false) {
            $local = substr($local, 0, $plus);
        }
        if ($domain === 'gmail.com') {
            $local = str_replace('.', '', $local);
        }

        return $local . '@' . $domain;
    }

    private function denyNotFound(): never
    {
        http_response_code(404);
        View::render('404', ['noindex' => true], 'app');
        exit;
    }

    public function handle(): void
    {
        header('Cache-Control: no-store');

        $secret = trim((string) env('GOOGLE_SYNC_HMAC_KEY', ''));
        if (strlen($secret) < 32) {
            $this->denyNotFound();
        }

        $rawBody = file_get_contents('php://input');
        if (!is_string($rawBody) || $rawBody === '' || strlen($rawBody) > 65536) {
            $this->denyNotFound();
        }

        $envelope = json_decode($rawBody, true);
        if (!is_array($envelope)) {
            $this->denyNotFound();
        }

        $ts = filter_var($envelope['ts'] ?? null, FILTER_VALIDATE_INT);
        $nonce = $envelope['nonce'] ?? null;
        $action = $envelope['action'] ?? null;
        $payloadB64 = $envelope['payload_b64'] ?? null;
        $sig = $envelope['sig'] ?? null;

        if ($ts === false || $ts === null
            || abs(time() - $ts) > 60
            || !is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)
            || !is_string($action) || !in_array($action, ['pull', 'commit'], true)
            || !is_string($payloadB64) || strlen($payloadB64) > 49152
            || !is_string($sig) || !preg_match('/^[a-f0-9]{64}$/D', $sig)) {
            $this->denyNotFound();
        }

        $expectedSig = hash_hmac('sha256', $ts . '.' . $nonce . '.' . $action . '.' . $payloadB64, $secret);
        if (!hash_equals($expectedSig, $sig)) {
            $this->denyNotFound();
        }

        $payloadRaw = base64_decode($payloadB64, true);
        $payload = is_string($payloadRaw) ? json_decode($payloadRaw, true) : null;
        if (!is_array($payload)) {
            $this->denyNotFound();
        }

        try {
            $db = Database::connection();

            // One-time nonce consumption prevents replay within the 60-second window.
            $window = intdiv(time(), 900);
            $nonceHash = hash_hmac('sha256', 'sync-nonce:' . $nonce, $secret);
            $db->prepare('DELETE FROM google_request_limits WHERE window_id < ?')->execute([$window - 1]);
            $nonceStmt = $db->prepare('INSERT IGNORE INTO google_request_limits (window_id, client_hash) VALUES (?, ?)');
            $nonceStmt->execute([$window, $nonceHash]);
            if ($nonceStmt->rowCount() !== 1) {
                $this->denyNotFound();
            }

            if ($action === 'pull') {
                $this->respondJson($this->pull($db, $payload));

                return;
            }

            $this->respondJson($this->commit($db, $payload));
        } catch (\Throwable $error) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'sync_failed']);
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function pull(\PDO $db, array $payload): array
    {
        $reclaimDays = max(7, min(90, (int) ($payload['reclaimDays'] ?? 21)));
        $pool = max(1, (int) env('GOOGLE_LICENSE_POOL', 5000));

        try {
            $statusRow = $db->query('SELECT license_pool FROM google_license_status WHERE id = 1')->fetch();
            if (is_array($statusRow) && isset($statusRow['license_pool'])) {
                $pool = max(1, (int) $statusRow['license_pool']);
            }
        } catch (\PDOException $ignored) {
        }

        $waitingRows = $db->query(
            "SELECT id, full_name, email, batch_id
             FROM google_invitation_requests
             WHERE batch_id IS NULL OR batch_id = 'approved-queue'
             ORDER BY id ASC
             LIMIT 500"
        )->fetchAll();

        $waiting = [];
        foreach ($waitingRows as $r) {
            $waiting[] = [
                'id' => (int) $r['id'],
                'full_name' => (string) $r['full_name'],
                'email' => (string) $r['email'],
                'pre_approved' => ($r['batch_id'] ?? null) === 'approved-queue',
            ];
        }

        $activeRows = $db->query(
            "SELECT email
             FROM google_invitation_requests
             WHERE batch_id IS NOT NULL
               AND batch_id <> 'approved-queue'
               AND batch_id <> 'review-hold'
               AND batch_id NOT LIKE 'blocked%'
               AND batch_id NOT LIKE 'revoked%'
               AND batch_id NOT LIKE 'rejected%'
               AND batch_id NOT LIKE 'expired%'"
        )->fetchAll();

        $hashSet = [];
        foreach ($activeRows as $ar) {
            $can = self::canonicalEmail((string) ($ar['email'] ?? ''));
            if ($can !== '') {
                $hashSet[hash('sha256', $can)] = true;
            }
        }

        $staleStmt = $db->prepare(
            "SELECT id, email, batched_at
             FROM google_invitation_requests
             WHERE batch_id IS NOT NULL
               AND (batch_id LIKE 'api-%' OR batch_id LIKE 'cf-%' OR batch_id LIKE 'csv-%')
               AND batched_at IS NOT NULL
               AND batched_at < (UTC_TIMESTAMP() - INTERVAL ? DAY)
             ORDER BY id ASC
             LIMIT 200"
        );
        $staleStmt->bindValue(1, $reclaimDays, \PDO::PARAM_INT);
        $staleStmt->execute();
        $staleRows = [];
        foreach ($staleStmt->fetchAll() as $sr) {
            $staleRows[] = [
                'id' => (int) $sr['id'],
                'email' => (string) $sr['email'],
                'batched_at' => (string) $sr['batched_at'],
            ];
        }

        return [
            'ok' => true,
            'pool' => $pool,
            'waiting' => $waiting,
            'activeCanonicalHashes' => array_keys($hashSet),
            'staleCandidates' => $staleRows,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function commit(\PDO $db, array $payload): array
    {
        $batchId = (string) ($payload['batchId'] ?? '');
        if (!preg_match('/^(?:cf|api)-\d{8}-\d{6}(?:-[a-f0-9]{4})?$/D', $batchId)) {
            $batchId = 'cf-' . gmdate('Ymd-His');
        }

        $joined = max(0, (int) ($payload['joined'] ?? 0));
        $pending = max(0, (int) ($payload['pending'] ?? 0));

        $pool = max(1, (int) env('GOOGLE_LICENSE_POOL', 5000));
        try {
            $statusRow = $db->query('SELECT license_pool FROM google_license_status WHERE id = 1')->fetch();
            if (is_array($statusRow) && isset($statusRow['license_pool'])) {
                $pool = max(1, (int) $statusRow['license_pool']);
            }
        } catch (\PDOException $ignored) {
        }

        $db->beginTransaction();

        $markPendingGroup = static function (mixed $rawIds, string $tag) use ($db): int {
            if (!is_array($rawIds)) {
                return 0;
            }
            $ids = array_values(array_filter(array_map('intval', $rawIds), static fn (int $v): bool => $v > 0));
            if (!$ids) {
                return 0;
            }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare(
                "UPDATE google_invitation_requests
                 SET batch_id = ?, batched_at = UTC_TIMESTAMP()
                 WHERE id IN ($ph) AND (batch_id IS NULL OR batch_id = 'approved-queue')"
            );
            $stmt->execute(array_merge([$tag], $ids));

            return $stmt->rowCount();
        };

        $invitedCount = $markPendingGroup($payload['invitedIds'] ?? [], $batchId);
        $blockedAliasCount = $markPendingGroup($payload['blockedAliasIds'] ?? [], 'blocked-duplicate-alias');
        $blockedDispCount = $markPendingGroup($payload['blockedDispIds'] ?? [], 'blocked-disposable-domain');
        $reviewHoldCount = $markPendingGroup($payload['reviewHoldIds'] ?? [], 'review-hold');

        $expiredCount = 0;
        if (is_array($payload['expiredIds'] ?? null)) {
            $expIds = array_values(array_filter(array_map('intval', $payload['expiredIds']), static fn (int $v): bool => $v > 0));
            if ($expIds) {
                $ph = implode(',', array_fill(0, count($expIds), '?'));
                $expStmt = $db->prepare(
                    "UPDATE google_invitation_requests
                     SET batch_id = 'expired-unjoined', batched_at = UTC_TIMESTAMP()
                     WHERE id IN ($ph) AND (batch_id LIKE 'api-%' OR batch_id LIKE 'cf-%' OR batch_id LIKE 'csv-%')"
                );
                $expStmt->execute($expIds);
                $expiredCount = $expStmt->rowCount();
            }
        }

        $up = $db->prepare(
            'INSERT INTO google_license_status (id, license_pool, coursera_joined, coursera_pending, coursera_synced_at)
             VALUES (1, ?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
               coursera_joined = VALUES(coursera_joined),
               coursera_pending = VALUES(coursera_pending),
               coursera_synced_at = UTC_TIMESTAMP()'
        );
        $up->execute([$pool, $joined, $pending]);

        $db->commit();

        return [
            'ok' => true,
            'invited' => $invitedCount,
            'blockedAlias' => $blockedAliasCount,
            'blockedDisposable' => $blockedDispCount,
            'reviewHold' => $reviewHoldCount,
            'expired' => $expiredCount,
            'joined' => $joined,
            'pending' => $pending,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function respondJson(array $data): void
    {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
