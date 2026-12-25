<?php
/* 99yatra.in v10 — global: partner country, time zone and currency; admin exchange rates; Stripe (partner's own account) for card payments worldwide.
   Required from y99_verify.php. */
const Y99_FX_DEFAULT = ['INR' => 1, 'USD' => 84, 'EUR' => 91, 'GBP' => 107, 'AED' => 22.9, 'SAR' => 22.4, 'QAR' => 23.1, 'SGD' => 63, 'MYR' => 19, 'THB' => 2.45, 'IDR' => 0.0053, 'AUD' => 55, 'CAD' => 61, 'JPY' => 0.56, 'NPR' => 0.625, 'LKR' => 0.29, 'BDT' => 0.7, 'CHF' => 96, 'CNY' => 11.6, 'KRW' => 0.061];
function y99_migrate11() {
    global $db; $mark = __DIR__ . '/private/y99.v11b'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("ALTER TABLE agencies ADD COLUMN country CHAR(2) NOT NULL DEFAULT 'IN'");
    $q("ALTER TABLE agencies ADD COLUMN currency CHAR(3) NOT NULL DEFAULT 'INR'");
    $q("ALTER TABLE agencies ADD COLUMN tz VARCHAR(40) NOT NULL DEFAULT 'Asia/Kolkata'");
    $q("CREATE TABLE IF NOT EXISTS y99_stripe(agency_id INT PRIMARY KEY, sk_enc TEXT NOT NULL, on_ TINYINT NOT NULL DEFAULT 1, updated DATETIME NULL)");
    $q("ALTER TABLE bookings MODIFY pay_mode VARCHAR(12) NULL");
    $q("ALTER TABLE y99_people ADD COLUMN gender VARCHAR(8) NULL");   /* old enum had no 'online' / 'card' */
    @file_put_contents($mark, date('c'));
}
y99_migrate11();
require_once __DIR__ . '/y99_media.php';   // v10.1 news & reels
function y99_fx() { $r = a2_one("SELECT v FROM site_cfg WHERE k='fx'"); $f = $r ? (json_decode($r['v'], true) ?: []) : []; return array_merge(Y99_FX_DEFAULT, $f); }
function y99_stripe_key($ag) { $r = a2_one('SELECT sk_enc FROM y99_stripe WHERE agency_id=? AND on_=1', [(int)$ag]); return $r ? y99_dec($r['sk_enc']) : null; }
function y99_stripe($sk, $path, $form = null) {
    $c = curl_init('https://api.stripe.com/v1/' . $path); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 20, CURLOPT_USERPWD => $sk . ':']);
    if ($form !== null) curl_setopt_array($c, [CURLOPT_POST => 1, CURLOPT_POSTFIELDS => http_build_query($form)]);
    $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$code, json_decode((string)$r, true)];
}
const Y99_ZERO_DEC = ['JPY', 'KRW', 'IDR'];   /* Stripe amounts without cents */

