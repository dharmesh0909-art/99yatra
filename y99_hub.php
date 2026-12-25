<?php
/* 99yatra.in v9.6 — Social hub like Threadline: stories (24 hours), my stats, hiring now, events, offers. Required from y99_roles.php. */
function y99_migrate8() {
    global $db; $mark = __DIR__ . '/private/y99.v8b'; if (is_file($mark)) return;
    try { $db->exec("CREATE TABLE IF NOT EXISTS y99_tgroup(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(100) NOT NULL, dest VARCHAR(80) NOT NULL, from_city VARCHAR(80) NULL, start_date DATE NOT NULL, end_date DATE NULL, seats INT NOT NULL DEFAULT 4, budget INT NOT NULL DEFAULT 0, mode VARCHAR(20) NULL, who VARCHAR(12) NOT NULL DEFAULT 'anyone', about VARCHAR(800) NULL, status VARCHAR(8) NOT NULL DEFAULT 'open', created DATETIME NOT NULL, INDEX(status,start_date), INDEX(dest))"); } catch (Exception $e) {}
    try { $db->exec("CREATE TABLE IF NOT EXISTS y99_tgmem(group_id INT NOT NULL, user_id INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending', note VARCHAR(300) NULL, created DATETIME NOT NULL, PRIMARY KEY(group_id,user_id), INDEX(user_id))"); } catch (Exception $e) {}
    try { $db->exec("CREATE TABLE IF NOT EXISTS y99_tgmsg(id INT AUTO_INCREMENT PRIMARY KEY, group_id INT NOT NULL, user_id INT NOT NULL, txt VARCHAR(600) NOT NULL, created DATETIME NOT NULL, INDEX(group_id,id))"); } catch (Exception $e) {}
    try { $db->exec("CREATE TABLE IF NOT EXISTS y99_story(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, txt VARCHAR(200) NULL, img VARCHAR(400) NULL, bg VARCHAR(10) NULL, created DATETIME NOT NULL, INDEX(created), INDEX(user_id))"); } catch (Exception $e) {}
    @file_put_contents($mark, date('c'));
}
y99_migrate8();
require_once __DIR__ . '/y99_visa.php';   // v9.7 visa & passport

