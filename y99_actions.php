<?php
/* 99yatra.in v9.0 — home page editor, listing approval, paid / free feature switches.
   Required from api.php after admin2_actions.php (needs a2_* helpers). */

function y99_migrate() {
    global $db; static $done = false; if ($done) return; $done = true;
    $mark = __DIR__ . '/private/y99.v1'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS site_cfg(k VARCHAR(40) PRIMARY KEY, v MEDIUMTEXT NOT NULL)");
    $q("CREATE TABLE IF NOT EXISTS y99_features(fkey VARCHAR(30) PRIMARY KEY, label VARCHAR(80) NOT NULL, on_ TINYINT NOT NULL DEFAULT 1, paid TINYINT NOT NULL DEFAULT 0, price INT NOT NULL DEFAULT 0, unit VARCHAR(20) NOT NULL DEFAULT 'month', note VARCHAR(200) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0)");
    $q("CREATE TABLE IF NOT EXISTS y99_unlocks(agency_id INT NOT NULL, fkey VARCHAR(30) NOT NULL, until DATE NULL, note VARCHAR(120) NULL, PRIMARY KEY(agency_id, fkey))");
    foreach (['stays', 'tours'] as $t) { $q("ALTER TABLE $t ADD COLUMN adm_ok TINYINT NOT NULL DEFAULT 0"); $q("UPDATE $t SET adm_ok=1"); }   // what is live today stays live
    $s = $db->prepare('INSERT IGNORE INTO y99_features(fkey,label,note,sort) VALUES(?,?,?,?)');
    foreach (Y99_FEATS as $i => $f) $s->execute([$f[0], $f[1], $f[2], $i]);
    @file_put_contents($mark, date('c'));
}
const Y99_FEATS = [
    ['vehicles', 'List cabs, buses, bikes & drivers', 'Agencies add vehicles (admin still approves each one)'],
    ['stays', 'List hotels, hostels, villas & homestays', 'Hosts add stays and rooms'],
    ['tours', 'List tour packages', 'Tour operators publish day-wise tours'],
    ['storefront', 'Own storefront page & share link', '99yatra.in/?a=your-name page'],
    ['crm', 'CRM & accounting (khata, invoices, expenses)', 'Partner CRM books and bills'],
    ['leads', 'Receive callback leads', 'Customer callback requests sent to partners'],
    ['ads', 'Advertise / featured on home page', 'Paid boost on the home page'],
    ['reels', 'Video posts & reels', 'Partners post videos in the travel feed'],
    ['chat', 'Direct chat with customers', 'Private messages from partners'],
    ['corporate', 'Corporate & monthly trips', 'Company bookings and monthly billing'],
];
/* which actions belong to which feature (partner side only; customers are never charged) */
const Y99_GATE = ['v_add' => 'vehicles', 'veh_import' => 'vehicles', 'stay_save' => 'stays', 'stay_photo_up' => 'stays', 'tour_save' => 'tours',
    'ad_save' => 'ads', 's2_video_up' => 'reels', 's2_dm_send' => 'chat'];
y99_migrate();   // once per server (marker file in private/)

function y99_feats() { y99_migrate(); return a2_rows('SELECT * FROM y99_features ORDER BY sort,fkey'); }
function y99_feat($k) { y99_migrate(); return a2_one('SELECT * FROM y99_features WHERE fkey=?', [$k]); }
function y99_unlocked($agency, $k) { return (bool)a2_one('SELECT 1 x FROM y99_unlocks WHERE agency_id=? AND fkey=? AND (until IS NULL OR until>=CURDATE())', [(int)$agency, $k]); }
/* the check: off → nobody; paid → partners need an unlock from the admin */
function y99_gate($k, $u) {
    $f = y99_feat($k); if (!$f) return;
    if (!(int)$f['on_']) fail('“' . $f['label'] . '” is switched off on 99yatra.in right now.', 403);
    if ((int)$f['paid'] && $u && $u['role'] !== 'admin' && $u['role'] !== 'customer' && !y99_unlocked($u['agency_id'] ?? 0, $k)) {
        $ph = defined('ADMIN_PHONE') ? ADMIN_PHONE : '';
        fail('“' . $f['label'] . '” is a paid feature' . ($f['price'] ? ' (₹' . number_format((int)$f['price']) . ' / ' . $f['unit'] . ')' : '') . '. Buy it in CRM → 💎 Plans & boost, or call / WhatsApp the 99yatra team' . ($ph ? ' on ' . $ph : '') . ' to switch it on for you.', 402);
    }
}
if (!empty($a) && isset(Y99_GATE[$a])) { $gu = me(); if ($gu) y99_gate(Y99_GATE[$a], $gu); }

