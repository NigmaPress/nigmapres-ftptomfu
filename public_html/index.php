<?php

declare(strict_types=1);

$config = require dirname(__DIR__) . '/config.php';
date_default_timezone_set($config['timezone']);

const LOGIN_WINDOW = 900;
const LOGIN_ATTEMPTS = 5;

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function logEvent(string $event, array $context = []): void
{
    $record = [
        'time' => date('c'),
        'event' => $event,
        'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
        'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
    ] + $context;
    $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($line === false) {
        return;
    }

    $handle = @fopen(dirname(__DIR__) . '/storage/events.log', 'ab');

    if ($handle === false) {
        return;
    }

    try {
        if (flock($handle, LOCK_EX)) {
            fwrite($handle, $line . PHP_EOL);
            fflush($handle);
        }
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function notifyTelegram(array $config, string $message): void
{
    $token = trim((string) ($config['telegram_bot_token'] ?? ''));
    $chatId = trim((string) ($config['telegram_chat_id'] ?? ''));

    if ($token === '' || $token === 'XXXX' || $chatId === '') {
        return;
    }

    if (!function_exists('curl_init')) {
        logEvent('telegram_failed', ['reason' => 'curl_unavailable']);
        return;
    }

    $handle = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');

    if ($handle === false) {
        logEvent('telegram_failed', ['reason' => 'curl_init']);
        return;
    }

    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'chat_id' => $chatId,
            'text' => $message,
            'disable_web_page_preview' => true,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
    ]);
    $response = curl_exec($handle);
    $errorNumber = curl_errno($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);

    if ($errorNumber !== 0) {
        logEvent('telegram_failed', ['reason' => 'connection', 'curl_error' => $errorNumber]);
        return;
    }

    $result = is_string($response) ? json_decode($response, true) : null;

    if ($status < 200 || $status >= 300 || !is_array($result) || ($result['ok'] ?? false) !== true) {
        logEvent('telegram_failed', ['reason' => 'api_response', 'http_status' => $status]);
    }
}

