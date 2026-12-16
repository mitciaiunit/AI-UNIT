<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;

final class GoogleRequestController
{
    public function submit(): void
    {
        $field = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $lang = $field('lang');
        $lang = in_array($lang, ['en', 'fr', 'km'], true) ? $lang : 'km';
        $name = $field('full_name');
        $email = $field('email');

        $finish = static function (string $status) use ($lang, $name, $email): never {
            $_SESSION['google_request_notice'] = $status;
            if ($status === 'google_received') {
                unset($_SESSION['google_request_old']);
            } else {
                $_SESSION['google_request_old'] = [
                    'full_name' => (string) preg_replace('/^(.{0,160}).*$/us', '$1', $name),
                    'email' => substr($email, 0, 254),
                ];
            }
            $query = $lang === 'km' ? '' : '?lang=' . $lang;
            redirect(url('ai4ai') . $query . '#google-invitation');
        };

        if (!Csrf::isValid($field('csrf_token'))) {
            $finish('google_invalid');
        }
        if ($field('website') !== '') {
            $finish('google_received');
        }
        if ($name === '' || !preg_match('/^[^\p{C}]{1,160}$/uD', $name)
            || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $field('citizen') !== 'yes') {
            $finish('google_invalid');
        }

        try {
            $db = Database::connection();
            $key = (string) env('GOOGLE_INTAKE_RATE_KEY', '');
            if ($key === '') {
                $finish('google_unavailable');
            }
            $window = intdiv(time(), 900);
            $client = hash_hmac('sha256', $window . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''), $key);
            $db->prepare('DELETE FROM google_request_limits WHERE window_id < ?')->execute([$window - 1]);
            $db->beginTransaction();
            $db->prepare(
                'INSERT INTO google_request_limits (window_id, client_hash) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1'
            )->execute([$window, $client]);
            $count = $db->prepare('SELECT attempts FROM google_request_limits WHERE window_id = ? AND client_hash = ?');
            $count->execute([$window, $client]);
            $limited = (int) $count->fetchColumn() > max(1, (int) env('GOOGLE_INTAKE_RATE_MAX', 60));
            if (!$limited) {
                $db->prepare(
                    "INSERT INTO google_invitation_requests
                        (full_name, email, citizenship_declared, declaration_version)
                     VALUES (?, ?, 1, '2026-12-16-v1')
                     ON DUPLICATE KEY UPDATE id = id"
                )->execute([$name, $email]);
            }
            $db->commit();
            $finish($limited ? 'google_limited' : 'google_received');
        } catch (\PDOException $error) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            $finish('google_unavailable');
        }
    }
}