require_once __DIR__ . '/y99_net.php';   // v9.2: travel jobs + networking (its own switch runs here)

/* home page settings, edited by the admin */
const Y99_HOME_DEF = ['ann_on' => 1, 'ann_text' => '99yatra.in: 0% platform commission for travel agencies, hotels & hostels — always, not just at launch.',
    'badge' => '', 'title' => '', 'lead' => '', 'title_hi' => '', 'lead_hi' => '',
    'stats' => [['13', 'Industry Categories'], ['20', 'Global Languages'], ['0%', 'Middleman Commission']],
    'imgs' => ['', '', ''], 'sec' => ['cats' => 1, 'featured' => 1, 'agencies' => 1, 'social' => 1, 'events' => 1, 'apps' => 1],
    'pins' => [], 'count' => 24];
function y99_home() {
    y99_migrate(); $r = a2_one("SELECT v FROM site_cfg WHERE k='home'"); $c = $r ? (json_decode($r['v'], true) ?: []) : [];
    return array_replace_recursive(Y99_HOME_DEF, $c);
}
function y99_url($s) { $s = trim((string)$s); return preg_match('~^(https://|uploads/)[^\s"\'<>]{3,400}$~', $s) ? $s : ''; }

switch ($a) {
case 'y99_home':
    $f = array_map(fn($x) => ['k' => $x['fkey'], 'on' => (int)$x['on_'], 'paid' => (int)$x['paid']], y99_feats());
    out(['home' => y99_home(), 'features' => $f]);

case 'y99_home_save':
    a2_need_admin('content'); $c = y99_home();
    foreach (['ann_text' => 300, 'badge' => 120, 'title' => 160, 'lead' => 400, 'title_hi' => 160, 'lead_hi' => 400] as $k => $n) if (isset($in[$k])) $c[$k] = mb_substr(strip_tags(trim((string)$in[$k])), 0, $n);
    $c['ann_on'] = !empty($in['ann_on']) ? 1 : 0;
    if (isset($in['stats']) && is_array($in['stats'])) { $c['stats'] = []; foreach (array_slice($in['stats'], 0, 3) as $s) $c['stats'][] = [mb_substr(strip_tags((string)($s[0] ?? '')), 0, 10), mb_substr(strip_tags((string)($s[1] ?? '')), 0, 40)]; }
    if (isset($in['imgs']) && is_array($in['imgs'])) $c['imgs'] = array_map('y99_url', array_pad(array_slice($in['imgs'], 0, 3), 3, ''));
    if (isset($in['sec']) && is_array($in['sec'])) foreach (array_keys(Y99_HOME_DEF['sec']) as $k) $c['sec'][$k] = !empty($in['sec'][$k]) ? 1 : 0;
    if (isset($in['pins'])) $c['pins'] = array_values(array_slice(array_filter(array_map(fn($p) => preg_match('/^[vst]\d{1,9}$/', (string)$p) ? (string)$p : '', (array)$in['pins'])), 0, 12));
    $c['count'] = max(6, min(60, (int)($in['count'] ?? $c['count'])));
    a2_run('REPLACE INTO site_cfg(k,v) VALUES(?,?)', ['home', json_encode($c, JSON_UNESCAPED_UNICODE)]);
    out(['ok' => 1, 'home' => $c]);

case 'y99_feat_list':
    a2_need_admin('full');
    out(['features' => y99_feats(), 'unlocks' => a2_rows('SELECT u.agency_id,u.fkey,u.until,u.note,COALESCE(a.brand,a.name) agency FROM y99_unlocks u LEFT JOIN agencies a ON a.id=u.agency_id ORDER BY a.name,u.fkey'),
        'agencies' => a2_rows("SELECT id,COALESCE(brand,name) name,city FROM agencies WHERE status='active' ORDER BY name LIMIT 500")]);

case 'y99_feat_save':
    a2_need_admin('full'); $k = a2_s('fkey', 30); if (!y99_feat($k)) fail('Unknown feature.');
    $unit = in_array($in['unit'] ?? '', ['month', 'year', 'listing', 'one-time'], true) ? $in['unit'] : 'month';
    a2_run('UPDATE y99_features SET label=?,on_=?,paid=?,price=?,unit=?,note=? WHERE fkey=?', [a2_s('label', 80) ?: $k, !empty($in['on']) ? 1 : 0, !empty($in['paid']) ? 1 : 0, max(0, min(10000000, a2_i('price'))), $unit, a2_s('note', 200), $k]);
    out(['ok' => 1]);

case 'y99_unlock_save':
    a2_need_admin('full'); $ag = a2_i('agency_id'); $k = a2_s('fkey', 30);
    if (!a2_one('SELECT id FROM agencies WHERE id=?', [$ag]) || !y99_feat($k)) fail('Choose the partner and the feature.');
    $until = a2_s('until', 10); $until = preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) ? $until : null;
    a2_run('REPLACE INTO y99_unlocks(agency_id,fkey,until,note) VALUES(?,?,?,?)', [$ag, $k, $until, a2_s('note', 120)]);
    out(['ok' => 1]);