function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function resetSession(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function csrfIsValid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function updateLoginAttempts(string $ip, string $action): int
{
    $file = dirname(__DIR__) . '/storage/login-attempts.json';
    $handle = @fopen($file, 'c+');

    if ($handle === false) {
        return 0;
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            return 0;
        }

        $now = time();
        $contents = stream_get_contents($handle);
        $data = $contents === false || $contents === '' ? [] : json_decode($contents, true);
        $data = is_array($data) ? $data : [];
        $key = hash('sha256', $ip);

        foreach ($data as $entryKey => $timestamps) {
            if (!is_array($timestamps)) {
                unset($data[$entryKey]);
                continue;
            }

            $timestamps = array_values(array_filter(
                $timestamps,
                static fn (mixed $timestamp): bool => is_int($timestamp) && $timestamp > $now - LOGIN_WINDOW
            ));

            if ($timestamps === []) {
                unset($data[$entryKey]);
            } else {
                $data[$entryKey] = $timestamps;
            }
        }

        $attempts = $data[$key] ?? [];

        if ($action === 'failure') {
            $attempts[] = $now;
            $data[$key] = $attempts;
        } elseif ($action === 'clear') {
            unset($data[$key]);
            $attempts = [];
        }

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($data, JSON_THROW_ON_ERROR));
        fflush($handle);

        if (count($attempts) < LOGIN_ATTEMPTS) {
            return 0;
        }

        return max(1, max($attempts) + LOGIN_WINDOW - $now);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function isAuthenticated(array $config): bool
{
    if (empty($_SESSION['authenticated'])
        || !isset($_SESSION['login_at'], $_SESSION['last_seen'], $_SESSION['user_agent'])) {
        return false;
    }

    $userAgentHash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $now = time();
    $valid = $_SESSION['last_seen'] >= $now - $config['idle_timeout']
        && $_SESSION['login_at'] >= $now - $config['absolute_timeout']
        && hash_equals($_SESSION['user_agent'], $userAgentHash);

    if ($valid) {
        $_SESSION['last_seen'] = $now;
    }

    return $valid;
}

function formatSize(int $bytes): string
{
    $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
    $value = (float) $bytes;
    $unit = 0;

    while ($value >= 1024 && $unit < count($units) - 1) {
        $value /= 1024;
        $unit++;
    }

    $precision = $unit > 0 && $value < 10 ? 1 : 0;

    return number_format($value, $precision, ',', ' ') . ' ' . $units[$unit];
}

function fileCountLabel(int $count): string
{
    $lastTwo = $count % 100;
    $last = $count % 10;

    if ($lastTwo >= 11 && $lastTwo <= 14) {
        $word = 'файлов';
    } elseif ($last === 1) {
        $word = 'файл';
    } elseif ($last >= 2 && $last <= 4) {
        $word = 'файла';
    } else {
        $word = 'файлов';
    }

    return $count . ' ' . $word;
}

function listFiles(string $directory): array
{
    if (!is_dir($directory)) {
        return [];
    }

    $files = [];

    foreach (scandir($directory) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $name;

        if (!is_file($path) || is_link($path)) {
            continue;
        }

        $files[] = [
            'name' => $name,
            'size' => (int) filesize($path),
            'modified' => (int) filemtime($path),
        ];
    }

    usort($files, static function (array $left, array $right): int {
        return [$right['modified'], $left['name']] <=> [$left['modified'], $right['name']];
    });

    return $files;
}

function deleteFile(string $directory, string $name): bool
{
    if ($name === '' || $name === '.' || $name === '..'
        || str_contains($name, '/') || str_contains($name, '\\')
        || str_contains($name, "\0") || $name !== basename($name)) {
        return false;
    }

    $root = realpath($directory);

    if ($root === false) {
        return false;
    }

    $candidate = $root . DIRECTORY_SEPARATOR . $name;

    if (is_link($candidate) || !is_file($candidate)) {
        return false;
    }

    $path = realpath($candidate);

    if ($path === false || dirname($path) !== $root) {
        return false;
    }

    return @unlink($path);
}

function downloadFile(string $directory, string $name, array $config, bool $inline = false): never
{
    $notFound = static function () use ($name, $inline): never {
        logEvent($inline ? 'open_failed' : 'download_failed', [
            'username' => (string) ($_SESSION['username'] ?? 'unknown'),
            'file' => $name,
            'reason' => 'not_found',
        ]);
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Файл не найден.');
    };

    if ($name === '' || $name === '.' || $name === '..'
        || str_contains($name, '/') || str_contains($name, '\\')
        || str_contains($name, "\0") || $name !== basename($name)) {
        $notFound();
    }

    $root = realpath($directory);
    $candidate = $root === false ? false : $root . DIRECTORY_SEPARATOR . $name;

    if ($root === false || $candidate === false || is_link($candidate) || !is_file($candidate)) {
        $notFound();
    }

    $path = realpath($candidate);

    if ($path === false || dirname($path) !== $root) {
        $notFound();
    }

    $handle = fopen($path, 'rb');

    if ($handle === false) {
        $notFound();
    }

    $asciiName = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?: 'file';
    $asciiName = str_replace(['\\', '"'], '_', $asciiName);
    $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
    $inlineTypes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];
    $contentType = $inline && isset($inlineTypes[$extension])
        ? $inlineTypes[$extension]
        : 'application/octet-stream';
    $disposition = $inline ? 'inline' : 'attachment';

    header('Content-Type: ' . $contentType);
    header('Content-Length: ' . filesize($path));
    header("Content-Disposition: {$disposition}; filename=\"{$asciiName}\"; filename*=UTF-8''" . rawurlencode($name));
    header('Cache-Control: private, no-store, max-age=0');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        fclose($handle);
        exit;
    }

    $username = (string) ($_SESSION['username'] ?? 'unknown');
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $event = $inline ? 'open' : 'download';
    $action = $inline ? 'Файл открыт' : 'Файл скачан';
    logEvent($event, [
        'username' => $username,
        'file' => $name,
        'size' => (int) filesize($path),
    ]);
    notifyTelegram(
        $config,
        "{$action}\nПользователь: {$username}\nФайл: {$name}\nIP: {$ip}\nВремя: " . date('d.m.Y H:i:s')
    );

    while (!feof($handle)) {
        $chunk = fread($handle, 65536);

        if ($chunk === false) {
            break;
        }

        echo $chunk;
        flush();
    }

    fclose($handle);
    exit;
}

$https = isHttps();
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$hostName = (string) preg_replace('/:\d+$/', '', $host);
$localHost = in_array($hostName, ['localhost', 'printer.dom'], true)
    || str_ends_with($hostName, '.local')
    || str_ends_with($hostName, '.test');

if ($config['force_https'] && !$https && !$localHost && PHP_SAPI !== 'cli') {
    if (!preg_match('/^[a-z0-9.-]+(?::\d+)?$/i', $host)) {
        $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
    }

    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $uri = str_starts_with($uri, '/') ? $uri : '/';
    header('Location: https://' . $host . $uri, true, 301);
    exit;
}

