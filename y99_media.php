<?php
/* 99yatra.in v10.1 — admin: travel news, featured reels (social video posts) — events already live in admin "Travel events". Required from y99_global.php. */
function y99_migrate12() {
    global $db; $mark = __DIR__ . '/private/y99.v12'; if (is_file($mark)) return;
    $q = function ($s) use ($db) { try { $db->exec($s); } catch (Exception $e) {} };
    $q("CREATE TABLE IF NOT EXISTS y99_news(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL UNIQUE, summary VARCHAR(400) NULL, body MEDIUMTEXT NULL, img VARCHAR(400) NULL, cat VARCHAR(40) NOT NULL DEFAULT 'Travel news', city VARCHAR(80) NULL, source VARCHAR(200) NULL, status VARCHAR(8) NOT NULL DEFAULT 'draft', pinned TINYINT NOT NULL DEFAULT 0, views INT NOT NULL DEFAULT 0, author INT NOT NULL, created DATETIME NOT NULL, updated DATETIME NULL, INDEX(status,created))");
    $q("CREATE TABLE IF NOT EXISTS y99_reelfeat(post_id INT PRIMARY KEY, sort INT NOT NULL DEFAULT 0, created DATETIME NOT NULL)");
    @file_put_contents($mark, date('c'));
}
y99_migrate12();
const Y99_NEWS_CATS = ['Travel news', 'Road & weather alert', 'Festival & mela', 'Visa & rules', 'Offers & launches', '99yatra updates', 'Tips & guides'];
function y99_slug($t) { $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t)), '-'); return mb_substr($s ?: 'news', 0, 120); }
/* video in a post: an uploaded file, a Google Drive file, or a YouTube link */
function y99_post_video($p) {
    if (!empty($p['vid'])) return ['type' => 'file', 'src' => 'api.php?a=s2_vid&id=' . (int)$p['vid']];
    if (preg_match('#drive\.google\.com/(?:file/d/|open\?id=)([\w-]{20,})#', (string)$p['body'], $m)) return ['type' => 'drive', 'src' => 'https://drive.google.com/file/d/' . $m[1] . '/preview'];
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([\w-]{11})#', (string)$p['body'], $m)) return ['type' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1]];
    return null;
}