case 'y99_unlock_del':
    a2_need_admin('full'); a2_run('DELETE FROM y99_unlocks WHERE agency_id=? AND fkey=?', [a2_i('agency_id'), a2_s('fkey', 30)]); out(['ok' => 1]);

case 'y99_pending':
    a2_need_admin('listings'); y99_migrate();
    out(['vehicles' => a2_rows("SELECT v.id,v.name,v.type,v.seats,v.rate,v.city,COALESCE(a.brand,a.name) agency FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.status='pending' ORDER BY v.id DESC LIMIT 200"),
        'stays' => a2_rows("SELECT s.id,s.name,s.kind,s.city,COALESCE(a.brand,a.name) agency,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id) from_price FROM stays s JOIN agencies a ON a.id=s.agency_id WHERE s.adm_ok=0 AND s.demo=0 ORDER BY s.id DESC LIMIT 200"),
        'tours' => a2_rows("SELECT t.id,t.title,t.dest,t.days,t.price_pp,COALESCE(a.brand,a.name) agency FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE t.adm_ok=0 AND t.demo=0 ORDER BY t.id DESC LIMIT 200"),
        'jobs' => (function () { try { y99_migrate3(); return a2_rows("SELECT j.id,j.title,j.role,j.city,j.sal_min,j.sal_max,j.sal_per,COALESCE(a.brand,a.name) agency FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id WHERE j.adm_ok=0 AND j.status='active' ORDER BY j.id DESC LIMIT 200"); } catch (Exception $e) { return []; } })()]);

case 'y99_approve':
    a2_need_admin('listings'); $id = a2_i('id'); $ok = !empty($in['ok']);
    switch ($in['type'] ?? '') {
        case 'vehicle': a2_run('UPDATE vehicles SET status=? WHERE id=?', [$ok ? 'approved' : 'rejected', $id]); break;
        case 'stay': a2_run('UPDATE stays SET adm_ok=?' . ($ok ? '' : ",status='suspended'") . ' WHERE id=?', [$ok ? 1 : 0, $id]); break;
        case 'tour': a2_run('UPDATE tours SET adm_ok=?' . ($ok ? '' : ",status='paused'") . ' WHERE id=?', [$ok ? 1 : 0, $id]); break;
        case 'job': a2_run('UPDATE y99_jobs SET adm_ok=?' . ($ok ? '' : ",status='closed'") . ' WHERE id=?', [$ok ? 1 : 0, $id]); if ($ok) y99_job_alert($id); break;
        default: fail('Bad type.');
    }
    out(['ok' => 1]);
}

