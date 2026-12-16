<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;

final class GoogleRequestsController extends AdminController
{
    public static function permitted(string $username): bool
    {
        return $username !== '' && in_array($username,
            array_map('trim', explode(',', (string) env('GOOGLE_INTAKE_EXPORT_USERS', ''))), true);
    }

    private function allowed(): bool
    {
        $user = $this->guard();
        if (!$user) {
            return false;
        }
        header('Cache-Control: no-store');
        if (!self::permitted($user->username)) {
            http_response_code(403);
            return false;
        }
        return true;
    }

    public function index(): void
    {
        if (!$this->allowed()) {
            return;
        }
        $db = Database::connection();
        $_SESSION['google_prepare_token'] ??= bin2hex(random_bytes(16));
        $this->adminView('google-requests', [
            'prepareToken' => $_SESSION['google_prepare_token'],
            'title' => 'Google invitation requests',
            'section' => 'google-requests',
            'pending' => $db->query('SELECT COUNT(*) FROM google_invitation_requests WHERE batch_id IS NULL')->fetchColumn(),
            'batches' => $db->query('SELECT batch_id, COUNT(*) AS total, MAX(id) AS last_id FROM google_invitation_requests
                WHERE batch_id IS NOT NULL GROUP BY batch_id ORDER BY last_id DESC')->fetchAll(),
        ]);
    }

    public function prepare(): void
    {
        if (!$this->allowed() || !$this->guardCsrf()) {
            return;
        }
        $size = filter_input(INPUT_POST, 'size', FILTER_VALIDATE_INT, ['options' => ['min_range'=>1, 'max_range'=>500]]);
        $token = $_SESSION['google_prepare_token'] ?? null;
        if ($size !== false && $size !== null && is_string($token) && $token === ($_POST['prepare_token'] ?? null)) {
            $stmt = Database::connection()->prepare('UPDATE google_invitation_requests SET batch_id=?
                WHERE batch_id IS NULL ORDER BY id LIMIT ?');
            $stmt->bindValue(1, bin2hex(random_bytes(16)));
            $stmt->bindValue(2, $size, \PDO::PARAM_INT);
            $stmt->execute();
            unset($_SESSION['google_prepare_token']);
        }
        redirect(url('admin/google-requests'));
    }

    public function download(): void
    {
        if (!$this->allowed()) {
            return;
        }
        $batch = $_GET['batch'] ?? '';
        if (!is_string($batch) || !preg_match('/^[a-f0-9]{32}$/D', $batch)) {
            http_response_code(404);
            return;
        }
        $stmt = Database::connection()->prepare('SELECT full_name,email FROM google_invitation_requests WHERE batch_id=? ORDER BY id');
        $stmt->execute([$batch]);
        $rows = $stmt->fetchAll();
        if (!$rows) {
            http_response_code(404);
            return;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="coursera-' . $batch . '.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['Full Name','Email','External ID'], ',', '"', '');
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $value) {
                $cells[] = preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'" . $value : $value;
            }
            $cells[] = '';
            fputcsv($out, $cells, ',', '"', '');
        }
        fclose($out);
    }
}
