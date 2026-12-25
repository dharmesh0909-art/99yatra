<?php
/* 99yatra.in v9.4 — partner plans & paid features, sponsored boost, partner KYC, cancellation/refund policy,
   referrals, coupons on stays & tours, driver self-attendance, GST bills for stays & tours. Required from y99_plus.php. */

function y99_migrate5() {
    global $db; static $done = false; if ($done) return; $done = true;
    $mark = __DIR__ . '/private/y99.v5'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_plans(pkey VARCHAR(20) PRIMARY KEY, name VARCHAR(40) NOT NULL, price INT NOT NULL DEFAULT 0, days INT NOT NULL DEFAULT 30, feats VARCHAR(300) NOT NULL DEFAULT '', note VARCHAR(200) NULL, active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)");
    $q("INSERT IGNORE INTO y99_plans(pkey,name,price,days,feats,note,sort) VALUES('silver','Silver',499,30,'stays,tours,leads,jobs','For a growing agency',1),('gold','Gold',1499,30,'stays,tours,leads,jobs,ads,reels,chat,corporate,tieup','Everything, plus home-page boost credits',2)");
    $q("CREATE TABLE IF NOT EXISTS y99_ppay(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NOT NULL, purpose VARCHAR(8) NOT NULL, ref VARCHAR(200) NOT NULL, order_id VARCHAR(60) NOT NULL UNIQUE, amount INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'created', pay_id VARCHAR(60) NULL, created DATETIME NOT NULL, INDEX(agency_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_boost(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, kind VARCHAR(8) NOT NULL, item_id INT NOT NULL, until DATE NOT NULL, created DATETIME NOT NULL, INDEX(kind,until))");
    $q("CREATE TABLE IF NOT EXISTS y99_kyc(agency_id INT PRIMARY KEY, status VARCHAR(10) NOT NULL DEFAULT 'pending', note VARCHAR(300) NULL, submitted DATETIME NULL, checked DATETIME NULL)");
    $q("ALTER TABLE agencies ADD COLUMN y99_policy VARCHAR(1000) NULL");
    $q("CREATE TABLE IF NOT EXISTS y99_ref(user_id INT PRIMARY KEY, ref_by INT NOT NULL, created DATETIME NOT NULL, qualified DATETIME NULL, rewarded TINYINT NOT NULL DEFAULT 0, INDEX(ref_by))");
    $q("CREATE TABLE IF NOT EXISTS y99_bkcoupon(kind VARCHAR(5) NOT NULL, bid INT NOT NULL, code VARCHAR(20) NOT NULL, off INT NOT NULL, created DATETIME NOT NULL, PRIMARY KEY(kind,bid))");
    $q("CREATE TABLE IF NOT EXISTS y99_inv(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, kind VARCHAR(5) NOT NULL, bid INT NOT NULL, inv_no VARCHAR(30) NOT NULL, token VARCHAR(20) NOT NULL UNIQUE, cust VARCHAR(80) NOT NULL, phone VARCHAR(20) NULL, gstin VARCHAR(15) NULL, item VARCHAR(300) NOT NULL, taxable INT NOT NULL, gst_pct INT NOT NULL, cgst INT NOT NULL, sgst INT NOT NULL, igst INT NOT NULL, total INT NOT NULL, created DATETIME NOT NULL, UNIQUE KEY(kind,bid))");
    @file_put_contents($mark, date('c'));
}
y99_migrate5();
function y99_migrate6() {
    global $db; $mark = __DIR__ . '/private/y99.v6'; if (is_file($mark)) return;
    try { $db->exec("CREATE TABLE IF NOT EXISTS y99_promos(id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(5) NOT NULL, title VARCHAR(120) NOT NULL, body VARCHAR(500) NULL, code VARCHAR(30) NULL, badge VARCHAR(30) NULL, link VARCHAR(400) NULL, link_text VARCHAR(40) NULL, img VARCHAR(400) NULL, color VARCHAR(10) NULL, pages VARCHAR(120) NOT NULL DEFAULT 'all', starts DATE NULL, ends DATE NULL, active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, created DATETIME NOT NULL, INDEX(kind,active))"); } catch (Exception $e) {}
    @file_put_contents($mark, date('c'));
}
y99_migrate6();
require_once __DIR__ . '/y99_roles.php';   // v9.5
const Y99_PAGES = ['all', 'home', 'cabs', 'stays', 'tours', 'app', 'social', 'jobs'];