/* ================= v9.1 — Google Drive media, Check my data, AI import kit, automatic payment reminders ================= */
function y99_migrate2() {
    global $db; static $done = false; if ($done) return; $done = true;
    $mark = __DIR__ . '/private/y99.v2'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("ALTER TABLE agencies ADD COLUMN catalogue VARCHAR(300) NULL"); $q("ALTER TABLE agencies ADD COLUMN logo VARCHAR(300) NULL");
    $q("ALTER TABLE vehicles ADD COLUMN photo VARCHAR(300) NULL"); $q("ALTER TABLE tours ADD COLUMN photo VARCHAR(300) NULL");
    $q("CREATE TABLE IF NOT EXISTS y99_autorem(agency_id INT PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 0, every_days INT NOT NULL DEFAULT 3, max_n INT NOT NULL DEFAULT 3)");
    $q("CREATE TABLE IF NOT EXISTS y99_remlog(id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(5) NOT NULL, bid INT NOT NULL, how VARCHAR(10) NOT NULL, sent DATETIME NOT NULL, INDEX(kind,bid))");
    @file_put_contents($mark, date('c'));
}
y99_migrate2();
/* "gd:<id>" (from the Drive button), a Drive share link, or an https link → stored value; '' to clear */
function y99_media($v) {
    $v = trim((string)$v); if ($v === '') return '';
    if (preg_match('~^gd:([\w-]{20,80})$~', $v, $m) || preg_match('~drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:export=\w+&)?id=)([\w-]{20,80})~', $v, $m)) return 'gd:' . $m[1];
    if (preg_match('~^https://[^\s"\'<>]{4,290}$~', $v)) return $v;
    fail('Use the Google Drive button, or paste a Drive share link / an https:// link.');
}
function y99_partner() { $u = need(['owner', 'manager']); if (!(int)$u['agency_id']) fail('No agency on this login.', 403); return $u; }

/* ---------- unpaid money for an agency (cab, stay and tour bookings) ---------- */
function y99_unpaid($ag, $days_after = 0) {
    $ag = (int)$ag; $cut = date('Y-m-d', time() - $days_after * 86400);
    $cab = a2_rows("SELECT 'cab' kind,b.id,b.trip_date d,COALESCE(NULLIF(b.est_amount,0),b.amount) total,COALESCE(b.paid_amt,0) paid,u.name,u.phone FROM bookings b JOIN users u ON u.id=b.customer_id WHERE b.agency_id=? AND b.status='completed' AND b.pay_status<>'paid' AND b.trip_date<=?", [$ag, $cut]);
    $sty = a2_rows("SELECT 'stay' kind,b.id,b.checkout d,b.amount total,COALESCE(b.paid_amt,0) paid,u.name,u.phone FROM stay_bookings b JOIN users u ON u.id=b.customer_id WHERE b.agency_id=? AND b.status IN('confirmed','completed') AND b.pay_status<>'paid' AND b.checkout<=?", [$ag, $cut]);
    $tur = a2_rows("SELECT 'tour' kind,b.id,b.travel_date d,b.total,COALESCE(b.paid_amt,0) paid,u.name,u.phone FROM tour_bookings b JOIN users u ON u.id=b.customer_id WHERE b.agency_id=? AND b.status IN('confirmed','completed') AND b.pay_status<>'paid' AND b.travel_date<=?", [$ag, $cut]);
    $o = [];
    foreach (array_merge($cab, $sty, $tur) as $r) { $r['due'] = round((float)$r['total'] - (float)$r['paid']); if ($r['due'] >= 1) $o[] = $r; }
    usort($o, fn($a, $b) => strcmp($a['d'], $b['d'])); return $o;
}
function y99_remcount($kind, $bid) { $r = a2_one('SELECT COUNT(*) n,MAX(sent) last FROM y99_remlog WHERE kind=? AND bid=?', [$kind, (int)$bid]); return $r ?: ['n' => 0, 'last' => null]; }
function y99_remtext($brand, $r) { return $brand . ': gentle reminder — ₹' . number_format($r['due']) . ' is still due for your ' . $r['kind'] . ' booking #' . $r['id'] . ' (' . $r['d'] . '). Please pay by UPI or reply if already paid. Thank you!'; }
/* hourly, 9 am – 8 pm: sends WhatsApp where the WhatsApp API is set up; otherwise the partner sees them ready in CRM › Payment reminders */
function y99_ar_sweep() {
    $h = (int)date('G'); if ($h < 9 || $h >= 20) return;
    $tick = __DIR__ . '/private/y99_ar.tick'; if (is_file($tick) && filemtime($tick) > time() - 3600) return; @touch($tick);
    if (is_file(__DIR__ . '/wa_lib.php')) require_once __DIR__ . '/wa_lib.php';
    if (!function_exists('v7_wa') || !defined('WA_TPL_UPDATE') || WA_TPL_UPDATE === '') return;
    foreach (a2_rows('SELECT r.*,COALESCE(a.brand,a.name) brand FROM y99_autorem r JOIN agencies a ON a.id=r.agency_id WHERE r.enabled=1 AND a.status=\'active\'') as $s) {
        foreach (array_slice(y99_unpaid($s['agency_id'], 1), 0, 40) as $r) {
            $c = y99_remcount($r['kind'], $r['id']);
            if ((int)$c['n'] >= (int)$s['max_n'] || ($c['last'] && strtotime($c['last']) > time() - (int)$s['every_days'] * 86400)) continue;
            if (v7_wa($r['phone'], y99_remtext($s['brand'], $r), 'pay_reminder')) a2_run('INSERT INTO y99_remlog(kind,bid,how,sent) VALUES(?,?,?,NOW())', [$r['kind'], $r['id'], 'wa']);
        }
    }
}
try { y99_ar_sweep(); } catch (Exception $e) {}

