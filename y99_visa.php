<?php
/* 99yatra.in v9.7 — Visa & passport consultants: services (country, visa type, fees, days, documents), enquiries with a step tracker.
   We never store passport scans: documents go to the consultant directly; here only a checklist of what was received. Required from y99_hub.php. */
function y99_migrate9() {
    global $db; $mark = __DIR__ . '/private/y99.v9'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_vserv(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'visa', country VARCHAR(60) NOT NULL, vtype VARCHAR(60) NOT NULL, fee INT NOT NULL DEFAULT 0, govt_fee INT NOT NULL DEFAULT 0, days VARCHAR(30) NULL, docs VARCHAR(1500) NULL, note VARCHAR(500) NULL, active TINYINT NOT NULL DEFAULT 1, INDEX(country), INDEX(agency_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_vapp(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, user_id INT NOT NULL, serv_id INT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(20) NOT NULL, country VARCHAR(60) NOT NULL, vtype VARCHAR(60) NOT NULL, travel_date DATE NULL, people INT NOT NULL DEFAULT 1, note VARCHAR(500) NULL, status VARCHAR(12) NOT NULL DEFAULT 'enquiry', checklist TEXT NULL, cnote VARCHAR(500) NULL, created DATETIME NOT NULL, updated DATETIME NULL, INDEX(agency_id,status), INDEX(user_id))");
    @file_put_contents($mark, date('c'));
}
y99_migrate9();
require_once __DIR__ . '/y99_verify.php';   // v10 manual WhatsApp verify / reset
const Y99_VSTEPS = ['enquiry' => 'Enquiry', 'docs' => 'Collecting documents', 'appointment' => 'Appointment / biometrics', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected', 'delivered' => 'Passport / visa delivered', 'cancelled' => 'Cancelled'];
function y99_visa_partner() { $u = y99_partner(); if (!y99_has($u['agency_id'], 'visa')) fail('Turn on "Visa & passport consultant" in 🧭 Business type first.'); return $u; }

switch ($a) {
case 'vs_mine':
    $u = y99_visa_partner(); out(['list' => a2_rows('SELECT * FROM y99_vserv WHERE agency_id=? ORDER BY kind,country,vtype', [(int)$u['agency_id']]), 'steps' => Y99_VSTEPS]);

case 'vs_save':
    $u = y99_visa_partner(); $ag = (int)$u['agency_id'];
    if (!empty($in['del'])) { a2_run('DELETE FROM y99_vserv WHERE id=? AND agency_id=?', [a2_i('del'), $ag]); out(['ok' => 1]); }
    $k = in_array($in['kind'] ?? '', ['visa', 'passport', 'other'], true) ? $in['kind'] : 'visa';
    $c = a2_s('country', 60); $t = a2_s('vtype', 60); if ($c === '' || $t === '') fail($k === 'passport' ? 'Write "India" and the service (fresh / renewal / tatkal).' : 'Write the country and the visa type.');
    $v = [$k, $c, $t, max(0, a2_i('fee')), max(0, a2_i('govt_fee')), a2_s('days', 30), a2_s('docs', 1500), a2_s('note', 500), !empty($in['active']) ? 1 : 0];
    if (a2_i('id')) a2_run('UPDATE y99_vserv SET kind=?,country=?,vtype=?,fee=?,govt_fee=?,days=?,docs=?,note=?,active=? WHERE id=? AND agency_id=?', array_merge($v, [a2_i('id'), $ag]));
    else { if ((int)a2_one('SELECT COUNT(*) n FROM y99_vserv WHERE agency_id=?', [$ag])['n'] >= 200) fail('Up to 200 services.'); a2_run('INSERT INTO y99_vserv(kind,country,vtype,fee,govt_fee,days,docs,note,active,agency_id) VALUES(?,?,?,?,?,?,?,?,?,?)', array_merge($v, [$ag])); }
    out(['ok' => 1]);

case 'vapp_list':
    $u = y99_visa_partner(); out(['steps' => Y99_VSTEPS, 'list' => a2_rows("SELECT * FROM y99_vapp WHERE agency_id=? AND (status NOT IN('delivered','rejected','cancelled') OR updated>NOW()-INTERVAL 60 DAY) ORDER BY FIELD(status,'enquiry','docs','appointment','submitted','approved','delivered','rejected','cancelled'),id DESC LIMIT 300", [(int)$u['agency_id']])]);

case 'vapp_set':
    $u = y99_visa_partner(); $r = a2_one('SELECT * FROM y99_vapp WHERE id=? AND agency_id=?', [a2_i('id'), (int)$u['agency_id']]); if (!$r) fail('Not found.', 404);
    $st = isset(Y99_VSTEPS[$in['status'] ?? '']) ? $in['status'] : $r['status'];
    $cl = []; foreach (array_slice((array)($in['checklist'] ?? []), 0, 30) as $d => $ok) $cl[mb_substr((string)$d, 0, 80)] = $ok ? 1 : 0;
    a2_run('UPDATE y99_vapp SET status=?,checklist=?,cnote=?,updated=NOW() WHERE id=?', [$st, json_encode($cl, JSON_UNESCAPED_UNICODE), a2_s('cnote', 500), $r['id']]);
    if ($st !== $r['status']) y99_note($r['user_id'], $r['country'] . ' ' . $r['vtype'] . ': ' . Y99_VSTEPS[$st] . '.', 'index.html#account');
    out(['ok' => 1]);

case 'vs_public':
    $w = "s.active=1 AND a.status='active' AND FIND_IN_SET('visa',a.types)"; $p = [];
    if (($c = trim((string)($_GET['country'] ?? ''))) !== '') { $w .= ' AND (s.country LIKE ? OR s.vtype LIKE ?)'; $l = '%' . mb_substr($c, 0, 60) . '%'; array_push($p, $l, $l); }
    if (in_array($_GET['kind'] ?? '', ['visa', 'passport', 'other'], true)) { $w .= ' AND s.kind=?'; $p[] = $_GET['kind']; }
    if (($ci = trim((string)($_GET['city'] ?? ''))) !== '') { $w .= ' AND a.city LIKE ?'; $p[] = '%' . mb_substr($ci, 0, 60) . '%'; }
    out(['countries' => array_column(a2_rows("SELECT DISTINCT s.country FROM y99_vserv s JOIN agencies a ON a.id=s.agency_id WHERE s.active=1 AND a.status='active' ORDER BY s.country LIMIT 200"), 'country'),
         'list' => a2_rows("SELECT s.id,s.kind,s.country,s.vtype,s.fee,s.govt_fee,s.days,s.docs,s.note,COALESCE(a.brand,a.name) org,a.slug,a.city,a.verified FROM y99_vserv s JOIN agencies a ON a.id=s.agency_id WHERE $w ORDER BY a.verified DESC,s.fee LIMIT 200", $p)]);

case 'vapp_make':
    $u = need(); $s = a2_one("SELECT s.*,a.id ag FROM y99_vserv s JOIN agencies a ON a.id=s.agency_id AND a.status='active' WHERE s.id=? AND s.active=1", [a2_i('serv_id')]); if (!$s) fail('This service is not available.');
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_vapp WHERE user_id=? AND created>NOW()-INTERVAL 1 DAY', [$u['id']])['n'] >= 5) fail('Too many enquiries today.', 429);
    $td = a2_s('travel_date', 10); $td = preg_match('/^\d{4}-\d{2}-\d{2}$/', $td) ? $td : null;
    $note = a2_s('note', 500); if (preg_match('/\b[A-Z]\d{7}\b/i', $note)) fail('Do not write your passport number here. Share it with the consultant directly.');
    $cl = []; foreach (array_filter(array_map('trim', preg_split('/\r?\n|,/', (string)$s['docs']))) as $d) $cl[mb_substr($d, 0, 80)] = 0;
    a2_run('INSERT INTO y99_vapp(agency_id,user_id,serv_id,name,phone,country,vtype,travel_date,people,note,checklist,created,updated) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())',
        [$s['ag'], $u['id'], $s['id'], a2_s('name', 80) ?: $u['name'], preg_replace('/\D/', '', a2_s('phone', 20)) ?: $u['phone'], $s['country'], $s['vtype'], $td, max(1, min(20, a2_i('people') ?: 1)), $note, json_encode($cl, JSON_UNESCAPED_UNICODE)]);
    foreach (a2_rows("SELECT id FROM users WHERE agency_id=? AND role IN('owner','manager')", [$s['ag']]) as $o) y99_note($o['id'], 'New ' . $s['country'] . ' ' . $s['vtype'] . ' enquiry from ' . $u['name'] . '.', '');
    out(['ok' => 1]);

case 'my_visa':
    $u = need(); out(['steps' => Y99_VSTEPS, 'list' => a2_rows('SELECT v.id,v.country,v.vtype,v.status,v.checklist,v.cnote,v.travel_date,v.people,v.created,COALESCE(a.brand,a.name) org,a.pub_phone FROM y99_vapp v JOIN agencies a ON a.id=v.agency_id WHERE v.user_id=? ORDER BY v.id DESC LIMIT 30', [$u['id']])]);
}