header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

if ($https) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

session_name('printer_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Strict',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

$authenticated = isAuthenticated($config);

if (!$authenticated && !empty($_SESSION['authenticated'])) {
    resetSession();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? null) === 'logout') {
    if ($authenticated && csrfIsValid($_POST['csrf'] ?? null)) {
        logEvent('logout', ['username' => (string) ($_SESSION['username'] ?? 'unknown')]);
        resetSession();
    }

    header('Location: ./', true, 303);
    exit;
}

$loginError = null;

if (!$authenticated && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? null) === 'login') {
    $username = isset($_POST['username']) && is_string($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $logUsername = substr($username, 0, 150);

    if (!csrfIsValid($_POST['csrf'] ?? null)) {
        logEvent('login_failed', ['username' => $logUsername, 'reason' => 'csrf']);
        $loginError = 'Страница устарела. Обновите её и попробуйте снова.';
    } else {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $retryAfter = updateLoginAttempts($ip, 'check');

        if ($retryAfter > 0) {
            logEvent('login_blocked', ['username' => $logUsername]);
            $loginError = 'Слишком много попыток. Попробуйте через ' . max(1, (int) ceil($retryAfter / 60)) . ' мин.';
        } else {
            $userPassword = $config['users'][$username] ?? null;
            $credentialsValid = is_string($userPassword)
                && strlen($username) <= 150
                && strlen($password) <= 4096
                && hash_equals($userPassword, $password);

            if ($credentialsValid) {
                updateLoginAttempts($ip, 'clear');
                session_regenerate_id(true);
                $_SESSION = [
                    'authenticated' => true,
                    'username' => $username,
                    'login_at' => time(),
                    'last_seen' => time(),
                    'user_agent' => hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
                    'csrf' => bin2hex(random_bytes(32)),
                ];
                logEvent('login_success', ['username' => $username]);
                notifyTelegram(
                    $config,
                    "Успешная авторизация\nПользователь: {$username}\nIP: {$ip}\nВремя: " . date('d.m.Y H:i:s')
                );
                header('Location: ./', true, 303);
                exit;
            }

            logEvent('login_failed', ['username' => $logUsername, 'reason' => 'invalid_credentials']);
            $retryAfter = updateLoginAttempts($ip, 'failure');
            usleep(random_int(400000, 700000));
            $loginError = $retryAfter > 0
                ? 'Слишком много попыток. Попробуйте через ' . max(1, (int) ceil($retryAfter / 60)) . ' мин.'
                : 'Неверный логин или пароль.';
        }
    }
}

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$filesDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'files';
$isAdmin = $authenticated && ($_SESSION['username'] ?? null) === 'admin';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? null) === 'delete') {
    $name = isset($_POST['file']) && is_string($_POST['file']) ? $_POST['file'] : '';
    $username = (string) ($_SESSION['username'] ?? 'unknown');

    if (!$isAdmin || !csrfIsValid($_POST['csrf'] ?? null)) {
        logEvent('delete_failed', ['username' => $username, 'file' => $name, 'reason' => 'forbidden']);
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Недостаточно прав для удаления файла.');
    }

    if (deleteFile($filesDirectory, $name)) {
        logEvent('delete', ['username' => $username, 'file' => $name]);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        notifyTelegram(
            $config,
            "Файл удалён\nПользователь: {$username}\nФайл: {$name}\nIP: {$ip}\nВремя: " . date('d.m.Y H:i:s')
        );
        $_SESSION['notice'] = ['type' => 'success', 'message' => 'Файл «' . $name . '» удалён.'];
    } else {
        logEvent('delete_failed', ['username' => $username, 'file' => $name, 'reason' => 'not_found']);
        $_SESSION['notice'] = ['type' => 'error', 'message' => 'Не удалось удалить файл. Возможно, он уже отсутствует.'];
    }

    header('Location: ./', true, 303);
    exit;
}

if ($authenticated && (isset($_GET['download']) || isset($_GET['open']))) {
    $inline = isset($_GET['open']);
    $name = is_string($inline ? $_GET['open'] : $_GET['download']) ? ($inline ? $_GET['open'] : $_GET['download']) : '';
    downloadFile($filesDirectory, $name, $config, $inline);
}

$files = $authenticated ? listFiles($filesDirectory) : [];
$totalSize = array_sum(array_column($files, 'size'));
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);
require dirname(__DIR__) . '/templates/' . ($authenticated ? 'files' : 'login') . '.php';