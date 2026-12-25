<?php
/* 99yatra v8.2 — invite links for onboarding agencies and hosts.
   The admin makes one link per WhatsApp group, person or event (e.g. "Indore taxi owners group").
   The agency registers itself through the link, so the data is its own; the admin sees clicks and sign-ups per link. */
if (!isset($db)) exit;

function inv_migrate() {
    global $db; $mark = __DIR__ . '/private/invites.v1';
    if (is_file($mark)) return;
    $db->exec("CREATE TABLE IF NOT EXISTS invites(id INT AUTO_INCREMENT PRIMARY KEY,code VARCHAR(12) NOT NULL UNIQUE,label VARCHAR(100) NOT NULL,
        channel ENUM('group','personal','event','social','other') NOT NULL DEFAULT 'group',city VARCHAR(60) NULL,target ENUM('partner','host') NOT NULL DEFAULT 'partner',
        clicks INT NOT NULL DEFAULT 0,active TINYINT NOT NULL DEFAULT 1,created_by INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) DEFAULT CHARSET=utf8mb4");
    if (!a2_one("SHOW COLUMNS FROM agencies LIKE 'invite_code'")) $db->exec("ALTER TABLE agencies ADD COLUMN invite_code VARCHAR(12) NULL, ADD INDEX(invite_code)");
    @file_put_contents($mark, date('c'));
}
try { inv_migrate(); } catch (Throwable $e) { app_log('invites migrate: ' . $e->getMessage()); }

function inv_code($c) { $c = preg_replace('/[^a-z0-9]/', '', strtolower((string)$c)); return (strlen($c) >= 4 && strlen($c) <= 12) ? $c : ''; }
/* called by partner_register after a new agency is created */
function inv_attach($agency_id, $code) {
    $c = inv_code($code); if (!$c) return;
    try { if (a2_one('SELECT id FROM invites WHERE code=?', [$c])) a2_run('UPDATE agencies SET invite_code=? WHERE id=?', [$c, (int)$agency_id]); } catch (Throwable $e) {}
}

switch ($a) {
  case 'inv_hit':   /* public: count one click per browser session */
    $c = inv_code($in['code'] ?? ($_GET['code'] ?? ''));
    if ($c && empty($_SESSION['inv_' . $c])) { $_SESSION['inv_' . $c] = 1; a2_run('UPDATE invites SET clicks=clicks+1 WHERE code=? AND active=1', [$c]); }
    $r = $c ? a2_one('SELECT label,target FROM invites WHERE code=? AND active=1', [$c]) : null;
    out(['ok' => $r ? 1 : 0, 'target' => $r['target'] ?? null]);

  case 'invt_list':
    a2_need_admin('agencies');
    out(a2_rows("SELECT i.*,(SELECT COUNT(*) FROM agencies a WHERE a.invite_code=i.code) signups,(SELECT COUNT(*) FROM agencies a WHERE a.invite_code=i.code AND a.status='active') approved
        FROM invites i ORDER BY i.active DESC,i.id DESC LIMIT 300"));

  case 'inv_save':
    $u = a2_need_admin('agencies'); $label = a2_s('label', 100); if (mb_strlen($label) < 3) fail('Give the link a name, e.g. "Indore taxi owners WhatsApp group".');
    $ch = in_array($in['channel'] ?? '', ['group', 'personal', 'event', 'social', 'other'], true) ? $in['channel'] : 'group';
    $tg = ($in['target'] ?? '') === 'host' ? 'host' : 'partner'; $city = a2_s('city', 60) ?: null;
    if ($id = a2_i('id')) { a2_run('UPDATE invites SET label=?,channel=?,city=?,target=? WHERE id=?', [$label, $ch, $city, $tg, $id]); out(['ok' => 1, 'id' => $id]); }
    do { $code = substr(strtolower(preg_replace('/[^a-z]/', '', strtolower((string)@iconv('UTF-8', 'ASCII//TRANSLIT', (string)$city))) ?: 'my'), 0, 3) . bin2hex(random_bytes(3)); } while (a2_one('SELECT id FROM invites WHERE code=?', [$code]));
    a2_run('INSERT INTO invites(code,label,channel,city,target,created_by) VALUES(?,?,?,?,?,?)', [$code, $label, $ch, $city, $tg, $u['id'] ?? null]);
    out(['ok' => 1, 'code' => $code]);

  case 'inv_toggle':
    a2_need_admin('agencies'); a2_run('UPDATE invites SET active=1-active WHERE id=?', [a2_i('id')]); out(['ok' => 1]);

  case 'inv_signups':
    a2_need_admin('agencies'); $c = inv_code($in['code'] ?? ($_GET['code'] ?? ''));
    out(a2_rows("SELECT a.id,COALESCE(a.brand,a.name) name,a.city,a.types,a.status,a.created_at,u.name owner,u.phone FROM agencies a LEFT JOIN users u ON u.agency_id=a.id AND u.role='owner'
        WHERE a.invite_code=? ORDER BY a.id DESC", [$c]));
}
