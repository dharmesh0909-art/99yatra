<?php
/* 99yatra.in v9.3 — online payment (partner's own Razorpay), tour reviews, my bookings, combo trip cart,
   alerts (jobs + price drop), saved items, staff attendance & salary, tie-up commission, admin dashboard, encrypted backup.
   Required from y99_net.php (before its switch). */

function y99_migrate4() {
    global $db; static $done = false; if ($done) return; $done = true;
    $mark = __DIR__ . '/private/y99.v4'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_paykeys(agency_id INT PRIMARY KEY, key_id VARCHAR(60) NOT NULL, secret_enc TEXT NOT NULL, on_ TINYINT NOT NULL DEFAULT 1, updated DATETIME NULL)");
    $q("CREATE TABLE IF NOT EXISTS y99_pay(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NOT NULL, kind VARCHAR(6) NOT NULL, bid INT NOT NULL, order_id VARCHAR(60) NOT NULL UNIQUE, amount INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'created', pay_id VARCHAR(60) NULL, created DATETIME NOT NULL, INDEX(agency_id), INDEX(kind,bid))");
    $q("CREATE TABLE IF NOT EXISTS tour_reviews(id INT AUTO_INCREMENT PRIMARY KEY, booking_id INT NOT NULL UNIQUE, tour_id INT NOT NULL, customer_id INT NOT NULL, rating TINYINT NOT NULL, comment VARCHAR(500) NULL, created_at DATETIME NOT NULL, INDEX(tour_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_combo(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(20) NOT NULL, start_date DATE NOT NULL, days INT NOT NULL DEFAULT 1, pax INT NOT NULL DEFAULT 1, items_json TEXT NOT NULL, est_total INT NOT NULL DEFAULT 0, note VARCHAR(500) NULL, status VARCHAR(10) NOT NULL DEFAULT 'sent', created DATETIME NOT NULL, INDEX(user_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_notes(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, txt VARCHAR(300) NOT NULL, url VARCHAR(200) NULL, seen TINYINT NOT NULL DEFAULT 0, created DATETIME NOT NULL, INDEX(user_id,seen))");
    $q("CREATE TABLE IF NOT EXISTS y99_wish(user_id INT NOT NULL, kind VARCHAR(8) NOT NULL, item_id INT NOT NULL, price_at INT NOT NULL DEFAULT 0, alerted_at INT NULL, created DATETIME NOT NULL, PRIMARY KEY(user_id,kind,item_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_salary(user_id INT PRIMARY KEY, agency_id INT NOT NULL, monthly INT NOT NULL DEFAULT 0, day_rate INT NOT NULL DEFAULT 0)");
    $q("CREATE TABLE IF NOT EXISTS y99_att(user_id INT NOT NULL, agency_id INT NOT NULL, day DATE NOT NULL, st CHAR(1) NOT NULL, PRIMARY KEY(user_id,day), INDEX(agency_id,day))");
    $q("CREATE TABLE IF NOT EXISTS y99_spay(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NOT NULL, kind VARCHAR(8) NOT NULL, amount INT NOT NULL, day DATE NOT NULL, note VARCHAR(200) NULL, created DATETIME NOT NULL, INDEX(agency_id,user_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_refs(id INT AUTO_INCREMENT PRIMARY KEY, conn_id INT NOT NULL, ref_agency INT NOT NULL, srv_agency INT NOT NULL, cust VARCHAR(80) NOT NULL, bk_ref VARCHAR(60) NULL, amount INT NOT NULL, pct DECIMAL(5,2) NOT NULL, comm INT NOT NULL, by_agency INT NOT NULL, confirmed TINYINT NOT NULL DEFAULT 0, paid TINYINT NOT NULL DEFAULT 0, created DATETIME NOT NULL, INDEX(ref_agency), INDEX(srv_agency))");
    $q("ALTER TABLE y99_jobs ADD COLUMN alerted TINYINT NOT NULL DEFAULT 0");
    @file_put_contents($mark, date('c'));
}
y99_migrate4();
require_once __DIR__ . '/y99_biz.php';   // v9.4

