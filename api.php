<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

/* ═══════════════════════════════════════════════════════════
   CONFIG
═══════════════════════════════════════════════════════════ */

/* GET /api.php?action=get-config */
if ($method === 'GET' && $action === 'get-config') {
    telenote_json_response([
        'bot_token'      => getenv('TELEGRAM_BOT_TOKEN')      ?: '',
        'chat_id'        => getenv('TELEGRAM_STORAGE_CHAT_ID') ?: '',
        'session_secret' => getenv('SESSION_SECRET')           ?: '',
    ]);
}

/* POST /api.php?action=save-config */
if ($method === 'POST' && $action === 'save-config') {
    $payload = telenote_get_json_input();

    $fields = [
        'bot_token'      => 'TELEGRAM_BOT_TOKEN',
        'chat_id'        => 'TELEGRAM_STORAGE_CHAT_ID',
        'session_secret' => 'SESSION_SECRET',
    ];

    $envPath = __DIR__ . '/.env';
    $lines   = is_file($envPath) ? (file($envPath, FILE_IGNORE_NEW_LINES) ?: []) : [];

    $upsert = static function (array &$lines, string $key, string $value): void {
        $found = false;
        foreach ($lines as &$line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$k] = explode('=', $trimmed, 2);
            if (trim($k) === $key) {
                $line  = $key . '=' . $value;
                $found = true;
                break;
            }
        }
        unset($line);
        if (!$found) {
            $lines[] = $key . '=' . $value;
        }
    };

    foreach ($fields as $payloadKey => $envKey) {
        $value = isset($payload[$payloadKey]) ? trim((string) $payload[$payloadKey]) : null;
        if ($value === null || $value === '') {
            continue;
        }
        $upsert($lines, $envKey, $value);
        putenv($envKey . '=' . $value);
        $_ENV[$envKey] = $value;
    }

    /* Auto-generate SESSION_SECRET if not already set */
    if ((getenv('SESSION_SECRET') === false || getenv('SESSION_SECRET') === '')
        && !isset($payload['session_secret'])
    ) {
        $generatedSecret = bin2hex(random_bytes(32));
        $upsert($lines, 'SESSION_SECRET', $generatedSecret);
        putenv('SESSION_SECRET=' . $generatedSecret);
        $_ENV['SESSION_SECRET'] = $generatedSecret;
    }

    if (file_put_contents($envPath, implode("\n", $lines) . "\n") === false) {
        telenote_json_response(['error' => 'Could not write .env file (check permissions)'], 500);
    }

    /* Verify connection and create session */
    $botUsername = null;
    try {
        $bot         = telenote_telegram_request('getMe');
        $botUsername = $bot['username'] ?? null;
    } catch (Throwable) {}

    $_SESSION['telenote_authed']       = true;
    $_SESSION['telenote_bot_username'] = $botUsername ?? '';

    telenote_json_response(['ok' => true, 'bot_username' => $botUsername]);
}

/* ═══════════════════════════════════════════════════════════
   CHAT DISCOVERY
═══════════════════════════════════════════════════════════ */

