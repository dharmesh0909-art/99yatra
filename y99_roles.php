<?php
/* 99yatra.in v9.5 — a panel for every kind of partner: business types, restaurants (menu + table booking),
   two-wheeler / self-drive handover log, driver self-verification. Required from y99_biz.php. */

const Y99_TYPES = ['taxi' => 'Taxi & outstation cabs', 'bus' => 'Bus / tempo traveller', 'bike' => 'Two-wheeler rental', 'rent' => 'Self-drive car rental',
    'hotel' => 'Hotel / resort', 'hostel' => 'Backpacker hostel', 'homestay' => 'Homestay / villa', 'stay' => 'Other stay (dharamshala, guest house)',
    'tour' => 'Tour operator', 'agent' => 'Travel agency (B2B / other agencies)', 'restaurant' => 'Restaurant / dhaba / café', 'visa' => 'Visa & passport consultant'];

function y99_migrate7() {
    global $db; $mark = __DIR__ . '/private/y99.v7'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_rest(agency_id INT PRIMARY KEY, cuisine VARCHAR(120) NULL, veg TINYINT NOT NULL DEFAULT 0, price2 INT NOT NULL DEFAULT 0, hours VARCHAR(120) NULL, seats INT NOT NULL DEFAULT 0, about VARCHAR(1000) NULL, photo VARCHAR(400) NULL, address VARCHAR(300) NULL, maps VARCHAR(400) NULL, takes_booking TINYINT NOT NULL DEFAULT 1, active TINYINT NOT NULL DEFAULT 1, updated DATETIME NULL)");
    $q("CREATE TABLE IF NOT EXISTS y99_menu(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, cat VARCHAR(60) NOT NULL DEFAULT 'Menu', name VARCHAR(100) NOT NULL, descr VARCHAR(200) NULL, price INT NOT NULL DEFAULT 0, veg TINYINT NOT NULL DEFAULT 1, photo VARCHAR(400) NULL, avail TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, INDEX(agency_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_rbook(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NOT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(20) NOT NULL, day DATE NOT NULL, tm VARCHAR(5) NOT NULL, people INT NOT NULL, note VARCHAR(300) NULL, status VARCHAR(10) NOT NULL DEFAULT 'requested', created DATETIME NOT NULL, INDEX(agency_id,day), INDEX(user_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_rent(booking_id INT PRIMARY KEY, agency_id INT NOT NULL, out_at DATETIME NULL, km_out INT NULL, fuel_out VARCHAR(10) NULL, id_type VARCHAR(30) NULL, id_last4 VARCHAR(4) NULL, licence_seen TINYINT NOT NULL DEFAULT 0, deposit INT NOT NULL DEFAULT 0, helmets INT NOT NULL DEFAULT 0, photos VARCHAR(400) NULL, in_at DATETIME NULL, km_in INT NULL, fuel_in VARCHAR(10) NULL, damage VARCHAR(300) NULL, extra INT NOT NULL DEFAULT 0, deposit_back INT NULL, note VARCHAR(300) NULL, INDEX(agency_id))");
    @file_put_contents($mark, date('c'));
}
y99_migrate7();
require_once __DIR__ . '/y99_hub.php';   // v9.6 social hub

function y99_types($ag) { $r = a2_one('SELECT types FROM agencies WHERE id=?', [(int)$ag]); return array_values(array_filter(explode(',', (string)($r['types'] ?? '')))); }
function y99_has($ag, $t) { return (bool)array_intersect(y99_types($ag), (array)$t); }
function y99_rest_partner() { $u = y99_partner(); if (!y99_has($u['agency_id'], 'restaurant')) fail('Turn on "Restaurant" in 🧭 Business type first.'); return $u; }
function y99_img($v) { $v = trim((string)$v); if ($v === '') return null;
    if (preg_match('#drive\.google\.com/.*?(?:/d/|id=)([\w-]{20,})#', $v, $m)) return 'https://lh3.googleusercontent.com/d/' . $m[1] . '=w1200';
    if (!preg_match('#^https://[^\s"\'<>`]+$#', $v)) fail('Use a Google Drive link or an https:// picture link.'); return mb_substr($v, 0, 400); }