/* ---------- helpers ---------- */
function y99_key() {   // server-only key for partner Razorpay secrets (private/ is never served)
    $f = __DIR__ . '/private/y99.key';
    if (!is_file($f)) { @file_put_contents($f, bin2hex(random_bytes(32))); @chmod($f, 0640); }
    return hex2bin(trim((string)@file_get_contents($f)));
}
function y99_enc($s) { $iv = random_bytes(12); $c = openssl_encrypt($s, 'aes-256-gcm', y99_key(), OPENSSL_RAW_DATA, $iv, $tag); return base64_encode($iv . $tag . $c); }
function y99_dec($s) { $b = base64_decode($s); return (string)openssl_decrypt(substr($b, 28), 'aes-256-gcm', y99_key(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16)); }
function y99_note($uid, $txt, $url = null) { a2_run('INSERT INTO y99_notes(user_id,txt,url,created) VALUES(?,?,?,NOW())', [(int)$uid, mb_substr($txt, 0, 300), $url]); }
function y99_wa($phone, $txt) {
    if (is_file(__DIR__ . '/wa_lib.php')) require_once __DIR__ . '/wa_lib.php';
    if (function_exists('v7_wa') && defined('WA_TPL_UPDATE') && WA_TPL_UPDATE !== '' && $phone) { try { v7_wa($phone, $txt, 'y99_alert'); } catch (Exception $e) {} }
}
/* one booking of the logged-in customer, any kind → [agency, title, total, paid, date, status] */
function y99_bk($kind, $id, $uid) {
    if ($kind === 'cab') $r = a2_one("SELECT b.id,b.agency_id,CONCAT(b.from_city,IF(b.to_city<>'',CONCAT(' → ',b.to_city),'')) title,COALESCE(NULLIF(b.amount,0),b.est_amount,0) total,b.paid_amt paid,b.trip_date d,b.status,b.pay_status FROM bookings b WHERE b.id=? AND b.customer_id=?", [$id, $uid]);
    elseif ($kind === 'stay') $r = a2_one("SELECT b.id,b.agency_id,s.name title,b.amount total,b.paid_amt paid,b.checkin d,b.status,b.pay_status FROM stay_bookings b JOIN stays s ON s.id=b.stay_id WHERE b.id=? AND b.customer_id=?", [$id, $uid]);
    elseif ($kind === 'tour') $r = a2_one("SELECT b.id,b.agency_id,t.title,b.total,b.paid_amt paid,b.travel_date d,b.status,b.pay_status FROM tour_bookings b JOIN tours t ON t.id=b.tour_id WHERE b.id=? AND b.customer_id=?", [$id, $uid]);
    else $r = null;
    return $r;
}
const Y99_BKT = ['cab' => 'bookings', 'stay' => 'stay_bookings', 'tour' => 'tour_bookings'];
function y99_rzp($agency) { $k = a2_one('SELECT * FROM y99_paykeys WHERE agency_id=? AND on_=1', [(int)$agency]); return $k ? ['id' => $k['key_id'], 'secret' => y99_dec($k['secret_enc'])] : null; }
function y99_http($url, $key, $body = null) {
    $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 20, CURLOPT_USERPWD => $key['id'] . ':' . $key['secret']]);
    if ($body !== null) curl_setopt_array($c, [CURLOPT_POST => 1, CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    return [$code, json_decode((string)$r, true)];
}
function y99_staff($ag) { return a2_rows("SELECT u.id,u.name,u.phone,u.role,COALESCE(s.monthly,0) monthly,COALESCE(s.day_rate,0) day_rate FROM users u LEFT JOIN y99_salary s ON s.user_id=u.id WHERE u.agency_id=? AND u.role IN('driver','manager') AND u.status<>'deleted' ORDER BY u.role,u.name", [(int)$ag]); }
function y99_myag($u) { return in_array($u['role'], ['owner', 'manager'], true) ? (int)$u['agency_id'] : 0; }

/* hourly: price-drop alerts on saved items */
function y99_price_sweep() {
    $tick = __DIR__ . '/private/y99_px.tick'; if (is_file($tick) && filemtime($tick) > time() - 3600) return; @touch($tick);
    foreach (a2_rows("SELECT w.*,u.phone FROM y99_wish w JOIN users u ON u.id=w.user_id WHERE w.price_at>0 LIMIT 2000") as $w) {
        $p = y99_price($w['kind'], $w['item_id']); if (!$p || !$p['price']) continue;
        $p0 = (int)($w['alerted_at'] ?: $w['price_at']);
        if ($p['price'] < $p0) {
            $t = 'Price drop: ' . $p['title'] . ' is now ₹' . number_format($p['price']) . ' (was ₹' . number_format($p0) . ').';
            y99_note($w['user_id'], $t, $p['url']); y99_wa($w['phone'], $t . ' ' . SITE_URL . '/' . $p['url']);
            a2_run('UPDATE y99_wish SET alerted_at=? WHERE user_id=? AND kind=? AND item_id=?', [$p['price'], $w['user_id'], $w['kind'], $w['item_id']]);
        }
    }
}
function y99_price($kind, $id) {
    if ($kind === 'vehicle') { $r = a2_one("SELECT v.name title,v.rate price,a.slug FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=? AND v.status='approved'", [$id]); if ($r) $r['url'] = 'cabs.html?a=' . rawurlencode((string)$r['slug']) . '&v=' . $id; }
    elseif ($kind === 'stay') { $r = a2_one("SELECT s.name title,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) price FROM stays s WHERE s.id=? AND s.status='active'", [$id]); if ($r) $r['url'] = 'stays.html#s' . $id; }
    elseif ($kind === 'tour') { $r = a2_one("SELECT title,price_pp price FROM tours WHERE id=? AND status='active'", [$id]); if ($r) $r['url'] = 'tours.html#t' . $id; }
    else $r = null;
    if ($r) $r['price'] = (int)round((float)$r['price']);
    return $r;
}
try { y99_price_sweep(); } catch (Exception $e) {}

/* job approved → tell people who are open to work in that city (once per job) */
function y99_job_alert($jid) {
    $j = a2_one("SELECT j.*,COALESCE(a.brand,a.name) org FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id WHERE j.id=? AND j.adm_ok=1 AND j.alerted=0", [(int)$jid]); if (!$j) return 0;
    a2_run('UPDATE y99_jobs SET alerted=1 WHERE id=?', [$j['id']]);
    $n = 0; $t = 'New job in ' . $j['city'] . ': ' . $j['title'] . ' at ' . $j['org'] . '.';
    foreach (a2_rows("SELECT y.user_id,u.phone FROM y99_people y JOIN users u ON u.id=y.user_id AND u.status='active' WHERE y.open_work=1 AND y.city<>'' AND (y.city LIKE ? OR ? LIKE CONCAT('%',y.city,'%')) AND y.user_id<>? AND COALESCE(u.agency_id,0)<>? LIMIT 300", ['%' . $j['city'] . '%', $j['city'], $j['posted_by'], $j['agency_id']]) as $p) {
        y99_note($p['user_id'], $t, '#job-' . $j['id']); y99_wa($p['phone'], $t . ' Apply: ' . SITE_URL . '/#job-' . $j['id']); $n++;
    }
    return $n;
}

switch ($a) {
/* ================= MY BOOKINGS + ONLINE PAYMENT ================= */
case 'my_bookings':
    $u = need(); $id = (int)$u['id'];
    try { y99_ref_check($id); } catch (Exception $e) {}
    $rows = array_merge(
        a2_rows("SELECT 'cab' kind,b.id,b.agency_id,CONCAT(b.from_city,IF(b.to_city<>'',CONCAT(' → ',b.to_city),'')) title,COALESCE(NULLIF(b.amount,0),b.est_amount,0) total,b.paid_amt paid,b.trip_date d,b.status,b.pay_status,(SELECT COUNT(*) FROM reviews r WHERE r.booking_id=b.id) rated,(SELECT CONCAT_WS('|',DATE_FORMAT(x.out_at,'%d %b %H:%i'),x.km_out,x.deposit,DATE_FORMAT(x.in_at,'%d %b %H:%i'),x.km_in,x.extra,x.deposit_back,x.damage) FROM y99_rent x WHERE x.booking_id=b.id) rentlog,(SELECT k.status FROM driver_checks k WHERE k.driver_id=b.driver_id) drv_ok FROM bookings b WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 60", [$id]),
        a2_rows("SELECT 'stay' kind,b.id,b.agency_id,s.name title,b.amount total,b.paid_amt paid,b.checkin d,b.status,b.pay_status,(SELECT COUNT(*) FROM stay_reviews r WHERE r.booking_id=b.id) rated,b.checkout d2,(SELECT token FROM y99_inv i WHERE i.kind='stay' AND i.bid=b.id) bill FROM stay_bookings b JOIN stays s ON s.id=b.stay_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 60", [$id]),
        a2_rows("SELECT 'tour' kind,b.id,b.agency_id,t.title,b.total,b.paid_amt paid,b.travel_date d,b.status,b.pay_status,(SELECT COUNT(*) FROM tour_reviews r WHERE r.booking_id=b.id) rated,(SELECT token FROM y99_inv i WHERE i.kind='tour' AND i.bid=b.id) bill FROM tour_bookings b JOIN tours t ON t.id=b.tour_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 60", [$id]));
    $paykeys = array_column(a2_rows('SELECT agency_id FROM y99_paykeys WHERE on_=1'), 'agency_id');
    $stripe = []; try { $stripe = array_column(a2_rows('SELECT agency_id FROM y99_stripe WHERE on_=1'), 'agency_id'); } catch (Exception $e) {}
    foreach ($rows as &$r) {
        $r['due'] = in_array($r['pay_status'], ['verified', 'paid'], true) ? 0 : max(0, (int)$r['total'] - (int)$r['paid']);
        $bad = in_array($r['status'], ['cancelled', 'rejected', 'declined'], true);
        $r['can_pay'] = !$bad && $r['due'] > 0 && in_array($r['agency_id'], $paykeys) ? 1 : 0;
        $r['can_card'] = !$bad && $r['due'] > 0 && in_array($r['agency_id'], $stripe) ? 1 : 0;
        $past = ($r['kind'] === 'stay' ? ($r['d2'] ?? $r['d']) : $r['d']) <= date('Y-m-d');
        $r['can_review'] = !$bad && !(int)$r['rated'] && ($r['kind'] === 'cab' ? $r['status'] === 'completed' : ($r['status'] === 'completed' || ($past && !in_array($r['status'], ['requested', 'pending', 'new'], true)))) ? 1 : 0;
        $r['can_coupon'] = $r['kind'] !== 'cab' && in_array($r['status'], ['requested', 'pending', 'new', 'confirmed'], true) && !(int)$r['paid'] ? 1 : 0;
        unset($r['agency_id']);
    }
    usort($rows, fn($x, $y) => strcmp((string)$y['d'], (string)$x['d']));
    out($rows);

case 'pay_order':
    $u = need(); $k = (string)($in['kind'] ?? ''); $b = isset(Y99_BKT[$k]) ? y99_bk($k, a2_i('id'), $u['id']) : null; if (!$b) fail('Booking not found.', 404);
    if (in_array($b['status'], ['cancelled', 'rejected', 'declined'], true)) fail('This booking is cancelled.');
    $due = in_array($b['pay_status'], ['verified', 'paid'], true) ? 0 : max(0, (int)$b['total'] - (int)$b['paid']); if ($due < 1) fail('Nothing is due on this booking.');
    $amt = a2_i('amount') > 0 ? min($due, a2_i('amount')) : $due; if ($amt < 1) fail('Enter an amount.');
    $key = y99_rzp($b['agency_id']); if (!$key) fail('This partner does not take online payment yet. Pay by UPI or cash.');
    [$code, $o] = y99_http('https://api.razorpay.com/v1/orders', $key, ['amount' => $amt * 100, 'currency' => 'INR', 'receipt' => $k . '-' . $b['id'] . '-' . time(), 'notes' => ['kind' => $k, 'booking' => (string)$b['id']]]);
    if ($code !== 200 || empty($o['id'])) fail('Online payment could not start. Please try again or pay by UPI.', 502);
    a2_run('INSERT INTO y99_pay(agency_id,user_id,kind,bid,order_id,amount,created) VALUES(?,?,?,?,?,?,NOW())', [$b['agency_id'], $u['id'], $k, $b['id'], $o['id'], $amt]);
    $ag = a2_one('SELECT COALESCE(brand,name) n FROM agencies WHERE id=?', [$b['agency_id']]);
    out(['key' => $key['id'], 'order_id' => $o['id'], 'amount' => $amt * 100, 'name' => $ag['n'] ?? '99yatra', 'desc' => mb_substr($b['title'], 0, 60), 'phone' => $u['phone'], 'uname' => $u['name']]);

case 'pay_verify':
    $u = need(); $p = a2_one("SELECT * FROM y99_pay WHERE order_id=? AND user_id=?", [a2_s('order_id', 60), $u['id']]); if (!$p) fail('Payment not found.', 404);
    if ($p['status'] === 'paid') out(['ok' => 1]);
    $key = y99_rzp($p['agency_id']); if (!$key) fail('Payment settings changed. Contact the partner.');
    $pid = a2_s('payment_id', 60);
    if (!hash_equals(hash_hmac('sha256', $p['order_id'] . '|' . $pid, $key['secret']), a2_s('signature', 200))) fail('Payment could not be verified. If money was taken, it will show after the partner checks.', 400);
    global $db; $db->beginTransaction();
    if (!a2_run("UPDATE y99_pay SET status='paid',pay_id=? WHERE id=? AND status<>'paid'", [$pid, $p['id']])) { $db->rollBack(); out(['ok' => 1]); }
    $t = Y99_BKT[$p['kind']];
    if ($p['kind'] === 'cab') a2_run("UPDATE bookings SET paid_amt=paid_amt+?,utr=?,pay_status=IF(paid_amt>=COALESCE(NULLIF(amount,0),est_amount,0),'verified',pay_status) WHERE id=?", [$p['amount'], substr($pid, 0, 20), $p['bid']]);
    else { $tot = $p['kind'] === 'tour' ? 'total' : 'amount'; a2_run("UPDATE $t SET paid_amt=paid_amt+?,pay_status=IF(paid_amt>=$tot,'paid','partly') WHERE id=?", [$p['amount'], $p['bid']]); }
    $db->commit();
    out(['ok' => 1]);

/* partner: own Razorpay keys (money goes straight to the partner's account) */
case 'pay_keys_get':
    $u = y99_partner(); $k = a2_one('SELECT key_id,on_,updated FROM y99_paykeys WHERE agency_id=?', [(int)$u['agency_id']]);
    out(['key' => $k ? $k['key_id'] : '', 'on' => $k ? (int)$k['on_'] : 0, 'updated' => $k['updated'] ?? null,
         'paid' => a2_rows("SELECT p.kind,p.bid,p.amount,p.pay_id,p.created,u.name FROM y99_pay p JOIN users u ON u.id=p.user_id WHERE p.agency_id=? AND p.status='paid' ORDER BY p.id DESC LIMIT 100", [(int)$u['agency_id']])]);

case 'pay_keys_save':
    $u = need(['owner']); $ag = (int)$u['agency_id']; if (!$ag) fail('No agency on this login.', 403);
    if (!empty($in['off'])) { a2_run('UPDATE y99_paykeys SET on_=0 WHERE agency_id=?', [$ag]); out(['ok' => 1]); }
    $kid = a2_s('key_id', 60); $sec = a2_s('secret', 100);
    if (!preg_match('/^rzp_(live|test)_[A-Za-z0-9]{8,40}$/', $kid)) fail('Key ID looks wrong. It starts with rzp_live_ or rzp_test_.');
    if (strlen($sec) < 10) fail('Paste the Key Secret.');
    [$code] = y99_http('https://api.razorpay.com/v1/payments?count=1', ['id' => $kid, 'secret' => $sec]);
    if ($code === 401) fail('Razorpay says these keys are wrong.');
    a2_run('REPLACE INTO y99_paykeys(agency_id,key_id,secret_enc,on_,updated) VALUES(?,?,?,1,NOW())', [$ag, $kid, y99_enc($sec)]);
    out(['ok' => 1, 'note' => $code === 200 ? 'Keys checked and saved.' : 'Saved. Razorpay could not be reached to check them right now.']);

/* ================= REVIEWS (tours) ================= */
case 'tour_review':
    $u = need(); $b = a2_one("SELECT * FROM tour_bookings WHERE id=? AND customer_id=? AND status NOT IN('cancelled','rejected','declined','requested','pending','new') AND (status='completed' OR travel_date<=CURDATE())", [a2_i('id'), $u['id']]);
    if (!$b) fail('You can review a tour after the travel date.');
    $r = a2_i('rating'); if ($r < 1 || $r > 5) fail('Choose 1 to 5 stars.');
    try { a2_run('INSERT INTO tour_reviews(booking_id,tour_id,customer_id,rating,comment,created_at) VALUES(?,?,?,?,?,NOW())', [$b['id'], $b['tour_id'], $u['id'], $r, a2_s('comment', 500)]); } catch (Exception $e) { fail('You already reviewed this tour.'); }
    out(['ok' => 1]);

case 'tour_reviews':
    out(a2_rows("SELECT r.rating,r.comment,r.created_at,u.name FROM tour_reviews r JOIN users u ON u.id=r.customer_id WHERE r.tour_id=? ORDER BY r.id DESC LIMIT 50", [(int)($_GET['id'] ?? 0)]));

/* ================= COMBO TRIP (one cart, one request) ================= */
case 'combo_save':
    $u = need(); $items = is_array($in['items'] ?? null) ? array_slice($in['items'], 0, 12) : [];
    if (!$items) fail('Your trip cart is empty.');
    $sd = a2_s('start_date', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd) || $sd < date('Y-m-d')) fail('Choose a start date from today onwards.');
    $pax = max(1, min(60, a2_i('pax') ?: 1)); $days = max(1, min(30, a2_i('days') ?: 1)); $nights = max(1, $days - 1);
    $phone = preg_replace('/\D/', '', a2_s('phone', 20)) ?: preg_replace('/\D/', '', (string)$u['phone']); if (strlen($phone) < 10) fail('Enter a 10-digit phone number.');
    $name = a2_s('name', 80) ?: $u['name']; $lines = []; $est = 0; $byAg = [];
    foreach ($items as $it) {
        $k = (string)($it['kind'] ?? ''); $id = (int)($it['id'] ?? 0);
        if ($k === 'vehicle') $r = a2_one("SELECT v.id,v.name title,v.rate,v.city,v.agency_id,v.service FROM vehicles v JOIN agencies a ON a.id=v.agency_id AND a.status='active' WHERE v.id=? AND v.status='approved'", [$id]);
        elseif ($k === 'stay') $r = a2_one("SELECT s.id,s.name title,s.city,s.agency_id,(SELECT MIN(price) FROM stay_rooms x WHERE x.stay_id=s.id AND x.active=1) rate FROM stays s WHERE s.id=? AND s.status='active'", [$id]);
        elseif ($k === 'tour') $r = a2_one("SELECT id,title,dest city,agency_id,price_pp rate FROM tours WHERE id=? AND status='active'", [$id]);
        else $r = null;
        if (!$r) continue;
        $amt = $k === 'stay' ? (int)$r['rate'] * $nights * (int)ceil($pax / 2) : ($k === 'tour' ? (int)$r['rate'] * $pax : 0);   // cab fare depends on km: the agency quotes it
        $est += $amt; $line = ['kind' => $k, 'id' => (int)$r['id'], 'title' => $r['title'], 'city' => $r['city'], 'agency_id' => (int)$r['agency_id'], 'est' => $amt];
        $lines[] = $line; $byAg[$r['agency_id']][] = $line;
    }
    if (!$lines) fail('These items are no longer available.');
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_combo WHERE user_id=? AND created>NOW()-INTERVAL 1 DAY', [$u['id']])['n'] >= 5) fail('You sent 5 trip requests today. Partners will call you soon.', 429);
    a2_run('INSERT INTO y99_combo(user_id,name,phone,start_date,days,pax,items_json,est_total,note,created) VALUES(?,?,?,?,?,?,?,?,?,NOW())', [$u['id'], $name, $phone, $sd, $days, $pax, json_encode($lines), $est, a2_s('note', 500)]);
    $cid = (int)a2_one('SELECT MAX(id) id FROM y99_combo WHERE user_id=?', [$u['id']])['id'];
    foreach ($byAg as $ag => $ls) {
        $txt = 'Combo trip #' . $cid . ' (' . $days . ' days from ' . $sd . ', ' . $pax . ' people): ' . implode('; ', array_map(fn($l) => $l['title'], $ls)) . '. ' . a2_s('note', 300);
        try { a2_run("INSERT INTO leads(agency_id,name,phone,source,service,to_city,travel_date,pax,notes,status,customer_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,'new',?,NOW())", [$ag, $name, $phone, 'tripcart', $ls[0]['kind'] === 'vehicle' ? 'taxi' : $ls[0]['kind'], $ls[0]['city'], $sd, $pax, mb_substr($txt, 0, 1000), $u['id']]); } catch (Exception $e) {}
    }
    out(['ok' => 1, 'id' => $cid, 'est' => $est, 'partners' => count($byAg)]);

case 'my_combos':
    $u = need(); out(a2_rows('SELECT id,start_date,days,pax,items_json,est_total,status,created FROM y99_combo WHERE user_id=? ORDER BY id DESC LIMIT 30', [$u['id']]));

/* ================= ALERTS + SAVED ================= */
case 'my_notes':
    $u = me(); if (!$u) out(['n' => 0, 'list' => []]);
    $l = a2_rows('SELECT id,txt,url,seen,created FROM y99_notes WHERE user_id=? ORDER BY id DESC LIMIT 40', [$u['id']]);
    if (!empty($_GET['seen'])) a2_run('UPDATE y99_notes SET seen=1 WHERE user_id=?', [$u['id']]);
    out(['n' => count(array_filter($l, fn($x) => !(int)$x['seen'])), 'list' => $l]);

case 'wish_toggle':
    $u = need(); $k = (string)($in['kind'] ?? ''); $id = a2_i('id'); $p = in_array($k, ['vehicle', 'stay', 'tour'], true) ? y99_price($k, $id) : null; if (!$p) fail('Not found.', 404);
    if (a2_run('DELETE FROM y99_wish WHERE user_id=? AND kind=? AND item_id=?', [$u['id'], $k, $id])) out(['wish' => 0]);
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_wish WHERE user_id=?', [$u['id']])['n'] >= 200) fail('You can save up to 200 items.');
    a2_run('INSERT INTO y99_wish(user_id,kind,item_id,price_at,created) VALUES(?,?,?,?,NOW())', [$u['id'], $k, $id, $p['price']]);
    out(['wish' => 1]);

case 'wish_list':
    $u = need(); out(array_values(array_filter(array_map(function ($w) { $p = y99_price($w['kind'], $w['item_id']); return $p ? ['kind' => $w['kind'], 'id' => (int)$w['item_id'], 'title' => $p['title'], 'price' => $p['price'], 'was' => (int)$w['price_at'], 'url' => $p['url']] : null; },
        a2_rows('SELECT * FROM y99_wish WHERE user_id=? ORDER BY created DESC', [$u['id']])))));

/* ================= STAFF ATTENDANCE & SALARY ================= */
case 'staff_month':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    $m = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['m'] ?? '')) ? $_GET['m'] : date('Y-m'); $d1 = $m . '-01'; $dim = (int)date('t', strtotime($d1)); $d2 = $m . '-' . $dim;
    $att = []; foreach (a2_rows('SELECT user_id,day,st FROM y99_att WHERE agency_id=? AND day BETWEEN ? AND ?', [$ag, $d1, $d2]) as $r) $att[$r['user_id']][(int)substr($r['day'], 8)] = $r['st'];
    $pay = []; foreach (a2_rows('SELECT user_id,kind,SUM(amount) s FROM y99_spay WHERE agency_id=? AND day BETWEEN ? AND ? GROUP BY user_id,kind', [$ag, $d1, $d2]) as $r) $pay[$r['user_id']][$r['kind']] = (int)$r['s'];
    $staff = array_map(function ($s) use ($att, $pay, $dim) {
        $a = $att[$s['id']] ?? []; $c = array_count_values($a); $units = ($c['P'] ?? 0) + ($c['L'] ?? 0) + 0.5 * ($c['H'] ?? 0);
        $earned = (int)round(((int)$s['monthly'] ? (int)$s['monthly'] / $dim * $units : 0) + (int)$s['day_rate'] * $units);
        $p = $pay[$s['id']] ?? []; $bal = $earned + ($p['bonus'] ?? 0) - ($p['deduct'] ?? 0) - ($p['advance'] ?? 0) - ($p['salary'] ?? 0);
        return $s + ['att' => (object)$a, 'P' => $c['P'] ?? 0, 'A' => $c['A'] ?? 0, 'H' => $c['H'] ?? 0, 'L' => $c['L'] ?? 0, 'earned' => $earned, 'pay' => (object)$p, 'balance' => $bal];
    }, y99_staff($ag));
    out(['month' => $m, 'days' => $dim, 'staff' => $staff, 'entries' => a2_rows('SELECT p.id,p.user_id,u.name,p.kind,p.amount,p.day,p.note FROM y99_spay p JOIN users u ON u.id=p.user_id WHERE p.agency_id=? AND p.day BETWEEN ? AND ? ORDER BY p.day DESC,p.id DESC', [$ag, $d1, $d2])]);

