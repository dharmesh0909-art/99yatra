<?php
/* 99yatra v7.8 — safety and trust:
   - SOS alerts during a trip: customer location, alert to the agency's CRM and to the admin, emergency contact on WhatsApp with the live trip link
   - Verified badge for agencies and drivers (set by the admin after checking documents)
   - Peak-day pricing for stays and tour packages, using each agency's own peak-time rules (surge_rules)
   - UPI payment details for stay and tour bookings (money goes straight to the agency)
   Uses the a2_* helpers from admin2_actions.php. */
if (!isset($db)) exit;

function sf_migrate() {
    global $db; $mark = __DIR__ . '/private/safety.v1';
    if (is_file($mark)) return;
    $add = function ($t, $c, $def) use ($db) {
        if (!a2_one("SHOW COLUMNS FROM `$t` LIKE ?", [$c])) $db->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def");
    };
    $add('agencies', 'verified', 'TINYINT NOT NULL DEFAULT 0');
    $add('agencies', 'verified_at', 'DATETIME NULL');
    $add('users', 'verified', 'TINYINT NOT NULL DEFAULT 0');
    $add('users', 'emergency_phone', 'VARCHAR(15) NULL');
    $db->exec("CREATE TABLE IF NOT EXISTS sos_alerts(id INT AUTO_INCREMENT PRIMARY KEY,booking_id INT NOT NULL,kind ENUM('trip','seat') NOT NULL DEFAULT 'trip',
        customer_id INT NOT NULL,agency_id INT NOT NULL,lat DECIMAL(10,7) NULL,lng DECIMAL(10,7) NULL,note VARCHAR(300) NULL,
        status ENUM('open','ack','resolved') NOT NULL DEFAULT 'open',ack_by INT NULL,ack_at DATETIME NULL,resolved_at DATETIME NULL,resolve_note VARCHAR(300) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(agency_id,status),INDEX(status))");
    @file_put_contents($mark, date('c'));
}
try { sf_migrate(); } catch (Throwable $e) { app_log('safety migrate: ' . $e->getMessage()); }

/* peak-day multiplier for a date, from the agency's own peak-time rules (only if the agency turned peak pricing on) */
function sf_peak($agency, $date) {
    if (!function_exists('surge_for')) return 1.0;
    try { return (float)surge_for((int)$agency, $date, '12:00'); } catch (Throwable $e) { return 1.0; }
}
function sf_mult_label($m) { return ($m > 1 ? 'Peak-day pricing' : 'Off-peak discount'); }
function sf_phone($p) { $p = preg_replace('/\D/', '', (string)$p); if (strlen($p) === 12 && substr($p, 0, 2) === '91') $p = substr($p, 2); return preg_match('/^[6-9]\d{9}$/', $p) ? $p : ''; }
function sf_staff_or_admin() {
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    if ($u['role'] === 'admin') { if (!a2_is_full($u) && !in_array('bookings', a2_perm_list($u), true)) fail('Your admin role does not include this section.', 403); return $u; }
    if (in_array($u['role'], ['owner', 'manager'], true) && $u['agency_id']) return $u;
    fail('Not allowed.', 403);
}
function sf_alert_scope($u) { return $u['role'] === 'admin' ? ['1=1', []] : ['s.agency_id=?', [$u['agency_id']]]; }