/* the driver's own agency + a place for files (same private store as partner documents) */
function y99_save_doc($ag, $ownerType, $ownerId, $kind, $expires) {
    $f = $_FILES['file'] ?? null; if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('Choose a file.');
    if ($f['size'] > 3 * 1024 * 1024) fail('The file must be under 3 MB.');
    $h = file_get_contents($f['tmp_name'], false, null, 0, 5); $i = @getimagesize($f['tmp_name']);
    if ($h === '%PDF-') { $ext = 'pdf'; $mime = 'application/pdf'; } elseif ($i && $i[2] === IMAGETYPE_JPEG) { $ext = 'jpg'; $mime = 'image/jpeg'; } elseif ($i && $i[2] === IMAGETYPE_PNG) { $ext = 'png'; $mime = 'image/png'; } else fail('Only PDF, JPG or PNG files are allowed.');
    if ((int)a2_one('SELECT COUNT(*) c FROM docs WHERE agency_id=?', [$ag])['c'] >= 300) fail('Document limit reached.');
    if (!is_dir(__DIR__ . '/private')) mkdir(__DIR__ . '/private', 0755);
    $name = bin2hex(random_bytes(10)) . '.' . $ext; if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/private/' . $name)) fail('Could not save the file.', 500);
    a2_run('INSERT INTO docs(agency_id,owner_type,owner_id,kind,file,mime,expires_on) VALUES(?,?,?,?,?,?,?)', [$ag, $ownerType, $ownerId, $kind, $name, $mime, $expires]);
}
const Y99_DRV_DOCS = ['Driving licence', 'Police verification', 'Aadhaar / ID proof', 'Driver photo', 'Badge / PSV licence', 'Medical fitness'];