/* KYC documents: India uses PAN/GST/Udyam; other countries use trade licence, tax ID and passport, plus a video call by the 99yatra team */
function y99_kyc_need($c) {
    if ($c === 'IN') return ['kinds' => ['Owner ID proof', 'PAN card', 'GST certificate', 'Udyam / shop licence', 'Cancelled cheque', 'Driving licence', 'Police verification', 'RC (vehicle)', 'Insurance (vehicle)'],
        'must' => [['Owner ID proof'], ['PAN card', 'GST certificate', 'Udyam / shop licence']], 'video' => 0];
    return ['kinds' => ['Owner passport / national ID', 'Business registration / trade licence', 'Tax ID (VAT / TRN / EIN / ABN)', 'Tourism / travel licence', 'Address proof (utility bill / lease)', 'Bank letter or statement', 'Public liability insurance', 'Driving licence', 'Vehicle registration', 'Vehicle insurance'],
        'must' => [['Owner passport / national ID'], ['Business registration / trade licence'], ['Tax ID (VAT / TRN / EIN / ABN)', 'Tourism / travel licence', 'Bank letter or statement']], 'video' => 1];
}
function y99_ref_code($uid) { return 'Y' . strtoupper(base_convert((string)((int)$uid * 7 + 1000), 10, 36)); }
function y99_ref_uid($code) { $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$code)); if ($c === '' || $c[0] !== 'Y') return 0; $n = (int)base_convert(substr($c, 1), 36, 10) - 1000; return $n > 0 && $n % 7 === 0 ? $n / 7 : 0; }
function y99_cfg($k, $d = '') { $r = a2_one('SELECT v FROM site_cfg WHERE k=?', [$k]); return $r ? $r['v'] : $d; }
/* a referral counts once the friend has a completed / paid booking of any kind */
function y99_ref_check($uid) {
    $r = a2_one('SELECT * FROM y99_ref WHERE user_id=? AND qualified IS NULL', [(int)$uid]); if (!$r) return;
    $t = $r['created'];
    $ok = a2_one("SELECT 1 x FROM bookings WHERE customer_id=? AND status='completed' AND created_at>=? UNION SELECT 1 FROM stay_bookings WHERE customer_id=? AND status IN('completed','checked_out') AND created_at>=? UNION SELECT 1 FROM tour_bookings WHERE customer_id=? AND status='completed' AND created_at>=? LIMIT 1", [$uid, $t, $uid, $t, $uid, $t]);
    if (!$ok) return;
    a2_run('UPDATE y99_ref SET qualified=NOW() WHERE user_id=?', [$uid]);
    $rw = trim(y99_cfg('ref_reward', '')); y99_note($r['ref_by'], 'Your friend took their first trip on 99yatra.' . ($rw ? ' Reward: ' . $rw . ' — the 99yatra team will send it.' : ''), '#account');
}
/* policy shown before booking: agency's own words + its cab cancellation numbers */
function y99_policy($ag) {
    $a = a2_one('SELECT COALESCE(brand,name) org,cancel_hours,cancel_pct,cancel_cap,y99_policy FROM agencies WHERE id=?', [(int)$ag]); if (!$a) return null;
    $auto = (int)$a['cancel_hours'] ? 'Free cancellation up to ' . (int)$a['cancel_hours'] . ' hours before the trip. Later cancellation: ' . (int)$a['cancel_pct'] . '% charge' . ((int)$a['cancel_cap'] ? ' (max ₹' . number_format((int)$a['cancel_cap']) . ')' : '') . '.' : '';
    return ['org' => $a['org'], 'text' => trim((string)$a['y99_policy']), 'cab' => $auto];
}
function y99_platform_order($u, $purpose, $ref, $amt, $desc) {
    $key = y99_rzp(0); if (!$key) fail('Online payment for plans is not switched on yet. Please contact 99yatra.');
    [$code, $o] = y99_http('https://api.razorpay.com/v1/orders', $key, ['amount' => $amt * 100, 'currency' => 'INR', 'receipt' => $purpose . '-' . $u['agency_id'] . '-' . time()]);
    if ($code !== 200 || empty($o['id'])) fail('Payment could not start. Please try again.', 502);
    a2_run('INSERT INTO y99_ppay(agency_id,user_id,purpose,ref,order_id,amount,created) VALUES(?,?,?,?,?,?,NOW())', [(int)$u['agency_id'], $u['id'], $purpose, $ref, $o['id'], $amt]);
    return ['key' => $key['id'], 'order_id' => $o['id'], 'amount' => $amt * 100, 'name' => '99yatra.in', 'desc' => $desc, 'phone' => $u['phone'], 'uname' => $u['name']];
}
function y99_grant($ag, $feats, $days) {
    foreach ($feats as $f) {
        $cur = a2_one('SELECT until FROM y99_unlocks WHERE agency_id=? AND fkey=?', [(int)$ag, $f]);
        $from = $cur && $cur['until'] && $cur['until'] > date('Y-m-d') ? $cur['until'] : date('Y-m-d');
        $until = date('Y-m-d', strtotime($from . " +$days day"));
        if ($cur) a2_run('UPDATE y99_unlocks SET until=?,note=? WHERE agency_id=? AND fkey=?', [$until, 'paid online', (int)$ag, $f]);
        else a2_run('INSERT INTO y99_unlocks(agency_id,fkey,until,note) VALUES(?,?,?,?)', [(int)$ag, $f, $until, 'paid online']);
    }
}
function y99_boostable($ag, $kind, $id) {
    if ($kind === 'vehicle') return a2_one("SELECT id FROM vehicles WHERE id=? AND agency_id=? AND status='approved'", [$id, $ag]);
    if ($kind === 'stay') return a2_one("SELECT id FROM stays WHERE id=? AND agency_id=? AND status='active'", [$id, $ag]);
    if ($kind === 'tour') return a2_one("SELECT id FROM tours WHERE id=? AND agency_id=? AND status='active'", [$id, $ag]);
    return null;
}