/* POST /api.php?action=get-chats */
if ($method === 'POST' && $action === 'get-chats') {
    $payload = telenote_get_json_input();
    $token   = trim((string) ($payload['bot_token'] ?? ''));

    if ($token === '') {
        telenote_json_response(['error' => 'bot_token is required'], 400);
    }

    /* Inline cURL helper scoped to this token */
    $tgCall = static function (string $endpoint, array $params = []) use ($token): ?array {
        $url = 'https://api.telegram.org/bot' . $token . '/' . $endpoint;
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_POST           => !empty($params),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => !empty($params) ? json_encode($params) : null,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $decoded = json_decode((string) ($raw ?: '{}'), true);
        return is_array($decoded) ? $decoded : null;
    };

    /* Validate token */
    $meData = $tgCall('getMe');
    if (empty($meData['ok'])) {
        $desc = $meData['description'] ?? 'Invalid bot token. Please check and try again.';
        telenote_json_response(['error' => $desc], 400);
    }
    $botInfo = $meData['result'] ?? [];

    $chats = [];

    $addChat = static function (array $chat) use (&$chats): void {
        $id = $chat['id'] ?? null;
        if ($id === null) {
            return;
        }
        $type       = $chat['type'] ?? 'unknown';
        $nameParts  = array_filter([
            $chat['title']      ?? '',
            $chat['first_name'] ?? '',
            $chat['last_name']  ?? '',
        ]);
        $title = implode(' ', $nameParts);
        if ($title === '') {
            $title = !empty($chat['username']) ? '@' . $chat['username'] : 'Chat ' . $id;
        }

        $key = (string) $id;
        if (!isset($chats[$key])) {
            $chats[$key] = ['id' => $id, 'title' => $title, 'type' => $type];
        } elseif ($title !== 'Chat ' . $id) {
            $chats[$key]['title'] = $title;
        }
    };

    /* Remove webhook so getUpdates works */
    $tgCall('deleteWebhook', ['drop_pending_updates' => false]);

    /* Scan available pending updates for chat hints */
    $updData = $tgCall('getUpdates');
    if (!empty($updData['ok']) && is_array($updData['result'])) {
        foreach ($updData['result'] as $update) {
            foreach (['my_chat_member', 'chat_member'] as $key) {
                if (!empty($update[$key]['chat'])) {
                    $addChat($update[$key]['chat']);
                }
            }
            $msg = $update['message'] ?? $update['channel_post'] ?? null;
            if ($msg) {
                $addChat($msg['chat'] ?? []);
                if (!empty($msg['forward_from_chat'])) {
                    $addChat($msg['forward_from_chat']);
                }
                if (!empty($msg['forward_origin']['chat'])) {
                    $addChat($msg['forward_origin']['chat']);
                }
            }
        }
    }

    /* Also look up the current saved chat */
    $savedChatId = getenv('TELEGRAM_STORAGE_CHAT_ID') ?: '';
    if ($savedChatId !== '') {
        $gcData = $tgCall('getChat', ['chat_id' => $savedChatId]);
        if (!empty($gcData['ok']) && is_array($gcData['result'])) {
            $addChat($gcData['result']);
        }
    }

    /* Extra IDs provided by client */
    if (!empty($payload['extra_chat_ids']) && is_array($payload['extra_chat_ids'])) {
        foreach ($payload['extra_chat_ids'] as $extraId) {
            $extraId = trim((string) $extraId);
            if ($extraId === '') {
                continue;
            }
            $gcData = $tgCall('getChat', ['chat_id' => $extraId]);
            if (!empty($gcData['ok']) && is_array($gcData['result'])) {
                $addChat($gcData['result']);
            }
        }
    }

    usort($chats, static fn($a, $b) => strnatcasecmp($a['title'], $b['title']));

    telenote_json_response([
        'ok'    => true,
        'bot'   => [
            'id'       => $botInfo['id']        ?? null,
            'username' => $botInfo['username']   ?? null,
            'name'     => $botInfo['first_name'] ?? null,
        ],
        'chats' => array_values($chats),
        'hint'  => count($chats) === 0
            ? 'No chats found. Add your bot as admin to a channel or group, send a message there, then click Detect.'
            : null,
    ]);
}

/* POST /api.php?action=lookup-chat */
if ($method === 'POST' && $action === 'lookup-chat') {
    $payload   = telenote_get_json_input();
    $token     = trim((string) ($payload['bot_token'] ?? ''));
    $chatInput = trim((string) ($payload['chat_id']   ?? ''));

    if ($token === '' || $chatInput === '') {
        telenote_json_response(['error' => 'bot_token and chat_id are required'], 400);
    }

    $doGetChat = static function (string $id) use ($token): array {
        $url = 'https://api.telegram.org/bot' . $token . '/getChat';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode(['chat_id' => $id]),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $d = json_decode((string) ($raw ?: '{}'), true);
        return is_array($d) ? $d : [];
    };

    $decoded = $doGetChat($chatInput);

    /* Auto-retry with -100 prefix for numeric channel IDs */
    if (empty($decoded['ok']) && is_numeric(str_replace('-', '', $chatInput))) {
        $canonical = '-100' . ltrim($chatInput, '-');
        $retry     = $doGetChat($canonical);
        if (!empty($retry['ok'])) {
            $decoded = $retry;
        }
    }

    if (empty($decoded['ok'])) {
        $desc = $decoded['description'] ?? 'Chat not found. Make sure the bot is an admin in that chat.';
        telenote_json_response(['error' => $desc], 400);
    }

    $chat = $decoded['result'];
    $type = $chat['type'] ?? '';

    if (!in_array($type, ['channel', 'group', 'supergroup'], true)) {
        telenote_json_response(['error' => 'Only channels and groups are supported as storage chats.'], 400);
    }

    telenote_json_response([
        'ok'   => true,
        'chat' => [
            'id'    => $chat['id'],
            'title' => $chat['title'] ?? ('Chat ' . $chat['id']),
            'type'  => $type,
        ],
    ]);
}

