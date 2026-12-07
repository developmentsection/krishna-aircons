<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_login();

const TYPES = ['whatsapp' => 'WhatsApp click', 'phone' => 'Phone tap', 'email' => 'Email click', 'form' => 'Request form'];
const RANGES = ['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All time'];
const PER_PAGE = 50;

$get = static fn (string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
$range = array_key_exists($get('range'), RANGES) ? $get('range') : '30';
$type = array_key_exists($get('type'), TYPES) ? $get('type') : '';
$page = max(1, min(100000, (int) $get('page')));
$ist = new DateTimeZone('Asia/Kolkata');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        query('DELETE FROM leads WHERE id = ?', [(int) ($_POST['delete'] ?? 0)]);
        header('Location: /leads/dashboard.php?' . http_build_query(['range' => $range, 'type' => $type, 'page' => $page]), true, 303);
        exit;
    }
    // Customer details are not kept longer than 24 months.
    query('DELETE FROM leads WHERE created_at < ?', [gmdate('Y-m-d H:i:s', strtotime('-24 months'))]);

    $from = $range === 'all' ? '1970-01-01 00:00:00'
        : (new DateTimeImmutable('today', $ist))->modify('-' . ((int) $range - 1) . ' days')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $where = 'created_at >= ?' . ($type ? ' AND type = ?' : '');
    $args = $type ? [$from, $type] : [$from];
    $cols = 'id, created_at, type, name, area, service, phone, message, page, source, device';
    $local = static fn (string $t): DateTimeImmutable => (new DateTimeImmutable($t, new DateTimeZone('UTC')))->setTimezone($ist);

    if ($get('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="leads-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Time (IST)', 'Type', 'Name', 'Area', 'Service', 'Mobile', 'Message', 'Page', 'Source', 'Device'], ',', '"', '');
        // A leading = + - @ would run as a formula in Excel, so neutralise it.
        $safe = static fn (string $v): string => preg_match('/^\s*[=+\-@]/', $v) ? "'" . $v : $v;
        foreach (query("SELECT $cols FROM leads WHERE $where ORDER BY id DESC", $args) as $r) {
            fputcsv($out, array_map($safe, [$local($r['created_at'])->format('Y-m-d H:i'), TYPES[$r['type']], $r['name'], $r['area'], $r['service'], $r['phone'], $r['message'], $r['page'], $r['source'], $r['device']]), ',', '"', '');
        }
        exit;
    }

    $counts = query('SELECT type, COUNT(*) FROM leads WHERE created_at >= ? GROUP BY type', [$from])->fetchAll(PDO::FETCH_KEY_PAIR);
    $total = $type ? (int) ($counts[$type] ?? 0) : (int) array_sum($counts);
    $pages = max(1, (int) ceil($total / PER_PAGE));
    $page = min($page, $pages);
    $rows = query("SELECT $cols FROM leads WHERE $where ORDER BY id DESC LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $args)->fetchAll();
} catch (PDOException $e) {
    error_log('Leads dashboard: ' . $e->getMessage());
    http_response_code(503);
    exit('The database is not reachable. Try again shortly.');
}

$link = static fn (array $over): string => h('/leads/dashboard.php?' . http_build_query(array_merge(['range' => $range, 'type' => $type], $over)));
page_top('Leads | Krishna Aircons');
?>
<header><div><h1>Leads</h1><p>Krishna Aircons</p></div>
<form method="post" action="/leads/logout.php"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button class="plain">Sign out</button></form></header>
<main>
<nav class="ranges" aria-label="Period"><?php foreach (RANGES as $k => $n): ?><a href="<?= $link(['range' => $k]) ?>"<?= (string) $k === $range ? ' aria-current="true"' : '' ?>><?= h($n) ?></a><?php endforeach ?></nav>
<ul class="totals">
<li><a href="<?= $link(['type' => '']) ?>"<?= $type === '' ? ' aria-current="true"' : '' ?>><b><?= array_sum($counts) ?></b>All leads</a></li>
<?php foreach (TYPES as $k => $n): ?><li><a href="<?= $link(['type' => $k]) ?>"<?= $type === $k ? ' aria-current="true"' : '' ?>><b><?= (int) ($counts[$k] ?? 0) ?></b><?= h($n) ?></a></li><?php endforeach ?>
</ul>
<p class="note">These count taps on the website. A tap does not always become a call or message, so compare with your phone and WhatsApp.</p>
<?php if (!$rows): ?><p class="empty">No leads in this period yet.</p><?php else: ?>
<p><a href="<?= $link(['export' => 'csv']) ?>">Download as CSV</a></p>
<div class="scroll"><table>
<thead><tr><th scope="col">Time</th><th scope="col">Type</th><th scope="col">Customer</th><th scope="col">Needs</th><th scope="col">Page</th><th scope="col">Came from</th><th scope="col">Device</th><th scope="col"><span class="sr">Delete</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $t = $local($r['created_at']); ?>
<tr><td class="time"><?= $t->format('j M Y') ?><br><?= $t->format('g:i a') ?></td>
<td><?= h(TYPES[$r['type']]) ?></td>
<td><?= h(implode(', ', array_filter([$r['name'], $r['phone'], $r['area']]))) ?></td>
<td><?= h(implode(', ', array_filter([$r['service'], $r['message']]))) ?></td>
<td><?= h($r['page']) ?></td><td><?= h($r['source']) ?></td><td><?= h($r['device']) ?></td>
<td><form method="post" action="<?= $link(['page' => $page]) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button class="plain" name="delete" value="<?= (int) $r['id'] ?>" aria-label="Delete lead from <?= $t->format('j M, g:i a') ?>">Delete</button></form></td></tr>
<?php endforeach ?></tbody></table></div>
<nav class="pages" aria-label="Pages"><?php if ($page > 1): ?><a href="<?= $link(['page' => $page - 1]) ?>">Newer</a><?php endif ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if ($page < $pages): ?><a href="<?= $link(['page' => $page + 1]) ?>">Older</a><?php endif ?></nav>
<?php endif ?>
</main></body></html>