const Y99_THEMES = ['midnight', 'ocean', 'emerald', 'royal', 'saffron', 'aegean', 'nordic', 'sandstone', 'twilight', 'heritage'];
switch ($a) {
/* ================= SITE THEME (admin picks one of 5 for the whole public site) ================= */
case 'site_theme':
    $r = a2_one("SELECT v FROM site_cfg WHERE k='site_theme'"); header('Cache-Control: public, max-age=300');
    $tn = a2_one("SELECT v FROM site_cfg WHERE k='site_tone'");
    out(['theme' => $r && in_array($r['v'], Y99_THEMES, true) ? $r['v'] : 'midnight', 'tone' => $tn && in_array($tn['v'], ['light', 'medium', 'dark'], true) ? $tn['v'] : 'light']);
case 'site_theme_save':
    a2_need_admin('content'); $t = (string)($in['theme'] ?? '');
    if (!in_array($t, Y99_THEMES, true)) fail('Choose one of the themes.');
    $tone = (string)($in['tone'] ?? 'light'); if (!in_array($tone, ['light', 'medium', 'dark'], true)) $tone = 'light';
    a2_run("REPLACE INTO site_cfg(k,v) VALUES('site_theme',?)", [$t]); a2_run("REPLACE INTO site_cfg(k,v) VALUES('site_tone',?)", [$tone]);
    out(['ok' => 1, 'theme' => $t, 'tone' => $tone]);
/* ================= NEWS ================= */
case 'news_public':
    $w = "status='live'"; $p = [];
    if (($c = (string)($_GET['cat'] ?? '')) !== '' && in_array($c, Y99_NEWS_CATS, true)) { $w .= ' AND cat=?'; $p[] = $c; }
    out(['cats' => Y99_NEWS_CATS, 'list' => a2_rows("SELECT id,title,slug,summary,img,cat,city,created FROM y99_news WHERE $w ORDER BY pinned DESC,created DESC LIMIT " . max(1, min(60, (int)($_GET['n'] ?? 30))), $p)]);

case 'news_admin_list':
    a2_need_admin('content'); out(['cats' => Y99_NEWS_CATS, 'list' => a2_rows('SELECT id,title,slug,summary,img,cat,city,source,status,pinned,views,created,body FROM y99_news ORDER BY id DESC LIMIT 300')]);

case 'news_save':
    $adm = a2_need_admin('content');
    if (!empty($in['del'])) { a2_run('DELETE FROM y99_news WHERE id=?', [a2_i('del')]); out(['ok' => 1]); }
    $t = a2_s('title', 160); if (mb_strlen($t) < 8) fail('Write a proper headline.');
    $cat = in_array($in['cat'] ?? '', Y99_NEWS_CATS, true) ? $in['cat'] : 'Travel news';
    $body = mb_substr(strip_tags((string)($in['body'] ?? '')), 0, 20000); $src = trim((string)($in['source'] ?? ''));
    if ($src !== '' && !preg_match('#^https?://[^\s"\'<>`]+$#', $src)) fail('Source must be a web link.');
    $img = trim((string)($in['img'] ?? '')); if ($img !== '') { if (preg_match('#drive\.google\.com/.*?(?:/d/|id=)([\w-]{20,})#', $img, $m)) $img = 'https://lh3.googleusercontent.com/d/' . $m[1] . '=w1200'; elseif (!preg_match('#^https://[^\s"\'<>`]+$#', $img)) fail('Picture: use a Google Drive or https link.'); }
    $v = [$t, a2_s('summary', 400), $body, $img ?: null, $cat, a2_s('city', 80) ?: null, $src ?: null, ($in['status'] ?? '') === 'live' ? 'live' : 'draft', !empty($in['pinned']) ? 1 : 0];
    if (a2_i('id')) { a2_run('UPDATE y99_news SET title=?,summary=?,body=?,img=?,cat=?,city=?,source=?,status=?,pinned=?,updated=NOW() WHERE id=?', array_merge($v, [a2_i('id')])); out(['ok' => 1]); }
    $slug = y99_slug($t); if (a2_one('SELECT id FROM y99_news WHERE slug=?', [$slug])) $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    a2_run('INSERT INTO y99_news(title,summary,body,img,cat,city,source,status,pinned,slug,author,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())', array_merge($v, [$slug, (int)$adm['id']])); out(['ok' => 1, 'slug' => $slug]);

/* ================= REELS ================= */
case 'reels_public':   /* featured first, then the newest public video posts */
    $rows = a2_rows("SELECT p.id,p.body,p.created_at,p.place,u.name,(SELECT v.id FROM soc_video v WHERE v.post_id=p.id ORDER BY v.id LIMIT 1) vid,(SELECT v.poster FROM soc_video v WHERE v.post_id=p.id ORDER BY v.id LIMIT 1) poster,f.sort feat FROM soc_posts p JOIN users u ON u.id=p.user_id
        LEFT JOIN y99_reelfeat f ON f.post_id=p.id WHERE p.status='live' AND p.vis='public' AND (EXISTS(SELECT 1 FROM soc_video v WHERE v.post_id=p.id) OR p.body REGEXP 'drive\\\\.google\\\\.com/(file/d/|open\\\\?id=)|youtube\\\\.com/(watch|shorts)|youtu\\\\.be/')
        ORDER BY (f.post_id IS NULL),f.sort,p.id DESC LIMIT " . max(1, min(40, (int)($_GET['n'] ?? 12))));
    out(array_values(array_filter(array_map(function ($p) { $v = y99_post_video($p); if (!$v) return null;
        return ['id' => (int)$p['id'], 'name' => $p['name'], 'place' => $p['place'], 'caption' => mb_substr(trim(preg_replace('#https?://\S+#', '', (string)$p['body'])), 0, 140), 'video' => $v, 'featured' => $p['feat'] !== null ? 1 : 0]; }, $rows))));

case 'reels_admin':
    a2_need_admin('content');
    out(a2_rows("SELECT p.id,p.body,p.status,p.created_at,u.name,(SELECT v.id FROM soc_video v WHERE v.post_id=p.id LIMIT 1) vid,(SELECT COUNT(*) FROM soc_likes l WHERE l.post_id=p.id) likes,f.post_id IS NOT NULL feat FROM soc_posts p JOIN users u ON u.id=p.user_id LEFT JOIN y99_reelfeat f ON f.post_id=p.id
        WHERE p.status<>'deleted' AND (EXISTS(SELECT 1 FROM soc_video v WHERE v.post_id=p.id) OR p.body REGEXP 'drive\\\\.google\\\\.com/|youtube\\\\.com/|youtu\\\\.be/') ORDER BY feat DESC,p.id DESC LIMIT 200"));

case 'reels_set':
    a2_need_admin('content'); $id = a2_i('id'); $do = (string)($in['do'] ?? '');
    if (!a2_one('SELECT id FROM soc_posts WHERE id=?', [$id])) fail('Post not found.', 404);
    if ($do === 'feature') a2_run('REPLACE INTO y99_reelfeat(post_id,sort,created) VALUES(?,?,NOW())', [$id, a2_i('sort')]);
    elseif ($do === 'unfeature') a2_run('DELETE FROM y99_reelfeat WHERE post_id=?', [$id]);
    elseif ($do === 'hide') { a2_run("UPDATE soc_posts SET status='hidden' WHERE id=?", [$id]); a2_run('DELETE FROM y99_reelfeat WHERE post_id=?', [$id]); }
    elseif ($do === 'show') a2_run("UPDATE soc_posts SET status='live' WHERE id=?", [$id]);
    else fail('Bad action.');
    out(['ok' => 1]);

case 'reel_post':   /* admin posts a reel from a Google Drive / YouTube link as the 99yatra team */
    $adm = a2_need_admin('content'); $link = trim((string)($in['link'] ?? '')); $cap = a2_s('caption', 400);
    if (!preg_match('#^https://(drive\.google\.com/|www\.youtube\.com/|youtube\.com/|youtu\.be/)[^\s"\'<>`]+$#', $link)) fail('Paste a Google Drive or YouTube video link.');
    a2_run("INSERT INTO soc_posts(user_id,body,vis,status,created_at,ptype,place) VALUES(?,?,'public','live',NOW(),'story',?)", [(int)$adm['id'], trim($cap . "\n" . $link), a2_s('place', 60) ?: null]);
    $pid = (int)a2_one('SELECT MAX(id) id FROM soc_posts WHERE user_id=?', [(int)$adm['id']])['id'];
    if (!empty($in['feature'])) a2_run('REPLACE INTO y99_reelfeat(post_id,sort,created) VALUES(?,0,NOW())', [$pid]);
    out(['ok' => 1, 'id' => $pid]);
}