/* ═══════════════════════════════════════════════════════════
   AUTH
═══════════════════════════════════════════════════════════ */

/* GET /api.php?action=auth-config */
if ($method === 'GET' && $action === 'auth-config') {
    $bot = telenote_get_bot_profile();
    telenote_json_response([
        'loggedIn'    => true,
        'botUsername' => $bot['username'] ?? '',
        'user'        => [
            'id'         => 0,
            'first_name' => 'Local',
            'last_name'  => 'Workspace',
            'username'   => $bot['username'] ?? 'telenote',
        ],
    ]);
}

/* GET /api.php?action=auth-session */
if ($method === 'GET' && $action === 'auth-session') {
    telenote_json_response([
        'user' => [
            'id'         => 0,
            'first_name' => 'Local',
            'last_name'  => 'Workspace',
            'username'   => $_SESSION['telenote_bot_username'] ?? 'telenote',
        ],
    ]);
}

/* POST /api.php?action=auth-logout */
if ($method === 'POST' && $action === 'auth-logout') {
    $payload   = telenote_get_json_input();
    $clearEnv  = !empty($payload['clear_config']);

    /* Destroy session */
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();

    /* Optionally wipe config */
    if ($clearEnv) {
        $envPath = __DIR__ . '/.env';
        file_put_contents($envPath, "TELEGRAM_BOT_TOKEN=\nTELEGRAM_STORAGE_CHAT_ID=\nSESSION_SECRET=\n");
    }

    telenote_json_response(['ok' => true, 'clearCache' => true]);
}

/* ═══════════════════════════════════════════════════════════
   NOTES  (stored as plain Telegram messages)
   Format: "TITLE:<title>\nCONTENT:<content>"
═══════════════════════════════════════════════════════════ */

/* POST /api.php?action=note-create */
if ($method === 'POST' && $action === 'note-create') {
    $payload = telenote_get_json_input();
    $title   = telenote_sanitize_text($payload['title']   ?? '', 200);
    $content = telenote_sanitize_text($payload['content'] ?? '', 3500);

    if ($title === '' && $content === '') {
        telenote_json_response(['error' => 'Title or content is required'], 400);
    }

    $timestamp = (int) round(microtime(true) * 1000);
    $text      = 'TITLE:' . $title . "\nCONTENT:" . $content;

    $result = telenote_telegram_request('sendMessage', [
        'chat_id'                  => telenote_env('TELEGRAM_STORAGE_CHAT_ID'),
        'text'                     => $text,
        'disable_web_page_preview' => true,
        'disable_notification'     => true,
    ]);

    telenote_json_response([
        'id'                  => $result['message_id'],
        'telegram_message_id' => $result['message_id'],
        'title'               => $title,
        'content'             => $content,
        'created_at'          => $timestamp,
        'updated_at'          => $timestamp,
        'user_id'             => 0,
        'post_type'           => 'note',
    ]);
}

/* POST /api.php?action=note-update */
if ($method === 'POST' && $action === 'note-update') {
    $payload   = telenote_get_json_input();
    $messageId = (int) ($payload['telegram_message_id'] ?? 0);

    if ($messageId <= 0) {
        telenote_json_response(['error' => 'telegram_message_id is required'], 400);
    }

    $title   = telenote_sanitize_text($payload['title']   ?? '', 200);
    $content = telenote_sanitize_text($payload['content'] ?? '', 3500);

    if (isset($payload['title']) || isset($payload['content'])) {
        $text = 'TITLE:' . $title . "\nCONTENT:" . $content;
        try {
            telenote_telegram_request('editMessageText', [
                'chat_id'                  => telenote_env('TELEGRAM_STORAGE_CHAT_ID'),
                'message_id'               => $messageId,
                'text'                     => $text,
                'disable_web_page_preview' => true,
            ]);
        } catch (Throwable) {
            /* editMessageText fails if content identical — ignore */
        }
    }

    $timestamp = (int) round(microtime(true) * 1000);
    telenote_json_response([
        'id'                  => $messageId,
        'telegram_message_id' => $messageId,
        'title'               => $title,
        'content'             => $content,
        'updated_at'          => $timestamp,
        'user_id'             => 0,
        'post_type'           => 'note',
    ]);
}