case 'staff_att':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $uid = a2_i('user_id'); $day = a2_s('day', 10); $st = (string)($in['st'] ?? '');
    if (!a2_one("SELECT id FROM users WHERE id=? AND agency_id=? AND role IN('driver','manager')", [$uid, $ag])) fail('Not your staff.', 403);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $day > date('Y-m-d')) fail('Choose a day up to today.');
    if ($st === '') a2_run('DELETE FROM y99_att WHERE user_id=? AND day=?', [$uid, $day]);
    elseif (in_array($st, ['P', 'A', 'H', 'L'], true)) a2_run('REPLACE INTO y99_att(user_id,agency_id,day,st) VALUES(?,?,?,?)', [$uid, $ag, $day, $st]);
    else fail('Bad mark.');
    out(['ok' => 1]);

case 'staff_sal':
    $u = need(['owner']); $ag = (int)$u['agency_id']; $uid = a2_i('user_id');
    if (!a2_one("SELECT id FROM users WHERE id=? AND agency_id=? AND role IN('driver','manager')", [$uid, $ag])) fail('Not your staff.', 403);
    a2_run('REPLACE INTO y99_salary(user_id,agency_id,monthly,day_rate) VALUES(?,?,?,?)', [$uid, $ag, max(0, min(1000000, a2_i('monthly'))), max(0, min(100000, a2_i('day_rate')))]);
    out(['ok' => 1]);