switch ($a) {
case 'hub_side':   /* everything the hub's side columns need, in one call */
    $u = me(); $uid = $u ? (int)$u['id'] : 0; $me = null;
    if ($uid) $me = ['id' => $uid, 'name' => $u['name'], 'role' => $u['role'],
        'posts' => (int)a2_one("SELECT COUNT(*) n FROM soc_posts WHERE user_id=? AND status<>'deleted'", [$uid])['n'],
        'followers' => (int)a2_one('SELECT COUNT(*) n FROM follows WHERE followee_id=?', [$uid])['n'],
        'following' => (int)a2_one('SELECT COUNT(*) n FROM follows WHERE follower_id=?', [$uid])['n'],
        'likes' => (int)a2_one('SELECT COUNT(*) n FROM soc_likes l JOIN soc_posts p ON p.id=l.post_id WHERE p.user_id=?', [$uid])['n'],
        'connections' => (int)a2_one("SELECT COUNT(*) n FROM y99_conn WHERE status='accepted' AND (from_id=? OR to_id=?)", [$uid, $uid])['n'],
        'saved' => (int)a2_one('SELECT COUNT(*) n FROM soc_saves WHERE user_id=?', [$uid])['n']];
    $jobs = []; try { $jobs = a2_rows("SELECT j.id,j.title,j.city,j.sal_min,j.sal_max,j.sal_per,COALESCE(a.brand,a.name) org FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id AND a.status='active' WHERE j.status='active' AND j.adm_ok=1 AND j.expires>=CURDATE() ORDER BY j.id DESC LIMIT 4"); } catch (Exception $e) {}
    $ev = []; try { $ev = a2_rows("SELECT id,title,city,starts FROM travel_events WHERE active=1 AND COALESCE(ends,starts)>=CURDATE() ORDER BY starts LIMIT 3"); } catch (Exception $e) {}
    $of = a2_rows("SELECT title,badge,code,link FROM y99_promos WHERE kind='offer' AND active=1 AND (starts IS NULL OR starts<=CURDATE()) AND (ends IS NULL OR ends>=CURDATE()) AND (FIND_IN_SET('all',pages) OR FIND_IN_SET('social',pages) OR FIND_IN_SET('home',pages)) ORDER BY sort,id DESC LIMIT 3");
    $nw = []; try { $nw = a2_rows("SELECT title,slug,cat FROM y99_news WHERE status='live' ORDER BY pinned DESC,created DESC LIMIT 4"); } catch (Exception $e) {}
    out(['me' => $me, 'jobs' => $jobs, 'events' => $ev, 'offers' => $of, 'news' => $nw]);

case 'story_list':   /* last 24 hours; people you follow first */
    $u = me(); $uid = $u ? (int)$u['id'] : 0;
    out(a2_rows("SELECT s.id,s.user_id,s.txt,s.img,s.bg,s.created,u.name,(s.user_id=?) mine,EXISTS(SELECT 1 FROM follows f WHERE f.follower_id=? AND f.followee_id=s.user_id) fol FROM y99_story s JOIN users u ON u.id=s.user_id AND u.status='active' WHERE s.created>NOW()-INTERVAL 24 HOUR AND COALESCE(u.post_ban,0)=0 ORDER BY mine DESC,fol DESC,s.id DESC LIMIT 80", [$uid, $uid]));

case 'story_add':
    $u = need(); if (!empty($u['post_ban'])) fail('Posting is paused for this account.', 403);
    $t = a2_s('txt', 200); $img = y99_img($in['img'] ?? '');
    if ($t === '' && !$img) fail('Write something or add a photo link.');
    if (preg_match('/(\+?91[\s-]?)?[6-9]\d{9}|https?:\/\/(?!lh3\.googleusercontent)/i', $t)) fail('No phone numbers or links in a story.');
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_story WHERE user_id=? AND created>NOW()-INTERVAL 24 HOUR', [$u['id']])['n'] >= 10) fail('Up to 10 stories a day.');
    $bg = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($in['bg'] ?? '')) ? $in['bg'] : '#1e1b4b';
    a2_run('INSERT INTO y99_story(user_id,txt,img,bg,created) VALUES(?,?,?,?,NOW())', [$u['id'], $t ?: null, $img, $bg]); out(['ok' => 1]);

/* ================= TRIP GROUPS: find people for the same trip ================= */
case 'tg_list':
    $u = me(); $uid = $u ? (int)$u['id'] : 0; $w = "g.status='open' AND COALESCE(g.end_date,g.start_date)>=CURDATE()"; $p = [];
    if (($d = trim((string)($_GET['dest'] ?? ''))) !== '') { $w .= ' AND (g.dest LIKE ? OR g.title LIKE ? OR g.from_city LIKE ?)'; $l = '%' . mb_substr($d, 0, 60) . '%'; array_push($p, $l, $l, $l); }
    if (preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? ''))) { $w .= ' AND DATE_FORMAT(g.start_date,"%Y-%m")=?'; $p[] = $_GET['month']; }
    if (!empty($_GET['mine']) && $uid) { $w = "(g.user_id=$uid OR EXISTS(SELECT 1 FROM y99_tgmem m WHERE m.group_id=g.id AND m.user_id=$uid))"; $p = []; }
    out(a2_rows("SELECT g.id,g.title,g.dest,g.from_city,g.start_date,g.end_date,g.seats,g.budget,g.mode,g.who,g.status,u.name host,u.verified,(SELECT COUNT(*) FROM y99_tgmem m WHERE m.group_id=g.id AND m.status='accepted') joined,(SELECT status FROM y99_tgmem m WHERE m.group_id=g.id AND m.user_id=?) my,(g.user_id=?) mine FROM y99_tgroup g JOIN users u ON u.id=g.user_id AND u.status='active' WHERE $w ORDER BY g.start_date LIMIT 150", array_merge([$uid, $uid], $p)));