/* POST /api.php?action=note-delete */
if ($method === 'POST' && $action === 'note-delete') {
    $payload   = telenote_get_json_input();
    $messageId = (int) ($payload['telegram_message_id'] ?? 0);

    if ($messageId <= 0) {
        telenote_json_response(['error' => 'telegram_message_id is required'], 400);
    }

    try {
        telenote_telegram_request('deleteMessage', [
            'chat_id'    => telenote_env('TELEGRAM_STORAGE_CHAT_ID'),
            'message_id' => $messageId,
        ]);
    } catch (Throwable) {
        /* Message may already be deleted */
    }

    telenote_json_response(['ok' => true, 'id' => $messageId]);
}

/* ═══════════════════════════════════════════════════════════
   FILES
═══════════════════════════════════════════════════════════ */

/* POST /api.php?action=file-upload  (single file) */
if ($method === 'POST' && $action === 'file-upload') {
    if (empty($_FILES['file'])) {
        telenote_json_response(['error' => 'No file uploaded'], 400);
    }

    $file    = $_FILES['file'];
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errCode !== UPLOAD_ERR_OK) {
        telenote_json_response(['error' => telenote_upload_error_message($errCode)], 400);
    }
    if (($file['size'] ?? 0) > 50 * 1024 * 1024) {
        telenote_json_response(['error' => 'File must be 50 MB or smaller'], 400);
    }

    $fileName     = telenote_sanitize_text($file['name'] ?? 'upload', 255) ?: 'upload';
    $mime         = $file['type'] ?: 'application/octet-stream';
    $timestamp    = (int) round(microtime(true) * 1000);
    $userCaption  = telenote_sanitize_text($_POST['caption'] ?? '', 1024);
    /* Internal metadata appended after user caption for parser compatibility */
    $tgCaption    = ($userCaption !== '' ? $userCaption . "\n" : '') .
                    'TITLE:' . $fileName . "\nTIME:" . $timestamp;
    $chatId       = telenote_env('TELEGRAM_STORAGE_CHAT_ID');
    $isPhoto      = str_starts_with($mime, 'image/');
    $apiMethod    = $isPhoto ? 'sendPhoto' : 'sendDocument';
    $fileKey      = $isPhoto ? 'photo' : 'document';

    $result = telenote_telegram_request($apiMethod, [
        'chat_id'              => $chatId,
        'caption'              => $tgCaption,
        $fileKey               => new CURLFile($file['tmp_name'], $mime, $fileName),
        'disable_notification' => true,
    ], true);

    $fileData = $isPhoto
        ? ($result['photo'][count($result['photo']) - 1] ?? null)
        : ($result['document'] ?? null);

    if (!$fileData || empty($fileData['file_id'])) {
        telenote_json_response(['error' => 'Telegram did not return a file ID'], 502);
    }

    telenote_json_response([
        'id'                  => $result['message_id'],
        'telegram_message_id' => $result['message_id'],
        'telegram_file_id'    => $fileData['file_id'],
        'download_token'      => telenote_sign_download_token(0, $fileData['file_id']),
        'file_name'           => $fileName,
        'mime_type'           => $mime,
        'file_size'           => (int) ($file['size'] ?? 0),
        'created_at'          => $timestamp,
        'updated_at'          => $timestamp,
        'caption'             => $userCaption,
        'post_type'           => 'file',
        'user_id'             => 0,
    ]);
}

