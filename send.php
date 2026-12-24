<?php
// Emails a price builder enquiry to Jon. Needs PHP hosting, such as cPanel. It can't run on GitHub Pages.
declare(strict_types=1);

const TO = 'hello@digitalizeme.co.za';
const SITES = ['digitalizeme.co.za', 'www.digitalizeme.co.za'];
const PER_HOUR = 5;     // enquiries from one connection
const PER_DAY = 100;    // enquiries in total
const MAX_PICS = 8;
const MAX_PIC_BYTES = 2000000;

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function finish(int $status, string $message) { // always ends the script
    http_response_code($status);
    echo json_encode(['ok' => $status === 200, 'message' => $message]);
    exit;
}

// One line of text, safe to use in an email heading
function line(string $key, int $max): string {
    $v = $_POST[$key] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) return '';
    return mb_substr(trim(preg_replace('/[\p{C}\s]+/u', ' ', $v)), 0, $max);
}

// Allows a few enquiries an hour from one connection. Stores a scrambled address, never the address itself.
function allowed(): bool {
    $dir = dirname(__DIR__) . '/digitalizeme-data';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) return true;
    $h = @fopen("$dir/limits.json", 'c+');
    if (!$h || !flock($h, LOCK_EX)) return true;
    $d = json_decode((string) stream_get_contents($h), true);
    if (!is_array($d) || !isset($d['salt'], $d['hits'])) $d = ['salt' => bin2hex(random_bytes(16)), 'hits' => []];
    $now = time();
    $d['hits'] = array_values(array_filter($d['hits'], fn($x) => $x[0] > $now - 86400));
    foreach ($d['hits'] as &$x) if ($x[0] <= $now - 3600) $x[1] = '';
    unset($x);
    $who = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $d['salt']);
    $ok = count($d['hits']) < PER_DAY && count(array_filter($d['hits'], fn($x) => $x[1] === $who)) < PER_HOUR;
    if ($ok) $d['hits'][] = [$now, $who];
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fclose($h);
    return $ok;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); finish(405, 'Please use the form on the website.'); }
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !in_array(parse_url($origin, PHP_URL_HOST), SITES, true)) finish(403, 'Please use the form on the website.');
if (!$_POST) finish(413, 'That was too big to send. Try fewer photos.');
if (line('company_fax', 50) !== '') finish(200, 'Sent.'); // hidden field that only spam robots fill in

$name = line('name', 80);
$email = line('email', 150);
$phone = line('phone', 30);
$business = line('business', 60);
if ($name === '') finish(422, 'Please add your name.');
if ($email === '' && $phone === '') finish(422, 'Please add an email address or phone number.');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) finish(422, 'Please check your email address.');
if ($phone !== '' && !preg_match('/^\+?[0-9 ()\-]{7,}$/', $phone)) finish(422, 'Please check your phone number.');
$brief = $_POST['brief'] ?? '';
if (!is_string($brief) || !mb_check_encoding($brief, 'UTF-8')) finish(422, 'Something went wrong with the details.');
$brief = mb_substr(trim(str_replace(["\r\n", "\r"], "\n", $brief)), 0, 8000);

$pics = [];
$up = $_FILES['pics'] ?? null;
if (is_array($up) && is_array($up['name'] ?? null)) {
    foreach (array_slice(array_keys($up['name']), 0, MAX_PICS) as $i) {
        if ($up['error'][$i] !== UPLOAD_ERR_OK || $up['size'][$i] > MAX_PIC_BYTES || !is_uploaded_file($up['tmp_name'][$i])) continue;
        $type = @getimagesize($up['tmp_name'][$i])['mime'] ?? '';
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$type] ?? '';
        if ($ext === '') continue;
        $label = preg_match('/^(logo|main-photo|gallery-[1-6])\b/', (string) $up['name'][$i], $m) ? $m[1] : 'photo-' . ($i + 1);
        $pics["$label.$ext"] = [$type, file_get_contents($up['tmp_name'][$i])];
    }
}
if (!allowed()) finish(429, 'That\'s a lot of enquiries at once. Please WhatsApp Jon instead.');

$wa = preg_replace('/\D/', '', $phone);
if (strpos($wa, '0') === 0) $wa = '27' . substr($wa, 1);
$sent = line('photos', 3);
$text = "New enquiry from digitalizeme.co.za\n\n"
    . "Name: $name\nEmail: " . ($email ?: 'not given') . "\nPhone: " . ($phone ?: 'not given') . "\n"
    . ($phone !== '' ? "WhatsApp: https://wa.me/$wa\n" : '')
    . 'Pictures attached: ' . count($pics) . (ctype_digit($sent) && (int) $sent > count($pics) ? " of $sent, so ask for the rest" : '') . "\n"
    . ($email !== '' ? "\nPress reply to answer them.\n" : "\nThey didn't give an email address, so replying to this email won't reach them.\n")
    . "\n----------------------------------------\n\n$brief\n";

$mark = 'dm' . bin2hex(random_bytes(12));
$body = "--$mark\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text));
foreach ($pics as $file => [$type, $data]) {
    $body .= "--$mark\r\nContent-Type: $type; name=\"$file\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$file\"\r\n\r\n" . chunk_split(base64_encode($data));
}
$body .= "--$mark--\r\n";
$headers = ['From' => 'digitalizeMe website <' . TO . '>', 'MIME-Version' => '1.0', 'Content-Type' => "multipart/mixed; boundary=\"$mark\""];
if ($email !== '') $headers['Reply-To'] = $email;
$subject = mb_encode_mimeheader('Website enquiry: ' . ($business ?: $name), 'UTF-8', 'B', "\r\n");

if (!mail(TO, $subject, $body, $headers, '-f' . TO)) { error_log('digitalizeMe enquiry: mail() refused the message'); finish(502, 'It didn\'t send.'); }
finish(200, 'Sent.');
