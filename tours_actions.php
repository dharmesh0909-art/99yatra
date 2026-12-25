<?php
/* 99yatra — tour packages with add-ons (hotel upgrade, meals, guide…) and the Advertise manager.
   Included by api.php after admin2_actions.php (uses its a2_* helpers). */
if (!isset($db)) exit;
if (!defined('AD_DAY_PRICE')) define('AD_DAY_PRICE', 0);   // rupees per ad-day; 0 = free during launch

function t3_migrate() {
    global $db; $mark = __DIR__ . '/private/tours.v1'; if (is_file($mark)) return;
    $db->exec("CREATE TABLE IF NOT EXISTS tours(id INT AUTO_INCREMENT PRIMARY KEY,agency_id INT NOT NULL,title VARCHAR(160) NOT NULL,dest VARCHAR(120) NULL,start_city VARCHAR(80) NULL,days TINYINT DEFAULT 1,nights TINYINT DEFAULT 0,price_pp INT NOT NULL,child_pp INT DEFAULT 0,min_pax TINYINT DEFAULT 1,max_pax SMALLINT DEFAULT 50,cover VARCHAR(8) DEFAULT '🛕',highlights VARCHAR(400) NULL,itinerary TEXT NULL,inclusions TEXT NULL,exclusions TEXT NULL,fixed_dates VARCHAR(400) NULL,status ENUM('draft','active','paused') DEFAULT 'active',demo TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(agency_id),KEY(status)) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tour_addons(id INT AUTO_INCREMENT PRIMARY KEY,tour_id INT NOT NULL,name VARCHAR(120) NOT NULL,kind VARCHAR(20) DEFAULT 'other',price INT NOT NULL,per ENUM('person','booking','night','person_night') DEFAULT 'person',active TINYINT DEFAULT 1,KEY(tour_id)) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tour_bookings(id INT AUTO_INCREMENT PRIMARY KEY,tour_id INT NOT NULL,agency_id INT NOT NULL,customer_id INT NOT NULL,travel_date DATE NOT NULL,adults SMALLINT DEFAULT 1,children SMALLINT DEFAULT 0,addons_json TEXT NULL,base_amt INT DEFAULT 0,addon_amt INT DEFAULT 0,total INT DEFAULT 0,note VARCHAR(400) NULL,status ENUM('requested','confirmed','cancelled','completed') DEFAULT 'requested',pay_status ENUM('unpaid','partly','paid') DEFAULT 'unpaid',paid_amt INT DEFAULT 0,agency_note VARCHAR(400) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(agency_id),KEY(customer_id)) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ads(id INT AUTO_INCREMENT PRIMARY KEY,agency_id INT NOT NULL,title VARCHAR(80) NOT NULL,body VARCHAR(160) NULL,cta VARCHAR(30) DEFAULT 'Book now',target ENUM('agency','tour','url') DEFAULT 'agency',tour_id INT NULL,url VARCHAR(300) NULL,placement VARCHAR(20) DEFAULT 'all',start_date DATE NOT NULL,days SMALLINT DEFAULT 7,price INT DEFAULT 0,status ENUM('pending','active','paused','rejected') DEFAULT 'pending',pay_status ENUM('free','unpaid','claimed','paid') DEFAULT 'free',utr VARCHAR(40) NULL,admin_note VARCHAR(200) NULL,impressions INT DEFAULT 0,clicks INT DEFAULT 0,demo TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(status),KEY(agency_id)) DEFAULT CHARSET=utf8mb4");
    if (is_dir(__DIR__ . '/private')) @file_put_contents($mark, date('c'));
}
try { t3_migrate(); } catch (Throwable $e) { app_log('tours migrate: ' . $e->getMessage()); }

const T3_ADDON_KIND = ['hotel' => '🏨 Hotel upgrade', 'food' => '🍽️ Meals', 'guide' => '🧭 Guide', 'transport' => '🚐 Vehicle upgrade', 'darshan' => '🛕 Darshan / entry', 'activity' => '🎟️ Activity', 'other' => '➕ Other'];
const T3_PER = ['person' => 'per person', 'booking' => 'per booking', 'night' => 'per night', 'person_night' => 'per person per night'];
const T3_PLACES = ['all' => 'All pages', 'home' => 'Home page', 'tours' => 'Tour packages page', 'stays' => 'Hotels & hostels page', 'social' => 'Social', 'events' => 'Events page'];

