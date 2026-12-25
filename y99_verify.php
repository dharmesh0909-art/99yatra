<?php
/* 99yatra.in v10 — manual WhatsApp verification and password reset (until an OTP API is switched on). Required from y99_visa.php. */
function y99_migrate10() {
    global $db; $mark = __DIR__ . '/private/y99.v10c'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("ALTER TABLE users MODIFY phone VARCHAR(20) NOT NULL");
    $q("ALTER TABLE users ADD COLUMN ph_ok_at DATETIME NULL");
    $q("UPDATE users SET ph_ok_at=COALESCE(created_at,NOW()) WHERE ph_ok_at IS NULL");   /* everyone who joined before this update counts as checked */
    $q("CREATE TABLE IF NOT EXISTS y99_vcode(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, purpose VARCHAR(8) NOT NULL, code_hash VARCHAR(255) NOT NULL, tries INT NOT NULL DEFAULT 0, used TINYINT NOT NULL DEFAULT 0, expires DATETIME NOT NULL, created DATETIME NOT NULL, INDEX(user_id,purpose))");
    $q("CREATE TABLE IF NOT EXISTS y99_strike(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NULL, points INT NOT NULL, reason VARCHAR(300) NOT NULL, ref VARCHAR(60) NULL, public TINYINT NOT NULL DEFAULT 1, by_admin INT NOT NULL, created DATETIME NOT NULL, INDEX(agency_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_totp(user_id INT PRIMARY KEY, secret_enc TEXT NOT NULL, on_ TINYINT NOT NULL DEFAULT 0, last_step BIGINT NOT NULL DEFAULT 0, updated DATETIME NULL)");
    $q("CREATE TABLE IF NOT EXISTS y99_resetreq(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, created DATETIME NOT NULL, done TINYINT NOT NULL DEFAULT 0, INDEX(done))");
    @file_put_contents($mark, date('c'));
}
y99_migrate10();
require_once __DIR__ . '/y99_global.php';   // v10 global: country, currency, Stripe
/* trust score: 100 minus strike points of the last 12 months (complaints found true) */
function y99_trust($ag) { $r = a2_one('SELECT COALESCE(SUM(points),0) p,SUM(public=1) pub FROM y99_strike WHERE agency_id=? AND created>NOW()-INTERVAL 365 DAY', [(int)$ag]); return ['score' => max(0, 100 - (int)$r['p']), 'warn' => (int)$r['pub'] > 0 ? 1 : 0]; }
/* ---- 2-step login for admins (authenticator app, RFC 6238) ---- */
function y99_b32d($s) { $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s)); $bits = ''; $o = '';
    foreach (str_split($s) as $c) $bits .= str_pad(decbin(strpos($a, $c)), 5, '0', STR_PAD_LEFT); foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $o .= chr(bindec($b)); return $o; }
function y99_totp_at($secret, $step) { $h = hash_hmac('sha1', pack('N*', 0, $step), y99_b32d($secret), true); $o = ord($h[19]) & 15;
    return str_pad((string)(((ord($h[$o]) & 127) << 24 | ord($h[$o + 1]) << 16 | ord($h[$o + 2]) << 8 | ord($h[$o + 3])) % 1000000), 6, '0', STR_PAD_LEFT); }
function y99_totp_ok($uid, $code, $secret = null) {
    $r = a2_one('SELECT * FROM y99_totp WHERE user_id=?', [(int)$uid]); if (!$r && !$secret) return false; $sec = $secret ?: y99_dec($r['secret_enc']); $code = preg_replace('/\D/', '', (string)$code); $now = intdiv(time(), 30);
    for ($w = -1; $w <= 1; $w++) if (hash_equals(y99_totp_at($sec, $now + $w), $code)) { if ($r && $now + $w <= (int)$r['last_step']) return false; if ($r) a2_run('UPDATE y99_totp SET last_step=? WHERE user_id=?', [$now + $w, (int)$uid]); return true; }
    return false; }