switch ($a) {
/* ================= BUSINESS TYPE → PANEL ================= */
case 'y99_mytypes':
    $u = me(); if (!$u || !(int)$u['agency_id']) out(['types' => [], 'all' => Y99_TYPES]);
    out(['types' => y99_types($u['agency_id']), 'all' => Y99_TYPES]);

case 'y99_types_save':
    $u = need(['owner']); $t = array_values(array_intersect((array)($in['types'] ?? []), array_keys(Y99_TYPES)));
    if (!$t) fail('Choose at least one kind of business.');
    a2_run('UPDATE agencies SET types=? WHERE id=?', [implode(',', $t), (int)$u['agency_id']]); out(['ok' => 1, 'types' => $t]);

/* ================= RESTAURANT ================= */
case 'rest_me':
    $u = y99_rest_partner(); $ag = (int)$u['agency_id'];
    out(['info' => a2_one('SELECT * FROM y99_rest WHERE agency_id=?', [$ag]), 'menu' => a2_rows('SELECT * FROM y99_menu WHERE agency_id=? ORDER BY cat,sort,id', [$ag]),
         'slug' => (a2_one('SELECT slug FROM agencies WHERE id=?', [$ag]) ?: ['slug' => ''])['slug']]);

case 'rest_save':
    $u = y99_rest_partner(); $ag = (int)$u['agency_id'];
    $maps = trim((string)($in['maps'] ?? '')); if ($maps !== '' && !preg_match('#^https://[^\s"\'<>`]+$#', $maps)) fail('Paste the Google Maps link (https://…).');
    a2_run('REPLACE INTO y99_rest(agency_id,cuisine,veg,price2,hours,seats,about,photo,address,maps,takes_booking,active,updated) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,NOW())',
        [$ag, a2_s('cuisine', 120), !empty($in['veg']) ? 1 : 0, max(0, a2_i('price2')), a2_s('hours', 120), max(0, a2_i('seats')), a2_s('about', 1000), y99_img($in['photo'] ?? ''), a2_s('address', 300), $maps ?: null, !empty($in['takes_booking']) ? 1 : 0, !empty($in['active']) ? 1 : 0]);
    out(['ok' => 1]);

case 'menu_save':
    $u = y99_rest_partner(); $ag = (int)$u['agency_id'];
    if (!empty($in['del'])) { a2_run('DELETE FROM y99_menu WHERE id=? AND agency_id=?', [a2_i('del'), $ag]); out(['ok' => 1]); }
    if (!empty($in['toggle'])) { a2_run('UPDATE y99_menu SET avail=1-avail WHERE id=? AND agency_id=?', [a2_i('toggle'), $ag]); out(['ok' => 1]); }
    $n = a2_s('name', 100); if ($n === '') fail('Write the dish name.');
    $v = [a2_s('cat', 60) ?: 'Menu', $n, a2_s('descr', 200), max(0, min(100000, a2_i('price'))), !empty($in['veg']) ? 1 : 0, y99_img($in['photo'] ?? ''), a2_i('sort')];
    if (a2_i('id')) a2_run('UPDATE y99_menu SET cat=?,name=?,descr=?,price=?,veg=?,photo=?,sort=? WHERE id=? AND agency_id=?', array_merge($v, [a2_i('id'), $ag]));
    else { if ((int)a2_one('SELECT COUNT(*) n FROM y99_menu WHERE agency_id=?', [$ag])['n'] >= 400) fail('Up to 400 dishes.'); a2_run('INSERT INTO y99_menu(cat,name,descr,price,veg,photo,sort,agency_id) VALUES(?,?,?,?,?,?,?,?)', array_merge($v, [$ag])); }
    out(['ok' => 1]);

case 'menu_import':   /* paste lines: Category | Dish | Price | veg/nonveg | description */
    $u = y99_rest_partner(); $ag = (int)$u['agency_id']; $n = 0; $bad = [];
    foreach (array_slice(preg_split('/\r?\n/', (string)($in['text'] ?? '')), 0, 400) as $i => $line) {
        $p = array_map('trim', explode('|', $line)); if (count($p) < 3 || $p[1] === '') { if (trim($line) !== '') $bad[] = $i + 1; continue; }
        a2_run('INSERT INTO y99_menu(agency_id,cat,name,price,veg,descr) VALUES(?,?,?,?,?,?)', [$ag, mb_substr($p[0] ?: 'Menu', 0, 60), mb_substr($p[1], 0, 100), max(0, (int)preg_replace('/\D/', '', $p[2])), preg_match('/non/i', $p[3] ?? '') ? 0 : 1, mb_substr($p[4] ?? '', 0, 200)]); $n++;
    }
    out(['added' => $n, 'bad_lines' => $bad]);

case 'rbook_list':
    $u = y99_rest_partner(); out(a2_rows('SELECT * FROM y99_rbook WHERE agency_id=? AND day>=CURDATE()-INTERVAL 7 DAY ORDER BY day,tm LIMIT 300', [(int)$u['agency_id']]));

case 'rbook_set':
    $u = y99_rest_partner(); $st = in_array($in['status'] ?? '', ['confirmed', 'declined', 'seated', 'no_show'], true) ? $in['status'] : fail('Bad status.');
    $b = a2_one('SELECT * FROM y99_rbook WHERE id=? AND agency_id=?', [a2_i('id'), (int)$u['agency_id']]); if (!$b) fail('Not found.', 404);
    a2_run('UPDATE y99_rbook SET status=? WHERE id=?', [$st, $b['id']]);
    if (in_array($st, ['confirmed', 'declined'], true)) y99_note($b['user_id'], 'Table for ' . $b['people'] . ' on ' . $b['day'] . ' at ' . $b['tm'] . ': ' . $st . '.', '#account');
    out(['ok' => 1]);

case 'rest_public':
    out(a2_rows("SELECT a.id,COALESCE(a.brand,a.name) name,a.slug,a.city,a.verified,r.cuisine,r.veg,r.price2,r.photo,r.hours,(SELECT COUNT(*) FROM y99_menu m WHERE m.agency_id=a.id AND m.avail=1) dishes FROM y99_rest r JOIN agencies a ON a.id=r.agency_id AND a.status='active' WHERE r.active=1 AND FIND_IN_SET('restaurant',a.types) ORDER BY a.verified DESC,a.id DESC LIMIT 200"));

case 'rest_get':
    $a2 = a2_one("SELECT a.id,COALESCE(a.brand,a.name) name,a.slug,a.city,a.verified,a.pub_phone,r.* FROM agencies a JOIN y99_rest r ON r.agency_id=a.id WHERE a.slug=? AND a.status='active' AND r.active=1", [(string)($_GET['r'] ?? '')]);
    if (!$a2) fail('Restaurant not found.', 404);
    out(['info' => $a2, 'menu' => a2_rows('SELECT cat,name,descr,price,veg,photo FROM y99_menu WHERE agency_id=? AND avail=1 ORDER BY cat,sort,id', [$a2['id']])]);

case 'rbook_make':
    $u = need(); $r = a2_one("SELECT r.agency_id,r.seats FROM y99_rest r JOIN agencies a ON a.id=r.agency_id AND a.status='active' WHERE a.slug=? AND r.active=1 AND r.takes_booking=1", [a2_s('slug', 80)]);
    if (!$r) fail('This restaurant does not take table bookings online.');
    $d = a2_s('day', 10); $t = a2_s('tm', 5); $p = max(1, min(100, a2_i('people')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d < date('Y-m-d') || $d > date('Y-m-d', strtotime('+60 day'))) fail('Choose a date within the next 60 days.');
    if (!preg_match('/^\d{2}:\d{2}$/', $t)) fail('Choose a time.');
    if ((int)a2_one("SELECT COUNT(*) n FROM y99_rbook WHERE user_id=? AND created>NOW()-INTERVAL 1 DAY", [$u['id']])['n'] >= 5) fail('Too many table requests today.', 429);
    $ph = preg_replace('/\D/', '', a2_s('phone', 20)) ?: $u['phone'];
    a2_run('INSERT INTO y99_rbook(agency_id,user_id,name,phone,day,tm,people,note,created) VALUES(?,?,?,?,?,?,?,?,NOW())', [$r['agency_id'], $u['id'], a2_s('name', 80) ?: $u['name'], $ph, $d, $t, $p, a2_s('note', 300)]);
    foreach (a2_rows("SELECT id FROM users WHERE agency_id=? AND role IN('owner','manager')", [$r['agency_id']]) as $o) y99_note($o['id'], 'New table request: ' . $p . ' people on ' . $d . ' at ' . $t . '.', '');
    out(['ok' => 1]);

case 'my_tables':
    $u = need(); out(a2_rows('SELECT b.day,b.tm,b.people,b.status,COALESCE(a.brand,a.name) name,a.slug FROM y99_rbook b JOIN agencies a ON a.id=b.agency_id WHERE b.user_id=? ORDER BY b.day DESC LIMIT 30', [$u['id']]));

/* ================= TWO-WHEELER / SELF-DRIVE HANDOVER ================= */
case 'rent_list':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    out(a2_rows("SELECT b.id,b.trip_date,b.end_date,b.status,b.amount,v.name vehicle,v.plate,v.deposit vdeposit,u.name cust,u.phone,r.out_at,r.in_at,r.km_out,r.km_in,r.deposit,r.deposit_back,r.extra,r.damage FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id AND v.mode='rent' JOIN users u ON u.id=b.customer_id LEFT JOIN y99_rent r ON r.booking_id=b.id WHERE b.agency_id=? AND b.status NOT IN('cancelled','rejected') AND (r.in_at IS NULL OR r.in_at>NOW()-INTERVAL 30 DAY) ORDER BY (r.out_at IS NOT NULL AND r.in_at IS NULL) DESC,b.trip_date LIMIT 200", [$ag]));

case 'rent_out':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $id = a2_i('booking_id');
    if (!a2_one("SELECT b.id FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id AND v.mode='rent' WHERE b.id=? AND b.agency_id=?", [$id, $ag])) fail('Not your rental booking.', 403);
    if (empty($in['licence_seen'])) fail('Check the rider\'s driving licence before handing over.');
    $l4 = preg_replace('/\D/', '', a2_s('id_last4', 40)); $l4 = substr($l4, -4);   // only the last 4 digits are kept, never the full ID number
    a2_run('INSERT INTO y99_rent(booking_id,agency_id,out_at,km_out,fuel_out,id_type,id_last4,licence_seen,deposit,helmets,photos,note) VALUES(?,?,NOW(),?,?,?,?,1,?,?,?,?) ON DUPLICATE KEY UPDATE out_at=NOW(),km_out=VALUES(km_out),fuel_out=VALUES(fuel_out),id_type=VALUES(id_type),id_last4=VALUES(id_last4),deposit=VALUES(deposit),helmets=VALUES(helmets),photos=VALUES(photos),note=VALUES(note)',
        [$id, $ag, max(0, a2_i('km_out')), a2_s('fuel_out', 10), a2_s('id_type', 30), $l4 ?: null, max(0, a2_i('deposit')), max(0, min(4, a2_i('helmets'))), y99_img($in['photos'] ?? ''), a2_s('note', 300)]);
    out(['ok' => 1]);

case 'rent_in':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $id = a2_i('booking_id'); $r = a2_one('SELECT * FROM y99_rent WHERE booking_id=? AND agency_id=? AND out_at IS NOT NULL', [$id, $ag]);
    if (!$r) fail('Record the handover first.'); $km = a2_i('km_in'); if ($km && $km < (int)$r['km_out']) fail('Return km is less than the start km.');
    $extra = max(0, a2_i('extra')); $back = isset($in['deposit_back']) ? max(0, a2_i('deposit_back')) : max(0, (int)$r['deposit'] - $extra);
    a2_run('UPDATE y99_rent SET in_at=NOW(),km_in=?,fuel_in=?,damage=?,extra=?,deposit_back=? WHERE booking_id=?', [$km ?: null, a2_s('fuel_in', 10), a2_s('damage', 300), $extra, $back, $id]);
    a2_run("UPDATE bookings SET status='completed' WHERE id=? AND status IN('confirmed','ongoing','assigned')", [$id]);
    out(['ok' => 1, 'deposit_back' => $back]);

/* ================= DRIVER: OWN VERIFICATION ================= */
case 'drv_verify_me':
    $u = need(['driver']);
    out(['check' => a2_one('SELECT status,note,reviewed_at FROM driver_checks WHERE driver_id=?', [$u['id']]), 'kinds' => Y99_DRV_DOCS,
         'docs' => a2_rows("SELECT id,kind,expires_on,created_at FROM docs WHERE owner_type='driver' AND owner_id=? ORDER BY id DESC", [$u['id']])]);

case 'drv_doc_up':
    $u = need(['driver']); if (!(int)$u['agency_id']) fail('You are not in an agency.');
    $k = (string)($_POST['kind'] ?? ''); if (!in_array($k, Y99_DRV_DOCS, true)) fail('Choose the document type.');
    $ex = (string)($_POST['expires_on'] ?? ''); $ex = preg_match('/^\d{4}-\d{2}-\d{2}$/', $ex) ? $ex : null;
    if ((int)a2_one("SELECT COUNT(*) n FROM docs WHERE owner_type='driver' AND owner_id=?", [$u['id']])['n'] >= 20) fail('Up to 20 files. Ask your agency to remove old ones.');
    y99_save_doc((int)$u['agency_id'], 'driver', (int)$u['id'], $k, $ex);
    if (in_array($k, ['Police verification', 'Driving licence'], true)) a2_run("UPDATE driver_checks SET status='pending' WHERE driver_id=? AND status='approved'", [$u['id']]);
    out(['ok' => 1]);

case 'drv_submit':
    $u = need(['driver']); $have = array_column(a2_rows("SELECT kind FROM docs WHERE owner_type='driver' AND owner_id=? AND (expires_on IS NULL OR expires_on>=CURDATE())", [$u['id']]), 'kind');
    foreach (['Driving licence', 'Police verification', 'Aadhaar / ID proof'] as $k) if (!in_array($k, $have, true)) fail('Upload your ' . $k . ' first.');
    a2_run("INSERT INTO driver_checks(driver_id,status) VALUES(?,'pending') ON DUPLICATE KEY UPDATE status=IF(status='approved','approved','pending')", [$u['id']]);
    foreach (a2_rows("SELECT id FROM users WHERE agency_id=? AND role='owner'", [(int)$u['agency_id']]) as $o) y99_note($o['id'], 'Driver ' . $u['name'] . ' sent documents for verification.', '');
    out(['ok' => 1]);

case 'drv_doc_file':   /* a driver can open only his own files */
    $u = need(['driver']); $d = a2_one("SELECT * FROM docs WHERE id=? AND owner_type='driver' AND owner_id=?", [(int)($_GET['id'] ?? 0), $u['id']]); if (!$d) fail('Not found.', 404);
    $p = __DIR__ . '/private/' . $d['file']; if (!is_file($p)) fail('File missing.', 404);
    header('Content-Type: ' . $d['mime']); header('X-Content-Type-Options: nosniff'); header('Content-Disposition: inline'); readfile($p); exit;
}