case 'tg_get':
    $u = me(); $uid = $u ? (int)$u['id'] : 0; $g = a2_one('SELECT g.*,u.name host,u.verified FROM y99_tgroup g JOIN users u ON u.id=g.user_id WHERE g.id=?', [(int)($_GET['id'] ?? 0)]); if (!$g) fail('Group not found.', 404);
    $in_ = $uid && ((int)$g['user_id'] === $uid || a2_one("SELECT 1 x FROM y99_tgmem WHERE group_id=? AND user_id=? AND status='accepted'", [$g['id'], $uid]));
    $mem = a2_rows("SELECT m.user_id,m.status,m.note,u.name,u.verified" . ($in_ ? ',u.phone' : '') . " FROM y99_tgmem m JOIN users u ON u.id=m.user_id WHERE m.group_id=? AND (m.status='accepted' OR ?=1) ORDER BY m.created", [$g['id'], $uid && (int)$g['user_id'] === $uid ? 1 : 0]);
    if ($in_) $g['host_phone'] = (a2_one('SELECT phone FROM users WHERE id=?', [$g['user_id']]) ?: ['phone' => ''])['phone'];
    unset($g['user_id']);
    out(['group' => $g, 'members' => $mem, 'member' => $in_ ? 1 : 0, 'host' => $uid && isset($u) && (int)a2_one('SELECT user_id FROM y99_tgroup WHERE id=?', [$g['id']])['user_id'] === $uid ? 1 : 0,
         'my' => $uid ? (a2_one('SELECT status FROM y99_tgmem WHERE group_id=? AND user_id=?', [$g['id'], $uid]) ?: ['status' => null])['status'] : null,
         'msgs' => $in_ ? a2_rows('SELECT m.txt,m.created,u.name FROM y99_tgmsg m JOIN users u ON u.id=m.user_id WHERE m.group_id=? ORDER BY m.id DESC LIMIT 100', [$g['id']]) : []]);

case 'tg_save':
    $u = need(); $t = a2_s('title', 100); $d = a2_s('dest', 80); $sd = a2_s('start_date', 10); $ed = a2_s('end_date', 10);
    if (mb_strlen($t) < 4 || $d === '') fail('Write a title and where you are going.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd) || $sd < date('Y-m-d')) fail('Choose a start date from today.');
    if ($ed !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ed) || $ed < $sd)) fail('End date is before the start date.');
    $about = a2_s('about', 800); if (preg_match('/(\+?91[\s-]?)?[6-9]\d{9}/', $about . $t)) fail('Do not write phone numbers. Members see your number after you accept them.');
    $who = in_array($in['who'] ?? '', ['anyone', 'women', 'families', 'students'], true) ? $in['who'] : 'anyone';
    $v = [$t, $d, a2_s('from_city', 80), $sd, $ed ?: null, max(1, min(50, a2_i('seats') ?: 4)), max(0, a2_i('budget')), a2_s('mode', 20), $who, $about];
    if (a2_i('id')) { if (!a2_run('UPDATE y99_tgroup SET title=?,dest=?,from_city=?,start_date=?,end_date=?,seats=?,budget=?,mode=?,who=?,about=? WHERE id=? AND user_id=?', array_merge($v, [a2_i('id'), $u['id']]))) fail('Not your group.', 403); out(['ok' => 1, 'id' => a2_i('id')]); }
    if ((int)a2_one("SELECT COUNT(*) n FROM y99_tgroup WHERE user_id=? AND status='open'", [$u['id']])['n'] >= 5) fail('Up to 5 open groups.');
    a2_run("INSERT INTO y99_tgroup(title,dest,from_city,start_date,end_date,seats,budget,mode,who,about,user_id,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())", array_merge($v, [$u['id']]));
    out(['ok' => 1, 'id' => (int)a2_one('SELECT MAX(id) id FROM y99_tgroup WHERE user_id=?', [$u['id']])['id']]);