/* ---------- AI import kits ---------- */
const Y99_KITS = [
    'vehicles' => ['Vehicles (cabs, buses, bikes)', 'CRM › Import', ['name' => [1, 'Vehicle name, e.g. "Swift Dzire AC".'], 'type' => [1, 'car, bike or bus — exactly one of these.'], 'service' => [1, 'taxi (with driver) or rent (self-drive / bike rent).'], 'rate' => [1, 'Rate in rupees, number only (per km for taxi, per day for rent).'], 'seats' => [0, 'Seats, whole number.'], 'plate' => [0, 'Number plate, e.g. MP09AB1234.'], 'model_year' => [0, 'Year, e.g. 2022.'], 'ac' => [0, '1 for AC, 0 for non-AC.'], 'fuel' => [0, 'petrol, diesel, cng or electric.'], 'gear' => [0, 'manual or automatic.'], 'bags' => [0, 'Number of bags, whole number.'], 'insurance_expiry' => [0, 'Date YYYY-MM-DD.']],
        [['Swift Dzire AC', 'car', 'taxi', '11', '4', 'MP09AB1234', '2022', '1', 'cng', 'manual', '2', '2027-03-31'], ['Tempo Traveller 12 seater', 'bus', 'taxi', '24', '12', '', '2021', '1', 'diesel', 'manual', '8', '']]],
    'tours' => ['Tour packages', 'CRM › Check my data › Import tours', ['title' => [1, 'Tour name, max 120 letters.'], 'dest' => [1, 'Main places, e.g. "Ujjain, Omkareshwar".'], 'start_city' => [0, 'Where the tour starts.'], 'days' => [1, 'Days, whole number.'], 'nights' => [0, 'Nights, whole number.'], 'price_pp' => [1, 'Price per adult in rupees, number only.'], 'child_pp' => [0, 'Price per child, number only.'], 'highlights' => [0, 'One short line.'], 'itinerary' => [0, 'Day-wise plan in one cell: "Day 1: … | Day 2: …".'], 'inclusions' => [0, 'What is included, separated by | .'], 'exclusions' => [0, 'What is not included, separated by | .']],
        [['Ujjain–Omkareshwar darshan', 'Ujjain, Omkareshwar', 'Indore', '2', '1', '3999', '2500', 'Two Jyotirlingas in one trip', 'Day 1: Indore pickup, Ujjain darshan | Day 2: Omkareshwar, drop Indore', 'AC cab | 1 night hotel', 'Meals | Entry tickets']]],
];
function y99_kit_csv($k) { $K = Y99_KITS[$k]; $o = fopen('php://temp', 'w+'); fputcsv($o, array_keys($K[2])); foreach ($K[3] as $r) fputcsv($o, $r); rewind($o); return "\xEF\xBB\xBF" . stream_get_contents($o); }
function y99_kit_prompt($k) {
    $K = Y99_KITS[$k]; $spec = ''; foreach ($K[2] as $c => $d) $spec .= "- $c" . ($d[0] ? ' (REQUIRED)' : ' (optional)') . ": {$d[1]}\n";
    return "99YATRA DATA CONVERTER — {$K[0]}\nPaste everything below into any AI chat (ChatGPT, Gemini, Claude, Copilot…) and attach your own file (Excel, PDF, photo of the register…).\n" . str_repeat('=', 60) . "\n\n"
    . "You are a careful data-entry assistant. Convert my data into the exact CSV format below so I can upload it to 99yatra.in.\n\n"
    . "STEP 1 — UNDERSTAND FIRST, do not make the CSV yet. If no file is attached, ask for it. Read it, tell me in 3–5 lines what you found, show a mapping table (each column below ← which of my columns, or blank), then ask all your questions together (max 8, numbered): unclear columns, units, rates per km or per day, date format, rows that are totals or duplicates. WAIT for my answers.\n\n"
    . "STEP 2 — PREVIEW the first 5 rows as a table and ask \"Shall I convert everything like this?\". Wait for OK.\n\n"
    . "STEP 3 — Give the full result as a .csv file (or one code block I can save as .csv).\n\n"
    . "RULES\n- First line exactly: " . implode(',', array_keys($K[2])) . "\n- One record per line, comma-separated, quote values containing commas. No notes or totals in the file.\n- Never invent data. Unknown = blank.\n- Numbers: digits only (no ₹, Rs, commas). Dates: YYYY-MM-DD.\n- Max 100 rows per file; split into part1.csv, part2.csv… if more.\n- No bank account, Aadhaar, PAN, passwords or OTPs anywhere.\n\nCOLUMNS\n$spec\nEXAMPLE\n" . trim(substr(y99_kit_csv($k), 3)) . "\n\nAt the end: rows converted, rows skipped (with reason), and every required value left blank.\nWhere I will upload it: {$K[1]}.\n";
}