switch ($a) {
  /* ---------- customer: emergency contact + SOS ---------- */
  case 'sos_contact':
    $u = a2_me(); if (!$u || $u['role'] !== 'customer') fail('Please log in.', 401);
    if (array_key_exists('phone', $in)) {
        $p = sf_phone($in['phone']); if ($in['phone'] !== '' && !$p) fail('Enter a 10-digit Indian mobile number.');
        a2_run('UPDATE users SET emergency_phone=? WHERE id=?', [$p ?: null, $u['id']]);
    }
    out(['phone' => (string)(a2_one('SELECT emergency_phone FROM users WHERE id=?', [$u['id']])['emergency_phone'] ?? '')]);

  case 'sos_raise':
    $u = a2_me(); if (!$u || $u['role'] !== 'customer') fail('Please log in.', 401);
    $kind = ($in['kind'] ?? 'trip') === 'seat' ? 'seat' : 'trip'; $id = a2_i('id');
    if ($kind === 'trip') {
        $b = a2_one("SELECT id,agency_id,status,share_token FROM bookings WHERE id=? AND customer_id=?", [$id, $u['id']]);
        if (!$b) fail('Trip not found.', 404);
        if (!$b['share_token']) { $b['share_token'] = bin2hex(random_bytes(8)); a2_run('UPDATE bookings SET share_token=? WHERE id=?', [$b['share_token'], $b['id']]); }
    } else {
        $b = a2_one("SELECT id,agency_id,status FROM seat_bookings WHERE id=? AND customer_id=?", [$id, $u['id']]);
        if (!$b) fail('Booking not found.', 404); $b['share_token'] = null;
    }
    $lat = isset($in['lat']) && is_numeric($in['lat']) ? max(-90, min(90, (float)$in['lat'])) : null;
    $lng = isset($in['lng']) && is_numeric($in['lng']) ? max(-180, min(180, (float)$in['lng'])) : null;
    $recent = a2_one("SELECT id FROM sos_alerts WHERE booking_id=? AND kind=? AND status<>'resolved' AND created_at>NOW()-INTERVAL 10 MINUTE", [$b['id'], $kind]);
    if ($recent) { if ($lat !== null) a2_run('UPDATE sos_alerts SET lat=?,lng=? WHERE id=?', [$lat, $lng, $recent['id']]); $sid = (int)$recent['id']; }
    else {
        a2_run('INSERT INTO sos_alerts(booking_id,kind,customer_id,agency_id,lat,lng,note) VALUES(?,?,?,?,?,?,?)', [$b['id'], $kind, $u['id'], $b['agency_id'], $lat, $lng, a2_s('note', 300)]);
        $sid = (int)$db->lastInsertId();
    }
    $ag = a2_one('SELECT COALESCE(brand,name) name,control_phone,pub_phone FROM agencies WHERE id=?', [$b['agency_id']]);
    $ec = a2_one('SELECT emergency_phone FROM users WHERE id=?', [$u['id']]);
    out(['ok' => 1, 'id' => $sid, 'token' => $b['share_token'], 'agency' => $ag['name'] ?? '', 'helpline' => $ag['control_phone'] ?: ($ag['pub_phone'] ?? ''),
         'emergency_phone' => $ec['emergency_phone'] ?? '']);

  case 'sos_mine':
    $u = a2_me(); if (!$u || $u['role'] !== 'customer') fail('Please log in.', 401);
    out(a2_rows("SELECT id,booking_id,kind,status,created_at,ack_at,resolved_at FROM sos_alerts WHERE customer_id=? AND created_at>NOW()-INTERVAL 2 DAY ORDER BY id DESC", [$u['id']]));

  /* ---------- agency staff and admin ---------- */
  case 'sos_count':
    $u = sf_staff_or_admin(); [$w, $p] = sf_alert_scope($u);
    out(['open' => (int)a2_one("SELECT COUNT(*) c FROM sos_alerts s WHERE $w AND s.status='open'", $p)['c']]);

  case 'sos_list':
    $u = sf_staff_or_admin(); [$w, $p] = sf_alert_scope($u);
    $st = in_array($in['status'] ?? '', ['open', 'ack', 'resolved'], true) ? $in['status'] : null;
    if ($st) { $w .= ' AND s.status=?'; $p[] = $st; }
    out(a2_rows("SELECT s.*,c.name customer,c.phone cphone,c.emergency_phone,COALESCE(a.brand,a.name) agency,a.control_phone,
        b.from_city,b.to_city,b.trip_date,b.pickup_time,v.name vehicle,v.plate,d.name driver,d.phone dphone,d.lat dlat,d.lng dlng
        FROM sos_alerts s JOIN users c ON c.id=s.customer_id JOIN agencies a ON a.id=s.agency_id
        LEFT JOIN bookings b ON s.kind='trip' AND b.id=s.booking_id LEFT JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN users d ON d.id=b.driver_id
        WHERE $w ORDER BY s.status='open' DESC, s.id DESC LIMIT 100", $p));

  case 'sos_ack': case 'sos_resolve':
    $u = sf_staff_or_admin(); [$w, $p] = sf_alert_scope($u); $id = a2_i('id');
    $s = a2_one("SELECT s.id,s.status FROM sos_alerts s WHERE s.id=? AND $w", array_merge([$id], $p)); if (!$s) fail('Alert not found.', 404);
    if ($a === 'sos_ack') a2_run("UPDATE sos_alerts SET status='ack',ack_by=?,ack_at=NOW() WHERE id=? AND status='open'", [$u['id'], $id]);
    else { $n = a2_s('note', 300); if ($n === '') fail('Write what happened and how it was handled.');
        a2_run("UPDATE sos_alerts SET status='resolved',resolved_at=NOW(),resolve_note=?,ack_by=COALESCE(ack_by,?),ack_at=COALESCE(ack_at,NOW()) WHERE id=?", [$n, $u['id'], $id]); }
    out(['ok' => 1]);

  /* ---------- verified badge (admin) ---------- */
  case 'vf_list':
    a2_need_admin('agencies');
    $q = '%' . a2_s('q', 60) . '%';
    out(['agencies' => a2_rows("SELECT a.id,COALESCE(a.brand,a.name) name,a.city,a.gstin,a.verified,a.verified_at,a.demo,(SELECT COUNT(*) FROM users d WHERE d.agency_id=a.id AND d.role='driver') drivers
              FROM agencies a WHERE a.status='active' AND (a.name LIKE ? OR a.brand LIKE ? OR a.city LIKE ?) ORDER BY a.verified, a.id DESC LIMIT 200", [$q, $q, $q]),
         'drivers' => a2_rows("SELECT d.id,d.name,d.phone,d.verified,COALESCE(a.brand,a.name) agency FROM users d JOIN agencies a ON a.id=d.agency_id
              WHERE d.role='driver' AND d.status='active' AND (d.name LIKE ? OR a.name LIKE ?) ORDER BY d.verified, d.id DESC LIMIT 300", [$q, $q])]);

  case 'vf_set':
    a2_need_admin('agencies'); $on = !empty($in['on']) ? 1 : 0; $id = a2_i('id');
    if (($in['type'] ?? '') === 'driver') a2_run("UPDATE users SET verified=? WHERE id=? AND role='driver'", [$on, $id]);
    else a2_run('UPDATE agencies SET verified=?,verified_at=IF(?=1,NOW(),NULL) WHERE id=?', [$on, $on, $id]);
    out(['ok' => 1]);

  /* ---------- UPI details for stay and tour bookings ---------- */
  case 'bk_payinfo':
    $u = a2_me(); if (!$u || $u['role'] !== 'customer') fail('Please log in.', 401);
    $t = ($in['type'] ?? '') === 'tour' ? 'tour' : 'stay';
    $b = $t === 'tour'
        ? a2_one('SELECT b.id,b.total amount,b.paid_amt,b.status,b.agency_id,t.title what FROM tour_bookings b JOIN tours t ON t.id=b.tour_id WHERE b.id=? AND b.customer_id=?', [a2_i('id'), $u['id']])
        : a2_one('SELECT b.id,b.amount,b.paid_amt,b.status,b.agency_id,s.name what FROM stay_bookings b JOIN stays s ON s.id=b.stay_id WHERE b.id=? AND b.customer_id=?', [a2_i('id'), $u['id']]);
    if (!$b) fail('Booking not found.', 404);
    $ag = a2_one('SELECT COALESCE(brand,name) name,upi_id,wa_phone,pub_phone,verified FROM agencies WHERE id=?', [$b['agency_id']]);
    $ok = in_array($b['status'], ['confirmed', 'checked_in', 'completed'], true);
    out(['amount' => (int)$b['amount'], 'due' => max(0, (int)$b['amount'] - (int)($b['paid_amt'] ?? 0)), 'what' => $b['what'], 'agency' => $ag['name'] ?? '',
         'upi' => $ok ? ($ag['upi_id'] ?? '') : '', 'wa' => $ok ? sf_phone($ag['wa_phone'] ?: $ag['pub_phone']) : '', 'verified' => (int)($ag['verified'] ?? 0), 'confirmed' => $ok ? 1 : 0]);
}
