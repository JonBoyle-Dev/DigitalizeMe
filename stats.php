<?php
// Jon's private visitor numbers. The way in is a link that is only ever emailed to TO, so there is no password.
declare(strict_types=1);

const TO = 'hello@digitalizeme.co.za';
const HOME = 'https://digitalizeme.co.za/';
const PAGES = ['/' => 'Main page', '/plumbers/' => 'Plumbers', '/salons/' => 'Salons', '/guesthouses/' => 'Guesthouses', '/startups/' => 'Start-ups', '/samples/plumber/' => 'Sample plumber site', '/privacy.html' => 'Privacy', '404' => 'Page not found (wrong links)'];
const ACTIONS = ['enquiry' => 'Forms sent', 'whatsapp' => 'WhatsApp button taps', 'call' => 'Phone number taps', 'email' => 'Email link taps'];
const FROM = ['unknown' => 'Typed in, or unknown', 'inside' => 'From another page on this site', 'google' => 'Google search', 'google-ads' => 'Google advert', 'bing' => 'Bing search', 'duckduckgo' => 'DuckDuckGo search', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'whatsapp' => 'WhatsApp', 'whatsapp-status' => 'WhatsApp status', 'other' => 'Everything else'];
const LINKS = ['Facebook post' => 'facebook-post', 'Facebook advert' => 'facebook-advert', 'Instagram bio' => 'instagram-bio', 'WhatsApp status' => 'whatsapp-status', 'Email signature' => 'email-signature', 'Printed card or flyer' => 'print'];

ini_set('display_errors', '0');
date_default_timezone_set('Africa/Johannesburg');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'none'");

$e = fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$dir = dirname(__DIR__) . '/digitalizeme-data';
$key = trim((string) @file_get_contents("$dir/stats-key"));
$right = fn($k): bool => is_string($k) && strlen($key) === 48 && hash_equals($key, $k);