/* POST /api.php?action=file-upload-group  (multi-file album) */
if ($method === 'POST' && $action === 'file-upload-group') {
    $uploadedFiles = $_FILES['files'] ?? null;
    if (empty($uploadedFiles) || !is_array($uploadedFiles['name'])) {
        telenote_json_response(['error' => 'No files uploaded'], 400);
    }

    $count       = count($uploadedFiles['name']);
    $timestamp   = (int) round(microtime(true) * 1000);
    $groupId     = 'grp_' . $timestamp;
    $chatId      = telenote_env('TELEGRAM_STORAGE_CHAT_ID');
    $userCaption = telenote_sanitize_text($_POST['caption'] ?? '', 1024);

    /* Single file → delegate to regular upload logic */
    if ($count === 1) {
        $errCode = (int) ($uploadedFiles['error'][0] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            telenote_json_response(['error' => telenote_upload_error_message($errCode)], 400);
        }
        $mime      = $uploadedFiles['type'][0] ?: 'application/octet-stream';
        $name      = telenote_sanitize_text($uploadedFiles['name'][0] ?? 'upload', 255) ?: 'upload';
        $isPhoto   = str_starts_with($mime, 'image/');
        $apiMethod = $isPhoto ? 'sendPhoto' : 'sendDocument';
        $fileKey   = $isPhoto ? 'photo' : 'document';
        $tgCaption = ($userCaption !== '' ? $userCaption . "\n" : '') .
                     'TITLE:' . $name . "\nTIME:" . $timestamp . "\nGROUP:" . $groupId;

        $result = telenote_telegram_request($apiMethod, [
            'chat_id'              => $chatId,
            'caption'              => $tgCaption,
            $fileKey               => new CURLFile($uploadedFiles['tmp_name'][0], $mime, $name),
            'disable_notification' => true,
        ], true);

        $fileData = $isPhoto
            ? ($result['photo'][count($result['photo']) - 1] ?? null)
            : ($result['document'] ?? null);

        if (!$fileData || empty($fileData['file_id'])) {
            telenote_json_response(['error' => 'Telegram did not return a file ID'], 502);
        }

        telenote_json_response(['items' => [[
            'id'                  => $result['message_id'],
            'telegram_message_id' => $result['message_id'],
            'telegram_file_id'    => $fileData['file_id'],
            'download_token'      => telenote_sign_download_token(0, $fileData['file_id']),
            'file_name'           => $name,
            'mime_type'           => $mime,
            'file_size'           => (int) ($uploadedFiles['size'][0] ?? 0),
            'created_at'          => $timestamp,
            'updated_at'          => $timestamp,
            'caption'             => $userCaption,
            'post_group_id'       => $groupId,
            'post_type'           => 'file',
            'user_id'             => 0,
        ]]]);
    }

    /* Multiple files → sendMediaGroup */
    $mediaItems = [];
    $postFields = ['chat_id' => $chatId];

    for ($i = 0; $i < $count; $i++) {
        $errCode = (int) ($uploadedFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            continue;
        }
        if (($uploadedFiles['size'][$i] ?? 0) > 50 * 1024 * 1024) {
            continue;
        }

        $mime      = $uploadedFiles['type'][$i] ?: 'application/octet-stream';
        $name      = telenote_sanitize_text($uploadedFiles['name'][$i] ?? 'upload', 255) ?: 'upload';
        $fieldKey  = 'file_' . $i;
        $isPhoto   = str_starts_with($mime, 'image/');
        $mediaType = $isPhoto ? 'photo' : 'document';

        $postFields[$fieldKey] = new CURLFile($uploadedFiles['tmp_name'][$i], $mime, $name);
        $item = ['type' => $mediaType, 'media' => 'attach://' . $fieldKey];
        if ($i === 0) {
            /* First item carries the user caption + internal metadata */
            $item['caption'] = ($userCaption !== '' ? $userCaption . "\n" : '') .
                               'TITLE:' . $name . "\nTIME:" . $timestamp . "\nGROUP:" . $groupId;
        }
        $mediaItems[] = $item;
    }

    if (empty($mediaItems)) {
        telenote_json_response(['error' => 'No valid files to upload'], 400);
    }

    $postFields['media'] = json_encode($mediaItems);
    $url = 'https://api.telegram.org/bot' . telenote_env('TELEGRAM_BOT_TOKEN') . '/sendMediaGroup';
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postFields,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $raw    = curl_exec($ch);
    curl_close($ch);
    $result = json_decode((string) ($raw ?: '{}'), true);

    if (empty($result['ok']) || !is_array($result['result'])) {
        telenote_json_response(['error' => $result['description'] ?? 'sendMediaGroup failed'], 502);
    }

    $items = [];
    foreach ($result['result'] as $idx => $msg) {
        $mime    = $uploadedFiles['type'][$idx]   ?? 'application/octet-stream';
        $name    = telenote_sanitize_text($uploadedFiles['name'][$idx] ?? 'upload', 255) ?: 'upload';
        $isPhoto = str_starts_with($mime, 'image/');
        $photos  = $msg['photo'] ?? [];
        $fileObj = $isPhoto ? ($photos[count($photos) - 1] ?? null) : ($msg['document'] ?? null);
        if (!$fileObj || empty($fileObj['file_id'])) {
            continue;
        }
        $items[] = [
            'id'                  => $msg['message_id'],
            'telegram_message_id' => $msg['message_id'],
            'telegram_file_id'    => $fileObj['file_id'],
            'download_token'      => telenote_sign_download_token(0, $fileObj['file_id']),
            'file_name'           => $name,
            'mime_type'           => $mime,
            'file_size'           => (int) ($uploadedFiles['size'][$idx] ?? 0),
            'created_at'          => $timestamp,
            'updated_at'          => $timestamp,
            /* Only the first image in a group carries the user caption */
            'caption'             => $idx === 0 ? $userCaption : '',
            'post_group_id'       => $groupId,
            'post_type'           => 'file',
            'user_id'             => 0,
        ];
    }

    telenote_json_response(['items' => $items]);
}