switch ($a) {
/* ================= PLANS & PAID FEATURES ================= */
case 'plan_list':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    out(['plans' => array_map(fn($p) => $p + ['feat_list' => array_values(array_filter(explode(',', $p['feats'])))], a2_rows('SELECT * FROM y99_plans WHERE active=1 ORDER BY sort')),
         'feats' => a2_rows('SELECT fkey,label,on_,paid,price,unit FROM y99_features ORDER BY sort'),
         'mine' => a2_rows('SELECT fkey,until FROM y99_unlocks WHERE agency_id=?', [$ag]),
         'online' => y99_rzp(0) ? 1 : 0, 'boost_price' => (int)y99_cfg('boost_price', '199'), 'boosts' => a2_rows('SELECT kind,item_id,until FROM y99_boost WHERE agency_id=? AND until>=CURDATE()', [$ag]),
         'items' => ['vehicle' => a2_rows("SELECT id,name t FROM vehicles WHERE agency_id=? AND status='approved'", [$ag]), 'stay' => a2_rows("SELECT id,name t FROM stays WHERE agency_id=? AND status='active'", [$ag]), 'tour' => a2_rows("SELECT id,title t FROM tours WHERE agency_id=? AND status='active'", [$ag])]]);

case 'plan_buy':
    $u = need(['owner']); $what = (string)($in['what'] ?? ''); $months = max(1, min(12, a2_i('months') ?: 1));
    if (str_starts_with($what, 'plan:')) { $p = a2_one('SELECT * FROM y99_plans WHERE pkey=? AND active=1', [substr($what, 5)]); if (!$p || (int)$p['price'] < 1) fail('Choose a plan.'); $amt = (int)$p['price'] * $months; $desc = $p['name'] . ' plan × ' . $months; }
    elseif (str_starts_with($what, 'feat:')) { $p = a2_one('SELECT * FROM y99_features WHERE fkey=? AND paid=1 AND on_=1', [substr($what, 5)]); if (!$p || (int)$p['price'] < 1) fail('This feature is free or off.'); $amt = (int)$p['price'] * $months; $desc = $p['label'] . ' × ' . $months; }
    elseif (str_starts_with($what, 'boost:')) { [, $k, $id] = array_pad(explode(':', $what), 3, ''); if (!y99_boostable((int)$u['agency_id'], $k, (int)$id)) fail('Choose your own live listing.'); $amt = (int)y99_cfg('boost_price', '199') * $months; $desc = 'Sponsored boost × ' . $months . ' week(s)'; }
    else fail('Choose what to buy.');
    out(y99_platform_order($u, explode(':', $what)[0], $what . '|' . $months, $amt, $desc));

case 'plan_verify':
    $u = need(['owner']); $p = a2_one("SELECT * FROM y99_ppay WHERE order_id=? AND agency_id=?", [a2_s('order_id', 60), (int)$u['agency_id']]); if (!$p) fail('Payment not found.', 404);
    if ($p['status'] === 'paid') out(['ok' => 1]);
    $key = y99_rzp(0); $pid = a2_s('payment_id', 60);
    if (!$key || !hash_equals(hash_hmac('sha256', $p['order_id'] . '|' . $pid, $key['secret']), a2_s('signature', 200))) fail('Payment could not be verified. If money was taken, contact 99yatra with the payment ID.', 400);
    if (!a2_run("UPDATE y99_ppay SET status='paid',pay_id=? WHERE id=? AND status<>'paid'", [$pid, $p['id']])) out(['ok' => 1]);
    [$what, $m] = explode('|', $p['ref']); $m = (int)$m; $ag = (int)$p['agency_id'];
    if (str_starts_with($what, 'plan:')) { $pl = a2_one('SELECT * FROM y99_plans WHERE pkey=?', [substr($what, 5)]); y99_grant($ag, array_filter(explode(',', $pl['feats'])), (int)$pl['days'] * $m); }
    elseif (str_starts_with($what, 'feat:')) y99_grant($ag, [substr($what, 5)], 30 * $m);
    else { [, $k, $id] = explode(':', $what); a2_run('INSERT INTO y99_boost(agency_id,kind,item_id,until,created) VALUES(?,?,?,CURDATE()+INTERVAL ? DAY,NOW())', [$ag, $k, (int)$id, 7 * $m]); }
    out(['ok' => 1]);

case 'boost_live':   /* public: ids shown first with a "Sponsored" label */
    out(a2_rows("SELECT DISTINCT kind,item_id FROM y99_boost WHERE until>=CURDATE() LIMIT 300"));

case 'plan_admin':
    a2_need_admin('full');
    out(['plans' => a2_rows('SELECT * FROM y99_plans ORDER BY sort'), 'feats' => a2_rows('SELECT fkey,label FROM y99_features ORDER BY sort'), 'online' => y99_rzp(0) ? 1 : 0,
         'key' => (a2_one('SELECT key_id FROM y99_paykeys WHERE agency_id=0') ?: ['key_id' => ''])['key_id'], 'boost_price' => (int)y99_cfg('boost_price', '199'), 'ref_reward' => y99_cfg('ref_reward', ''),
         'paid' => a2_rows("SELECT p.created,COALESCE(a.brand,a.name) org,p.purpose,p.ref,p.amount,p.pay_id FROM y99_ppay p JOIN agencies a ON a.id=p.agency_id WHERE p.status='paid' ORDER BY p.id DESC LIMIT 100"),
         'refs' => a2_rows("SELECT r.user_id,u.name,u.phone,r.ref_by,x.name by_name,x.phone by_phone,r.qualified,r.rewarded FROM y99_ref r JOIN users u ON u.id=r.user_id JOIN users x ON x.id=r.ref_by WHERE r.qualified IS NOT NULL ORDER BY r.rewarded,r.qualified DESC LIMIT 200")]);

case 'plan_admin_save':
    a2_need_admin('full');
    if (isset($in['plan'])) { $p = $in['plan']; $k = preg_replace('/[^a-z0-9_]/', '', strtolower((string)($p['pkey'] ?? ''))); if ($k === '') fail('Plan key needed.');
        $feats = implode(',', array_intersect(array_map('strval', (array)($p['feats'] ?? [])), array_column(a2_rows('SELECT fkey FROM y99_features'), 'fkey')));
        a2_run('REPLACE INTO y99_plans(pkey,name,price,days,feats,note,active,sort) VALUES(?,?,?,?,?,?,?,?)', [$k, mb_substr((string)($p['name'] ?? $k), 0, 40), max(0, (int)($p['price'] ?? 0)), max(1, min(366, (int)($p['days'] ?? 30))), $feats, mb_substr((string)($p['note'] ?? ''), 0, 200), empty($p['active']) ? 0 : 1, (int)($p['sort'] ?? 0)]); }
    if (isset($in['boost_price'])) a2_run("REPLACE INTO site_cfg(k,v) VALUES('boost_price',?)", [(string)max(1, a2_i('boost_price'))]);
    if (isset($in['ref_reward'])) a2_run("REPLACE INTO site_cfg(k,v) VALUES('ref_reward',?)", [a2_s('ref_reward', 100)]);
    if (isset($in['rewarded'])) a2_run('UPDATE y99_ref SET rewarded=1 WHERE user_id=? AND qualified IS NOT NULL', [a2_i('rewarded')]);
    if (!empty($in['key_id'])) {   /* 99yatra's own Razorpay, for plan and boost payments */
        $kid = a2_s('key_id', 60); $sec = a2_s('secret', 100); if (!preg_match('/^rzp_(live|test)_[A-Za-z0-9]{8,40}$/', $kid) || strlen($sec) < 10) fail('Check the Razorpay Key ID and Secret.');
        a2_run('REPLACE INTO y99_paykeys(agency_id,key_id,secret_enc,on_,updated) VALUES(0,?,?,1,NOW())', [$kid, y99_enc($sec)]);
    }
    out(['ok' => 1]);

/* ================= KYC ================= */
case 'kyc_me':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $ctry = (a2_one('SELECT country FROM agencies WHERE id=?', [$ag]) ?: ['country' => 'IN'])['country'] ?: 'IN';
    out(['kyc' => a2_one('SELECT status,note,submitted,checked FROM y99_kyc WHERE agency_id=?', [$ag]), 'verified' => (int)a2_one('SELECT verified FROM agencies WHERE id=?', [$ag])['verified'],
         'docs' => a2_rows("SELECT id,owner_type,owner_id,kind,expires_on,created_at FROM docs WHERE agency_id=? ORDER BY id DESC", [$ag]),
         'drivers' => a2_rows("SELECT id,name FROM users WHERE agency_id=? AND role='driver'", [$ag]), 'country' => $ctry, 'need' => y99_kyc_need($ctry)]);

case 'kyc_submit':
    $u = need(['owner']); $ag = (int)$u['agency_id'];
    $kinds = array_column(a2_rows("SELECT kind FROM docs WHERE agency_id=? AND owner_type='agency'", [$ag]), 'kind');
    $ctry = (a2_one('SELECT country FROM agencies WHERE id=?', [$ag]) ?: ['country' => 'IN'])['country'] ?: 'IN'; $nd = y99_kyc_need($ctry);
    foreach ($nd['must'] as $grp) if (!array_intersect($kinds, $grp)) fail('Upload first: ' . implode(' or ', $grp) . '.');
    a2_run("REPLACE INTO y99_kyc(agency_id,status,note,submitted) VALUES(?,'pending',NULL,NOW())", [$ag]); out(['ok' => 1]);

case 'kyc_queue':
    a2_need_admin('kyc');
    try { a2_run('ALTER TABLE y99_kyc ADD COLUMN video_ok TINYINT NOT NULL DEFAULT 0'); } catch (Exception $e) {}
    out(a2_rows("SELECT k.agency_id,k.status,k.note,k.submitted,k.video_ok,COALESCE(a.country,'IN') country,COALESCE(a.brand,a.name) org,a.city,a.gstin,a.verified,(SELECT COUNT(*) FROM docs d WHERE d.agency_id=k.agency_id) docs FROM y99_kyc k JOIN agencies a ON a.id=k.agency_id ORDER BY k.status='pending' DESC,k.submitted DESC LIMIT 200"));

case 'kyc_docs':
    a2_need_admin('kyc'); out(a2_rows("SELECT id,owner_type,owner_id,kind,expires_on,created_at FROM docs WHERE agency_id=? ORDER BY owner_type,id", [(int)($_GET['ag'] ?? 0)]));

case 'kyc_decide':
    a2_need_admin('kyc'); $ag = a2_i('agency_id'); $ok = !empty($in['ok']);
    $intl = (a2_one('SELECT country FROM agencies WHERE id=?', [$ag]) ?: ['country' => 'IN'])['country'] !== 'IN';
    if ($ok && $intl && empty($in['video_ok'])) fail('For partners outside India, do a video call first (owner shows the passport and the office / vehicles), then tick "Video call done".');
    try { a2_run('UPDATE y99_kyc SET video_ok=? WHERE agency_id=?', [!empty($in['video_ok']) ? 1 : 0, $ag]); } catch (Exception $e) {}
    a2_run('UPDATE y99_kyc SET status=?,note=?,checked=NOW() WHERE agency_id=?', [$ok ? 'approved' : 'rejected', a2_s('note', 300), $ag]);
    a2_run('UPDATE agencies SET verified=?,verified_at=IF(?=1,NOW(),verified_at) WHERE id=?', [$ok ? 1 : 0, $ok ? 1 : 0, $ag]);
    foreach (a2_rows("SELECT id FROM users WHERE agency_id=? AND role='owner'", [$ag]) as $o) y99_note($o['id'], $ok ? '✓ Your business is verified on 99yatra.' : 'KYC needs changes: ' . a2_s('note', 200));
    out(['ok' => 1]);

/* ================= CANCELLATION & REFUND POLICY ================= */
case 'policy_get':
    if (!empty($_GET['slug'])) $ag = (a2_one('SELECT id FROM agencies WHERE slug=?', [(string)$_GET['slug']]) ?: ['id' => 0])['id'];
    elseif (!empty($_GET['stay'])) $ag = (a2_one('SELECT agency_id id FROM stays WHERE id=?', [(int)$_GET['stay']]) ?: ['id' => 0])['id'];
    elseif (!empty($_GET['tour'])) $ag = (a2_one('SELECT agency_id id FROM tours WHERE id=?', [(int)$_GET['tour']]) ?: ['id' => 0])['id'];
    else $ag = (int)($_GET['ag'] ?? 0);
    $pp = y99_policy($ag) ?: ['org' => '', 'text' => '', 'cab' => '']; if ($ag && function_exists('y99_trust')) $pp['trust'] = y99_trust($ag); out($pp);

case 'policy_save':
    $u = need(['owner']); a2_run('UPDATE agencies SET y99_policy=? WHERE id=?', [mb_substr(strip_tags((string)($in['text'] ?? '')), 0, 1000), (int)$u['agency_id']]); out(['ok' => 1]);

/* ================= REFERRALS ================= */
case 'ref_me':
    $u = need(); y99_ref_check($u['id']);
    out(['code' => y99_ref_code($u['id']), 'link' => SITE_URL . '/?r=' . y99_ref_code($u['id']), 'reward' => y99_cfg('ref_reward', ''),
         'joined' => (int)a2_one('SELECT COUNT(*) n FROM y99_ref WHERE ref_by=?', [$u['id']])['n'], 'qualified' => (int)a2_one('SELECT COUNT(*) n FROM y99_ref WHERE ref_by=? AND qualified IS NOT NULL', [$u['id']])['n']]);

case 'ref_claim':   /* new account opened through a friend's link (within 7 days of signing up) */
    $u = need(); $by = y99_ref_uid($in['code'] ?? '');
    if (!$by || $by === (int)$u['id'] || !a2_one("SELECT id FROM users WHERE id=? AND status='active'", [$by])) out(['ok' => 0]);
    if (!a2_one('SELECT id FROM users WHERE id=? AND created_at>NOW()-INTERVAL 7 DAY', [$u['id']])) out(['ok' => 0]);
    a2_run('INSERT IGNORE INTO y99_ref(user_id,ref_by,created) VALUES(?,?,NOW())', [$u['id'], $by]); out(['ok' => 1]);

/* ================= COUPONS ON STAYS & TOURS ================= */
case 'bk_coupon':
    $u = need(); $k = (string)($in['kind'] ?? ''); if (!in_array($k, ['stay', 'tour'], true)) fail('Coupons on cabs are applied while booking the cab.');
    $b = y99_bk($k, a2_i('id'), $u['id']); if (!$b) fail('Booking not found.', 404);
    if (!in_array($b['status'], ['requested', 'pending', 'new', 'confirmed'], true) || (int)$b['paid'] > 0) fail('A coupon can be added only before you pay.');
    if (a2_one('SELECT 1 x FROM y99_bkcoupon WHERE kind=? AND bid=?', [$k, $b['id']])) fail('A coupon is already on this booking.');
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($in['code'] ?? ''))); if ($code === '') fail('Enter a coupon code.');
    $c = a2_one('SELECT * FROM coupons WHERE agency_id=? AND code=? AND active=1', [(int)$b['agency_id'], $code]);
    if (!$c) fail('This coupon code is not valid for this partner.');
    if ($c['valid_to'] && $c['valid_to'] < date('Y-m-d')) fail('This coupon has expired.');
    if ((int)$c['uses_max'] > 0 && (int)$c['used'] >= (int)$c['uses_max']) fail('This coupon has been fully used.');
    $tot = (int)$b['total'];
    if ((int)$c['min_total'] > $tot) fail('This coupon needs a booking of at least ₹' . number_format((int)$c['min_total']) . '.');
    $off = $c['kind'] === 'flat' ? (int)$c['val'] : (int)floor($tot * (int)$c['val'] / 100); if ((int)$c['max_off'] > 0) $off = min($off, (int)$c['max_off']); $off = max(0, min($off, $tot));
    if ($off < 1) fail('This coupon gives no discount on this booking.');
    a2_run('INSERT INTO y99_bkcoupon(kind,bid,code,off,created) VALUES(?,?,?,?,NOW())', [$k, $b['id'], $c['code'], $off]);
    if ($k === 'stay') a2_run('UPDATE stay_bookings SET amount=amount-?,note=CONCAT(COALESCE(note,\'\'),?) WHERE id=?', [$off, ' [Coupon ' . $c['code'] . ' −₹' . $off . ']', $b['id']]);
    else a2_run('UPDATE tour_bookings SET total=total-?,note=CONCAT(COALESCE(note,\'\'),?) WHERE id=?', [$off, ' [Coupon ' . $c['code'] . ' −₹' . $off . ']', $b['id']]);
    a2_run('UPDATE coupons SET used=used+1 WHERE id=?', [$c['id']]);
    out(['ok' => 1, 'off' => $off]);