function t3_staff() { $u = a2_me(); if (!$u) fail('Please log in.', 401); if (!in_array($u['role'], ['owner', 'manager'], true) || !$u['agency_id']) fail('Only the agency owner or manager can do this.', 403); return $u; }
function t3_lines($k, $n = 40, $len = 300) { global $in; $v = $in[$k] ?? ''; if (is_string($v)) $v = preg_split('/\r?\n/', $v); $o = [];
    foreach ((array)$v as $x) { $x = mb_substr(trim((string)$x), 0, $len); if ($x !== '') $o[] = $x; if (count($o) >= $n) break; } return $o; }
function t3_get($id, $public = true) {
    $t = a2_one("SELECT t.*,COALESCE(a.brand,a.name) agency,a.slug agency_slug,a.city agency_city,a.status ast,COALESCE(a.verified,0) verified FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE t.id=?", [$id]);
    if (!$t || ($public && ($t['status'] !== 'active' || $t['ast'] !== 'active'))) fail('This tour package is not available.', 404);
    foreach (['itinerary', 'inclusions', 'exclusions'] as $k) $t[$k] = $t[$k] ? (json_decode($t[$k], true) ?: []) : [];
    $t['fixed_dates'] = $t['fixed_dates'] ? array_values(array_filter(explode(',', $t['fixed_dates']))) : [];
    $t['addons'] = a2_rows('SELECT id,name,kind,price,per FROM tour_addons WHERE tour_id=? AND active=1 ORDER BY kind,price', [$t['id']]);
    return $t;
}
function t3_price($t, $adults, $children, $sel, $date = null) {
    $nights = max(0, (int)$t['nights']); $pax = $adults + $children;
    $L = [['label' => $adults . ' adult(s) x ' . inr_s($t['price_pp']), 'amt' => $adults * (int)$t['price_pp']]];
    if ($children) $L[] = ['label' => $children . ' child(ren) x ' . inr_s($t['child_pp'] ?: $t['price_pp']), 'amt' => $children * (int)($t['child_pp'] ?: $t['price_pp'])];
    $base = array_sum(array_column($L, 'amt'));
    if ($date && function_exists('sf_peak')) { $m = sf_peak($t['agency_id'], $date); if ($m != 1.0) { $x = (int)round($base * ($m - 1)); $L[] = ['label' => sf_mult_label($m) . ' x' . rtrim(rtrim(number_format($m, 2), '0'), '.'), 'amt' => $x]; $base += $x; } }
    $add = 0; $chosen = [];
    foreach ($t['addons'] as $a) { if (!in_array((int)$a['id'], $sel, true)) continue;
        $q = ['person' => $pax, 'booking' => 1, 'night' => max(1, $nights), 'person_night' => $pax * max(1, $nights)][$a['per']] ?? 1;
        $amt = (int)$a['price'] * $q; $add += $amt; $chosen[] = ['id' => (int)$a['id'], 'name' => $a['name'], 'amt' => $amt];
        $L[] = ['label' => $a['name'] . ' (' . T3_PER[$a['per']] . ($q > 1 ? ' x ' . $q : '') . ')', 'amt' => $amt]; }
    return ['lines' => $L, 'base' => $base, 'addons' => $add, 'chosen' => $chosen, 'total' => $base + $add];
}
function t3_check_date($t, $d) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) fail('Choose the travel date.');
    if ($d < date('Y-m-d', strtotime('+1 day'))) fail('Choose a date from tomorrow onwards.');
    if ($t['fixed_dates'] && !in_array($d, $t['fixed_dates'], true)) fail('This tour runs only on the listed dates. Please pick one of them.');
}
function t3_ad_live_sql() { return "a.status='active' AND a.start_date<=CURDATE() AND DATE_ADD(a.start_date,INTERVAL a.days DAY)>CURDATE()"; }