/* POST /api.php?action=file-delete */
if ($method === 'POST' && $action === 'file-delete') {
    $payload   = telenote_get_json_input();
    $messageId = (int) ($payload['telegram_message_id'] ?? 0);

    if ($messageId <= 0) {
        telenote_json_response(['error' => 'telegram_message_id is required'], 400);
    }

    try {
        telenote_telegram_request('deleteMessage', [
            'chat_id'    => telenote_env('TELEGRAM_STORAGE_CHAT_ID'),
            'message_id' => $messageId,
        ]);
    } catch (Throwable) {}

    telenote_json_response(['ok' => true, 'id' => $messageId]);
}

/* POST /api.php?action=file-update  (metadata update, e.g. favorite) */
if ($method === 'POST' && $action === 'file-update') {
    /* Favorites are stored only in the client localStorage cache.
       This endpoint exists as a no-op for API compatibility. */
    telenote_json_response(['ok' => true]);
}

/* ═══════════════════════════════════════════════════════════
   FILE DELIVERY
═══════════════════════════════════════════════════════════ */

/* GET /api.php?action=file-download */
if ($method === 'GET' && $action === 'file-download') {
    $fileId = (string) ($_GET['file_id'] ?? '');
    $token  = (string) ($_GET['token']   ?? '');

    if ($fileId === '' || !hash_equals(telenote_sign_download_token(0, $fileId), $token)) {
        telenote_json_response(['error' => 'Access denied'], 403);
    }

    $file = telenote_telegram_request('getFile', ['file_id' => $fileId]);

    if (empty($file['file_path'])) {
        telenote_json_response(['error' => 'Unable to resolve Telegram file path'], 502);
    }

    $url = 'https://api.telegram.org/file/bot' . telenote_env('TELEGRAM_BOT_TOKEN') . '/' . $file['file_path'];
    header('Location: ' . $url, true, 302);
    exit;
}

/* GET /api.php?action=file-link */
if ($method === 'GET' && $action === 'file-link') {
    $fileId = (string) ($_GET['file_id'] ?? '');
    $token  = (string) ($_GET['token']   ?? '');

    if ($fileId === '' || !hash_equals(telenote_sign_download_token(0, $fileId), $token)) {
        telenote_json_response(['error' => 'Access denied'], 403);
    }

    $file = telenote_telegram_request('getFile', ['file_id' => $fileId]);

    if (empty($file['file_path'])) {
        telenote_json_response(['error' => 'Unable to resolve Telegram file path'], 502);
    }

    telenote_json_response([
        'ok'  => true,
        'url' => 'https://api.telegram.org/file/bot' . telenote_env('TELEGRAM_BOT_TOKEN') . '/' . $file['file_path'],
    ]);
}

/* ═══════════════════════════════════════════════════════════
   SYSTEM STATUS
═══════════════════════════════════════════════════════════ */

/* GET /api.php?action=system-status */
if ($method === 'GET' && $action === 'system-status') {
    $bot = telenote_get_bot_profile();
    telenote_json_response([
        'bot' => [
            'id'       => $bot['id']         ?? null,
            'username' => $bot['username']    ?? null,
            'name'     => $bot['first_name']  ?? 'TeleNote Bot',
        ],
        'storage_chat_id' => telenote_env('TELEGRAM_STORAGE_CHAT_ID', ''),
        'limits'          => ['max_file_mb' => 50],
    ]);
}