/* ================= DRIVER: OWN ATTENDANCE & PAY ================= */
case 'drv_me':
    $u = need(['driver', 'manager']); $m = date('Y-m'); $dim = (int)date('t');
    $att = []; foreach (a2_rows('SELECT day,st FROM y99_att WHERE user_id=? AND day>=?', [$u['id'], $m . '-01']) as $r) $att[(int)substr($r['day'], 8)] = $r['st'];
    $s = a2_one('SELECT monthly,day_rate FROM y99_salary WHERE user_id=?', [$u['id']]) ?: ['monthly' => 0, 'day_rate' => 0];
    $c = array_count_values($att); $units = ($c['P'] ?? 0) + ($c['L'] ?? 0) + 0.5 * ($c['H'] ?? 0);
    $earned = (int)round(((int)$s['monthly'] ? (int)$s['monthly'] / $dim * $units : 0) + (int)$s['day_rate'] * $units);
    $p = []; foreach (a2_rows('SELECT kind,SUM(amount) s FROM y99_spay WHERE user_id=? AND day>=? GROUP BY kind', [$u['id'], $m . '-01']) as $r) $p[$r['kind']] = (int)$r['s'];
    out(['month' => $m, 'days' => $dim, 'att' => (object)$att, 'today' => $att[(int)date('j')] ?? '', 'earned' => $earned, 'pay' => (object)$p,
         'balance' => $earned + ($p['bonus'] ?? 0) - ($p['deduct'] ?? 0) - ($p['advance'] ?? 0) - ($p['salary'] ?? 0), 'monthly' => (int)$s['monthly'], 'day_rate' => (int)$s['day_rate']]);

