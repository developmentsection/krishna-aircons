<?php
// No secrets in this file. They live in leads-config.php: above public_html if possible,
// otherwise in this folder, where .htaccess refuses it. It is never in Git.
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('UTC');

function config(string $key): mixed
{
    static $config = null;
    if ($config === null) {
        $file = dirname(__DIR__, 2) . '/leads-config.php';
        if (!is_file($file)) $file = __DIR__ . '/leads-config.php'; // refused to browsers by .htaccess
        if (!is_file($file)) {
            error_log('Leads dashboard: leads-config.php not found');
            http_response_code(503);
            exit('Dashboard is not configured.');
        }
        $config = require $file;
    }
    return $config[$key];
}

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function clip(mixed $v, int $max): string
{
    if (!is_string($v)) return '';
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($v, 'UTF-8'));
    return mb_substr(trim((string) $v), 0, $max, 'UTF-8');
}

// A keyed hash that changes daily, so visitor IP addresses are never stored.
function visitor_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? ''; // not a request header: those can be faked
    return hash_hmac('sha256', gmdate('Y-m-d') . '|' . $ip, config('app_key'));
}

function utc(int $secondsAgo = 0): string { return gmdate('Y-m-d H:i:s', time() - $secondsAgo); }
