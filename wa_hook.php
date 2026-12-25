<?php
/* 99yatra.in WhatsApp auto-reply bot (Meta WhatsApp Cloud API webhook).
   Meta → App → WhatsApp → Configuration → Callback URL: https://99yatra.in/wa_hook.php
   Verify token: shown in CRM → 📈 99yatra dashboard → WhatsApp bot. Subscribe to "messages".
   Replies only to people who message first (inside WhatsApp's 24-hour window), with real links and rates. */
require __DIR__ . '/config.php';
function wb_token() { return defined('WA_VERIFY_TOKEN') && WA_VERIFY_TOKEN !== '' ? WA_VERIFY_TOKEN : substr(hash('sha256', 'y99hook' . (defined('WA_TOKEN') ? WA_TOKEN : '') . DB_PASS), 0, 24); }
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'token') { echo wb_token(), "\n"; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['hub_mode'] ?? '') === 'subscribe' && hash_equals(wb_token(), (string)($_GET['hub_verify_token'] ?? ''))) { echo preg_replace('/\D/', '', (string)($_GET['hub_challenge'] ?? '')); exit; }
    http_response_code(403); exit('no');
}
$raw = file_get_contents('php://input');
if (defined('WA_APP_SECRET') && WA_APP_SECRET !== '' && !hash_equals('sha256=' . hash_hmac('sha256', $raw, WA_APP_SECRET), (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) { http_response_code(401); exit; }
http_response_code(200); echo 'ok';
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
$d = json_decode($raw, true); $msg = $d['entry'][0]['changes'][0]['value']['messages'][0] ?? null;
if (!$msg || ($msg['type'] ?? '') !== 'text' || !defined('WA_TOKEN') || WA_TOKEN === '' || !defined('WA_PHONE_ID')) exit;
$from = preg_replace('/\D/', '', (string)$msg['from']); $txt = mb_strtolower(trim((string)$msg['text']['body']));
try { $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); } catch (Exception $e) { exit; }
$rows = function ($s, $p = []) use ($db) { $q = $db->prepare($s); $q->execute($p); return $q->fetchAll(); };
/* light flood guard: at most 20 replies per number per hour */
$db->exec("CREATE TABLE IF NOT EXISTS y99_wabot(phone VARCHAR(20) NOT NULL, at DATETIME NOT NULL, q VARCHAR(200) NULL, INDEX(phone,at))");
if ((int)$rows('SELECT COUNT(*) n FROM y99_wabot WHERE phone=? AND at>NOW()-INTERVAL 1 HOUR', [$from])[0]['n'] >= 20) exit;
$db->prepare('INSERT INTO y99_wabot(phone,at,q) VALUES(?,NOW(),?)')->execute([$from, mb_substr($txt, 0, 200)]);
$site = rtrim(defined('SITE_URL') ? SITE_URL : 'https://99yatra.in', '/');
$slug = fn($s) => trim(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($s)), '-');
$cities = array_column($rows("SELECT DISTINCT city c FROM agencies WHERE status='active' AND city<>'' UNION SELECT DISTINCT city FROM stays WHERE status='active' UNION SELECT DISTINCT dest FROM tours WHERE status='active'"), 'c');
$find = function ($w) use ($cities) { $w = trim($w); if ($w === '') return null; foreach ($cities as $c) if (mb_strtolower($c) === $w) return $c; foreach ($cities as $c) if (mb_strpos(mb_strtolower($c), $w) === 0 || mb_strpos($w, mb_strtolower($c)) !== false) return $c; return null; };
$t = preg_replace('/\b(cab|taxi|car|gaadi|gadi|book|booking|chahiye|please|pls|ke liye|ki|ka|for|a|need)\b/u', ' ', $txt);
$reply = '';
if (preg_match('/([a-z\x{0900}-\x{097F} ]+?)\s+(?:to|se|→|-)\s+([a-z\x{0900}-\x{097F} ]+)/u', $t, $m) && ($f = $find($m[1])) && ($to = $find($m[2]) ?: ucwords(trim($m[2])))) {
    $ag = $rows("SELECT COALESCE(a.brand,a.name) n,a.slug,(SELECT MIN(rate) FROM vehicles v WHERE v.agency_id=a.id AND v.status='approved' AND v.mode='taxi') km FROM agencies a WHERE a.city=? AND a.status='active' AND COALESCE(a.demo,0)=0 HAVING km IS NOT NULL ORDER BY km LIMIT 3", [$f]);
    $reply = "🚖 $f → $to cab\n" . ($ag ? implode("\n", array_map(fn($a) => "• {$a['n']} — from ₹{$a['km']}/km\n  $site/cabs.html?a=" . rawurlencode($a['slug']), $ag)) . "\n\nAll options: $site/cab/" . $slug($f) . '-to-' . $slug($to) : "No agency in $f is listed yet. Ask for a callback: $site/");
} elseif (preg_match('/(hotel|stay|room|hostel|homestay|lodge|dharamshala|होटल)\s*(?:in|me|mein)?\s*(.*)/u', $t, $m)) {
    $c = $find($m[2] ?? ''); $l = $c ? $rows("SELECT s.id,s.name,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) p FROM stays s WHERE s.city=? AND s.status='active' AND (s.adm_ok=1 OR s.demo=1) ORDER BY p LIMIT 3", [$c]) : [];
    $reply = $c ? "🏨 Stays in $c\n" . ($l ? implode("\n", array_map(fn($s) => "• {$s['name']} — from ₹" . (int)$s['p'] . "/night\n  $site/stays.html#s{$s['id']}", $l)) : 'None listed yet.') . "\n\nMore: $site/#stays" : "🏨 Which city? Reply like: hotel in Ujjain";
} elseif (preg_match('/(tour|package|yatra|darshan|trip|टूर)\s*(.*)/u', $t, $m)) {
    $c = $find($m[2] ?? ''); $l = $rows("SELECT id,title,price_pp p FROM tours WHERE status='active' AND (adm_ok=1 OR demo=1)" . ($c ? ' AND (dest LIKE ? OR title LIKE ?)' : '') . ' ORDER BY id DESC LIMIT 3', $c ? ["%$c%", "%$c%"] : []);
    $reply = "🧳 Tour packages" . ($c ? " – $c" : '') . "\n" . ($l ? implode("\n", array_map(fn($x) => "• {$x['title']} — ₹" . (int)$x['p'] . "/person\n  $site/tours.html#t{$x['id']}", $l)) : 'None listed yet.') . "\n\nPlan a full trip: $site/#planner";
} elseif (preg_match('/(job|naukri|kaam|driver job|vacancy|नौकरी)/u', $txt)) {
    $reply = "💼 Travel jobs (drivers, guides, hotel staff): $site/#jobs";
} else {
    $reply = "🙏 Namaste! Welcome to 99yatra.in\nReply with:\n• Indore to Ujjain cab\n• hotel in Ujjain\n• tour Omkareshwar\n• job\n\nOr open $site";
}
$base = defined('WA_API_BASE') ? WA_API_BASE : 'https://graph.facebook.com/v20.0';
$c = curl_init($base . '/' . WA_PHONE_ID . '/messages');
curl_setopt_array($c, [CURLOPT_POST => 1, CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . WA_TOKEN, 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode(['messaging_product' => 'whatsapp', 'to' => $from, 'type' => 'text', 'text' => ['body' => mb_substr($reply, 0, 4000), 'preview_url' => true]])]);
curl_exec($c); curl_close($c);