case 'drv_att':
    $u = need(['driver', 'manager']); $st = (string)($in['st'] ?? ''); if (!in_array($st, ['P', 'H'], true)) fail('Mark present or half day.');
    if (!(int)$u['agency_id']) fail('You are not in an agency.');
    if (a2_one("SELECT st FROM y99_att WHERE user_id=? AND day=CURDATE() AND st IN('A','L')", [$u['id']])) fail('Your manager has already marked today.');
    a2_run('REPLACE INTO y99_att(user_id,agency_id,day,st) VALUES(?,?,CURDATE(),?)', [$u['id'], (int)$u['agency_id'], $st]); out(['ok' => 1]);

/* ================= GST BILLS FOR STAYS & TOURS ================= */
case 'y99_inv_make':
    $u = y99_partner(); $ag = (int)$u['agency_id']; $k = (string)($in['kind'] ?? ''); $id = a2_i('id');
    if ($k === 'stay') $b = a2_one("SELECT b.*,b.amount tot,s.name title,u.name cname,u.phone FROM stay_bookings b JOIN stays s ON s.id=b.stay_id JOIN users u ON u.id=b.customer_id WHERE b.id=? AND b.agency_id=?", [$id, $ag]);
    elseif ($k === 'tour') $b = a2_one("SELECT b.*,b.total tot,t.title,u.name cname,u.phone FROM tour_bookings b JOIN tours t ON t.id=b.tour_id JOIN users u ON u.id=b.customer_id WHERE b.id=? AND b.agency_id=?", [$id, $ag]);
    else $b = null;
    if (!$b) fail('Booking not found.', 404); if (in_array($b['status'], ['requested', 'pending', 'new', 'cancelled', 'rejected', 'declined'], true)) fail('Make the bill after the booking is confirmed.');
    if ($x = a2_one('SELECT token FROM y99_inv WHERE kind=? AND bid=?', [$k, $id])) out(['token' => $x['token']]);
    $gp = isset($in['gst_pct']) ? max(0, min(28, a2_i('gst_pct'))) : (int)a2_one('SELECT gst_pct FROM agencies WHERE id=?', [$ag])['gst_pct'];
    $gstin = strtoupper(a2_s('gstin', 15)); if ($gstin !== '' && !preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/', $gstin)) fail('Enter a valid customer GSTIN, or leave it empty.');
    $tot = (int)$b['tot']; $tx = (int)round($tot / (1 + $gp / 100)); $tax = $tot - $tx; $inter = !empty($in['interstate']);
    $item = $k === 'stay' ? 'Accommodation: ' . $b['title'] . ', ' . $b['checkin'] . ' to ' . $b['checkout'] . ' (' . (int)$b['nights'] . ' night)' : 'Tour package: ' . $b['title'] . ', ' . $b['travel_date'] . ' (' . (int)$b['adults'] . ' adult' . ((int)$b['children'] ? ', ' . (int)$b['children'] . ' child' : '') . ')';
    $n = (int)a2_one('SELECT COUNT(*) n FROM y99_inv WHERE agency_id=?', [$ag])['n'] + 1; $tok = bin2hex(random_bytes(8));
    a2_run('INSERT INTO y99_inv(agency_id,kind,bid,inv_no,token,cust,phone,gstin,item,taxable,gst_pct,cgst,sgst,igst,total,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())',
        [$ag, $k, $id, strtoupper($k[0]) . 'INV-' . $ag . '-' . date('ym') . '-' . sprintf('%04d', $n), $tok, $b['cname'], $b['phone'], $gstin ?: null, $item, $tx, $gp, $inter ? 0 : intdiv($tax, 2), $inter ? 0 : $tax - intdiv($tax, 2), $inter ? $tax : 0, $tot]);
    out(['token' => $tok]);

case 'y99_inv_public':
    $i = a2_one('SELECT i.*,COALESCE(a.brand,a.name) org,a.address,a.gstin ag_gstin,a.pub_phone FROM y99_inv i JOIN agencies a ON a.id=i.agency_id WHERE i.token=?', [preg_replace('/[^a-f0-9]/', '', (string)($_GET['k'] ?? ''))]);
    if (!$i) fail('Bill not found.', 404); unset($i['id'], $i['agency_id']); out($i);

/* ================= APPS PAGE (app.html) — admin edits everything ================= */
case 'apps_page':
    $r = a2_one("SELECT v FROM site_cfg WHERE k='apps_page'"); out(['page' => $r ? json_decode($r['v'], true) : null]);

case 'apps_page_save':
    a2_need_admin('content'); $p = $in['page'] ?? null;
    if (!empty($in['reset'])) { a2_run("DELETE FROM site_cfg WHERE k='apps_page'"); out(['ok' => 1]); }
    if (!is_array($p)) fail('Nothing to save.');
    $t = fn($v, $n) => mb_substr(trim(strip_tags((string)$v)), 0, $n);
    $url = function ($v) { $v = trim((string)$v); if ($v === '') return '';
        if (preg_match('#[\s"\'<>`]#', $v) || (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $v) && !preg_match('#^(https?|tel|mailto):#i', $v))) fail('This link is not allowed: ' . mb_substr($v, 0, 60));
        return mb_substr($v, 0, 400); };
    $cards = [];
    foreach (array_slice((array)($p['cards'] ?? []), 0, 12) as $c) {
        $btns = [];
        foreach (array_slice((array)($c['buttons'] ?? []), 0, 4) as $bt) { $l = $t($bt['label'] ?? '', 60); $u = $url($bt['url'] ?? ''); if ($l !== '' && $u !== '') $btns[] = ['label' => $l, 'url' => $u, 'main' => !empty($bt['main']) ? 1 : 0, 'apk' => !empty($bt['apk']) ? 1 : 0]; }
        $cards[] = ['show' => !empty($c['show']) ? 1 : 0, 'icon' => $t($c['icon'] ?? '', 8), 'title' => $t($c['title'] ?? '', 80), 'sub' => $t($c['sub'] ?? '', 160),
            'points' => array_values(array_filter(array_map(fn($x) => $t($x, 160), array_slice((array)($c['points'] ?? []), 0, 10)), 'strlen')), 'note' => $t($c['note'] ?? '', 300),
            'buttons' => $btns, 'qr' => $url($c['qr'] ?? ''), 'wide' => !empty($c['wide']) ? 1 : 0, 'accent' => !empty($c['accent']) ? 1 : 0];
    }
    $page = ['title' => $t($p['title'] ?? '', 100), 'lead' => $t($p['lead'] ?? '', 300), 'seo_title' => $t($p['seo_title'] ?? '', 120), 'seo_desc' => $t($p['seo_desc'] ?? '', 300),
        'cards' => $cards, 'steps_title' => $t($p['steps_title'] ?? '', 80), 'steps' => array_values(array_filter(array_map(fn($x) => $t($x, 200), array_slice((array)($p['steps'] ?? []), 0, 10)), 'strlen')),
        'footer' => $t($p['footer'] ?? '', 400), 'pwa' => !empty($p['pwa']) ? 1 : 0, 'show_steps' => !empty($p['show_steps']) ? 1 : 0];
    a2_run("REPLACE INTO site_cfg(k,v) VALUES('apps_page',?)", [json_encode($page, JSON_UNESCAPED_UNICODE)]);
    out(['ok' => 1]);