/* ---------- Check my data ---------- */
function y99_checks($u) {
    $ag = (int)$u['agency_id']; $a = a2_one('SELECT * FROM agencies WHERE id=?', [$ag]); $c = [];
    $add = function ($grp, $ok, $label, $fix, $tab = '', $items = []) use (&$c) { $c[] = compact('grp', 'ok', 'label', 'fix', 'tab', 'items'); };
    $add('Business', trim((string)($a['brand'] ?: $a['name'])) !== '', 'Brand name', 'Add the name customers know you by.', 'settings');
    $add('Business', mb_strlen(trim((string)$a['tagline'])) >= 15, 'One-line description', 'Write one line on what you offer.', 'settings');
    $add('Business', trim((string)$a['pub_phone']) !== '', 'Public phone', 'Add the number customers should call.', 'settings');
    $add('Business', trim((string)$a['upi_id']) !== '', 'UPI ID for payments', 'Add a UPI ID — customers pay you directly.', 'settings');
    $add('Business', trim((string)($a['logo'] ?? '')) !== '', 'Logo', 'Add your logo from Google Drive.', 'media');
    $add('Business', trim((string)($a['catalogue'] ?? '')) !== '', 'Catalogue / rate card', 'Add your catalogue PDF from Google Drive — it shows on your page.', 'media');
    $add('Business', (int)$a['verified'] === 1, 'Verified badge', 'Ask the 99yatra team to verify your documents.', '');
    $v = a2_rows('SELECT id,name,status,photo,ins_expiry,rate FROM vehicles WHERE agency_id=?', [$ag]);
    if ($v) {
        $np = array_filter($v, fn($x) => trim((string)$x['photo']) === ''); $pe = array_filter($v, fn($x) => $x['status'] === 'pending');
        $ex = array_filter($v, fn($x) => $x['ins_expiry'] && $x['ins_expiry'] < date('Y-m-d', time() + 30 * 86400));
        $add('Vehicles', !$np, count($np) . ' vehicle(s) without a photo', 'Customers book vehicles with a real photo far more.', 'media', array_column(array_slice($np, 0, 8), 'name'));
        $add('Vehicles', !$pe, count($pe) . ' vehicle(s) waiting for admin approval', 'They show on the website after approval.', 'vehicles', array_column(array_slice($pe, 0, 8), 'name'));
        $add('Vehicles', !$ex, count($ex) . ' insurance(s) expired or expiring in 30 days', 'Renew and update the expiry date.', 'vehicles', array_column(array_slice($ex, 0, 8), 'name'));
    } else $add('Vehicles', false, 'No vehicles yet', 'Add vehicles — or bring your old list with the AI import kit.', 'importkit');
    try {
        $s = a2_rows('SELECT s.id,s.name,s.adm_ok,(SELECT COUNT(*) FROM stay_photos f WHERE f.stay_id=s.id) ph,(SELECT COUNT(*) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) rm FROM stays s WHERE s.agency_id=?', [$ag]);
        if ($s) {
            $add('Stays', !array_filter($s, fn($x) => !(int)$x['ph']), count(array_filter($s, fn($x) => !(int)$x['ph'])) . ' stay(s) without photos', 'Add photos — from your phone or Google Drive.', 'media');
            $add('Stays', !array_filter($s, fn($x) => !(int)$x['rm']), count(array_filter($s, fn($x) => !(int)$x['rm'])) . ' stay(s) without rooms or beds', 'Add at least one room with a price.', 'stays');
            $add('Stays', !array_filter($s, fn($x) => !(int)$x['adm_ok']), count(array_filter($s, fn($x) => !(int)$x['adm_ok'])) . ' stay(s) waiting for admin approval', 'They show after approval.', '');
        }
        $t = a2_rows('SELECT id,title,adm_ok,itinerary,photo FROM tours WHERE agency_id=?', [$ag]);
        if ($t) {
            $add('Tours', !array_filter($t, fn($x) => mb_strlen(trim((string)$x['itinerary'])) < 20), count(array_filter($t, fn($x) => mb_strlen(trim((string)$x['itinerary'])) < 20)) . ' tour(s) without a day-wise plan', 'A clear day-by-day plan gets more bookings.', 'tours');
            $add('Tours', !array_filter($t, fn($x) => trim((string)$x['photo']) === ''), count(array_filter($t, fn($x) => trim((string)$x['photo']) === '')) . ' tour(s) without a photo', 'Add a photo from Google Drive.', 'media');
        }
    } catch (Exception $e) {}
    $un = y99_unpaid($ag, 1); $sum = array_sum(array_column($un, 'due'));
    $add('Money', !$un, count($un) . ' unpaid booking(s) — ₹' . number_format($sum) . ' to receive', 'Switch on automatic payment reminders, or mark as paid if received.', 'payrem');
    return $c;
}

