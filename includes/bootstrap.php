<?php

declare(strict_types=1);

/* ── Environment ── */
telenote_load_env(__DIR__ . '/../.env');

/* ── Session ── */
session_name('telenote_sid');
session_set_cookie_params([
    'lifetime' => 86400 * 30,
    'path'     => '/',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ─────────────────────────────────────────
   ENV helpers
───────────────────────────────────────── */

function telenote_load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $trimmed, 2);
        $name  = trim($name);
        $value = trim($value);

        if ($name !== '' && getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name]    = $value;
            $_SERVER[$name] = $value;
        }
    }
}

function telenote_env(string $name, ?string $default = null): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        if ($default !== null) {
            return $default;
        }
        throw new RuntimeException('Missing required env var: ' . $name);
    }
    return $value;
}

/* ─────────────────────────────────────────
   URL helpers
───────────────────────────────────────── */

function telenote_base_path(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $dir === '' ? '' : $dir;
}

function telenote_url(string $path = ''): string
{
    $base = telenote_base_path();
    $path = '/' . ltrim($path, '/');
    return $base . ($path === '/' ? '' : $path);
}

/* ─────────────────────────────────────────
   HTTP helpers
───────────────────────────────────────── */

function telenote_json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function telenote_get_json_input(): array
{
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

function telenote_render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/' . $view . '.php';
}

/* ─────────────────────────────────────────
   Input sanitization
───────────────────────────────────────── */

function telenote_sanitize_text(string $value, int $maxLength = 4000): string
{
    // Strip control characters except tab, LF
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = trim($value);
    return mb_substr($value, 0, $maxLength);
}

function telenote_upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds the 50 MB limit',
        UPLOAD_ERR_PARTIAL                        => 'Upload was interrupted, please retry',
        UPLOAD_ERR_NO_FILE                        => 'No file was uploaded',
        default                                   => 'Upload failed (error ' . $code . ')',
    };
}

/* ─────────────────────────────────────────
   Security / tokens
───────────────────────────────────────── */

function telenote_sign_download_token(int $userId, string $fileId): string
{
    $secret = telenote_env('SESSION_SECRET', 'telenote-default-change-me');
    return hash_hmac('sha256', $userId . ':' . $fileId, $secret);
}

/* ─────────────────────────────────────────
   Telegram API
───────────────────────────────────────── */

/**
 * Make a request to the Telegram Bot API.
 * Throws RuntimeException on network error.
 * Returns telenote_json_response (exits) on Telegram-level errors.
 */
function telenote_telegram_request(string $method, array $data = [], bool $multipart = false): array
{
    $token = telenote_env('TELEGRAM_BOT_TOKEN');
    $url   = 'https://api.telegram.org/bot' . $token . '/' . $method;

    if (!function_exists('curl_init')) {
        telenote_json_response(['error' => 'PHP cURL extension is required'], 500);
    }

    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_POST           => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ];

    if ($multipart) {
        $options[CURLOPT_POSTFIELDS] = $data;
    } else {
        $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
        $options[CURLOPT_POSTFIELDS] = json_encode($data);
    }

    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        telenote_json_response(['error' => $curlErr ?: 'Unable to reach Telegram API'], 502);
    }

    $decoded = json_decode((string) $response, true);
    if (!is_array($decoded)) {
        telenote_json_response(['error' => 'Invalid JSON response from Telegram'], 502);
    }

    if (empty($decoded['ok'])) {
        $desc   = $decoded['description'] ?? 'Telegram request failed';
        $status = ($httpCode >= 400) ? $httpCode : 502;
        telenote_json_response(['error' => $desc], $status);
    }

    return $decoded['result'] ?? [];
}

/**
 * Fetch bot profile; cached for the request lifetime.
 */
function telenote_get_bot_profile(): array
{
    static $profile = null;
    if ($profile === null) {
        try {
            $profile = telenote_telegram_request('getMe');
        } catch (Throwable) {
            $profile = [];
        }
    }
    return $profile;
}
