<?php
// Adds one to today's totals. Keeps only totals: no internet addresses, no cookies, nothing about one person.
declare(strict_types=1);

const SITES = ['digitalizeme.co.za', 'www.digitalizeme.co.za'];
const PAGES = ['/', '/plumbers/', '/salons/', '/guesthouses/', '/startups/', '/samples/plumber/', '/privacy.html', '404'];
const ACTIONS = ['whatsapp', 'call', 'email', 'enquiry'];
const NAMES = [ // website addresses that belong to one place
    '/(^|\.)google\.[a-z.]+$/' => 'google', '/(^|\.)bing\.com$/' => 'bing', '/(^|\.)duckduckgo\.com$/' => 'duckduckgo',
    '/(^|\.)(facebook\.com|fb\.com|fb\.me)$/' => 'facebook', '/(^|\.)instagram\.com$/' => 'instagram', '/(^|\.)(linkedin\.com|lnkd\.in)$/' => 'linkedin',
    '/(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp/' => 'whatsapp',
];
const KEEP_DAYS = 400;
const MAX_FROM = 60;      // different sources in one day, the rest count as "other"
const MAX_DAY = 20000;    // stops a flood of fake visits filling the file

ini_set('display_errors', '0');
header('Cache-Control: no-store');
http_response_code(204);

$get = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
if (!in_array(parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST), SITES, true)) exit;
if (preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) exit;
if (isset($_COOKIE['dm_stats'])) exit; // Jon's own device, signed in to stats.php

$what = $get('what');
$page = preg_replace('/index\.html$/', '', $get('page'));
if (!in_array($page, PAGES, true) || ($what !== 'view' && !in_array($what, ACTIONS, true))) exit;
$from = substr(trim(preg_replace('/[^a-z0-9.]+/', '-', strtolower(substr($get('from'), 0, 80))), '-.'), 0, 40) ?: 'unknown';
foreach (NAMES as $match => $name) if (preg_match($match, $from)) $from = $name;

$dir = dirname(__DIR__) . '/digitalizeme-data';
if (!is_dir($dir) && !@mkdir($dir, 0700, true)) exit;
$h = @fopen("$dir/visits.json", 'c+');
if (!$h || !flock($h, LOCK_EX)) exit;
$text = (string) stream_get_contents($h);
$days = $text === '' ? [] : json_decode($text, true);
if (!is_array($days)) { error_log('digitalizeMe counter: visits.json is damaged, so nothing was counted'); exit; }

date_default_timezone_set('Africa/Johannesburg');
$today = date('Y-m-d');
if (!isset($days[$today])) { // a new day, so also drop the oldest ones
    $oldest = date('Y-m-d', strtotime('-' . KEEP_DAYS . ' days'));
    $days = array_filter($days, fn($d) => $d >= $oldest, ARRAY_FILTER_USE_KEY);
}
$d = $days[$today] ?? ['hits' => 0, 'visits' => 0, 'small' => 0, 'pages' => [], 'from' => [], 'actions' => [], 'contacts' => []];
if ($d['hits'] >= MAX_DAY) exit;
$add = function (string $list, string $key) use (&$d): void { $d[$list][$key] = ($d[$list][$key] ?? 0) + 1; };
if (!isset($d['from'][$from]) && !isset($d['contacts'][$from]) && count($d['from']) + count($d['contacts']) >= MAX_FROM) $from = 'other';

$d['hits']++;
if ($what === 'view') {
    $add('pages', $page);
    if ($from !== 'inside') { // someone arriving, not moving between pages
        $d['visits']++;
        $d['small'] += $get('small') === '1' ? 1 : 0;
        $add('from', $from);
    }
} else {
    $add('actions', $what);
    $add('contacts', $from);
}
$days[$today] = $d;
$json = json_encode($days);
rewind($h); fwrite($h, $json); ftruncate($h, strlen($json)); fclose($h);