function y99_code_check($uid, $purpose, $code) {
    $c = a2_one('SELECT * FROM y99_vcode WHERE user_id=? AND purpose=? AND used=0 AND expires>NOW() ORDER BY id DESC LIMIT 1', [(int)$uid, $purpose]);
    if (!$c) fail('No valid code. Ask the 99yatra team for a new one.');
    if ((int)$c['tries'] >= 5) fail('Too many wrong tries. Ask for a new code.', 429);
    if (!password_verify(preg_replace('/\D/', '', (string)$code), $c['code_hash'])) { a2_run('UPDATE y99_vcode SET tries=tries+1 WHERE id=?', [$c['id']]); fail('Wrong code.'); }
    a2_run('UPDATE y99_vcode SET used=1 WHERE id=?', [$c['id']]);
}

/* admins with 2-step on must give the code before the normal login below runs */
if ($a === 'login') {
    $lx = a2_one("SELECT u.id,u.password_hash FROM users u JOIN y99_totp t ON t.user_id=u.id AND t.on_=1 WHERE u.phone=? AND u.role='admin'", [(string)($in['phone'] ?? '')]);
    if ($lx && password_verify((string)($in['password'] ?? ''), (string)$lx['password_hash'])) {
        if (rate_block('totp:' . $lx['id'], 6, 15)) fail('Too many tries. Wait 15 minutes.', 429);
        if (empty($in['totp'])) fail('2-step: enter the 6-digit code from your authenticator app.', 401);
        if (!y99_totp_ok($lx['id'], $in['totp'])) { rate_hit('totp:' . $lx['id']); fail('2-step: wrong or old code. Try the newest one.', 401); }
    }
}
switch ($a) {
case 'totp_status':
    $u = a2_need_admin(); $r = a2_one('SELECT on_ FROM y99_totp WHERE user_id=?', [$u['id']]); out(['on' => $r ? (int)$r['on_'] : 0]);
case 'totp_new':   /* a new secret, shown once; it starts working after one correct code */
    $u = a2_need_admin(); $a32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $sec = ''; for ($i = 0; $i < 32; $i++) $sec .= $a32[random_int(0, 31)];
    if (a2_one('SELECT 1 x FROM y99_totp WHERE user_id=? AND on_=1', [$u['id']])) fail('2-step is already on. Turn it off first.');
    $_SESSION['totp_pending'] = $sec;
    out(['secret' => $sec, 'uri' => 'otpauth://totp/' . rawurlencode('99yatra:' . $u['phone']) . '?secret=' . $sec . '&issuer=99yatra&digits=6&period=30']);
case 'totp_on':
    $u = a2_need_admin(); $sec = (string)($_SESSION['totp_pending'] ?? ''); if ($sec === '') fail('Start again.');
    if (!y99_totp_ok($u['id'], $in['code'] ?? '', $sec)) fail('Wrong code. Check the time on your phone and try the newest code.');
    a2_run('REPLACE INTO y99_totp(user_id,secret_enc,on_,last_step,updated) VALUES(?,?,1,?,NOW())', [$u['id'], y99_enc($sec), intdiv(time(), 30)]); unset($_SESSION['totp_pending']); out(['ok' => 1]);
case 'totp_off':
    $u = a2_need_admin(); if (!y99_totp_ok($u['id'], $in['code'] ?? '')) fail('Wrong code.'); a2_run('DELETE FROM y99_totp WHERE user_id=?', [$u['id']]); out(['ok' => 1]);
case 'ph_status':
    $u = me(); if (!$u) out(['in' => 0]);
    $r = a2_one('SELECT ph_ok_at,created_at FROM users WHERE id=?', [$u['id']]);
    out(['in' => 1, 'verified' => $r && $r['ph_ok_at'] ? 1 : 0, 'days' => $r ? (int)floor((time() - strtotime((string)$r['created_at'])) / 86400) : 0,
         'code_sent' => (int)(bool)a2_one("SELECT 1 x FROM y99_vcode WHERE user_id=? AND purpose='verify' AND used=0 AND expires>NOW()", [$u['id']])]);

case 'ph_verify':
    $u = need(); y99_code_check($u['id'], 'verify', $in['code'] ?? ''); a2_run('UPDATE users SET ph_ok_at=NOW() WHERE id=?', [$u['id']]); out(['ok' => 1]);

case 'pw_reset_req':   /* same answer whether or not the number exists */
    $p = (string)($in['phone'] ?? ''); if (!ph_ok($p)) fail('Enter your mobile number with country code.');
    if (rate_block('pwreq:' . $p, 3, 60 * 24) || rate_block('pwreqip:' . client_ip(), 10, 60)) fail('You already asked. The 99yatra team will send the code on WhatsApp.', 429);
    rate_hit('pwreq:' . $p); rate_hit('pwreqip:' . client_ip());
    $x = a2_one("SELECT id,role FROM users WHERE phone=? AND status='active'", [$p]);
    if ($x && $x['role'] !== 'admin' && !a2_one('SELECT 1 x FROM y99_resetreq WHERE user_id=? AND done=0', [$x['id']])) a2_run('INSERT INTO y99_resetreq(user_id,created) VALUES(?,NOW())', [$x['id']]);
    out(['ok' => 1]);

case 'pw_reset_code':
    $p = (string)($in['phone'] ?? ''); $pw = (string)($in['password'] ?? '');
    if (!ph_ok($p)) fail('Enter your mobile number.'); if (strlen($pw) < 6) fail('Password must be at least 6 characters.');
    if (rate_block('pwcode:' . client_ip(), 15, 60)) fail('Too many tries. Wait an hour.', 429); rate_hit('pwcode:' . client_ip());
    $x = a2_one('SELECT id,role FROM users WHERE phone=?', [$p]); if (!$x || $x['role'] === 'admin') fail('No valid code. Ask the 99yatra team for a new one.');
    y99_code_check($x['id'], 'reset', $in['code'] ?? '');
    a2_run('UPDATE users SET password_hash=?,ph_ok_at=COALESCE(ph_ok_at,NOW()) WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $x['id']]);
    a2_run('UPDATE y99_resetreq SET done=1 WHERE user_id=?', [$x['id']]); out(['ok' => 1]);

/* ----- admin queue ----- */
case 'vq_list':
    a2_need_admin('verify');
    out(['unverified' => a2_rows("SELECT u.id,u.name,u.phone,u.role,u.status,u.created_at,DATEDIFF(NOW(),u.created_at) days,COALESCE(a.brand,a.name) org,(SELECT MAX(created) FROM y99_vcode c WHERE c.user_id=u.id AND c.purpose='verify') code_at FROM users u LEFT JOIN agencies a ON a.id=u.agency_id WHERE u.ph_ok_at IS NULL AND u.role<>'admin' AND u.status<>'deleted' ORDER BY u.created_at LIMIT 300"),
         'resets' => a2_rows("SELECT r.id,r.created,u.id user_id,u.name,u.phone,u.role,(SELECT MAX(created) FROM y99_vcode c WHERE c.user_id=u.id AND c.purpose='reset') code_at FROM y99_resetreq r JOIN users u ON u.id=r.user_id WHERE r.done=0 ORDER BY r.id LIMIT 200")]);

case 'vq_code':   /* makes a 6-digit code (valid 48 hours) and a ready WhatsApp message for the admin to send */
    $adm = a2_need_admin('verify'); $uid = a2_i('user_id'); $pu = ($in['purpose'] ?? '') === 'reset' ? 'reset' : 'verify';
    $x = a2_one("SELECT id,name,phone,role FROM users WHERE id=? AND role<>'admin'", [$uid]); if (!$x) fail('User not found.', 404);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    a2_run('UPDATE y99_vcode SET used=1 WHERE user_id=? AND purpose=? AND used=0', [$uid, $pu]);
    a2_run('INSERT INTO y99_vcode(user_id,purpose,code_hash,expires,created) VALUES(?,?,?,NOW()+INTERVAL 48 HOUR,NOW())', [$uid, $pu, password_hash($code, PASSWORD_DEFAULT)]);
    $site = rtrim(SITE_URL, '/');
    $msg = $pu === 'reset' ? "Namaste {$x['name']} 🙏\nYour 99yatra password reset code is *$code* (valid 48 hours).\nOpen $site/reset.html, enter your number, this code and a new password.\nDo not share this code with anyone."
        : "Namaste {$x['name']} 🙏\nWelcome to 99yatra! Your verification code is *$code* (valid 48 hours).\nOpen $site/#account (or your Partner CRM) and enter it to verify your number.\nDo not share this code with anyone.";
    out(['code' => $code, 'phone' => $x['phone'], 'wa' => 'https://wa.me/' . ph_wa($x['phone']) . '?text=' . rawurlencode($msg), 'msg' => $msg]);

/* ----- trust & strikes ----- */
case 'trust_public':   /* only partners that have strikes */
    out(a2_rows("SELECT a.slug,GREATEST(0,100-SUM(s.points)) score,SUM(s.public=1)>0 warn FROM y99_strike s JOIN agencies a ON a.id=s.agency_id WHERE s.created>NOW()-INTERVAL 365 DAY GROUP BY a.id,a.slug"));

case 'trust_me':
    $u = y99_partner(); $ag = (int)$u['agency_id'];
    out(y99_trust($ag) + ['strikes' => a2_rows('SELECT s.points,s.reason,s.ref,s.public,s.created,u.name who FROM y99_strike s LEFT JOIN users u ON u.id=s.user_id WHERE s.agency_id=? ORDER BY s.id DESC LIMIT 100', [$ag])]);

case 'strike_list':
    a2_need_admin('trust');
    out(['agencies' => a2_rows("SELECT a.id,COALESCE(a.brand,a.name) name,a.city,GREATEST(0,100-COALESCE((SELECT SUM(points) FROM y99_strike s WHERE s.agency_id=a.id AND s.created>NOW()-INTERVAL 365 DAY),0)) score FROM agencies a WHERE a.status<>'deleted' ORDER BY score,name LIMIT 500"),
         'strikes' => a2_rows('SELECT s.*,COALESCE(a.brand,a.name) org,u.name who FROM y99_strike s JOIN agencies a ON a.id=s.agency_id LEFT JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 200'),
         'staff' => a2_rows("SELECT id,name,agency_id,role FROM users WHERE role IN('driver','manager','owner') AND agency_id IS NOT NULL ORDER BY name LIMIT 2000")]);

case 'strike_add':
    $adm = a2_need_admin('trust'); $ag = a2_i('agency_id'); if (!a2_one('SELECT id FROM agencies WHERE id=?', [$ag])) fail('Choose a partner.');
    $pts = max(1, min(60, a2_i('points'))); $why = a2_s('reason', 300); if (mb_strlen($why) < 5) fail('Write what was found.');
    $uid = a2_i('user_id') ?: null; if ($uid && !a2_one('SELECT id FROM users WHERE id=? AND agency_id=?', [$uid, $ag])) fail('That person is not in this partner.');
    a2_run('INSERT INTO y99_strike(agency_id,user_id,points,reason,ref,public,by_admin,created) VALUES(?,?,?,?,?,?,?,NOW())', [$ag, $uid, $pts, $why, a2_s('ref', 60) ?: null, !empty($in['public']) ? 1 : 0, (int)($adm['id'] ?? 0)]);
    foreach (a2_rows("SELECT id FROM users WHERE agency_id=? AND role='owner'", [$ag]) as $o) y99_note($o['id'], '⚠️ Complaint upheld: ' . $why . ' (−' . $pts . ' trust points).', '');
    $t = y99_trust($ag); if (!empty($in['suspend']) || $t['score'] <= 0) a2_run("UPDATE agencies SET status='suspended' WHERE id=?", [$ag]);
    out(['ok' => 1, 'score' => $t['score']]);

case 'strike_del':
    a2_need_admin('full'); a2_run('DELETE FROM y99_strike WHERE id=?', [a2_i('id')]); out(['ok' => 1]);

case 'vq_mark':
    a2_need_admin('verify'); $uid = a2_i('user_id');
    if (!empty($in['block'])) a2_run("UPDATE users SET status='suspended' WHERE id=? AND role<>'admin'", [$uid]);
    elseif (!empty($in['reset_done'])) a2_run('UPDATE y99_resetreq SET done=1 WHERE user_id=?', [$uid]);
    else a2_run('UPDATE users SET ph_ok_at=NOW() WHERE id=?', [$uid]);
    out(['ok' => 1]);
}
