<?php
/* 99yatra — Stays for every kind of provider:
   hotels, backpacker hostels (dorm beds), dharamshalas, homestays, resorts, and short-stay homes
   (entire home / flat, villa / farmhouse, private room in a home) — booked directly like on Airbnb.
   Photos, instant book, minimum nights, cleaning fee, deposit, cancellation policy, reviews, wishlist,
   blocked dates. Uses the a2_* helpers from admin2_actions.php. */
if (!isset($db)) exit;

function s4_migrate() {
    global $db; $p = __DIR__ . '/private/';
    if (!is_file($p . 'stays.v1')) {
        $db->exec("CREATE TABLE IF NOT EXISTS stays(id INT AUTO_INCREMENT PRIMARY KEY,agency_id INT NOT NULL,name VARCHAR(140) NOT NULL,kind ENUM('hotel','hostel','dharamshala','homestay','resort') DEFAULT 'hotel',city VARCHAR(80) NOT NULL,area VARCHAR(120) NULL,address VARCHAR(250) NULL,about VARCHAR(800) NULL,amenities VARCHAR(400) NULL,rules VARCHAR(600) NULL,checkin VARCHAR(5) DEFAULT '12:00',checkout VARCHAR(5) DEFAULT '11:00',near VARCHAR(200) NULL,cover VARCHAR(8) DEFAULT '🏨',phone VARCHAR(15) NULL,status ENUM('active','paused','draft','suspended') DEFAULT 'active',demo TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(agency_id),KEY(city),KEY(status)) DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_rooms(id INT AUTO_INCREMENT PRIMARY KEY,stay_id INT NOT NULL,name VARCHAR(120) NOT NULL,unit ENUM('room','bed') DEFAULT 'room',guests TINYINT DEFAULT 2,qty SMALLINT DEFAULT 1,price INT NOT NULL,weekend_price INT DEFAULT 0,extra_guest INT DEFAULT 0,meals ENUM('room_only','breakfast','half_board','full_board') DEFAULT 'room_only',ac TINYINT DEFAULT 1,gender ENUM('any','female','male') DEFAULT 'any',active TINYINT DEFAULT 1,KEY(stay_id)) DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_bookings(id INT AUTO_INCREMENT PRIMARY KEY,stay_id INT NOT NULL,room_id INT NOT NULL,agency_id INT NOT NULL,customer_id INT NOT NULL,checkin DATE NOT NULL,checkout DATE NOT NULL,nights SMALLINT NOT NULL,units SMALLINT DEFAULT 1,guests SMALLINT DEFAULT 1,amount INT NOT NULL,lines_json TEXT NULL,note VARCHAR(400) NULL,status ENUM('requested','confirmed','checked_in','completed','cancelled') DEFAULT 'requested',pay_status ENUM('unpaid','partly','paid') DEFAULT 'unpaid',paid_amt INT DEFAULT 0,agency_note VARCHAR(400) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(room_id,checkin),KEY(agency_id),KEY(customer_id)) DEFAULT CHARSET=utf8mb4");
        if (is_dir($p)) @file_put_contents($p . 'stays.v1', date('c'));
    }
    if (!is_file($p . 'stays.v2')) {   /* v2: short-stay homes, photos, reviews, wishlist, blocked dates, host rules */
        $col = function ($t, $c) use ($db) { $s = $db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?'); $s->execute([$t, $c]); return (int)$s->fetchColumn() > 0; };
        $db->exec("ALTER TABLE stays MODIFY kind ENUM('hotel','hostel','dharamshala','homestay','resort','home','villa','private_room','guesthouse','camp') DEFAULT 'hotel'");
        foreach (['instant' => 'TINYINT DEFAULT 0', 'min_nights' => 'TINYINT DEFAULT 1', 'cleaning_fee' => 'INT DEFAULT 0', 'deposit' => 'INT DEFAULT 0',
                  'cancel_policy' => "ENUM('flexible','moderate','strict') DEFAULT 'moderate'", 'bedrooms' => 'TINYINT NULL', 'beds' => 'TINYINT NULL', 'baths' => 'TINYINT NULL',
                  'max_guests' => 'TINYINT NULL', 'map_url' => 'VARCHAR(300) NULL', 'host_note' => 'VARCHAR(400) NULL'] as $c => $d)
            if (!$col('stays', $c)) $db->exec("ALTER TABLE stays ADD COLUMN $c $d");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_photos(id INT AUTO_INCREMENT PRIMARY KEY,stay_id INT NOT NULL,file VARCHAR(40) NOT NULL,sort SMALLINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(stay_id)) DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_reviews(id INT AUTO_INCREMENT PRIMARY KEY,booking_id INT NOT NULL UNIQUE,stay_id INT NOT NULL,customer_id INT NOT NULL,rating TINYINT NOT NULL,clean TINYINT NULL,comment VARCHAR(600) NULL,reply VARCHAR(400) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(stay_id)) DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_wish(customer_id INT NOT NULL,stay_id INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(customer_id,stay_id)) DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS stay_blocks(id INT AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,from_date DATE NOT NULL,to_date DATE NOT NULL,note VARCHAR(120) NULL,KEY(room_id,from_date)) DEFAULT CHARSET=utf8mb4");
        if (is_dir($p)) @file_put_contents($p . 'stays.v2', date('c'));
    }
}
try { s4_migrate(); } catch (Throwable $e) { app_log('stays migrate: ' . $e->getMessage()); }

const S4_KIND = ['hotel' => '🏨 Hotel', 'hostel' => '🎒 Backpacker hostel', 'homestay' => '🏡 Homestay', 'home' => '🏠 Entire home / flat', 'villa' => '🌳 Villa / farmhouse',
                 'private_room' => '🛏️ Private room in a home', 'guesthouse' => '🏘️ Guest house / lodge', 'dharamshala' => '🛕 Dharamshala', 'resort' => '🌴 Resort', 'camp' => '⛺ Camp / glamping'];
const S4_WHOLE = ['home', 'villa'];   /* the guest gets the whole place */
const S4_MEALS = ['room_only' => 'Room only', 'breakfast' => 'With breakfast', 'half_board' => 'Breakfast + dinner', 'full_board' => 'All meals'];
const S4_AMEN = ['wifi' => '📶 Wi-Fi', 'ac' => '❄️ AC', 'parking' => '🅿️ Parking', 'hot_water' => '🚿 Hot water', 'lift' => '🛗 Lift', 'restaurant' => '🍽️ Restaurant', 'lockers' => '🔐 Lockers',
                 'kitchen' => '🍳 Kitchen', 'washing' => '🧺 Washing machine', 'laundry' => '👕 Laundry service', 'common_room' => '🛋️ Common room', 'workspace' => '💻 Workspace', 'tv' => '📺 TV',
                 'balcony' => '🌅 Balcony / terrace', 'garden' => '🌿 Garden', 'pool' => '🏊 Pool', 'pets' => '🐕 Pets allowed', 'family' => '👨‍👩‍👧 Family friendly', 'couple' => '💑 Couple friendly',
                 'temple_near' => '🛕 Near temple', 'pickup' => '🚖 Station pickup', 'pure_veg' => '🥗 Pure veg', 'cctv' => '📹 CCTV', 'power_backup' => '🔌 Power backup', 'self_checkin' => '🔑 Self check-in'];
const S4_CANCEL = ['flexible' => 'Flexible — free cancellation up to 1 day before check-in', 'moderate' => 'Moderate — free cancellation up to 5 days before check-in', 'strict' => 'Strict — free cancellation up to 14 days before check-in'];
const S4_CANCEL_DAYS = ['flexible' => 1, 'moderate' => 5, 'strict' => 14];

function s4_staff() { $u = a2_me(); if (!$u) fail('Please log in.', 401); if (!in_array($u['role'], ['owner', 'manager'], true) || !$u['agency_id']) fail('Only the host / property owner or manager can do this.', 403); return $u; }
function s4_dates($ci, $co) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ci) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $co)) fail('Choose check-in and check-out dates.');
    if ($ci < date('Y-m-d')) fail('Check-in cannot be in the past.');
    $n = (int)((strtotime($co) - strtotime($ci)) / 86400); if ($n < 1) fail('Check-out must be after check-in.'); if ($n > 30) fail('Stays can be up to 30 nights. For longer, contact the host.');
    return $n;
}
/* units still free for every night (requested + confirmed + checked-in bookings hold units; host-blocked dates hold all) */
function s4_free($room, $ci, $co, $skip = 0) {
    $min = (int)$room['qty'];
    for ($d = $ci; $d < $co; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        if (a2_one('SELECT id FROM stay_blocks WHERE room_id=? AND from_date<=? AND to_date>=?', [$room['id'], $d, $d])) return 0;
        $used = (int)a2_one("SELECT COALESCE(SUM(units),0) c FROM stay_bookings WHERE room_id=? AND id<>? AND status IN('requested','confirmed','checked_in') AND checkin<=? AND checkout>?", [$room['id'], $skip, $d, $d])['c'];
        $min = min($min, (int)$room['qty'] - $used);
    }
    return max(0, $min);
}
function s4_price($room, $ci, $co, $units, $guests) {
    $L = []; $tot = 0; $wk = 0; $wd = 0;
    for ($d = $ci; $d < $co; $d = date('Y-m-d', strtotime($d . ' +1 day'))) { (in_array(date('N', strtotime($d)), ['5', '6'], true) && (int)$room['weekend_price'] > 0) ? $wk++ : $wd++; }
    $u = $room['unit'] === 'bed' ? 'bed' : (in_array($room['kind'] ?? '', S4_WHOLE, true) ? 'place' : 'room');
    $pl = fn($n) => $n . ' ' . $u . ($n > 1 ? 's' : '');
    if ($wd) { $a = $wd * $units * (int)$room['price']; $L[] = ['label' => $pl($units) . ' x ' . $wd . ' night(s) x ' . inr_s($room['price']), 'amt' => $a]; $tot += $a; }
    if ($wk) { $a = $wk * $units * (int)$room['weekend_price']; $L[] = ['label' => $pl($units) . ' x ' . $wk . ' Fri/Sat night(s) x ' . inr_s($room['weekend_price']), 'amt' => $a]; $tot += $a; }
    if ($room['unit'] === 'room') { $extra = max(0, $guests - $units * (int)$room['guests']);
        if ($extra && (int)$room['extra_guest'] > 0) { $a = $extra * (int)$room['extra_guest'] * ($wd + $wk); $L[] = ['label' => $extra . ' extra guest(s) x ' . ($wd + $wk) . ' night(s) x ' . inr_s($room['extra_guest']), 'amt' => $a]; $tot += $a; } }
    if (function_exists('sf_peak') && !empty($room['agency_id'])) { $px = 0; $pm = 1.0;   /* peak-day pricing from the host's own peak-time rules */
        for ($d = $ci; $d < $co; $d = date('Y-m-d', strtotime($d . ' +1 day'))) { $m = sf_peak($room['agency_id'], $d); if ($m == 1.0) continue; $pm = $m;
            $np = (in_array(date('N', strtotime($d)), ['5', '6'], true) && (int)$room['weekend_price'] > 0) ? (int)$room['weekend_price'] : (int)$room['price']; $px += (int)round($np * $units * ($m - 1)); }
        if ($px) { $L[] = ['label' => sf_mult_label($pm) . ' on some nights', 'amt' => $px]; $tot += $px; } }
    if ((int)($room['cleaning_fee'] ?? 0) > 0) { $L[] = ['label' => 'Cleaning fee (once)', 'amt' => (int)$room['cleaning_fee']]; $tot += (int)$room['cleaning_fee']; }
    return ['lines' => $L, 'total' => $tot, 'nights' => $wd + $wk, 'deposit' => (int)($room['deposit'] ?? 0)];
}
function s4_room($id) {
    $r = a2_one("SELECT r.*,s.agency_id,s.status sst,s.name stay,s.kind,s.instant,s.min_nights,s.cleaning_fee,s.deposit,s.cancel_policy,s.max_guests,ag.status ast FROM stay_rooms r JOIN stays s ON s.id=r.stay_id JOIN agencies ag ON ag.id=s.agency_id WHERE r.id=? AND r.active=1", [$id]);
    if (!$r || $r['sst'] !== 'active' || $r['ast'] !== 'active') fail('This room is not available.', 404); return $r;
}
function s4_photos($sid, $n = 12) { return array_column(a2_rows('SELECT file FROM stay_photos WHERE stay_id=? ORDER BY sort,id LIMIT ' . (int)$n, [$sid]), 'file'); }
function s4_own_stay($u, $sid) { $s = a2_one('SELECT * FROM stays WHERE id=? AND agency_id=?', [$sid, $u['agency_id']]); if (!$s) fail('Property not found.', 404); return $s; }