switch ($a) {
  /* ---------- public tours ---------- */
  case 'tour_public':
    $q = '%' . mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60) . '%'; $sl = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['agency'] ?? '')));
    $w = "t.status='active' AND (t.adm_ok=1 OR t.demo=1) AND ag.status='active' AND (t.title LIKE ? OR t.dest LIKE ? OR t.start_city LIKE ?)"; $p = [$q, $q, $q];
    if ($sl !== '') { $w .= ' AND ag.slug=?'; $p[] = $sl; }
    out(a2_rows("SELECT t.id,t.title,t.dest,t.start_city,t.days,t.nights,t.price_pp,t.cover,t.photo,t.highlights,COALESCE(ag.brand,ag.name) agency,ag.slug agency_slug,COALESCE(ag.verified,0) verified,(SELECT COUNT(*) FROM tour_addons x WHERE x.tour_id=t.id AND x.active=1) addons FROM tours t JOIN agencies ag ON ag.id=t.agency_id WHERE $w ORDER BY t.demo,t.id DESC LIMIT 60", $p));
  case 'tour_get': $t = t3_get((int)($_GET['id'] ?? 0)); unset($t['ast']); $t['kinds'] = T3_ADDON_KIND; $t['per_l'] = T3_PER; out($t);
  case 'tour_quote':
    $t = t3_get(a2_i('id')); $ad = max(1, a2_i('adults')); $ch = max(0, a2_i('children'));
    $qd = a2_s('date', 10); out(t3_price($t, $ad, $ch, array_map('intval', (array)($in['addons'] ?? [])), preg_match('/^\d{4}-\d{2}-\d{2}$/', $qd) ? $qd : null));
  case 'tour_book':
    $u = a2_me(); if (!$u) fail('Please log in to book.', 401); if ($u['role'] !== 'customer') fail('Please log in with a customer account to book a tour.', 403);
    $t = t3_get(a2_i('id')); $d = a2_s('date', 10); t3_check_date($t, $d);
    $ad = max(1, a2_i('adults')); $ch = max(0, a2_i('children')); $pax = $ad + $ch;
    if ($pax < (int)$t['min_pax']) fail('This tour needs at least ' . $t['min_pax'] . ' travellers.'); if ($pax > (int)$t['max_pax']) fail('This tour takes at most ' . $t['max_pax'] . ' travellers.');
    $pr = t3_price($t, $ad, $ch, array_map('intval', (array)($in['addons'] ?? [])), $d);
    a2_run('INSERT INTO tour_bookings(tour_id,agency_id,customer_id,travel_date,adults,children,addons_json,base_amt,addon_amt,total,note) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
        [$t['id'], $t['agency_id'], $u['id'], $d, $ad, $ch, json_encode($pr['chosen'], JSON_UNESCAPED_UNICODE), $pr['base'], $pr['addons'], $pr['total'], a2_s('note', 400)]);
    out(['ok' => 1, 'id' => (int)$db->lastInsertId(), 'total' => $pr['total']]);
  case 'tour_mine':
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    out(a2_rows("SELECT b.id,b.travel_date,b.adults,b.children,b.total,b.status,b.pay_status,b.addons_json,b.agency_note,t.title,t.cover,COALESCE(a.brand,a.name) agency,a.pub_phone,COALESCE(a.verified,0) verified FROM tour_bookings b JOIN tours t ON t.id=b.tour_id JOIN agencies a ON a.id=b.agency_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 50", [$u['id']]));
  case 'tour_cancel_mine':
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    if (!a2_run("UPDATE tour_bookings SET status='cancelled' WHERE id=? AND customer_id=? AND status='requested'", [a2_i('id'), $u['id']])) fail('Only a request that the agency has not confirmed yet can be cancelled here. Please call the agency.');
    out(['ok' => 1]);

  /* ---------- agency: manage tours ---------- */
  case 'tour_list': $u = t3_staff();
    $l = a2_rows("SELECT t.*,(SELECT COUNT(*) FROM tour_bookings b WHERE b.tour_id=t.id AND b.status IN('requested','confirmed')) open_bk FROM tours t WHERE t.agency_id=? ORDER BY t.id DESC", [$u['agency_id']]);
    foreach ($l as &$t) { foreach (['itinerary', 'inclusions', 'exclusions'] as $k) $t[$k] = $t[$k] ? (json_decode($t[$k], true) ?: []) : [];
        $t['addons'] = a2_rows('SELECT id,name,kind,price,per,active FROM tour_addons WHERE tour_id=? ORDER BY id', [$t['id']]); }
    out(['list' => $l, 'kinds' => T3_ADDON_KIND, 'per' => T3_PER]);
  case 'tour_save':
    $u = t3_staff(); $title = a2_s('title', 160); if (mb_strlen($title) < 4) fail('Give the tour a name, e.g. Ujjain–Omkareshwar 2 days.');
    $pp = a2_i('price_pp'); if ($pp < 1) fail('Enter the price per adult.');
    $days = max(1, min(30, a2_i('days'))); $nights = max(0, min(30, a2_i('nights')));
    $dates = array_values(array_filter(array_map('trim', explode(',', a2_s('fixed_dates', 400))), fn($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)));
    $st = in_array($in['status'] ?? '', ['draft', 'active', 'paused'], true) ? $in['status'] : 'active';
    $cover = mb_substr(trim((string)($in['cover'] ?? '🛕')), 0, 4) ?: '🛕';
    $vals = [$title, a2_s('dest', 120), a2_s('start_city', 80), $days, $nights, $pp, max(0, a2_i('child_pp')), max(1, a2_i('min_pax') ?: 1), max(1, a2_i('max_pax') ?: 50), $cover, a2_s('highlights', 400),
             json_encode(t3_lines('itinerary', 30, 400), JSON_UNESCAPED_UNICODE), json_encode(t3_lines('inclusions'), JSON_UNESCAPED_UNICODE), json_encode(t3_lines('exclusions'), JSON_UNESCAPED_UNICODE), implode(',', $dates), $st];
    $id = a2_i('id');
    if ($id) { if (!a2_one('SELECT id FROM tours WHERE id=? AND agency_id=?', [$id, $u['agency_id']])) fail('Tour not found.');
        a2_run('UPDATE tours SET title=?,dest=?,start_city=?,days=?,nights=?,price_pp=?,child_pp=?,min_pax=?,max_pax=?,cover=?,highlights=?,itinerary=?,inclusions=?,exclusions=?,fixed_dates=?,status=? WHERE id=?', array_merge($vals, [$id])); }
    else { a2_run('INSERT INTO tours(title,dest,start_city,days,nights,price_pp,child_pp,min_pax,max_pax,cover,highlights,itinerary,inclusions,exclusions,fixed_dates,status,agency_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$u['agency_id']])); $id = (int)$db->lastInsertId(); }
    /* add-ons: replace the list sent from the form (keeps ids so old bookings still read fine) */
    $keep = [];
    foreach ((array)($in['addons'] ?? []) as $x) {
        $n = mb_substr(trim((string)($x['name'] ?? '')), 0, 120); $pr = (int)($x['price'] ?? 0); if ($n === '' || $pr < 1) continue;
        $k = array_key_exists($x['kind'] ?? '', T3_ADDON_KIND) ? $x['kind'] : 'other'; $per = array_key_exists($x['per'] ?? '', T3_PER) ? $x['per'] : 'person';
        if (!empty($x['id']) && a2_one('SELECT id FROM tour_addons WHERE id=? AND tour_id=?', [(int)$x['id'], $id])) { a2_run('UPDATE tour_addons SET name=?,kind=?,price=?,per=?,active=1 WHERE id=?', [$n, $k, $pr, $per, (int)$x['id']]); $keep[] = (int)$x['id']; }
        else { a2_run('INSERT INTO tour_addons(tour_id,name,kind,price,per) VALUES(?,?,?,?,?)', [$id, $n, $k, $pr, $per]); $keep[] = (int)$db->lastInsertId(); }
    }
    a2_run('UPDATE tour_addons SET active=0 WHERE tour_id=?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), [$id]);
    out(['ok' => 1, 'id' => $id]);
  case 'tour_del': $u = t3_staff();
    if (a2_one("SELECT id FROM tour_bookings WHERE tour_id=? AND status IN('requested','confirmed')", [a2_i('id')])) fail('This tour has open bookings. Pause it instead.');
    a2_run('DELETE FROM tours WHERE id=? AND agency_id=?', [a2_i('id'), $u['agency_id']]); a2_run('DELETE FROM tour_addons WHERE tour_id=?', [a2_i('id')]); out(['ok' => 1]);
  case 'tbk_list': $u = t3_staff();
    out(a2_rows("SELECT b.*,t.title,c.name customer,c.phone cphone FROM tour_bookings b JOIN tours t ON t.id=b.tour_id JOIN users c ON c.id=b.customer_id WHERE b.agency_id=? ORDER BY (b.status='requested') DESC,b.travel_date,b.id DESC LIMIT 200", [$u['agency_id']]));
  case 'tbk_status': $u = t3_staff(); $s = $in['status'] ?? '';
    if (!in_array($s, ['confirmed', 'cancelled', 'completed'], true)) fail('Bad status.');
    $ps = in_array($in['pay_status'] ?? '', ['unpaid', 'partly', 'paid'], true) ? $in['pay_status'] : null;
    a2_run('UPDATE tour_bookings SET status=?,agency_note=COALESCE(NULLIF(?,\'\'),agency_note)' . ($ps ? ',pay_status=?' : '') . ' WHERE id=? AND agency_id=?', array_merge([$s, a2_s('note', 400)], $ps ? [$ps] : [], [a2_i('id'), $u['agency_id']])); out(['ok' => 1]);
  case 'tbk_pay': $u = t3_staff(); $ps = in_array($in['pay_status'] ?? '', ['unpaid', 'partly', 'paid'], true) ? $in['pay_status'] : 'paid';
    a2_run('UPDATE tour_bookings SET pay_status=?,paid_amt=? WHERE id=? AND agency_id=?', [$ps, max(0, a2_i('paid_amt')), a2_i('id'), $u['agency_id']]); out(['ok' => 1]);

  /* ---------- advertise manager (agency) ---------- */
  case 'ad_list': $u = t3_staff();
    out(['list' => a2_rows('SELECT a.*,t.title tour FROM ads a LEFT JOIN tours t ON t.id=a.tour_id WHERE a.agency_id=? ORDER BY a.id DESC', [$u['agency_id']]),
         'tours' => a2_rows("SELECT id,title FROM tours WHERE agency_id=? AND status='active'", [$u['agency_id']]), 'places' => T3_PLACES, 'day_price' => AD_DAY_PRICE]);
  case 'ad_save':
    $u = t3_staff(); $t = a2_s('title', 80); if (mb_strlen($t) < 4) fail('Write a short headline for the ad.');
    $target = in_array($in['target'] ?? '', ['agency', 'tour', 'url'], true) ? $in['target'] : 'agency';
    $tour = null; $url = null;
    if ($target === 'tour') { $tour = a2_i('tour_id'); if (!a2_one("SELECT id FROM tours WHERE id=? AND agency_id=? AND status='active'", [$tour, $u['agency_id']])) fail('Choose one of your active tour packages.'); }
    if ($target === 'url') { $url = a2_s('url', 300); if (!preg_match('#^https://#i', $url)) fail('The website link must start with https://'); }
    $pl = array_key_exists($in['placement'] ?? '', T3_PLACES) ? $in['placement'] : 'all';
    $sd = a2_s('start_date', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd) || $sd < date('Y-m-d')) fail('Choose a start date from today.');
    $days = max(1, min(90, a2_i('days') ?: 7)); $price = $days * AD_DAY_PRICE;
    $id = a2_i('id');
    if ($id) { if (!a2_one("SELECT id FROM ads WHERE id=? AND agency_id=? AND status IN('pending','rejected','paused')", [$id, $u['agency_id']])) fail('A running ad cannot be edited. Pause it first.');
        a2_run("UPDATE ads SET title=?,body=?,cta=?,target=?,tour_id=?,url=?,placement=?,start_date=?,days=?,price=?,status='pending' WHERE id=?", [$t, a2_s('body', 160), a2_s('cta', 30) ?: 'Book now', $target, $tour, $url, $pl, $sd, $days, $price, $id]); }
    else a2_run('INSERT INTO ads(agency_id,title,body,cta,target,tour_id,url,placement,start_date,days,price,pay_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', [$u['agency_id'], $t, a2_s('body', 160), a2_s('cta', 30) ?: 'Book now', $target, $tour, $url, $pl, $sd, $days, $price, $price ? 'unpaid' : 'free']);
    out(['ok' => 1, 'price' => $price]);
  case 'ad_pause': $u = t3_staff(); $on = !empty($in['on']);
    a2_run($on ? "UPDATE ads SET status='active' WHERE id=? AND agency_id=? AND status='paused'" : "UPDATE ads SET status='paused' WHERE id=? AND agency_id=? AND status='active'", [a2_i('id'), $u['agency_id']]); out(['ok' => 1]);
  case 'ad_utr': $u = t3_staff(); $r = a2_s('utr', 40); if (strlen($r) < 6) fail('Enter the UPI reference (UTR) number.');
    a2_run("UPDATE ads SET utr=?,pay_status='claimed' WHERE id=? AND agency_id=? AND pay_status='unpaid'", [$r, a2_i('id'), $u['agency_id']]); out(['ok' => 1]);

  /* ---------- advertise manager (admin) ---------- */
  case 'ad_admin_list': a2_need_admin('ads');
    out(a2_rows('SELECT a.*,COALESCE(g.brand,g.name) agency,t.title tour FROM ads a JOIN agencies g ON g.id=a.agency_id LEFT JOIN tours t ON t.id=a.tour_id ORDER BY (a.status=\'pending\') DESC,a.id DESC LIMIT 200'));
  case 'ad_admin_set': a2_need_admin('ads'); $s = $in['status'] ?? '';
    if (!in_array($s, ['active', 'rejected', 'paused', 'pending'], true)) fail('Bad status.');
    $ps = in_array($in['pay_status'] ?? '', ['free', 'unpaid', 'claimed', 'paid'], true) ? $in['pay_status'] : null;
    a2_run('UPDATE ads SET status=?,admin_note=?' . ($ps ? ',pay_status=?' : '') . ' WHERE id=?', array_merge([$s, a2_s('note', 200)], $ps ? [$ps] : [], [a2_i('id')])); out(['ok' => 1]);

  /* ---------- public: serve and count ads ---------- */
  case 'ad_serve':
    $slot = array_key_exists($_GET['slot'] ?? '', T3_PLACES) ? $_GET['slot'] : 'home';
    $l = a2_rows("SELECT a.id,a.title,a.body,a.cta,a.target,a.tour_id,COALESCE(g.brand,g.name) agency,g.slug FROM ads a JOIN agencies g ON g.id=a.agency_id AND g.status='active' WHERE " . t3_ad_live_sql() . " AND a.placement IN('all',?) ORDER BY RAND() LIMIT 2", [$slot]);
    if ($l) a2_run('UPDATE ads SET impressions=impressions+1 WHERE id IN (' . implode(',', array_map('intval', array_column($l, 'id'))) . ')');
    out($l);
  case 'ad_click':
    $ad = a2_one("SELECT a.*,g.slug FROM ads a JOIN agencies g ON g.id=a.agency_id WHERE a.id=? AND " . t3_ad_live_sql(), [(int)($_GET['id'] ?? 0)]);
    $to = 'index.html';
    if ($ad) { a2_run('UPDATE ads SET clicks=clicks+1 WHERE id=?', [$ad['id']]);
        $to = $ad['target'] === 'tour' ? 'tours.html#t' . (int)$ad['tour_id'] : ($ad['target'] === 'url' && $ad['url'] ? $ad['url'] : 'index.html' . ($ad['slug'] ? '?a=' . rawurlencode($ad['slug']) : '')); }
    out(['go' => $to]);
}