/* ================= ANNOUNCEMENTS & OFFERS (admin) ================= */
case 'promo_public':
    out(a2_rows("SELECT id,kind,title,body,code,badge,link,link_text,img,color,pages,ends FROM y99_promos WHERE active=1 AND (starts IS NULL OR starts<=CURDATE()) AND (ends IS NULL OR ends>=CURDATE()) ORDER BY sort,id DESC LIMIT 40"));

case 'promo_list':
    a2_need_admin('content'); out(['list' => a2_rows('SELECT * FROM y99_promos ORDER BY kind,sort,id DESC'), 'pages' => Y99_PAGES]);

case 'promo_save':
    a2_need_admin('content');
    if (!empty($in['del'])) { a2_run('DELETE FROM y99_promos WHERE id=?', [a2_i('del')]); out(['ok' => 1]); }
    $k = ($in['kind'] ?? '') === 'offer' ? 'offer' : 'ann'; $t = a2_s('title', 120); if ($t === '') fail('Write the text / title.');
    $lnk = function ($v) { $v = trim((string)$v); if ($v === '') return null; if (preg_match('#[\s"\'<>`]#', $v) || (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $v) && !preg_match('#^(https?|tel|mailto):#i', $v))) fail('This link is not allowed.'); return mb_substr($v, 0, 400); };
    $d = function ($v) { $v = trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null; };
    $col = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($in['color'] ?? '')) ? $in['color'] : null;
    $pages = implode(',', array_intersect((array)($in['pages'] ?? ['all']), Y99_PAGES)) ?: 'all';
    $img = trim((string)($in['img'] ?? '')); if (preg_match('#drive\.google\.com/.*?(?:/d/|id=)([\w-]{20,})#', $img, $m)) $img = 'https://lh3.googleusercontent.com/d/' . $m[1] . '=w1200';
    $vals = [$k, $t, a2_s('body', 500), strtoupper(a2_s('code', 30)) ?: null, a2_s('badge', 30) ?: null, $lnk($in['link'] ?? ''), a2_s('link_text', 40) ?: null, $lnk($img), $col, $pages, $d($in['starts'] ?? ''), $d($in['ends'] ?? ''), !empty($in['active']) ? 1 : 0, a2_i('sort')];
    if (a2_i('id')) a2_run('UPDATE y99_promos SET kind=?,title=?,body=?,code=?,badge=?,link=?,link_text=?,img=?,color=?,pages=?,starts=?,ends=?,active=?,sort=? WHERE id=?', array_merge($vals, [a2_i('id')]));
    else a2_run('INSERT INTO y99_promos(kind,title,body,code,badge,link,link_text,img,color,pages,starts,ends,active,sort,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())', $vals);
    out(['ok' => 1]);