switch ($a) {
  /* ---------- public ---------- */
  case 'stay_public':
    $q = '%' . mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60) . '%'; $k = $_GET['kind'] ?? ''; $g = max(0, (int)($_GET['guests'] ?? 0)); $mx = max(0, (int)($_GET['max'] ?? 0));
    $w = "s.status='active' AND (s.adm_ok=1 OR s.demo=1) AND ag.status='active' AND (s.city LIKE ? OR s.name LIKE ? OR s.area LIKE ? OR s.near LIKE ?)"; $p = [$q, $q, $q, $q];
    if ($k === 'homes') $w .= " AND s.kind IN('home','villa','private_room','homestay')";
    elseif (array_key_exists($k, S4_KIND)) { $w .= ' AND s.kind=?'; $p[] = $k; }
    if (!empty($_GET['instant'])) $w .= ' AND s.instant=1';
    if ($g) { $w .= " AND EXISTS(SELECT 1 FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1 AND (r.unit='bed' AND r.qty>=? OR r.unit='room' AND r.guests*r.qty>=?))"; $p[] = $g; $p[] = $g; }
    $me = a2_me(); $cid = $me && $me['role'] === 'customer' ? (int)$me['id'] : 0;
    $l = a2_rows("SELECT s.id,s.name,s.kind,s.city,s.area,s.near,s.cover,s.amenities,s.instant,s.bedrooms,s.beds,s.baths,s.max_guests,COALESCE(ag.verified,0) verified,
        (SELECT MIN(r.price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) from_price,(SELECT COUNT(*) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1 AND r.unit='bed') beds_t,
        (SELECT file FROM stay_photos f WHERE f.stay_id=s.id ORDER BY f.sort,f.id LIMIT 1) photo,(SELECT ROUND(AVG(rv.rating),1) FROM stay_reviews rv WHERE rv.stay_id=s.id) rating,(SELECT COUNT(*) FROM stay_reviews rv WHERE rv.stay_id=s.id) reviews,
        (SELECT 1 FROM stay_wish sw WHERE sw.stay_id=s.id AND sw.customer_id=$cid) wish
        FROM stays s JOIN agencies ag ON ag.id=s.agency_id WHERE $w HAVING from_price IS NOT NULL" . ($mx ? " AND from_price<=$mx" : '') . " ORDER BY s.demo,reviews DESC,s.id DESC LIMIT 90", $p);
    out($l);
  case 'stay_get':
    $s = a2_one("SELECT s.*,COALESCE(ag.brand,ag.name) partner,YEAR(ag.created_at) host_since,COALESCE(ag.verified,0) verified FROM stays s JOIN agencies ag ON ag.id=s.agency_id AND ag.status='active' WHERE s.id=? AND s.status='active'", [(int)($_GET['id'] ?? 0)]);
    if (!$s) fail('This stay is not available.', 404);
    $ci = (string)($_GET['ci'] ?? ''); $co = (string)($_GET['co'] ?? ''); $okd = preg_match('/^\d{4}-\d{2}-\d{2}$/', $ci) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $co) && $co > $ci;
    $rooms = a2_rows('SELECT id,name,unit,guests,qty,price,weekend_price,extra_guest,meals,ac,gender FROM stay_rooms WHERE stay_id=? AND active=1 ORDER BY price', [$s['id']]);
    foreach ($rooms as &$r) $r['free'] = $okd ? s4_free($r, $ci, $co) : null;
    $me = a2_me();
    $s['rooms'] = $rooms; $s['photos'] = s4_photos($s['id']); $s['kinds'] = S4_KIND; $s['meals_l'] = S4_MEALS; $s['amen_l'] = S4_AMEN; $s['cancel_l'] = S4_CANCEL[$s['cancel_policy'] ?? 'moderate'];
    $s['whole'] = in_array($s['kind'], S4_WHOLE, true) ? 1 : 0;
    $s['rating'] = a2_one('SELECT ROUND(AVG(rating),1) r,COUNT(*) n,ROUND(AVG(clean),1) c FROM stay_reviews WHERE stay_id=?', [$s['id']]);
    $s['reviews'] = a2_rows('SELECT rv.rating,rv.comment,rv.reply,rv.created_at,u.name FROM stay_reviews rv JOIN users u ON u.id=rv.customer_id WHERE rv.stay_id=? ORDER BY rv.id DESC LIMIT 12', [$s['id']]);
    foreach ($s['reviews'] as &$x) { $parts = explode(' ', trim($x['name'])); $x['name'] = $parts[0] . (isset($parts[1]) ? ' ' . mb_substr($parts[1], 0, 1) . '.' : ''); }
    $s['wish'] = ($me && $me['role'] === 'customer' && a2_one('SELECT 1 x FROM stay_wish WHERE customer_id=? AND stay_id=?', [$me['id'], $s['id']])) ? 1 : 0;
    unset($s['phone'], $s['address']);   /* exact address and phone are shared after the booking is confirmed */
    out($s);
  case 'stay_quote':
    $r = s4_room(a2_i('room_id')); $ci = a2_s('checkin', 10); $co = a2_s('checkout', 10); s4_dates($ci, $co);
    $units = max(1, a2_i('units')); $g = max(1, a2_i('guests')); $pr = s4_price($r, $ci, $co, $units, $g); $pr['free'] = s4_free($r, $ci, $co);
    $pr['min_nights'] = (int)$r['min_nights']; $pr['instant'] = (int)$r['instant']; out($pr);
  case 'stay_book':
    $u = a2_me(); if (!$u) fail('Please log in to book.', 401); if ($u['role'] !== 'customer') fail('Please log in with a customer account to book a stay.', 403);
    $r = s4_room(a2_i('room_id')); $ci = a2_s('checkin', 10); $co = a2_s('checkout', 10); $n = s4_dates($ci, $co);
    if ($n < (int)$r['min_nights']) fail('This place needs a stay of at least ' . $r['min_nights'] . ' nights.');
    $units = max(1, a2_i('units')); $g = max(1, a2_i('guests'));
    if ((int)$r['max_guests'] > 0 && $g > (int)$r['max_guests']) fail('This place allows at most ' . $r['max_guests'] . ' guests.');
    if ($r['unit'] === 'bed' && $g > $units) fail('In a dorm, each guest needs a bed. Choose ' . $g . ' beds.');
    if ($r['unit'] === 'room' && (int)$r['extra_guest'] === 0 && $g > $units * (int)$r['guests']) fail('This takes ' . $r['guests'] . ' guests per unit. Choose more units or another option.');
    $db->beginTransaction();
    try {
        a2_one('SELECT id FROM stay_rooms WHERE id=? FOR UPDATE', [$r['id']]);
        $free = s4_free($r, $ci, $co); if ($free < $units) { $db->rollBack(); fail('Sorry, only ' . $free . ' left for these dates. Change the dates or the number.', 409); }
        $pr = s4_price($r, $ci, $co, $units, $g); $st = (int)$r['instant'] ? 'confirmed' : 'requested';
        a2_run('INSERT INTO stay_bookings(stay_id,room_id,agency_id,customer_id,checkin,checkout,nights,units,guests,amount,lines_json,note,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$r['stay_id'], $r['id'], $r['agency_id'], $u['id'], $ci, $co, $n, $units, $g, $pr['total'], json_encode($pr['lines'], JSON_UNESCAPED_UNICODE), a2_s('note', 400), $st]);
        $id = (int)$db->lastInsertId(); $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    out(['ok' => 1, 'id' => $id, 'total' => $pr['total'], 'status' => $st]);
  case 'stay_mine':
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    $l = a2_rows("SELECT b.id,b.stay_id,b.checkin,b.checkout,b.nights,b.units,b.guests,b.amount,b.status,b.pay_status,b.agency_note,s.name stay,s.cover,s.kind,s.city,s.address,s.map_url,s.checkin cin_t,s.checkout cout_t,s.cancel_policy,s.deposit,r.name room,r.unit,s.phone,
        (SELECT file FROM stay_photos f WHERE f.stay_id=s.id ORDER BY f.sort,f.id LIMIT 1) photo,(SELECT 1 FROM stay_reviews rv WHERE rv.booking_id=b.id) reviewed
        FROM stay_bookings b JOIN stays s ON s.id=b.stay_id JOIN stay_rooms r ON r.id=b.room_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 50", [$u['id']]);
    foreach ($l as &$b) { $ok = in_array($b['status'], ['confirmed', 'checked_in', 'completed'], true);
        if (!$ok) { $b['address'] = null; $b['phone'] = null; $b['map_url'] = null; }   /* shared only after confirmation */
        $b['free_cancel_till'] = date('Y-m-d', strtotime($b['checkin'] . ' -' . (S4_CANCEL_DAYS[$b['cancel_policy']] ?? 5) . ' day')); }
    out($l);
  case 'stay_cancel_mine':
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    $b = a2_one("SELECT b.*,s.cancel_policy FROM stay_bookings b JOIN stays s ON s.id=b.stay_id WHERE b.id=? AND b.customer_id=?", [a2_i('id'), $u['id']]);
    if (!$b || !in_array($b['status'], ['requested', 'confirmed'], true)) fail('This booking cannot be cancelled here.');
    $till = date('Y-m-d', strtotime($b['checkin'] . ' -' . (S4_CANCEL_DAYS[$b['cancel_policy']] ?? 5) . ' day'));
    if ($b['status'] === 'confirmed' && date('Y-m-d') > $till) fail('Free cancellation ended on ' . date('j M', strtotime($till)) . ' (host\'s ' . $b['cancel_policy'] . ' policy). Please contact the host.');
    a2_run("UPDATE stay_bookings SET status='cancelled' WHERE id=?", [$b['id']]); out(['ok' => 1]);
  case 'stay_review':
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    $b = a2_one("SELECT * FROM stay_bookings WHERE id=? AND customer_id=? AND (status='completed' OR (status IN('confirmed','checked_in') AND checkout<=CURDATE()))", [a2_i('id'), $u['id']]);
    if (!$b) fail('You can review a stay after you check out.');
    $rt = max(1, min(5, a2_i('rating'))); $cl = max(0, min(5, a2_i('clean')));
    try { a2_run('INSERT INTO stay_reviews(booking_id,stay_id,customer_id,rating,clean,comment) VALUES(?,?,?,?,?,?)', [$b['id'], $b['stay_id'], $u['id'], $rt, $cl ?: null, a2_s('comment', 600)]); }
    catch (Throwable $e) { fail('You have already reviewed this stay.'); }
    out(['ok' => 1]);
  case 'stay_wish':
    $u = a2_me(); if (!$u || $u['role'] !== 'customer') fail('Log in to save places you like.', 401);
    $sid = a2_i('id'); if (a2_one('SELECT 1 x FROM stay_wish WHERE customer_id=? AND stay_id=?', [$u['id'], $sid])) { a2_run('DELETE FROM stay_wish WHERE customer_id=? AND stay_id=?', [$u['id'], $sid]); out(['wish' => 0]); }
    a2_run('INSERT IGNORE INTO stay_wish(customer_id,stay_id) VALUES(?,?)', [$u['id'], $sid]); out(['wish' => 1]);

  /* ---------- host / property: listings, rooms, photos, blocked dates ---------- */
  case 's4_types': $u = s4_staff(); out(['types' => (string)(a2_one('SELECT types FROM agencies WHERE id=?', [$u['agency_id']])['types'] ?? '')]);
  case 'stay_list': $u = s4_staff();
    $l = a2_rows("SELECT s.*,(SELECT COUNT(*) FROM stay_bookings b WHERE b.stay_id=s.id AND b.status IN('requested','confirmed','checked_in')) open_bk,(SELECT ROUND(AVG(rating),1) FROM stay_reviews rv WHERE rv.stay_id=s.id) rating FROM stays s WHERE s.agency_id=? ORDER BY s.id DESC", [$u['agency_id']]);
    foreach ($l as &$s) { $s['rooms'] = a2_rows('SELECT * FROM stay_rooms WHERE stay_id=? ORDER BY id', [$s['id']]); $s['photos'] = a2_rows('SELECT id,file FROM stay_photos WHERE stay_id=? ORDER BY sort,id', [$s['id']]);
        $s['blocks'] = a2_rows('SELECT b.id,b.room_id,b.from_date,b.to_date,b.note,r.name room FROM stay_blocks b JOIN stay_rooms r ON r.id=b.room_id WHERE r.stay_id=? AND b.to_date>=CURDATE() ORDER BY b.from_date', [$s['id']]); }
    out(['list' => $l, 'kinds' => S4_KIND, 'meals' => S4_MEALS, 'amen' => S4_AMEN, 'cancel' => S4_CANCEL, 'whole' => S4_WHOLE]);
  case 'stay_save':
    $u = s4_staff(); $n = a2_s('name', 140); if (mb_strlen($n) < 3) fail('Enter the property name.');
    $c = a2_s('city', 80); if (mb_strlen($c) < 2) fail('Enter the city.');
    $k = array_key_exists($in['kind'] ?? '', S4_KIND) ? $in['kind'] : 'hotel';
    $am = implode(',', array_values(array_intersect(array_keys(S4_AMEN), (array)($in['amenities'] ?? []))));
    $t = fn($x, $d) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($in[$x] ?? '')) ? $in[$x] : $d;
    $st = in_array($in['status'] ?? '', ['active', 'paused', 'draft'], true) ? $in['status'] : 'active';
    $ph = a2_s('phone', 15); if ($ph !== '' && !ph_ok($ph = ph_norm($ph))) fail('Enter a valid 10-digit phone for guests, or leave it empty.');
    $map = a2_s('map_url', 300); if ($map !== '' && !preg_match('#^https://#i', $map)) fail('The map link must start with https:// (copy it from Google Maps → Share).');
    $cp = array_key_exists($in['cancel_policy'] ?? '', S4_CANCEL) ? $in['cancel_policy'] : 'moderate';
    $nz = fn($x, $max) => ($v = (int)($in[$x] ?? 0)) > 0 ? min($v, $max) : null;
    $vals = [$n, $k, $c, a2_s('area', 120), a2_s('address', 250), a2_s('about', 800), $am, a2_s('rules', 600), $t('checkin', '12:00'), $t('checkout', '11:00'), a2_s('near', 200),
             mb_substr(trim((string)($in['cover'] ?? '')), 0, 4) ?: '🏨', $ph ?: null, $st, empty($in['instant']) ? 0 : 1, max(1, min(30, a2_i('min_nights') ?: 1)), max(0, a2_i('cleaning_fee')), max(0, a2_i('deposit')),
             $cp, $nz('bedrooms', 50), $nz('beds', 99), $nz('baths', 50), $nz('max_guests', 99), $map ?: null, a2_s('host_note', 400)];
    $cols = 'name=?,kind=?,city=?,area=?,address=?,about=?,amenities=?,rules=?,checkin=?,checkout=?,near=?,cover=?,phone=?,status=?,instant=?,min_nights=?,cleaning_fee=?,deposit=?,cancel_policy=?,bedrooms=?,beds=?,baths=?,max_guests=?,map_url=?,host_note=?';
    $id = a2_i('id');
    if ($id) { $cur = s4_own_stay($u, $id); if ($cur['status'] === 'suspended') fail('This property was stopped by the 99yatra team. Contact support.');
        a2_run("UPDATE stays SET $cols WHERE id=?", array_merge($vals, [$id])); }
    else { a2_run('INSERT INTO stays SET ' . $cols . ',agency_id=?', array_merge($vals, [$u['agency_id']])); $id = (int)$db->lastInsertId(); }
    $keep = [];
    foreach ((array)($in['rooms'] ?? []) as $x) {
        $rn = mb_substr(trim((string)($x['name'] ?? '')), 0, 120); $pr = (int)($x['price'] ?? 0); if ($rn === '' || $pr < 1) continue;
        $unit = ($x['unit'] ?? '') === 'bed' ? 'bed' : 'room';
        $v = [$rn, $unit, max(1, min(30, (int)($x['guests'] ?? 2))), max(1, min(500, (int)($x['qty'] ?? 1))), $pr, max(0, (int)($x['weekend_price'] ?? 0)), max(0, (int)($x['extra_guest'] ?? 0)),
              array_key_exists($x['meals'] ?? '', S4_MEALS) ? $x['meals'] : 'room_only', empty($x['ac']) ? 0 : 1, in_array($x['gender'] ?? '', ['any', 'female', 'male'], true) ? $x['gender'] : 'any'];
        if (!empty($x['id']) && a2_one('SELECT id FROM stay_rooms WHERE id=? AND stay_id=?', [(int)$x['id'], $id])) { a2_run('UPDATE stay_rooms SET name=?,unit=?,guests=?,qty=?,price=?,weekend_price=?,extra_guest=?,meals=?,ac=?,gender=?,active=1 WHERE id=?', array_merge($v, [(int)$x['id']])); $keep[] = (int)$x['id']; }
        else { a2_run('INSERT INTO stay_rooms(name,unit,guests,qty,price,weekend_price,extra_guest,meals,ac,gender,stay_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)', array_merge($v, [$id])); $keep[] = (int)$db->lastInsertId(); }
    }
    if (!$keep && $st === 'active') fail('Add at least one room, bed or "entire place" option with a price, or save as Draft.');
    a2_run('UPDATE stay_rooms SET active=0 WHERE stay_id=?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), [$id]);
    out(['ok' => 1, 'id' => $id]);
  case 'stay_del': $u = s4_staff(); s4_own_stay($u, a2_i('id'));
    if (a2_one("SELECT id FROM stay_bookings WHERE stay_id=? AND status IN('requested','confirmed','checked_in')", [a2_i('id')])) fail('This property has open bookings. Pause it instead.');
    a2_run('DELETE FROM stays WHERE id=?', [a2_i('id')]); a2_run('DELETE FROM stay_rooms WHERE stay_id=?', [a2_i('id')]); out(['ok' => 1]);
  case 'stay_photo_up':
    $u = s4_staff(); $sid = (int)($_POST['stay_id'] ?? 0); s4_own_stay($u, $sid);
    if (!function_exists('imagecreatetruecolor')) fail('Photo upload is not available on this server yet.', 501);
    if ((int)a2_one('SELECT COUNT(*) c FROM stay_photos WHERE stay_id=?', [$sid])['c'] >= 12) fail('A property can have up to 12 photos. Delete one first.');
    $f = $_FILES['file'] ?? null; if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('Choose a photo.'); if ($f['size'] > 6 * 1024 * 1024) fail('The photo is too large. Maximum 6 MB.');
    $i = @getimagesize($f['tmp_name']); if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP])) fail('Only JPG, PNG or WebP photos are allowed.');
    $src = $i[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($f['tmp_name']) : ($i[2] === IMAGETYPE_PNG ? @imagecreatefrompng($f['tmp_name']) : @imagecreatefromwebp($f['tmp_name']));
    if (!$src) fail('This photo could not be read.');
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $ex = @exif_read_data($f['tmp_name']); $ang = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0; if ($ang) $src = imagerotate($src, $ang, 0); }
    $w = imagesx($src); $h = imagesy($src); $s = min(1, 1400 / max($w, $h)); $nw = max(1, (int)($w * $s)); $nh = max(1, (int)($h * $s));
    $d = imagecreatetruecolor($nw, $nh); imagefill($d, 0, 0, imagecolorallocate($d, 255, 255, 255)); imagecopyresampled($d, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755);
    $name = 'st' . bin2hex(random_bytes(8)) . '.jpg'; imagejpeg($d, __DIR__ . '/uploads/' . $name, 80);   /* re-encoding removes EXIF such as GPS */
    $sort = (int)a2_one('SELECT COALESCE(MAX(sort),0)+1 m FROM stay_photos WHERE stay_id=?', [$sid])['m'];
    a2_run('INSERT INTO stay_photos(stay_id,file,sort) VALUES(?,?,?)', [$sid, $name, $sort]); out(['ok' => 1, 'file' => $name]);
  case 'stay_photo_del': $u = s4_staff();
    $ph = a2_one('SELECT p.* FROM stay_photos p JOIN stays s ON s.id=p.stay_id WHERE p.id=? AND s.agency_id=?', [a2_i('id'), $u['agency_id']]); if (!$ph) fail('Photo not found.');
    a2_run('DELETE FROM stay_photos WHERE id=?', [$ph['id']]); if (preg_match('/^st[0-9a-f]{16}\.jpg$/', $ph['file'])) @unlink(__DIR__ . '/uploads/' . $ph['file']); out(['ok' => 1]);
  case 'stay_photo_cover': $u = s4_staff();
    $ph = a2_one('SELECT p.* FROM stay_photos p JOIN stays s ON s.id=p.stay_id WHERE p.id=? AND s.agency_id=?', [a2_i('id'), $u['agency_id']]); if (!$ph) fail('Photo not found.');
    a2_run('UPDATE stay_photos SET sort=sort+1 WHERE stay_id=?', [$ph['stay_id']]); a2_run('UPDATE stay_photos SET sort=0 WHERE id=?', [$ph['id']]); out(['ok' => 1]);
  case 'stay_block_add': $u = s4_staff();
    $r = a2_one('SELECT r.id FROM stay_rooms r JOIN stays s ON s.id=r.stay_id WHERE r.id=? AND s.agency_id=?', [a2_i('room_id'), $u['agency_id']]); if (!$r) fail('Choose one of your rooms.');
    $f = a2_s('from', 10); $t = a2_s('to', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) || $t < $f) fail('Choose the from and to dates.');
    a2_run('INSERT INTO stay_blocks(room_id,from_date,to_date,note) VALUES(?,?,?,?)', [$r['id'], $f, $t, a2_s('note', 120)]); out(['ok' => 1]);
  case 'stay_block_del': $u = s4_staff();
    a2_run('DELETE b FROM stay_blocks b JOIN stay_rooms r ON r.id=b.room_id JOIN stays s ON s.id=r.stay_id WHERE b.id=? AND s.agency_id=?', [a2_i('id'), $u['agency_id']]); out(['ok' => 1]);
  case 'stay_review_reply': $u = s4_staff();
    a2_run('UPDATE stay_reviews rv JOIN stays s ON s.id=rv.stay_id SET rv.reply=? WHERE rv.id=? AND s.agency_id=?', [a2_s('reply', 400), a2_i('id'), $u['agency_id']]); out(['ok' => 1]);
  case 'stay_host_reviews': $u = s4_staff();
    out(a2_rows('SELECT rv.id,rv.rating,rv.comment,rv.reply,rv.created_at,s.name stay,u.name FROM stay_reviews rv JOIN stays s ON s.id=rv.stay_id JOIN users u ON u.id=rv.customer_id WHERE s.agency_id=? ORDER BY rv.id DESC LIMIT 100', [$u['agency_id']]));
  case 'sbk_list': $u = s4_staff();
    out(a2_rows("SELECT b.*,s.name stay,r.name room,r.unit,c.name customer,c.phone cphone FROM stay_bookings b JOIN stays s ON s.id=b.stay_id JOIN stay_rooms r ON r.id=b.room_id JOIN users c ON c.id=b.customer_id WHERE b.agency_id=? ORDER BY (b.status='requested') DESC,b.checkin,b.id DESC LIMIT 300", [$u['agency_id']]));
  case 'sbk_status': $u = s4_staff(); $s = $in['status'] ?? '';
    if (!in_array($s, ['confirmed', 'checked_in', 'completed', 'cancelled'], true)) fail('Bad status.');
    a2_run("UPDATE stay_bookings SET status=?,agency_note=COALESCE(NULLIF(?,''),agency_note) WHERE id=? AND agency_id=?", [$s, a2_s('note', 400), a2_i('id'), $u['agency_id']]); out(['ok' => 1]);
  case 'sbk_pay': $u = s4_staff(); $ps = in_array($in['pay_status'] ?? '', ['unpaid', 'partly', 'paid'], true) ? $in['pay_status'] : 'paid';
    a2_run('UPDATE stay_bookings SET pay_status=?,paid_amt=? WHERE id=? AND agency_id=?', [$ps, max(0, a2_i('paid_amt')), a2_i('id'), $u['agency_id']]); out(['ok' => 1]);
  case 'stay_occ': $u = s4_staff();   /* next 14 days: units booked (or blocked) per room type per night */
    $rooms = a2_rows("SELECT r.id,r.name,r.qty,r.unit,s.name stay FROM stay_rooms r JOIN stays s ON s.id=r.stay_id WHERE s.agency_id=? AND r.active=1 ORDER BY s.id,r.id", [$u['agency_id']]);
    $days = []; for ($i = 0; $i < 14; $i++) $days[] = date('Y-m-d', strtotime("+$i day"));
    foreach ($rooms as &$r) { $r['used'] = [];
        foreach ($days as $d) $r['used'][] = a2_one('SELECT id FROM stay_blocks WHERE room_id=? AND from_date<=? AND to_date>=?', [$r['id'], $d, $d]) ? -1
            : (int)a2_one("SELECT COALESCE(SUM(units),0) c FROM stay_bookings WHERE room_id=? AND status IN('requested','confirmed','checked_in') AND checkin<=? AND checkout>?", [$r['id'], $d, $d])['c']; }
    out(['days' => $days, 'rooms' => $rooms]);

  /* ---------- admin ---------- */
  case 'stay_admin_list': a2_need_admin('stays');
    out(a2_rows("SELECT s.id,s.name,s.kind,s.city,s.status,s.demo,COALESCE(ag.brand,ag.name) partner,(SELECT COUNT(*) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) rooms,(SELECT COUNT(*) FROM stay_bookings b WHERE b.stay_id=s.id) bookings,(SELECT COUNT(*) FROM stay_photos f WHERE f.stay_id=s.id) photos,(SELECT ROUND(AVG(rating),1) FROM stay_reviews rv WHERE rv.stay_id=s.id) rating FROM stays s JOIN agencies ag ON ag.id=s.agency_id ORDER BY s.demo,s.id DESC LIMIT 300"));
  case 'stay_admin_set': a2_need_admin('stays'); $s = $in['status'] ?? '';
    if (!in_array($s, ['active', 'suspended'], true)) fail('Bad status.'); a2_run('UPDATE stays SET status=? WHERE id=?', [$s, a2_i('id')]); out(['ok' => 1]);
}
