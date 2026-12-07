<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }

const IDLE_LIMIT = 3600;          // sign out after 1 hour without activity
const SESSION_LIMIT = 43200;      // and after 12 hours in any case
const LOGIN_WINDOW = 900;         // failed logins are counted over 15 minutes
const LOGIN_MAX_VISITOR = 5;
const LOGIN_MAX_TOTAL = 200;

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) IDLE_LIMIT);
    session_name('__Secure-leads');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/leads/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (isset($_SESSION['user']) && (
        time() - $_SESSION['seen'] > IDLE_LIMIT
        || time() - $_SESSION['since'] > SESSION_LIMIT
        || !hash_equals($_SESSION['cred'], credential_mark()))) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['user'])) $_SESSION['seen'] = time();
}

// Changing the password signs everyone out.
function credential_mark(): string { return hash_hmac('sha256', config('admin_hash'), config('app_key')); }

function require_login(): void
{
    start_session();
    if (!isset($_SESSION['user'])) { header('Location: /leads/login.php', true, 303); exit; }
}

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('This page expired. Go back, refresh and try again.');
    }
}

/** Returns an error message, or null when signed in. */
function try_login(string $user, string $pass): ?string
{
    $since = utc(LOGIN_WINDOW);
    $who = visitor_hash();
    query('DELETE FROM login_attempts WHERE created_at < ?', [utc(86400)]);
    $mine = (int) query('SELECT COUNT(*) FROM login_attempts WHERE visitor = ? AND created_at >= ?', [$who, $since])->fetchColumn();
    $all = (int) query('SELECT COUNT(*) FROM login_attempts WHERE created_at >= ?', [$since])->fetchColumn();
    if ($mine >= LOGIN_MAX_VISITOR || $all >= LOGIN_MAX_TOTAL) return 'Too many attempts. Wait 15 minutes and try again.';

    // Count the attempt first, so parallel guesses cannot slip past the limit.
    query('INSERT INTO login_attempts (visitor, created_at) VALUES (?, ?)', [$who, utc()]);
    $passOk = password_verify($pass, config('admin_hash'));
    if (!hash_equals(config('admin_user'), $user) || !$passOk) return 'Wrong username or password.';

    query('DELETE FROM login_attempts WHERE visitor = ?', [$who]);
    session_regenerate_id(true);
    $_SESSION = ['user' => $user, 'since' => time(), 'seen' => time(), 'cred' => credential_mark()];
    return null;
}

function page_top(string $title): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!DOCTYPE html><html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>', h($title), '</title><link rel="stylesheet" href="/leads/style.css"></head><body>';
}
