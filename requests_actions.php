<?php
/* 99yatra v8.1 — travel requests: when a search finds nothing (or the customer wants a quote), they send a request.
   The admin sees every request; agency owners and managers see requests for their city and can call, quote and close them. */
if (!isset($db)) exit;

function rq_migrate() {
    global $db; $mark = __DIR__ . '/private/requests.v1';
    if (is_file($mark)) return;
    $db->exec("CREATE TABLE IF NOT EXISTS trip_requests(id INT AUTO_INCREMENT PRIMARY KEY,kind ENUM('cab','stay','tour','seat','other') NOT NULL DEFAULT 'cab',
        name VARCHAR(80) NOT NULL,phone VARCHAR(15) NOT NULL,customer_id INT NULL,from_city VARCHAR(80) NULL,to_city VARCHAR(80) NULL,
        trip_date DATE NULL,trip_time VARCHAR(5) NULL,end_date DATE NULL,people INT NULL,service VARCHAR(30) NULL,budget VARCHAR(40) NULL,note VARCHAR(500) NULL,
        status ENUM('new','contacted','booked','closed') NOT NULL DEFAULT 'new',agency_id INT NULL,handled_by INT NULL,staff_note VARCHAR(300) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL,INDEX(status),INDEX(from_city),INDEX(created_at)) DEFAULT CHARSET=utf8mb4");
    @file_put_contents($mark, date('c'));
}
try { rq_migrate(); } catch (Throwable $e) { app_log('requests migrate: ' . $e->getMessage()); }

function rq_staff() {
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    if ($u['role'] === 'admin') { if (!a2_is_full($u) && !in_array('bookings', a2_perm_list($u), true)) fail('Your admin role does not include this section.', 403); return $u; }
    if (in_array($u['role'], ['owner', 'manager'], true) && $u['agency_id']) return $u;
    fail('Not allowed.', 403);
}
function rq_scope($u) {
    if ($u['role'] === 'admin') return ['1=1', []];
    $c = a2_one('SELECT city FROM agencies WHERE id=?', [$u['agency_id']])['city'] ?? '';
    return ["(r.agency_id=? OR (r.agency_id IS NULL AND (r.from_city LIKE ? OR r.to_city LIKE ?)))", [$u['agency_id'], '%' . $c . '%', '%' . $c . '%']];
}
function rq_date($k) { $v = a2_s($k, 10); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null; }

switch ($a) {
  case 'req_create':
    if (!empty($in['website'])) out(['ok' => 1]);   /* bot trap */
    $_SESSION['rq'] = ($_SESSION['rq'] ?? 0) + 1; if ($_SESSION['rq'] > 6) fail('You have sent several requests already. We will call you soon.', 429);
    $name = a2_s('name', 80); $ph = preg_replace('/\D/', '', (string)($in['phone'] ?? '')); if (strlen($ph) === 12 && str_starts_with($ph, '91')) $ph = substr($ph, 2);
    if (mb_strlen($name) < 2) fail('Please write your name.');
    $ph = ph_norm($ph); if (!ph_ok($ph)) fail('Please enter a valid mobile number.');
    $kind = in_array($in['kind'] ?? '', ['cab', 'stay', 'tour', 'seat', 'other'], true) ? $in['kind'] : 'cab';
    $from = a2_s('from', 80); if ($from === '') fail($kind === 'stay' ? 'Where do you want to stay?' : 'Where does the trip start?');
    $me = a2_me();
    a2_run('INSERT INTO trip_requests(kind,name,phone,customer_id,from_city,to_city,trip_date,trip_time,end_date,people,service,budget,note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$kind, $name, $ph, $me && $me['role'] === 'customer' ? $me['id'] : null, $from, a2_s('to', 80) ?: null, rq_date('date'), preg_match('/^\d{2}:\d{2}$/', (string)($in['time'] ?? '')) ? $in['time'] : null,
         rq_date('end'), max(0, min(500, (int)($in['people'] ?? 0))) ?: null, a2_s('service', 30) ?: null, a2_s('budget', 40) ?: null, a2_s('note', 500) ?: null]);
    out(['ok' => 1, 'id' => (int)$db->lastInsertId()]);

  case 'req_count':
    $u = rq_staff(); [$w, $p] = rq_scope($u);
    out(['new' => (int)a2_one("SELECT COUNT(*) c FROM trip_requests r WHERE $w AND r.status='new'", $p)['c']]);

  case 'req_list':
    $u = rq_staff(); [$w, $p] = rq_scope($u);
    $st = in_array($in['status'] ?? ($_GET['status'] ?? ''), ['new', 'contacted', 'booked', 'closed'], true) ? ($in['status'] ?? $_GET['status']) : null;
    if ($st) { $w .= ' AND r.status=?'; $p[] = $st; }
    out(a2_rows("SELECT r.*,COALESCE(a.brand,a.name) agency FROM trip_requests r LEFT JOIN agencies a ON a.id=r.agency_id WHERE $w ORDER BY r.status='new' DESC,r.id DESC LIMIT 200", $p));

  case 'req_set':
    $u = rq_staff(); [$w, $p] = rq_scope($u); $id = a2_i('id');
    $r = a2_one("SELECT r.id,r.agency_id FROM trip_requests r WHERE r.id=? AND $w", array_merge([$id], $p)); if (!$r) fail('Request not found.', 404);
    $st = in_array($in['status'] ?? '', ['new', 'contacted', 'booked', 'closed'], true) ? $in['status'] : 'contacted';
    $ag = $u['role'] === 'admin' ? $r['agency_id'] : ($r['agency_id'] ?: $u['agency_id']);
    if ($u['role'] !== 'admin' && $r['agency_id'] && (int)$r['agency_id'] !== (int)$u['agency_id']) fail('Another agency is already handling this request.', 409);
    a2_run('UPDATE trip_requests SET status=?,agency_id=?,handled_by=?,staff_note=COALESCE(?,staff_note),updated_at=NOW() WHERE id=?', [$st, $ag, $u['id'], a2_s('note', 300) ?: null, $id]);
    out(['ok' => 1]);
}