switch ($a) {
case 'y99_media_list':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    out(['agency' => a2_one('SELECT logo,catalogue FROM agencies WHERE id=?', [$ag]), 'vehicles' => a2_rows('SELECT id,name,photo FROM vehicles WHERE agency_id=? ORDER BY id DESC', [$ag]),
        'tours' => a2_rows('SELECT id,title,photo FROM tours WHERE agency_id=? ORDER BY id DESC', [$ag]), 'stays' => a2_rows('SELECT s.id,s.name,(SELECT COUNT(*) FROM stay_photos f WHERE f.stay_id=s.id) photos FROM stays s WHERE s.agency_id=? ORDER BY s.id DESC', [$ag])]);
case 'y99_media_save':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $val = y99_media($in['value'] ?? ''); $id = a2_i('id');
    switch ($in['kind'] ?? '') {
        case 'logo': a2_run('UPDATE agencies SET logo=? WHERE id=?', [$val ?: null, $ag]); break;
        case 'catalogue': a2_run('UPDATE agencies SET catalogue=? WHERE id=?', [$val ?: null, $ag]); break;
        case 'vehicle': if (!a2_run('UPDATE vehicles SET photo=? WHERE id=? AND agency_id=?', [$val ?: null, $id, $ag]) && !a2_one('SELECT id FROM vehicles WHERE id=? AND agency_id=?', [$id, $ag])) fail('Not your vehicle.', 403); break;
        case 'tour': if (!a2_one('SELECT id FROM tours WHERE id=? AND agency_id=?', [$id, $ag])) fail('Not your tour.', 403); a2_run('UPDATE tours SET photo=? WHERE id=?', [$val ?: null, $id]); break;
        case 'stay':
            if (!a2_one('SELECT id FROM stays WHERE id=? AND agency_id=?', [$id, $ag])) fail('Not your stay.', 403);
            if (!str_starts_with($val, 'gd:')) fail('Stay photos: use the Google Drive button or a Drive share link.');
            if ((int)a2_one('SELECT COUNT(*) n FROM stay_photos WHERE stay_id=?', [$id])['n'] >= 20) fail('A stay can have up to 20 photos.');
            a2_run('INSERT INTO stay_photos(stay_id,file,sort) VALUES(?,?,99)', [$id, $val]); break;
        default: fail('Bad kind.');
    }
    out(['ok' => 1, 'value' => $val]);

case 'y99_check': $u = y99_partner(); out(y99_checks($u));

case 'y99_kit':
    need(['owner', 'manager', 'admin']); $k = (string)($_GET['k'] ?? ''); if (!isset(Y99_KITS[$k])) fail('Unknown kit.', 404);
    if (($_GET['f'] ?? '') === 'prompt') { header('Content-Type: text/plain; charset=utf-8'); header('Content-Disposition: attachment; filename="99yatra-' . $k . '-AI-prompt.txt"'); echo "\xEF\xBB\xBF" . str_replace("\n", "\r\n", y99_kit_prompt($k)); exit; }
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="99yatra-' . $k . '-sample.csv"'); echo y99_kit_csv($k); exit;

case 'y99_tours_import':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $ok = 0; $er = [];
    foreach (array_slice((array)($in['rows'] ?? []), 0, 100) as $i => $r) {
        $r = (array)$r; $g = fn($k, $n = 200) => mb_substr(trim(strip_tags((string)($r[$k] ?? ''))), 0, $n);
        $t = $g('title', 120); $d = $g('dest', 120); $days = (int)$g('days'); $pp = (int)preg_replace('/\D/', '', $g('price_pp'));
        $e = mb_strlen($t) < 3 ? 'title is missing' : ($d === '' ? 'dest is missing' : ($days < 1 || $days > 60 ? 'days must be 1 to 60' : ($pp < 1 ? 'price_pp is missing' : '')));
        if (!$e && a2_one('SELECT id FROM tours WHERE agency_id=? AND title=?', [$ag, $t])) $e = 'a tour with this title already exists';
        if ($e) { $er[] = ['row' => $i + 2, 'msg' => $e]; continue; }
        a2_run("INSERT INTO tours(title,dest,start_city,days,nights,price_pp,child_pp,min_pax,max_pax,cover,highlights,itinerary,inclusions,exclusions,fixed_dates,status,agency_id) VALUES(?,?,?,?,?,?,?,1,50,'🧳',?,?,?,?,'','active',?)",
            [$t, $d, $g('start_city', 80), $days, max(0, min($days, (int)$g('nights'))), $pp, max(0, (int)preg_replace('/\D/', '', $g('child_pp'))), $g('highlights', 300), str_replace(' | ', "\n", $g('itinerary', 4000)), str_replace(' | ', "\n", $g('inclusions', 1000)), str_replace(' | ', "\n", $g('exclusions', 1000)), $ag]);
        $ok++;
    }
    out(['ok' => $ok, 'errors' => $er]);

case 'y99_ar_get':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $s = a2_one('SELECT * FROM y99_autorem WHERE agency_id=?', [$ag]) ?: ['enabled' => 0, 'every_days' => 3, 'max_n' => 3];
    $brand = (string)(a2_one('SELECT COALESCE(brand,name) b FROM agencies WHERE id=?', [$ag])['b'] ?? '');
    $l = array_map(function ($r) use ($brand) { $c = y99_remcount($r['kind'], $r['id']); $r['sent'] = (int)$c['n']; $r['last'] = $c['last']; $r['text'] = y99_remtext($brand, $r); return $r; }, y99_unpaid($ag, 0));
    out(['settings' => $s, 'list' => $l, 'wa_api' => (defined('WA_TPL_UPDATE') && WA_TPL_UPDATE !== '') ? 1 : 0]);
case 'y99_ar_save':
    $u = y99_partner();
    a2_run('REPLACE INTO y99_autorem(agency_id,enabled,every_days,max_n) VALUES(?,?,?,?)', [(int)$u['agency_id'], !empty($in['enabled']) ? 1 : 0, in_array(a2_i('every_days'), [2, 3, 7], true) ? a2_i('every_days') : 3, in_array(a2_i('max_n'), [1, 3, 5], true) ? a2_i('max_n') : 3]);
    out(['ok' => 1]);
case 'y99_ar_mark':   // the partner sent it by hand on WhatsApp
    $u = y99_partner(); $k = in_array($in['kind'] ?? '', ['cab', 'stay', 'tour'], true) ? $in['kind'] : fail('Bad kind.');
    $tbl = ['cab' => 'bookings', 'stay' => 'stay_bookings', 'tour' => 'tour_bookings'][$k];
    if (!a2_one("SELECT id FROM $tbl WHERE id=? AND agency_id=?", [a2_i('id'), (int)$u['agency_id']])) fail('Not your booking.', 403);
    a2_run('INSERT INTO y99_remlog(kind,bid,how,sent) VALUES(?,?,?,NOW())', [$k, a2_i('id'), 'hand']); out(['ok' => 1]);
}