case 'y99_inv_list':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    out(['bills' => a2_rows('SELECT kind,bid,inv_no,cust,total,token,created FROM y99_inv WHERE agency_id=? ORDER BY id DESC LIMIT 200', [$ag]),
         'todo' => array_merge(
            a2_rows("SELECT 'stay' kind,b.id,s.name title,u.name cust,b.amount total,b.checkin d FROM stay_bookings b JOIN stays s ON s.id=b.stay_id JOIN users u ON u.id=b.customer_id WHERE b.agency_id=? AND b.status NOT IN('requested','pending','new','cancelled','rejected','declined') AND NOT EXISTS(SELECT 1 FROM y99_inv i WHERE i.kind='stay' AND i.bid=b.id) ORDER BY b.id DESC LIMIT 100", [$ag]),
            a2_rows("SELECT 'tour' kind,b.id,t.title,u.name cust,b.total,b.travel_date d FROM tour_bookings b JOIN tours t ON t.id=b.tour_id JOIN users u ON u.id=b.customer_id WHERE b.agency_id=? AND b.status NOT IN('requested','pending','new','cancelled','rejected','declined') AND NOT EXISTS(SELECT 1 FROM y99_inv i WHERE i.kind='tour' AND i.bid=b.id) ORDER BY b.id DESC LIMIT 100", [$ag]))]);
}