switch ($a) {
case 'fx_get':
    out(['fx' => y99_fx(), 'updated' => (a2_one("SELECT v FROM site_cfg WHERE k='fx_at'") ?: ['v' => null])['v']]);

case 'fx_save':
    a2_need_admin('full'); $f = [];
    foreach ((array)($in['fx'] ?? []) as $k => $v) if (preg_match('/^[A-Z]{3}$/', (string)$k) && (float)$v > 0) $f[$k] = round((float)$v, 6);
    $f['INR'] = 1; a2_run("REPLACE INTO site_cfg(k,v) VALUES('fx',?)", [json_encode($f)]); a2_run("REPLACE INTO site_cfg(k,v) VALUES('fx_at',?)", [date('Y-m-d H:i')]); out(['ok' => 1]);

case 'cur_map':   /* listings whose partner is outside India or prices in another currency */
    $o = ['v' => [], 's' => [], 't' => [], 'r' => []];
    foreach (a2_rows("SELECT v.id,a.currency c,a.country k FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE a.currency<>'INR' OR a.country<>'IN'") as $r) $o['v'][$r['id']] = [$r['c'], $r['k']];
    foreach (a2_rows("SELECT s.id,a.currency c,a.country k FROM stays s JOIN agencies a ON a.id=s.agency_id WHERE a.currency<>'INR' OR a.country<>'IN'") as $r) $o['s'][$r['id']] = [$r['c'], $r['k']];
    foreach (a2_rows("SELECT t.id,a.currency c,a.country k FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE a.currency<>'INR' OR a.country<>'IN'") as $r) $o['t'][$r['id']] = [$r['c'], $r['k']];
    foreach (a2_rows("SELECT id,currency c,country k FROM agencies WHERE (currency<>'INR' OR country<>'IN') AND FIND_IN_SET('restaurant',types)") as $r) $o['r'][$r['id']] = [$r['c'], $r['k']];
    out($o + ['countries' => array_column(a2_rows("SELECT country,COUNT(*) n FROM agencies WHERE status='active' GROUP BY country ORDER BY n DESC"), 'country')]);

case 'geo_me':
    $u = y99_partner(); out(a2_one('SELECT country,currency,tz FROM agencies WHERE id=?', [(int)$u['agency_id']]) + ['fx' => array_keys(y99_fx())]);

case 'geo_save':
    $u = need(['owner']); $c = strtoupper(a2_s('country', 2)); $cur = strtoupper(a2_s('currency', 3)); $tz = a2_s('tz', 40);
    if (!preg_match('/^[A-Z]{2}$/', $c)) fail('Choose the country.'); if (!isset(y99_fx()[$cur])) fail('Choose a currency from the list.');
    if (!in_array($tz, timezone_identifiers_list(), true)) fail('Choose the time zone.');
    a2_run('UPDATE agencies SET country=?,currency=?,tz=? WHERE id=?', [$c, $cur, $tz, (int)$u['agency_id']]); out(['ok' => 1]);

/* ---- Stripe: card payments from any country, straight to the partner's own Stripe account ---- */
case 'stripe_keys_save':
    $u = need(['owner']); $ag = (int)$u['agency_id'];
    if (!empty($in['off'])) { a2_run('UPDATE y99_stripe SET on_=0 WHERE agency_id=?', [$ag]); out(['ok' => 1]); }
    $sk = a2_s('secret', 200); if (!preg_match('/^(sk|rk)_(live|test)_[A-Za-z0-9]{16,180}$/', $sk)) fail('Paste the Stripe secret key (starts with sk_live_ or sk_test_).');
    [$code] = y99_stripe($sk, 'balance'); if ($code === 401) fail('Stripe says this key is wrong.');
    a2_run('REPLACE INTO y99_stripe(agency_id,sk_enc,on_,updated) VALUES(?,?,1,NOW())', [$ag, y99_enc($sk)]); out(['ok' => 1, 'note' => $code === 200 ? 'Key checked and saved.' : 'Saved. Stripe could not be reached to check it right now.']);

case 'stripe_keys_get':
    $u = y99_partner(); $r = a2_one('SELECT on_,updated FROM y99_stripe WHERE agency_id=?', [(int)$u['agency_id']]); out(['on' => $r ? (int)$r['on_'] : 0, 'updated' => $r['updated'] ?? null]);

case 'stripe_order':
    $u = need(); $k = (string)($in['kind'] ?? ''); $b = in_array($k, ['cab', 'stay', 'tour'], true) ? y99_bk($k, a2_i('id'), $u['id']) : null; if (!$b) fail('Booking not found.', 404);
    if (in_array($b['status'], ['cancelled', 'rejected', 'declined'], true)) fail('This booking is cancelled.');
    $due = in_array($b['pay_status'], ['verified', 'paid'], true) ? 0 : max(0, (int)$b['total'] - (int)$b['paid']); if ($due < 1) fail('Nothing is due on this booking.');
    $sk = y99_stripe_key($b['agency_id']); if (!$sk) fail('This partner does not take card payments yet.');
    $cur = (a2_one('SELECT currency FROM agencies WHERE id=?', [$b['agency_id']]) ?: ['currency' => 'INR'])['currency'];
    $unit = in_array($cur, Y99_ZERO_DEC, true) ? $due : $due * 100; $back = rtrim(SITE_URL, '/') . '/index.html';
    [$code, $s] = y99_stripe($sk, 'checkout/sessions', ['mode' => 'payment', 'success_url' => $back . '?stripe={CHECKOUT_SESSION_ID}#account', 'cancel_url' => $back . '#account',
        'line_items[0][quantity]' => 1, 'line_items[0][price_data][currency]' => strtolower($cur), 'line_items[0][price_data][unit_amount]' => $unit,
        'line_items[0][price_data][product_data][name]' => mb_substr($k . ' #' . $b['id'] . ' – ' . $b['title'], 0, 120), 'metadata[kind]' => $k, 'metadata[booking]' => $b['id']]);
    if ($code !== 200 || empty($s['id'])) fail('Card payment could not start. Please try again.', 502);
    a2_run('INSERT INTO y99_pay(agency_id,user_id,kind,bid,order_id,amount,created) VALUES(?,?,?,?,?,?,NOW())', [$b['agency_id'], $u['id'], $k, $b['id'], $s['id'], $due]);
    out(['url' => $s['url']]);

case 'stripe_check':
    $u = need(); $p = a2_one('SELECT * FROM y99_pay WHERE order_id=? AND user_id=?', [a2_s('session', 120), $u['id']]); if (!$p) fail('Payment not found.', 404);
    if ($p['status'] === 'paid') out(['ok' => 1]);
    $sk = y99_stripe_key($p['agency_id']); if (!$sk) fail('Payment settings changed. Contact the partner.');
    [$code, $s] = y99_stripe($sk, 'checkout/sessions/' . rawurlencode($p['order_id']));
    if ($code !== 200 || ($s['payment_status'] ?? '') !== 'paid') fail('The payment is not complete yet.', 402);
    global $db; $db->beginTransaction();
    if (!a2_run("UPDATE y99_pay SET status='paid',pay_id=? WHERE id=? AND status<>'paid'", [mb_substr((string)($s['payment_intent'] ?? $p['order_id']), 0, 60), $p['id']])) { $db->rollBack(); out(['ok' => 1]); }
    if ($p['kind'] === 'cab') a2_run("UPDATE bookings SET paid_amt=paid_amt+?,pay_mode='card',pay_status=IF(paid_amt>=COALESCE(NULLIF(amount,0),est_amount,0),'verified',pay_status) WHERE id=?", [$p['amount'], $p['bid']]);
    else { $t = ['cab' => 'bookings', 'stay' => 'stay_bookings', 'tour' => 'tour_bookings'][$p['kind']]; $tot = $p['kind'] === 'tour' ? 'total' : 'amount'; a2_run("UPDATE $t SET paid_amt=paid_amt+?,pay_status=IF(paid_amt>=$tot,'paid','partly') WHERE id=?", [$p['amount'], $p['bid']]); }
    $db->commit(); out(['ok' => 1]);
}