case 'tg_join':
    $u = need(); $g = a2_one("SELECT * FROM y99_tgroup WHERE id=? AND status='open'", [a2_i('id')]); if (!$g) fail('This group is closed.');
    if ((int)$g['user_id'] === (int)$u['id']) fail('This is your own group.');
    if ($g['who'] === 'women') {   /* self-declared in the profile + checked phone number; the host still approves each person */
        $pp = a2_one('SELECT gender FROM y99_people WHERE user_id=?', [$u['id']]);
        if (!$pp || $pp['gender'] !== 'female') fail('This group is for women. Set "Woman" in your network profile (Network → My network profile) to ask to join.');
        if (!a2_one('SELECT 1 x FROM users WHERE id=? AND ph_ok_at IS NOT NULL', [$u['id']])) fail('Women-only groups need a verified mobile number. The 99yatra team will verify it soon.');
    }
    if ((int)a2_one("SELECT COUNT(*) n FROM y99_tgmem WHERE group_id=? AND status='accepted'", [$g['id']])['n'] >= (int)$g['seats']) fail('This group is full.');
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_tgmem WHERE user_id=? AND created>NOW()-INTERVAL 1 DAY', [$u['id']])['n'] >= 10) fail('Too many requests today.', 429);
    $note = a2_s('note', 300); if (preg_match('/(\+?91[\s-]?)?[6-9]\d{9}/', $note)) fail('No phone numbers in the request.');
    a2_run("INSERT INTO y99_tgmem(group_id,user_id,status,note,created) VALUES(?,?,'pending',?,NOW()) ON DUPLICATE KEY UPDATE status=IF(status='left','pending',status),note=VALUES(note)", [$g['id'], $u['id'], $note]);
    y99_note($g['user_id'], $u['name'] . ' wants to join your trip group "' . $g['title'] . '".', 'index.html#groups');
    out(['ok' => 1]);

case 'tg_decide':
    $u = need(); $g = a2_one('SELECT * FROM y99_tgroup WHERE id=? AND user_id=?', [a2_i('id'), $u['id']]); if (!$g) fail('Not your group.', 403);
    $st = !empty($in['ok']) ? 'accepted' : 'declined'; $mid = a2_i('user_id');
    if ($st === 'accepted' && (int)a2_one("SELECT COUNT(*) n FROM y99_tgmem WHERE group_id=? AND status='accepted'", [$g['id']])['n'] >= (int)$g['seats']) fail('The group is full. Add seats first.');
    a2_run('UPDATE y99_tgmem SET status=? WHERE group_id=? AND user_id=?', [$st, $g['id'], $mid]);
    y99_note($mid, ($st === 'accepted' ? '✅ You are in the trip group "' : 'Your request was not accepted for "') . $g['title'] . '".', 'index.html#groups');
    out(['ok' => 1]);

case 'tg_leave':
    $u = need(); $g = a2_one('SELECT * FROM y99_tgroup WHERE id=?', [a2_i('id')]); if (!$g) fail('Not found.', 404);
    if ((int)$g['user_id'] === (int)$u['id']) { a2_run("UPDATE y99_tgroup SET status=? WHERE id=?", [!empty($in['reopen']) ? 'open' : 'closed', $g['id']]); out(['ok' => 1]); }
    a2_run("UPDATE y99_tgmem SET status='left' WHERE group_id=? AND user_id=?", [$g['id'], $u['id']]); out(['ok' => 1]);

case 'tg_msg':
    $u = need(); $gid = a2_i('id'); $g = a2_one('SELECT user_id,title FROM y99_tgroup WHERE id=?', [$gid]);
    if (!$g || ((int)$g['user_id'] !== (int)$u['id'] && !a2_one("SELECT 1 x FROM y99_tgmem WHERE group_id=? AND user_id=? AND status='accepted'", [$gid, $u['id']]))) fail('Only members can write here.', 403);
    $t = a2_s('txt', 600); if ($t === '') fail('Write a message.');
    if ((int)a2_one('SELECT COUNT(*) n FROM y99_tgmsg WHERE user_id=? AND created>NOW()-INTERVAL 1 MINUTE', [$u['id']])['n'] >= 8) fail('Slow down a little.', 429);
    a2_run('INSERT INTO y99_tgmsg(group_id,user_id,txt,created) VALUES(?,?,?,NOW())', [$gid, $u['id'], $t]); out(['ok' => 1]);

case 'story_del':
    $u = need(); a2_run('DELETE FROM y99_story WHERE id=? AND (user_id=? OR ?=1)', [a2_i('id'), $u['id'], $u['role'] === 'admin' ? 1 : 0]); out(['ok' => 1]);
}