if (isset($_GET['key'])) {
    if ($right($_GET['key'])) setcookie('dm_stats', $key, ['expires' => time() + 86400 * 365, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: stats.php');
    exit;
}
$in = $right($_COOKIE['dm_stats'] ?? null);
$note = '';

// Emails the link. Only ever to TO, and at most once in 10 minutes.
if (!$in && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $note = 'It didn\'t send. Try again in a few minutes.';
    if (is_dir($dir) || @mkdir($dir, 0700, true)) {
        $h = @fopen("$dir/stats-sent", 'c+');
        if ($h && flock($h, LOCK_EX)) {
            if ((int) stream_get_contents($h) > time() - 600) $note = 'A link was sent in the last 10 minutes. Check the inbox, and the spam folder too.';
            else {
                if (strlen($key) !== 48) { $key = bin2hex(random_bytes(24)); if (@file_put_contents("$dir/stats-key", $key) !== 48) $key = ''; @chmod("$dir/stats-key", 0600); }
                $text = "Hi Jon,\r\n\r\nHere's your private link to the visitor numbers:\r\n\r\n" . HOME . "stats.php?key=$key\r\n\r\nOpen it once on each phone or computer you use. After that, " . HOME . "stats.php works by itself there, and your own visits from it aren't counted.\r\n\r\nAnyone with this link can see the numbers, so keep it to yourself.\r\n";
                if ($key !== '' && mail(TO, 'Your visitor numbers', $text, ['From' => 'digitalizeMe website <' . TO . '>', 'Content-Type' => 'text/plain; charset=UTF-8'], '-f' . TO)) {
                    rewind($h); fwrite($h, (string) time());
                    $note = 'Sent. Open the link in that email and you\'re in.';
                }
            }
            fclose($h);
        }
    }
}

if ($in) {
    $span = in_array($_GET['days'] ?? '', ['7', '30', '90'], true) ? (int) $_GET['days'] : 30;
    $text = '';
    if ($h = @fopen("$dir/visits.json", 'r')) { flock($h, LOCK_SH); $text = (string) stream_get_contents($h); fclose($h); }
    $all = $text === '' ? [] : json_decode($text, true);
    $damaged = !is_array($all);
    if ($damaged) $all = [];
    ksort($all);
    $began = array_key_first($all);

    $sum = function (int $first, int $last) use ($all): array { // totals from $first to $last days ago
        $t = ['visits' => 0, 'small' => 0, 'pages' => [], 'from' => [], 'actions' => [], 'contacts' => [], 'daily' => []];
        for ($i = $first; $i >= $last; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $d = $all[$day] ?? [];
            $t['daily'][$day] = $d['visits'] ?? 0;
            foreach (['visits', 'small'] as $k) $t[$k] += $d[$k] ?? 0;
            foreach (['pages', 'from', 'actions', 'contacts'] as $k) foreach ($d[$k] ?? [] as $n => $c) $t[$k][$n] = ($t[$k][$n] ?? 0) + $c;
        }
        return $t;
    };
    $now = $sum($span - 1, 0);
    $old = $sum($span * 2 - 1, $span);
    $hasOld = $began !== null && $began <= date('Y-m-d', strtotime('-' . ($span * 2 - 1) . ' days'));
    $change = function (int $a, int $b) use ($hasOld, $span): string {
        if (!$hasOld) return '';
        return $a === $b ? "Same as the $span days before" : abs($a - $b) . ($a > $b ? ' more' : ' fewer') . " than the $span days before";
    };
    $many = fn(int $n, string $one, string $more): string => number_format($n, 0, '', ' ') . ' ' . ($n === 1 ? $one : $more);
    $contacts = array_sum($now['actions']);
    $sources = array_keys($now['from'] + $now['contacts']);
    usort($sources, fn($a, $b) => [$now['from'][$b] ?? 0, $now['contacts'][$b] ?? 0] <=> [$now['from'][$a] ?? 0, $now['contacts'][$a] ?? 0]);
    $nice = fn($s): string => FROM[$s] ?? (strpos((string) $s, '.') ? (string) $s : ucfirst(str_replace('-', ' ', (string) $s)));
    arsort($now['pages']);
    $top = max(1, ...array_values($now['daily']));
    $step = 10 ** (int) floor(log10($top)); // a round number for the top of the chart
    foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $m) if ($step * $m >= $top) { $top = $step * $m; break; }
    $short = fn(string $day): string => date('j M', strtotime($day));
}
?>
<!DOCTYPE html>
<html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Visitor numbers | digitalizeMe</title><meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Instrument+Sans:wght@400;600&display=swap">
<style>
*{box-sizing:border-box;min-width:0}body{margin:0;background:#fff;color:#0C1418;font:17px/1.55 'Instrument Sans',system-ui,sans-serif}
h1,h2,p{margin:0}h1,h2{font-family:Outfit,system-ui,sans-serif;line-height:1.1;letter-spacing:-.02em}h1{font-size:clamp(32px,5vw,46px)}h2{font-size:25px;margin-bottom:14px}
a{color:#0B53BD}:focus-visible{outline:3px solid #0B62E0;outline-offset:3px}
main{max-width:1000px;margin:auto;padding:36px max(4vw,18px) 72px}.soft{color:#4A5866;font-size:16px}
.head{display:flex;flex-wrap:wrap;gap:18px 32px;align-items:center;justify-content:space-between}
.span{display:flex;gap:6px}.span a{display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:12px;background:#EDF3FA;color:#0C1418;font-weight:600;text-decoration:none}.span a[aria-current]{background:#081223;color:#fff}
.big{display:grid;gap:26px 40px;margin:36px 0 44px}.big b{display:block;font:700 60px/1 Outfit,system-ui,sans-serif;letter-spacing:-.03em}.big span{display:block;font-weight:600;margin-top:6px}
.chart{display:grid;grid-template-columns:auto 1fr;gap:6px 10px;margin-bottom:52px;font-size:14px;color:#4A5866}.scale{display:flex;flex-direction:column;justify-content:space-between;text-align:right;height:190px;line-height:1;margin-block:-7px}
.bars{display:flex;gap:2px;height:176px;border-top:1px solid #DDE4EE;border-bottom:1px solid #9AA8B8}.bars i{position:relative;flex:1;display:flex;align-items:flex-end;justify-content:center}.bars i::before{content:"";width:100%;max-width:40px;height:var(--h);background:#0B62E0;border-radius:4px 4px 0 0}
.bars i:hover{background:#EDF3FA}.bars em{display:none;position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);z-index:1;background:#081223;color:#fff;border-radius:8px;padding:6px 10px;font-style:normal;white-space:nowrap}.bars i:hover em{display:block}.bars i:nth-child(-n+4) em{left:0;transform:none}.bars i:nth-last-child(-n+4) em{left:auto;right:0;transform:none}
.ends{grid-column:2;display:flex;justify-content:space-between}
.two{display:grid;gap:44px 56px}table{width:100%;border-collapse:collapse}th,td{text-align:right;padding:10px 0 10px 14px;border-top:1px solid #DDE4EE;font-variant-numeric:tabular-nums;vertical-align:top}th:first-child,td:first-child{text-align:left;padding-left:0;overflow-wrap:anywhere}thead th{border:0;font-size:15px;color:#4A5866;padding-top:0}tbody th{font-weight:400}
.links{margin-top:52px;background:#EDF3FA;border-radius:20px;padding:26px}.links dl{margin:18px 0 0;display:grid;gap:12px 24px}.links dt{font-weight:600}.links dd{margin:0;overflow-wrap:anywhere;user-select:all}
.in{max-width:560px;padding-top:12vh}.in p{margin:16px 0 24px}button{min-height:52px;padding:10px 26px;border:0;border-radius:14px;background:#0B62E0;color:#fff;font:600 17px/1.2 'Instrument Sans',system-ui,sans-serif;cursor:pointer}button:hover{background:#081223}.warn{margin-top:20px;font-weight:600}
@media(min-width:700px){.big{grid-template-columns:repeat(3,1fr)}.two{grid-template-columns:repeat(2,minmax(0,1fr))}.links dl{grid-template-columns:auto 1fr}}
</style></head><body><main>
<?php if (!$in): ?>
<div class="in"><h1>Visitor numbers</h1><p>These are private. Press the button and a sign-in link goes to Jon's inbox.</p>
<form method="post" action="stats.php"><button>Email Jon the link</button></form>
<p role="status"><b><?= $e($note) ?></b></p><a href="./">Back to digitalizeMe</a></div>
<?php else: ?>
<div class="head"><div><h1>Visitor numbers</h1><p class="soft"><?= $began ? 'Counting since ' . $e(date('j F Y', strtotime($began))) : 'Nothing counted yet. Visits show up here as they happen.' ?></p></div>
<nav class="span" aria-label="Period"><?php foreach ([7, 30, 90] as $n): ?><a href="?days=<?= $n ?>"<?= $n === $span ? ' aria-current="page"' : '' ?>><?= $n ?> days</a><?php endforeach ?></nav></div>
<?php if ($damaged): ?><p class="warn">The file with the numbers is damaged, so new visits aren't being counted. Restore visits.json in digitalizeme-data from a backup, or delete it to start again.</p><?php endif ?>
<div class="big">
<div><b><?= number_format($now['visits'], 0, '', ' ') ?></b><span><?= $now['visits'] === 1 ? 'visit' : 'visits' ?></span><p class="soft"><?= $e($change($now['visits'], $old['visits'])) ?></p></div>
<div><b><?= number_format($contacts, 0, '', ' ') ?></b><span>forms and taps to reach you</span><p class="soft"><?= $e($change($contacts, array_sum($old['actions']))) ?></p></div>
<div><b><?= $now['visits'] ? round($now['small'] / $now['visits'] * 100) . '%' : '-' ?></b><span>of visits on a phone</span></div>
</div>
<h2>Visits each day</h2>
<div class="chart"><div class="scale" aria-hidden="true"><span><?= $top ?></span><span>0</span></div>
<div class="bars" role="img" aria-label="Visits each day. Most in one day: <?= max($now['daily']) ?>."><?php foreach ($now['daily'] as $day => $n): ?><i style="--h:<?= round($n / $top * 100, 1) ?>%"><em><?= $e($short($day) . ': ' . $many($n, 'visit', 'visits')) ?></em></i><?php endforeach ?></div>
<div class="ends"><span><?= $e($short(array_key_first($now['daily']))) ?></span><span>Today</span></div></div>
<div class="two">
<section><h2>Where they came from</h2><table><thead><tr><th scope="col">Source</th><th scope="col">Visits</th><th scope="col">Contacted you</th></tr></thead><tbody>
<?php foreach (array_slice($sources, 0, 25) as $s): ?><tr><th scope="row"><?= $e($nice($s)) ?></th><td><?= $s === 'inside' ? '' : $now['from'][$s] ?? 0 ?></td><td><?= $now['contacts'][$s] ?? 0 ?></td></tr>
<?php endforeach ?><?php if (!$sources): ?><tr><td colspan="3">Nothing yet</td></tr><?php endif ?></tbody></table></section>
<section><h2>How they reached you</h2><table><tbody>
<?php foreach (ACTIONS as $k => $n): ?><tr><th scope="row"><?= $n ?></th><td><?= $now['actions'][$k] ?? 0 ?></td></tr>
<?php endforeach ?></tbody></table><h2 style="margin-top:44px">Pages they opened</h2><table><tbody>
<?php foreach ($now['pages'] as $p => $n): ?><tr><th scope="row"><?= $e(PAGES[$p] ?? $p) ?></th><td><?= $n ?></td></tr>
<?php endforeach ?><?php if (!$now['pages']): ?><tr><td>Nothing yet</td></tr><?php endif ?></tbody></table></section>
</div>
<section class="links"><h2>Links that tell you what worked</h2><p>Use these in place of the plain address. Each one gets its own line under "Where they came from". You can put any word after <b>from=</b>, such as the name of an advert.</p><dl>
<?php foreach (LINKS as $n => $tag): ?><dt><?= $n ?></dt><dd><?= HOME ?>?from=<?= $tag ?></dd>
<?php endforeach ?></dl></section>
<p class="soft" style="margin-top:32px">These are good estimates, not exact counts. The same person coming back counts as another visit, and some browsers block counters. A tap on WhatsApp doesn't always mean they sent a message. Visits from this device aren't counted.</p>
<?php endif ?>
</main></body></html>
