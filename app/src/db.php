<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Захисні заголовки
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// Налаштування cookie сесії
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Підключення PDO
try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '3306',
            getenv('DB_NAME') ?: 'secdemo'
        ),
        getenv('DB_USER') ?: 'app_sec',
        getenv('DB_PASS') ?: '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('Сервіс тимчасово недоступний.');
}

set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Сталася внутрішня помилка сервера. Спробуйте пізніше.';
});

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// CSRF-захист
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void {
    $valid = isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$valid) {
        http_response_code(403);
        exit('Недійсний CSRF-токен');
    }
}

// Валідація вхідних даних
function v_login(string $s): ?string {
    return preg_match('/^[A-Za-z0-9_]{3,30}$/', $s) ? $s : null;
}

function v_query(string $s): ?string {
    $s = trim($s);
    return preg_match('/^[\p{L}\p{N} \-]{1,50}$/u', $s) ? $s : null;
}

function v_text(string $s, int $min, int $max): ?string {
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
    $clean = trim($clean ?? '');
    $len   = function_exists('mb_strlen') ? mb_strlen($clean, 'UTF-8') : preg_match_all('/./us', $clean);
    return ($len >= $min && $len <= $max) ? $clean : null;
}

function v_int(mixed $v, int $min = 1): ?int {
    $res = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return $res === false ? null : $res;
}

function v_amount(mixed $v): ?string {
    if (!is_string($v)) {
        return null;
    }
    $s = trim($v);
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $s)) {
        return null;
    }
    return ((float)$s > 0) ? number_format((float)$s, 2, '.', '') : null;
}

function page_start(string $title): void {
    echo '<!doctype html><html lang="uk"><head><meta charset="utf-8"><title>' . h($title) . '</title></head><body>';
    echo '<h1>' . h($title) . '</h1><p><a href="/">Головна</a> | <a href="/login.php">Вхід</a> | <a href="/search.php">Пошук студентів</a> | '
       . '<a href="/guestbook.php">Гостьова книга</a> | <a href="/profile.php">Профіль</a> | '
       . '<a href="/transfer.php">Переказ</a> | <a href="/upload.php">Файли</a></p><hr>';
}

function page_end(): void {
    echo '</body></html>';
}

function require_login(): void {
    if (!isset($_SESSION['uid'])) {
        page_start('Потрібен вхід');
        echo '<p>Спершу увійдіть.</p>';
        page_end();
        exit;
    }
}
