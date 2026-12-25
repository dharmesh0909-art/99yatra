<?php
/* 99yatra.in v9.2 — Travel Jobs + Networking (people & partners directory, connect, business tie-ups).
   Required at the end of y99_actions.php. */

function y99_migrate3() {
    global $db; static $done = false; if ($done) return; $done = true;
    $mark = __DIR__ . '/private/y99.v3'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_jobs(id INT AUTO_INCREMENT PRIMARY KEY, agency_id INT NOT NULL, posted_by INT NOT NULL, title VARCHAR(120) NOT NULL, role VARCHAR(30) NOT NULL, city VARCHAR(80) NOT NULL, sal_min INT NOT NULL DEFAULT 0, sal_max INT NOT NULL DEFAULT 0, sal_per VARCHAR(10) NOT NULL DEFAULT 'month', jtype VARCHAR(12) NOT NULL DEFAULT 'full', exp_min INT NOT NULL DEFAULT 0, descr TEXT NULL, openings INT NOT NULL DEFAULT 1, status VARCHAR(10) NOT NULL DEFAULT 'active', adm_ok TINYINT NOT NULL DEFAULT 0, created DATETIME NOT NULL, expires DATE NOT NULL, INDEX(status,adm_ok), INDEX(agency_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_apps(id INT AUTO_INCREMENT PRIMARY KEY, job_id INT NOT NULL, user_id INT NOT NULL, note VARCHAR(500) NULL, status VARCHAR(12) NOT NULL DEFAULT 'applied', created DATETIME NOT NULL, UNIQUE KEY(job_id,user_id), INDEX(user_id))");
    $q("CREATE TABLE IF NOT EXISTS y99_people(user_id INT PRIMARY KEY, headline VARCHAR(120) NULL, city VARCHAR(80) NULL, skills VARCHAR(300) NULL, langs VARCHAR(120) NULL, exp_years INT NOT NULL DEFAULT 0, about VARCHAR(1000) NULL, open_work TINYINT NOT NULL DEFAULT 0, listed TINYINT NOT NULL DEFAULT 1, updated DATETIME NULL)");
    $q("CREATE TABLE IF NOT EXISTS y99_conn(id INT AUTO_INCREMENT PRIMARY KEY, from_id INT NOT NULL, to_id INT NOT NULL, kind VARCHAR(8) NOT NULL DEFAULT 'connect', note VARCHAR(500) NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending', created DATETIME NOT NULL, UNIQUE KEY(from_id,to_id,kind), INDEX(to_id,status))");
    $q("INSERT IGNORE INTO y99_features(fkey,label,note,sort) VALUES('jobs','Post jobs','Partners post travel jobs (admin approves each job)',20),('tieup','Business tie-up requests','Partner-to-partner deals on the network',21)");
    @file_put_contents($mark, date('c'));
}
y99_migrate3();
require_once __DIR__ . '/y99_plus.php';   // v9.3

const Y99_JOB_ROLES = ['driver' => 'Driver', 'guide' => 'Tour guide', 'tour_manager' => 'Tour manager', 'hotel_staff' => 'Hotel / homestay staff', 'front_desk' => 'Front desk / reception', 'cook' => 'Cook / kitchen', 'housekeeping' => 'Housekeeping', 'ticketing' => 'Ticketing & reservations', 'sales' => 'Sales / marketing', 'accounts' => 'Accounts / office', 'mechanic' => 'Mechanic', 'other' => 'Other'];
const Y99_JOB_TYPES = ['full' => 'Full-time', 'part' => 'Part-time', 'contract' => 'Contract', 'seasonal' => 'Seasonal'];

function y99_pubname($uid) { $r = a2_one("SELECT u.name,u.role,COALESCE(a.brand,a.name) org FROM users u LEFT JOIN agencies a ON a.id=u.agency_id WHERE u.id=?", [(int)$uid]); return $r; }
function y99_connected($a, $b) { return (bool)a2_one("SELECT 1 x FROM y99_conn WHERE status='accepted' AND ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?))", [(int)$a, (int)$b, (int)$b, (int)$a]); }
function y99_job_out($j, $full = false) {
    $o = ['id' => (int)$j['id'], 'title' => $j['title'], 'role' => $j['role'], 'role_label' => Y99_JOB_ROLES[$j['role']] ?? $j['role'], 'city' => $j['city'],
        'sal_min' => (int)$j['sal_min'], 'sal_max' => (int)$j['sal_max'], 'sal_per' => $j['sal_per'], 'jtype' => Y99_JOB_TYPES[$j['jtype']] ?? $j['jtype'],
        'exp_min' => (int)$j['exp_min'], 'openings' => (int)$j['openings'], 'org' => $j['org'], 'org_slug' => $j['slug'], 'verified' => (int)$j['verified'], 'posted' => substr($j['created'], 0, 10)];
    if ($full) $o['descr'] = (string)$j['descr'];
    return $o;
}
const Y99_JOB_SQL = "SELECT j.*,COALESCE(a.brand,a.name) org,a.slug,a.verified FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id WHERE j.status='active' AND j.adm_ok=1 AND j.expires>=CURDATE() AND a.status='active'";

switch ($a) {
/* ================= JOBS ================= */
case 'jobs_list':
    $w = Y99_JOB_SQL; $p = [];
    if (($r = (string)($_GET['role'] ?? '')) !== '' && isset(Y99_JOB_ROLES[$r])) { $w .= ' AND j.role=?'; $p[] = $r; }
    if (($c = trim((string)($_GET['city'] ?? ''))) !== '') { $w .= ' AND j.city LIKE ?'; $p[] = '%' . mb_substr($c, 0, 60) . '%'; }
    if (($s = trim((string)($_GET['q'] ?? ''))) !== '') { $w .= ' AND (j.title LIKE ? OR j.descr LIKE ? OR a.name LIKE ? OR a.brand LIKE ?)'; $l = '%' . mb_substr($s, 0, 60) . '%'; array_push($p, $l, $l, $l, $l); }
    out(['roles' => Y99_JOB_ROLES, 'jobs' => array_map('y99_job_out', a2_rows($w . ' ORDER BY j.id DESC LIMIT 200', $p))]);

case 'job_get':
    $j = a2_one(Y99_JOB_SQL . ' AND j.id=?', [(int)($_GET['id'] ?? 0)]); if (!$j) fail('This job is closed or not found.', 404);
    $o = y99_job_out($j, true); $u = me();
    if ($u) { $ap = a2_one('SELECT status FROM y99_apps WHERE job_id=? AND user_id=?', [$j['id'], $u['id']]); $o['applied'] = $ap ? $ap['status'] : null; }
    out($o);

/* public feed for threadline.in and other job sites */
case 'jobs_feed':
    header('Access-Control-Allow-Origin: *');
    out(['source' => '99yatra.in', 'jobs' => array_map(function ($j) { $o = y99_job_out($j); $o['url'] = SITE_URL . '/job/' . $j['id']; return $o; }, a2_rows(Y99_JOB_SQL . ' ORDER BY j.id DESC LIMIT 500'))]);

case 'job_apply':
    $u = need(); $j = a2_one(Y99_JOB_SQL . ' AND j.id=?', [a2_i('job_id')]); if (!$j) fail('This job is closed.', 404);
    if ((int)$u['agency_id'] === (int)$j['agency_id']) fail('You cannot apply to your own job.');
    if ((int)(a2_one('SELECT COUNT(*) n FROM y99_apps WHERE user_id=? AND created>NOW()-INTERVAL 1 DAY', [$u['id']])['n']) >= 20) fail('Too many applications today. Try tomorrow.', 429);
    try { a2_run('INSERT INTO y99_apps(job_id,user_id,note,created) VALUES(?,?,?,NOW())', [$j['id'], $u['id'], a2_s('note', 500)]); } catch (Exception $e) { fail('You have already applied to this job.'); }
    out(['ok' => 1]);

case 'my_apps':
    $u = need(); out(a2_rows("SELECT p.id,p.status,p.created,j.id job_id,j.title,j.city,COALESCE(a.brand,a.name) org FROM y99_apps p JOIN y99_jobs j ON j.id=p.job_id JOIN agencies a ON a.id=j.agency_id WHERE p.user_id=? ORDER BY p.id DESC LIMIT 100", [$u['id']]));

case 'job_mine':
    $u = y99_partner();
    out(['roles' => Y99_JOB_ROLES, 'types' => Y99_JOB_TYPES, 'jobs' => a2_rows('SELECT j.*,(SELECT COUNT(*) FROM y99_apps p WHERE p.job_id=j.id) apps FROM y99_jobs j WHERE j.agency_id=? ORDER BY j.id DESC LIMIT 200', [(int)$u['agency_id']])]);

case 'job_save':
    $u = y99_partner(); y99_gate('jobs', $u); $ag = (int)$u['agency_id']; $id = a2_i('id');
    $t = a2_s('title', 120); $role = (string)($in['role'] ?? ''); $city = a2_s('city', 80);
    if (mb_strlen($t) < 4) fail('Write a job title.'); if (!isset(Y99_JOB_ROLES[$role])) fail('Choose the kind of job.'); if ($city === '') fail('Write the city.');
    $mn = max(0, min(10000000, a2_i('sal_min'))); $mx = max(0, min(10000000, a2_i('sal_max'))); if ($mx && $mx < $mn) fail('Maximum salary is less than minimum.');
    $per = in_array($in['sal_per'] ?? '', ['month', 'day', 'trip'], true) ? $in['sal_per'] : 'month'; $jt = isset(Y99_JOB_TYPES[$in['jtype'] ?? '']) ? $in['jtype'] : 'full';
    $vals = [$t, $role, $city, $mn, $mx, $per, $jt, max(0, min(40, a2_i('exp_min'))), mb_substr(strip_tags((string)($in['descr'] ?? '')), 0, 3000), max(1, min(500, a2_i('openings') ?: 1))];
    if ($id) {
        if (!a2_one('SELECT id FROM y99_jobs WHERE id=? AND agency_id=?', [$id, $ag])) fail('Not your job.', 403);
        a2_run('UPDATE y99_jobs SET title=?,role=?,city=?,sal_min=?,sal_max=?,sal_per=?,jtype=?,exp_min=?,descr=?,openings=?,adm_ok=0 WHERE id=?', array_merge($vals, [$id]));
    } else {
        if ((int)a2_one("SELECT COUNT(*) n FROM y99_jobs WHERE agency_id=? AND status='active'", [$ag])['n'] >= 30) fail('Up to 30 open jobs. Close an old one first.');
        a2_run("INSERT INTO y99_jobs(title,role,city,sal_min,sal_max,sal_per,jtype,exp_min,descr,openings,agency_id,posted_by,status,adm_ok,created,expires) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'active',0,NOW(),CURDATE()+INTERVAL 45 DAY)", array_merge($vals, [$ag, $u['id']]));
    }
    out(['ok' => 1, 'note' => 'Saved. It shows on 99yatra.in after admin approval.']);

case 'job_close':
    $u = y99_partner(); a2_run("UPDATE y99_jobs SET status=? WHERE id=? AND agency_id=?", [!empty($in['open']) ? 'active' : 'closed', a2_i('id'), (int)$u['agency_id']]);
    if (!empty($in['open'])) a2_run('UPDATE y99_jobs SET expires=CURDATE()+INTERVAL 45 DAY WHERE id=? AND agency_id=?', [a2_i('id'), (int)$u['agency_id']]);
    out(['ok' => 1]);

case 'job_apps':
    $u = y99_partner(); $j = a2_one('SELECT id,title FROM y99_jobs WHERE id=? AND agency_id=?', [(int)($_GET['id'] ?? 0), (int)$u['agency_id']]); if (!$j) fail('Not your job.', 403);
    out(['job' => $j, 'apps' => a2_rows('SELECT p.id,p.status,p.note,p.created,u.name,u.phone,y.headline,y.city,y.skills,y.exp_years,y.langs FROM y99_apps p JOIN users u ON u.id=p.user_id LEFT JOIN y99_people y ON y.user_id=p.user_id WHERE p.job_id=? ORDER BY p.id DESC', [$j['id']])]);

case 'job_app_set':
    $u = y99_partner(); $st = in_array($in['status'] ?? '', ['shortlisted', 'rejected', 'hired', 'applied'], true) ? $in['status'] : fail('Bad status.');
    if (!a2_one('SELECT p.id FROM y99_apps p JOIN y99_jobs j ON j.id=p.job_id WHERE p.id=? AND j.agency_id=?', [a2_i('id'), (int)$u['agency_id']])) fail('Not your applicant.', 403);
    a2_run('UPDATE y99_apps SET status=? WHERE id=?', [$st, a2_i('id')]); out(['ok' => 1]);

/* ================= NETWORKING ================= */
case 'people_list':
    $w = "SELECT u.id,u.name,u.role,u.verified,COALESCE(a.brand,a.name) org,a.slug,a.city acity,a.verified averified,y.headline,y.city,y.skills,y.langs,y.exp_years,y.open_work FROM users u LEFT JOIN agencies a ON a.id=u.agency_id LEFT JOIN y99_people y ON y.user_id=u.id WHERE u.status='active' AND u.role IN('owner','manager','driver','customer') AND COALESCE(y.listed,1)=1 AND (u.role<>'customer' OR y.user_id IS NOT NULL)";
    $p = [];
    $k = (string)($_GET['kind'] ?? '');
    if ($k === 'business') $w .= " AND u.role IN('owner','manager')"; elseif ($k === 'driver') $w .= " AND u.role='driver'"; elseif ($k === 'work') $w .= ' AND y.open_work=1'; elseif ($k === 'traveller') $w .= " AND u.role='customer'";
    if (($c = trim((string)($_GET['city'] ?? ''))) !== '') { $w .= ' AND (y.city LIKE ? OR a.city LIKE ?)'; $l = '%' . mb_substr($c, 0, 60) . '%'; array_push($p, $l, $l); }
    if (($s = trim((string)($_GET['q'] ?? ''))) !== '') { $w .= ' AND (u.name LIKE ? OR a.brand LIKE ? OR a.name LIKE ? OR y.headline LIKE ? OR y.skills LIKE ?)'; $l = '%' . mb_substr($s, 0, 60) . '%'; array_push($p, $l, $l, $l, $l, $l); }
    $me = me(); $rows = a2_rows($w . ' ORDER BY (y.updated IS NULL), y.updated DESC, u.id DESC LIMIT 120', $p);
    out(array_map(function ($r) use ($me) {
        $st = null; if ($me && (int)$me['id'] !== (int)$r['id']) { $c = a2_one("SELECT status,from_id FROM y99_conn WHERE kind='connect' AND ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?)) LIMIT 1", [$me['id'], $r['id'], $r['id'], $me['id']]); $st = $c ? ($c['status'] === 'pending' ? ((int)$c['from_id'] === (int)$me['id'] ? 'sent' : 'received') : $c['status']) : 'none'; }
        return ['id' => (int)$r['id'], 'name' => $r['name'], 'role' => $r['role'], 'org' => in_array($r['role'], ['owner', 'manager'], true) ? $r['org'] : null, 'slug' => in_array($r['role'], ['owner', 'manager'], true) ? $r['slug'] : null, 'verified' => (int)($r['averified'] ?: $r['verified']),
            'headline' => $r['headline'], 'city' => $r['city'] ?: $r['acity'], 'skills' => $r['skills'], 'langs' => $r['langs'], 'exp_years' => (int)$r['exp_years'], 'open_work' => (int)$r['open_work'], 'me' => $me && (int)$me['id'] === (int)$r['id'], 'conn' => $st];
    }, $rows));

case 'people_me':
    $u = need(); $p = a2_one('SELECT * FROM y99_people WHERE user_id=?', [$u['id']]) ?: ['headline' => '', 'city' => '', 'skills' => '', 'langs' => '', 'exp_years' => 0, 'about' => '', 'open_work' => 0, 'listed' => 1];
    out(['profile' => $p, 'name' => $u['name'], 'role' => $u['role']]);

case 'people_save':
    $u = need();
    $g = in_array($in['gender'] ?? '', ['female', 'male', 'other'], true) ? $in['gender'] : null;
    a2_run('REPLACE INTO y99_people(user_id,headline,city,skills,langs,exp_years,about,open_work,listed,gender,updated) VALUES(?,?,?,?,?,?,?,?,?,?,NOW())',
        [$u['id'], a2_s('headline', 120), a2_s('city', 80), a2_s('skills', 300), a2_s('langs', 120), max(0, min(60, a2_i('exp_years'))), a2_s('about', 1000), !empty($in['open_work']) ? 1 : 0, !empty($in['listed']) ? 1 : 0, $g]);
    out(['ok' => 1]);

case 'conn_send':
    $u = need(); $to = a2_i('to_id'); $kind = ($in['kind'] ?? '') === 'tieup' ? 'tieup' : 'connect';
    if ($to === (int)$u['id'] || !a2_one("SELECT id FROM users WHERE id=? AND status='active'", [$to])) fail('Choose a person.');
    if ($kind === 'tieup') { if (!in_array($u['role'], ['owner', 'manager'], true)) fail('Business tie-ups are for partner accounts.', 403); y99_gate('tieup', $u); if (!a2_one("SELECT id FROM users WHERE id=? AND role IN('owner','manager')", [$to])) fail('Tie-ups are between businesses.'); }
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_conn WHERE from_id=? AND created>NOW()-INTERVAL 1 DAY', [$u['id']])['n'] >= 40) fail('Too many requests today. Try tomorrow.', 429);
    if (a2_one('SELECT id FROM y99_conn WHERE kind=? AND from_id=? AND to_id=? ', [$kind, $to, $u['id']])) { a2_run("UPDATE y99_conn SET status='accepted' WHERE kind=? AND from_id=? AND to_id=?", [$kind, $to, $u['id']]); out(['ok' => 1, 'accepted' => 1]); }
    try { a2_run('INSERT INTO y99_conn(from_id,to_id,kind,note,created) VALUES(?,?,?,?,NOW())', [$u['id'], $to, $kind, a2_s('note', 500)]); } catch (Exception $e) { fail('Request already sent.'); }
    out(['ok' => 1]);

case 'conn_list':
    $u = need(); $id = (int)$u['id'];
    $q = "SELECT c.id,c.kind,c.note,c.status,c.created,c.from_id,c.to_id,u.id uid,u.name,u.role,u.phone,COALESCE(a.brand,a.name) org FROM y99_conn c JOIN users u ON u.id=IF(c.from_id=?,c.to_id,c.from_id) LEFT JOIN agencies a ON a.id=u.agency_id WHERE (c.from_id=? OR c.to_id=?) AND c.status<>'declined' ORDER BY c.id DESC LIMIT 300";
    out(array_map(function ($r) use ($id) {
        $r['dir'] = (int)$r['from_id'] === $id ? 'out' : 'in';
        if ($r['status'] !== 'accepted') unset($r['phone']);   // numbers are shared only after both agree
        if (!in_array($r['role'], ['owner', 'manager'], true)) $r['org'] = null;
        unset($r['from_id'], $r['to_id']); return $r;
    }, a2_rows($q, [$id, $id, $id])));

case 'conn_set':
    $u = need(); $st = !empty($in['accept']) ? 'accepted' : 'declined';
    if (!a2_run("UPDATE y99_conn SET status=? WHERE id=? AND to_id=? AND status='pending'", [$st, a2_i('id'), (int)$u['id']])) fail('Request not found.');
    out(['ok' => 1]);

case 'conn_del':
    $u = need(); a2_run('DELETE FROM y99_conn WHERE id=? AND (from_id=? OR to_id=?)', [a2_i('id'), (int)$u['id'], (int)$u['id']]); out(['ok' => 1]);
}