case 'staff_pay':
    $u = need(['owner']); $ag = (int)$u['agency_id'];
    if (!empty($in['del'])) { a2_run('DELETE FROM y99_spay WHERE id=? AND agency_id=?', [a2_i('del'), $ag]); out(['ok' => 1]); }
    $uid = a2_i('user_id'); $k = (string)($in['kind'] ?? ''); $amt = a2_i('amount'); $day = a2_s('day', 10) ?: date('Y-m-d');
    if (!a2_one("SELECT id FROM users WHERE id=? AND agency_id=? AND role IN('driver','manager')", [$uid, $ag])) fail('Not your staff.', 403);
    if (!in_array($k, ['salary', 'advance', 'bonus', 'deduct'], true)) fail('Choose salary, advance, bonus or deduction.');
    if ($amt < 1 || $amt > 1000000) fail('Enter the amount.'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) fail('Bad date.');
    a2_run('INSERT INTO y99_spay(agency_id,user_id,kind,amount,day,note,created) VALUES(?,?,?,?,?,?,NOW())', [$ag, $uid, $k, $amt, $day, a2_s('note', 200)]);
    out(['ok' => 1]);

/* ================= TIE-UP COMMISSION ================= */
case 'tie_list':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    $deals = a2_rows("SELECT c.id,c.note,IF(c.from_id=?,c.to_id,c.from_id) other,COALESCE(a.brand,a.name) org,a.id ag FROM y99_conn c JOIN users x ON x.id=IF(c.from_id=?,c.to_id,c.from_id) JOIN agencies a ON a.id=x.agency_id WHERE c.kind='tieup' AND c.status='accepted' AND (c.from_id=? OR c.to_id=?)", [$u['id'], $u['id'], $u['id'], $u['id']]);
    $refs = a2_rows("SELECT r.*,COALESCE(a1.brand,a1.name) ref_org,COALESCE(a2.brand,a2.name) srv_org FROM y99_refs r JOIN agencies a1 ON a1.id=r.ref_agency JOIN agencies a2 ON a2.id=r.srv_agency WHERE r.ref_agency=? OR r.srv_agency=? ORDER BY r.id DESC LIMIT 300", [$ag, $ag]);
    $owed = 0; $owe = 0; foreach ($refs as $r) if (!(int)$r['paid'] && (int)$r['confirmed']) { if ((int)$r['ref_agency'] === $ag) $owed += (int)$r['comm']; else $owe += (int)$r['comm']; }
    out(['me' => $ag, 'deals' => $deals, 'refs' => $refs, 'owed_to_me' => $owed, 'i_owe' => $owe]);