/* ═══════════════════════════════════════════════════════════
   DATA SYNC  — pull messages from Telegram storage chat
   Strategy: use getUpdates (pending only). The JS layer
   merges these with a localStorage note cache.
═══════════════════════════════════════════════════════════ */

/* GET /api.php?action=sync-data */
if ($method === 'GET' && $action === 'sync-data') {
    $chatId    = telenote_env('TELEGRAM_STORAGE_CHAT_ID', '');
    $limit     = min((int) ($_GET['limit'] ?? 100), 200);
    $nowMs     = (int) round(microtime(true) * 1000);

    /* Fetch pending updates from Telegram */
    $updates = [];
    try {
        $result  = telenote_telegram_request('getUpdates', [
            'offset'          => -$limit,
            'limit'           => $limit,
            'allowed_updates' => ['channel_post', 'message', 'edited_channel_post', 'edited_message'],
            'timeout'         => 0,
        ]);
        $updates = is_array($result) ? $result : [];
    } catch (Throwable) {}

    $rawNotes = [];
    $rawFiles = [];

    foreach ($updates as $update) {
        $msg = $update['message']
            ?? $update['channel_post']
            ?? $update['edited_message']
            ?? $update['edited_channel_post']
            ?? null;

        if (!$msg) {
            continue;
        }

        /* Only process messages from our storage chat */
        if ((string) ($msg['chat']['id'] ?? '') !== (string) $chatId) {
            continue;
        }

        $msgId  = (int) ($msg['message_id'] ?? 0);
        $msgTs  = isset($msg['date']) ? (int) $msg['date'] * 1000 : $nowMs;
        $text   = (string) ($msg['text'] ?? '');
        $hasDoc = isset($msg['document']);
        $hasImg = !empty($msg['photo']);

        /* Parse key:value pairs from message text or caption */
        $sourceText = $text !== '' ? $text : (string) ($msg['caption'] ?? '');
        $map        = [];
        foreach (explode("\n", $sourceText) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v]   = explode(':', $line, 2);
                $map[trim($k)] = trim($v);
            }
        }

        if ($text !== '' && !$hasDoc && !$hasImg) {
            /* It's a note (plain text message) */
            if (!isset($map['TITLE']) && !isset($map['CONTENT'])) {
                continue; // Not our format — skip
            }
            $rawNotes[$msgId] = [
                'id'                  => $msgId,
                'telegram_message_id' => $msgId,
                'title'               => $map['TITLE']   ?? '',
                'content'             => $map['CONTENT'] ?? '',
                'created_at'          => isset($map['TIME']) ? (int) $map['TIME'] : $msgTs,
                'updated_at'          => $msgTs,
                'user_id'             => 0,
                'post_type'           => 'note',
            ];
        } elseif ($hasDoc || $hasImg) {
            /* It's a file */
            $photos  = $msg['photo'] ?? [];
            $fileObj = $hasDoc ? ($msg['document'] ?? null) : ($photos[count($photos) - 1] ?? null);
            $fileId  = $fileObj['file_id'] ?? '';

            if ($fileId === '') {
                continue;
            }

            $rawFiles[$msgId] = [
                'id'                  => $msgId,
                'telegram_message_id' => $msgId,
                'telegram_file_id'    => $fileId,
                'download_token'      => telenote_sign_download_token(0, $fileId),
                'file_name'           => $map['TITLE'] ?? ($fileObj['file_name'] ?? 'file'),
                'mime_type'           => $hasDoc ? ($fileObj['mime_type'] ?? 'application/octet-stream') : 'image/jpeg',
                'file_size'           => (int) ($fileObj['file_size'] ?? 0),
                'post_group_id'       => $map['GROUP'] ?? null,
                'caption'             => '',
                'created_at'          => isset($map['TIME']) ? (int) $map['TIME'] : $msgTs,
                'updated_at'          => $msgTs,
                'user_id'             => 0,
                'post_type'           => 'file',
            ];
        }
    }

    telenote_json_response([
        'ok'    => true,
        'notes' => array_values($rawNotes),
        'files' => array_values($rawFiles),
    ]);
}

/* ═══════════════════════════════════════════════════════════
   Fallthrough — 404
═══════════════════════════════════════════════════════════ */
telenote_json_response(['error' => 'Unknown action: ' . $action], 404);
