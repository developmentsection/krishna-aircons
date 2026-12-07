<?php
// Receives clicks and form submissions from tracking-snippet.js. Write-only: it never returns data.
declare(strict_types=1);
require __DIR__ . '/db.php';

header('Cache-Control: no-store');

function done(int $code): never { http_response_code($code); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') done(405);

// Only this website's own pages may send leads.
$origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if (!in_array($origin, config('allowed_hosts'), true)) done(403);

$raw = file_get_contents('php://input', false, null, 0, 4097);
if ($raw === false || strlen($raw) > 4096) done(413);
$in = json_decode($raw, true, 4);
$type = is_array($in) ? ($in['type'] ?? null) : null;
if (!in_array($type, ['whatsapp', 'phone', 'email', 'form'], true)) done(400);

// Form requests need a usable name and number. Bots fill the hidden field, so they are dropped quietly.
$phone = clip($in['phone'] ?? '', 20);
if ($type === 'form') {
    if (clip($in['website'] ?? '', 10) !== '') done(204);
    $digits = strlen(preg_replace('/\D/', '', $phone));
    if (clip($in['name'] ?? '', 80) === '' || $digits < 10 || $digits > 13) done(422);
}

try {
    $who = visitor_hash();
    $mine = (int) query('SELECT COUNT(*) FROM leads WHERE visitor = ? AND created_at >= ?', [$who, utc(600)])->fetchColumn();
    $all = (int) query('SELECT COUNT(*) FROM leads WHERE created_at >= ?', [utc(3600)])->fetchColumn();
    if ($mine >= 20 || $all >= 1000) done(429);

    query('INSERT INTO leads (type, name, area, service, phone, message, page, source, device, visitor, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
        $type,
        clip($in['name'] ?? '', 80), clip($in['area'] ?? '', 80), clip($in['service'] ?? '', 60), $phone,
        clip($in['message'] ?? '', 600), clip($in['page'] ?? '', 200), clip($in['source'] ?? '', 150),
        preg_match('/Mobi|Android/i', $_SERVER['HTTP_USER_AGENT'] ?? '') ? 'Mobile' : 'Computer',
        $who, utc(),
    ]);
} catch (PDOException $e) {
    error_log('Leads track: ' . $e->getMessage());
    done(503);
}

// The lead is already saved, so a failed email never loses it.
if ($type === 'form' && config('notify_email') !== '') {
    $text = implode("\n", [
        'Name: ' . clip($in['name'], 80), 'Mobile: ' . $phone, 'Area: ' . clip($in['area'] ?? '', 80),
        'Service: ' . clip($in['service'] ?? '', 60), 'Message: ' . clip($in['message'] ?? '', 600),
    ]);
    if (!mail(config('notify_email'), 'New website request', $text, ['From' => config('mail_from'), 'Content-Type' => 'text/plain; charset=utf-8'])) {
        error_log('Leads track: notification email was not accepted');
    }
}
done(204);