case 'tie_ref_add':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    $c = a2_one("SELECT c.id,IF(c.from_id=?,c.to_id,c.from_id) other FROM y99_conn c WHERE c.id=? AND c.kind='tieup' AND c.status='accepted' AND (c.from_id=? OR c.to_id=?)", [$u['id'], a2_i('conn_id'), $u['id'], $u['id']]);
    if (!$c) fail('Choose an accepted tie-up.'); $oag = (int)a2_one('SELECT agency_id FROM users WHERE id=?', [$c['other']])['agency_id']; if (!$oag || $oag === $ag) fail('That partner has no agency.');
    $amt = a2_i('amount'); $pct = round((float)($in['pct'] ?? 0), 2); $cust = a2_s('cust', 80);
    if ($cust === '') fail('Write the customer name.'); if ($amt < 1) fail('Enter the booking amount.'); if ($pct <= 0 || $pct > 50) fail('Commission must be between 0 and 50%.');
    [$ref, $srv] = ($in['dir'] ?? '') === 'i_served' ? [$oag, $ag] : [$ag, $oag];
    a2_run('INSERT INTO y99_refs(conn_id,ref_agency,srv_agency,cust,bk_ref,amount,pct,comm,by_agency,created) VALUES(?,?,?,?,?,?,?,?,?,NOW())', [$c['id'], $ref, $srv, $cust, a2_s('bk_ref', 60), $amt, $pct, (int)round($amt * $pct / 100), $ag]);
    out(['ok' => 1]);

case 'tie_ref_set':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $r = a2_one('SELECT * FROM y99_refs WHERE id=? AND (ref_agency=? OR srv_agency=?)', [a2_i('id'), $ag, $ag]); if (!$r) fail('Not found.', 404);
    $do = (string)($in['do'] ?? '');
    if ($do === 'confirm') { if ((int)$r['by_agency'] === $ag) fail('The other partner confirms this entry.'); a2_run('UPDATE y99_refs SET confirmed=1 WHERE id=?', [$r['id']]); }
    elseif ($do === 'paid') { if ((int)$r['srv_agency'] !== $ag) fail('Only the partner who pays the commission marks it paid.'); a2_run('UPDATE y99_refs SET paid=1,confirmed=1 WHERE id=?', [$r['id']]); }
    elseif ($do === 'del') { if ((int)$r['by_agency'] !== $ag || (int)$r['confirmed']) fail('Only an unconfirmed entry you added can be deleted.'); a2_run('DELETE FROM y99_refs WHERE id=?', [$r['id']]); }
    else fail('Bad action.');
    out(['ok' => 1]);

/* ================= ADMIN: DASHBOARD + ENCRYPTED BACKUP ================= */
case 'y99_dash':
    a2_need_admin('full'); $days = []; for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
    $ser = function ($sql) use ($days) { $d = $days; foreach (a2_rows($sql) as $r) if (isset($d[$r['d']])) $d[$r['d']] = (int)$r['n']; return array_values($d); };
    $w = "created_at>=CURDATE()-INTERVAL 29 DAY GROUP BY DATE(created_at)";
    $out = ['days' => array_keys($days), 'series' => [
        'Cab bookings' => $ser("SELECT DATE(created_at) d,COUNT(*) n FROM bookings WHERE $w"),
        'Stay bookings' => $ser("SELECT DATE(created_at) d,COUNT(*) n FROM stay_bookings WHERE $w"),
        'Tour bookings' => $ser("SELECT DATE(created_at) d,COUNT(*) n FROM tour_bookings WHERE $w"),
        'New users' => $ser("SELECT DATE(created_at) d,COUNT(*) n FROM users WHERE $w"),
        'Job applications' => $ser("SELECT DATE(created) d,COUNT(*) n FROM y99_apps WHERE created>=CURDATE()-INTERVAL 29 DAY GROUP BY DATE(created)"),
        'Trip cart requests' => $ser("SELECT DATE(created) d,COUNT(*) n FROM y99_combo WHERE created>=CURDATE()-INTERVAL 29 DAY GROUP BY DATE(created)")],
      'totals' => a2_one("SELECT (SELECT COUNT(*) FROM agencies WHERE status='active') partners,(SELECT COUNT(*) FROM agencies WHERE status='pending') partners_pending,(SELECT COUNT(*) FROM users WHERE role='customer') customers,(SELECT COUNT(*) FROM y99_jobs WHERE status='active' AND adm_ok=1) jobs_live,(SELECT COUNT(*) FROM y99_conn WHERE status='accepted') connections,(SELECT COALESCE(SUM(amount),0) FROM y99_pay WHERE status='paid' AND created>=CURDATE()-INTERVAL 29 DAY) online_paid_30d,(SELECT COUNT(*) FROM y99_paykeys WHERE on_=1) partners_online"),
      'last_backup' => (a2_one("SELECT v FROM site_cfg WHERE k='last_backup'") ?: ['v' => null])['v'],
      'storage' => (function () { global $db; $sz = function ($p) { $t = 0; if (!is_dir($p)) return 0; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS)) as $f) $t += $f->getSize(); return $t; };
          $bd = (defined('BACKUP_DIR') && BACKUP_DIR !== '') ? rtrim(BACKUP_DIR, '/') : __DIR__ . '/backups'; $last = null; foreach ((array)glob($bd . '/db-*') as $f) $last = max($last, filemtime($f));
          $dbs = 0; try { $dbs = (int)$db->query('SELECT SUM(data_length+index_length) FROM information_schema.tables WHERE table_schema=DATABASE()')->fetchColumn(); } catch (Exception $e) {}
          return ['uploads_mb' => round($sz(__DIR__ . '/uploads') / 1048576, 1), 'private_mb' => round($sz(__DIR__ . '/private') / 1048576, 1), 'backups_mb' => round($sz($bd) / 1048576, 1), 'db_mb' => round($dbs / 1048576, 1), 'auto_backup' => $last ? date('Y-m-d H:i', $last) : null,
              'disk_free_gb' => round((float)@disk_free_space(__DIR__) / 1073741824, 1)]; })(),
      'wa_bot' => ['url' => SITE_URL . '/wa_hook.php', 'token' => defined('WA_VERIFY_TOKEN') && WA_VERIFY_TOKEN !== '' ? WA_VERIFY_TOKEN : substr(hash('sha256', 'y99hook' . (defined('WA_TOKEN') ? WA_TOKEN : '') . DB_PASS), 0, 24), 'ready' => defined('WA_TOKEN') && WA_TOKEN !== '' ? 1 : 0, 'chats_7d' => (int)((function () { try { return a2_one('SELECT COUNT(DISTINCT phone) n FROM y99_wabot WHERE at>NOW()-INTERVAL 7 DAY')['n']; } catch (Exception $e) { return 0; } })())]];
    out($out);

case 'y99_backup':
    a2_need_admin('full'); global $db; $pass = (string)($in['pass'] ?? '');
    if (strlen($pass) < 10) fail('Use a backup password of at least 10 characters. Keep it safe: without it the backup cannot be opened.');
    @set_time_limit(120);
    $sql = "-- 99yatra.in database backup " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $sql .= "DROP TABLE IF EXISTS `$t`;\n" . $db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n";
        $st = $db->query("SELECT * FROM `$t`");
        while ($r = $st->fetch(PDO::FETCH_NUM)) $sql .= "INSERT INTO `$t` VALUES(" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $db->quote((string)$v), $r)) . ");\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    $salt = random_bytes(16); $iv = random_bytes(12); $key = hash_pbkdf2('sha256', $pass, $salt, 200000, 32, true);
    $ct = openssl_encrypt(gzencode($sql, 9), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    a2_run("REPLACE INTO site_cfg(k,v) VALUES('last_backup',?)", [date('Y-m-d H:i')]);
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="99yatra-db-' . date('Y-m-d-His') . '.y99bak"');
    echo "Y99BAK1" . $salt . $iv . $tag . $ct; exit;
}
