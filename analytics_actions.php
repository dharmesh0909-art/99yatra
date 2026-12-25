<?php
/* 99yatra v7.9 — visitor analytics (guests and logged-in customers).
   What it records: pages visited, searches (and searches with no results), items viewed, prices checked, bookings,
   contact taps, device, language, time zone, traffic source, IP address and the approximate location looked up from the IP
   (country, state, city, network). IPs are cleared after 90 days, events after 365 days. Only admins can see it.
   Location lookup: ipwho.is (free, HTTPS, commercial use allowed, about 1,000 lookups a day), cached per IP.
   Set GEO_LOOKUP to false in config.php to switch the lookup off, or GEO_API_URL to use another provider ({ip} is replaced). */
if (!isset($db)) exit;

function an_migrate() {
    global $db; $mark = __DIR__ . '/private/analytics.v1';
    if (is_file($mark)) return;
    $db->exec("CREATE TABLE IF NOT EXISTS an_events(id BIGINT AUTO_INCREMENT PRIMARY KEY,vid CHAR(16) NOT NULL,sid CHAR(12) NULL,uid INT NULL,
        ev VARCHAR(20) NOT NULL,page VARCHAR(40) NULL,cat VARCHAR(20) NULL,q VARCHAR(120) NULL,item VARCHAR(40) NULL,results INT NULL,ok TINYINT NULL,
        ip VARCHAR(45) NULL,dev VARCHAR(10) NULL,os VARCHAR(12) NULL,br VARCHAR(12) NULL,lang VARCHAR(12) NULL,tz VARCHAR(40) NULL,sw SMALLINT NULL,
        ref VARCHAR(80) NULL,utm_source VARCHAR(40) NULL,utm_medium VARCHAR(40) NULL,utm_campaign VARCHAR(60) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(created_at),INDEX(ev,created_at),INDEX(vid),INDEX(ip)) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS an_geo(ip VARCHAR(45) PRIMARY KEY,country VARCHAR(60) NULL,cc CHAR(2) NULL,region VARCHAR(80) NULL,city VARCHAR(80) NULL,
        isp VARCHAR(120) NULL,lat DECIMAL(8,4) NULL,lng DECIMAL(8,4) NULL,ok TINYINT NOT NULL DEFAULT 0,looked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) DEFAULT CHARSET=utf8mb4");
    @file_put_contents($mark, date('c'));
}
try { an_migrate(); } catch (Throwable $e) { app_log('analytics migrate: ' . $e->getMessage()); }

function an_ip() {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
        if (empty($_SERVER[$h])) continue;
        foreach (explode(',', $_SERVER[$h]) as $ip) { $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $ip; }
    }
    $r = $_SERVER['REMOTE_ADDR'] ?? ''; return filter_var($r, FILTER_VALIDATE_IP) ? $r : null;
}
function an_ua($ua) {
    $u = strtolower($ua);
    $dev = preg_match('/ipad|tablet|(android(?!.*mobile))/', $u) ? 'tablet' : (preg_match('/mobi|iphone|android/', $u) ? 'mobile' : 'desktop');
    $os = str_contains($u, 'android') ? 'Android' : (preg_match('/iphone|ipad|ios/', $u) ? 'iOS' : (str_contains($u, 'windows') ? 'Windows' : (str_contains($u, 'mac os') ? 'macOS' : (str_contains($u, 'linux') ? 'Linux' : 'Other'))));
    $br = str_contains($u, 'edg/') ? 'Edge' : (str_contains($u, 'samsungbrowser') ? 'Samsung' : (str_contains($u, 'opr/') ? 'Opera' : (str_contains($u, 'firefox') ? 'Firefox' : (str_contains($u, 'chrome') ? 'Chrome' : (str_contains($u, 'safari') ? 'Safari' : 'Other')))));
    return [$dev, $os, $br];
}
function an_is_bot($ua) { return $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|python|curl|wget|httpclient|facebookexternalhit|whatsapp\/|monitor/i', $ua); }
function an_s($v, $n) { $v = trim(preg_replace('/\s+/', ' ', strip_tags((string)$v))); return $v === '' ? null : mb_substr($v, 0, $n); }

/* look up the approximate location of one IP and cache it; returns true if a lookup was made */
function an_geo_one($ip) {
    if (!$ip || (defined('GEO_LOOKUP') && !GEO_LOOKUP) || !function_exists('curl_init')) return false;
    if (a2_one('SELECT ip FROM an_geo WHERE ip=?', [$ip])) return false;
    $url = str_replace('{ip}', rawurlencode($ip), defined('GEO_API_URL') && GEO_API_URL ? GEO_API_URL : 'https://ipwho.is/{ip}?fields=success,country,country_code,region,city,latitude,longitude,connection');
    $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_USERAGENT => '99yatra/7.9']);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = $raw ? json_decode($raw, true) : null;
    if ($code !== 200 || !is_array($j) || (isset($j['success']) && !$j['success'])) {
        if ($code === 200 || $code === 400) a2_run('INSERT IGNORE INTO an_geo(ip,ok) VALUES(?,0)', [$ip]);   /* unknown IP: don't retry */
        return true;
    }
    $isp = $j['connection']['isp'] ?? ($j['connection']['org'] ?? ($j['isp'] ?? null));
    a2_run('INSERT IGNORE INTO an_geo(ip,country,cc,region,city,isp,lat,lng,ok) VALUES(?,?,?,?,?,?,?,?,1)',
        [$ip, an_s($j['country'] ?? null, 60), an_s($j['country_code'] ?? null, 2), an_s($j['region'] ?? null, 80), an_s($j['city'] ?? null, 80),
         an_s($isp, 120), is_numeric($j['latitude'] ?? null) ? round($j['latitude'], 4) : null, is_numeric($j['longitude'] ?? null) ? round($j['longitude'], 4) : null]);
    return true;
}
function an_range() { $d = (int)($_GET['days'] ?? $GLOBALS['in']['days'] ?? 7); return in_array($d, [1, 7, 30, 90, 365], true) ? $d : 7; }

switch ($a) {
  case 'an_track':
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
    if (an_is_bot($ua)) out(['ok' => 1]);
    $ip = an_ip(); $vid = preg_replace('/[^a-z0-9]/', '', strtolower((string)($in['vid'] ?? '')));
    if (strlen($vid) !== 16) out(['ok' => 0]);
    $sid = substr(preg_replace('/[^a-z0-9]/', '', strtolower((string)($in['sid'] ?? ''))), 0, 12) ?: null;
    if ((int)a2_one('SELECT COUNT(*) c FROM an_events WHERE vid=? AND created_at>NOW()-INTERVAL 10 MINUTE', [$vid])['c'] > 300) out(['ok' => 1]);   /* flood guard */
    [$dev, $os, $br] = an_ua($ua); $me = a2_me(); $uid = $me && $me['role'] === 'customer' ? (int)$me['id'] : null;
    if ($me && $me['role'] !== 'customer') out(['ok' => 1]);   /* staff, drivers and admins are not counted as visitors */
    $ctx = (array)($in['ctx'] ?? []);
    $ref = an_s($ctx['ref'] ?? null, 80); if ($ref && isset($_SERVER['HTTP_HOST']) && stripos($ref, $_SERVER['HTTP_HOST']) !== false) $ref = null;
    $allowed = ['view', 'search', 'browse', 'item', 'quote', 'book', 'signup', 'login', 'contact', 'click', 'share'];
    $n = 0;
    foreach (array_slice((array)($in['events'] ?? []), 0, 25) as $e) {
        $ev = (string)($e['ev'] ?? ''); if (!in_array($ev, $allowed, true)) continue;
        a2_run('INSERT INTO an_events(vid,sid,uid,ev,page,cat,q,item,results,ok,ip,dev,os,br,lang,tz,sw,ref,utm_source,utm_medium,utm_campaign) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$vid, $sid, $uid, $ev, an_s($e['page'] ?? null, 40), an_s($e['cat'] ?? null, 20), an_s($e['q'] ?? null, 120), an_s($e['item'] ?? null, 40),
             isset($e['results']) && is_numeric($e['results']) ? (int)$e['results'] : null, isset($e['ok']) ? (int)!!$e['ok'] : null,
             $ip, $dev, $os, $br, an_s($ctx['lang'] ?? null, 12), an_s($ctx['tz'] ?? null, 40), isset($ctx['sw']) ? min(9999, max(0, (int)$ctx['sw'])) : null,
             $ref, an_s($ctx['utm_source'] ?? null, 40), an_s($ctx['utm_medium'] ?? null, 40), an_s($ctx['utm_campaign'] ?? null, 60)]);
        $n++;
    }
    if ($n && $ip) { try { an_geo_one($ip); } catch (Throwable $e) {} }
    if (mt_rand(1, 400) === 1) {   /* housekeeping */
        a2_run('UPDATE an_events SET ip=NULL WHERE ip IS NOT NULL AND created_at<NOW()-INTERVAL 90 DAY');
        a2_run('DELETE FROM an_events WHERE created_at<NOW()-INTERVAL 365 DAY');
        a2_run('DELETE FROM an_geo WHERE looked_at<NOW()-INTERVAL 180 DAY');
    }
    out(['ok' => 1]);

  case 'an_summary':
    a2_need_admin('analytics'); $d = an_range(); $W = "e.created_at>=NOW()-INTERVAL $d DAY";
    $one = fn($sql, $p = []) => a2_one($sql, $p);
    $k = $one("SELECT COUNT(DISTINCT vid) visitors,COUNT(DISTINCT COALESCE(sid,vid)) sessions,SUM(ev='view') views,SUM(ev IN('search','browse')) searches,
        SUM(ev='search' AND results=0) zero,SUM(ev='item') items,SUM(ev='quote') quotes,SUM(ev='book' AND ok=1) bookings,SUM(ev='contact') contacts,
        COUNT(DISTINCT CASE WHEN uid IS NOT NULL THEN vid END) loggedin FROM an_events e WHERE $W");
    $f = $one("SELECT COUNT(DISTINCT vid) v,COUNT(DISTINCT CASE WHEN ev IN('search','browse') THEN vid END) s,COUNT(DISTINCT CASE WHEN ev='item' THEN vid END) i,
        COUNT(DISTINCT CASE WHEN ev='quote' THEN vid END) q,COUNT(DISTINCT CASE WHEN ev='book' AND ok=1 THEN vid END) b FROM an_events e WHERE $W");
    $grp = fn($col, $where = '1=1', $lim = 15) => a2_rows("SELECT $col k,COUNT(DISTINCT vid) visitors,COUNT(*) n FROM an_events e WHERE $W AND $where GROUP BY k ORDER BY visitors DESC,n DESC LIMIT $lim");
    $geo = fn($col, $lim = 15) => a2_rows("SELECT COALESCE(g.$col,'Unknown') k,COUNT(DISTINCT e.vid) visitors FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip AND g.ok=1 WHERE $W GROUP BY k ORDER BY visitors DESC LIMIT $lim");
    out([
      'days' => $d, 'kpi' => $k, 'funnel' => $f,
      'top_searches' => a2_rows("SELECT cat,LOWER(q) q,COUNT(*) n,COUNT(DISTINCT vid) visitors,ROUND(AVG(results),1) avg_results,SUM(results=0) zero FROM an_events e WHERE $W AND ev='search' AND q IS NOT NULL GROUP BY cat,LOWER(q) ORDER BY n DESC LIMIT 30"),
      'not_found' => a2_rows("SELECT cat,LOWER(q) q,COUNT(*) n,COUNT(DISTINCT vid) visitors,MAX(created_at) last FROM an_events e WHERE $W AND ev='search' AND results=0 GROUP BY cat,LOWER(q) ORDER BY n DESC LIMIT 30"),
      'items' => array_map(function ($r) {   /* show names instead of ids */
            $nm = null; $id = $r['item'];
            if ($r['cat'] === 'stays') $nm = a2_one('SELECT name n FROM stays WHERE id=?', [(int)$id])['n'] ?? null;
            elseif ($r['cat'] === 'tours') $nm = a2_one('SELECT title n FROM tours WHERE id=?', [(int)$id])['n'] ?? null;
            elseif ($r['cat'] === 'agency') $nm = a2_one('SELECT COALESCE(brand,name) n FROM agencies WHERE slug=?', [$id])['n'] ?? null;
            $r['name'] = $nm ?: ('#' . $id); return $r;
        }, a2_rows("SELECT cat,item,COUNT(*) n,COUNT(DISTINCT vid) visitors FROM an_events e WHERE $W AND ev='item' AND item IS NOT NULL GROUP BY cat,item ORDER BY visitors DESC LIMIT 20")),
      'pages' => $grp('page', "ev='view'"), 'categories' => $grp('cat', "ev IN('search','browse','item','quote')"),
      'countries' => $geo('country'), 'regions' => $geo('region'), 'cities' => $geo('city', 25), 'isps' => $geo('isp', 10),
      'devices' => $grp('dev'), 'os' => $grp('os'), 'browsers' => $grp('br'), 'langs' => $grp('lang', '1=1', 10), 'tz' => $grp('tz', '1=1', 10),
      'refs' => $grp("COALESCE(ref,'Direct / app')", "ev='view'"), 'utm' => $grp("CONCAT_WS(' / ',utm_source,utm_medium,utm_campaign)", 'utm_source IS NOT NULL'),
      'hours' => a2_rows("SELECT HOUR(e.created_at) h,COUNT(DISTINCT vid) visitors FROM an_events e WHERE $W GROUP BY h ORDER BY h"),
      'daily' => a2_rows("SELECT DATE(e.created_at) d,COUNT(DISTINCT vid) visitors,SUM(ev IN('search','browse')) searches,SUM(ev='book' AND ok=1) bookings FROM an_events e WHERE $W GROUP BY d ORDER BY d"),
      'unresolved' => (int)$one("SELECT COUNT(DISTINCT e.ip) c FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip WHERE $W AND e.ip IS NOT NULL AND g.ip IS NULL")['c'],
    ]);

  case 'an_visitors':
    a2_need_admin('analytics'); $d = an_range();
    out(a2_rows("SELECT e.vid,MIN(e.created_at) first_seen,MAX(e.created_at) last_seen,COUNT(*) events,SUM(e.ev='view') views,SUM(e.ev IN('search','browse')) searches,
        SUM(e.ev='book' AND e.ok=1) bookings,MAX(e.uid) uid,MAX(u.name) name,MAX(e.ip) ip,MAX(e.dev) dev,MAX(e.os) os,MAX(e.lang) lang,MAX(e.ref) ref,
        MAX(g.city) city,MAX(g.region) region,MAX(g.country) country,MAX(g.isp) isp,
        SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN e.ev='search' AND e.q IS NOT NULL THEN CONCAT(e.cat,': ',e.q,IF(e.results=0,' (none)','')) END ORDER BY e.id DESC SEPARATOR ' | '),' | ',5) searched
        FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip AND g.ok=1 LEFT JOIN users u ON u.id=e.uid
        WHERE e.created_at>=NOW()-INTERVAL $d DAY GROUP BY e.vid ORDER BY last_seen DESC LIMIT 200"));

  case 'an_resolve':
    a2_need_admin('analytics'); $done = 0; $t0 = microtime(true);
    foreach (a2_rows("SELECT DISTINCT e.ip FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip WHERE e.ip IS NOT NULL AND g.ip IS NULL ORDER BY e.id DESC LIMIT 40") as $r) {
        if (microtime(true) - $t0 > 20) break;
        if (an_geo_one($r['ip'])) $done++;
    }
    $left = (int)a2_one('SELECT COUNT(DISTINCT e.ip) c FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip WHERE e.ip IS NOT NULL AND g.ip IS NULL')['c'];
    out(['looked_up' => $done, 'left' => $left]);

  case 'an_export':
    a2_need_admin('analytics'); $d = an_range();
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="mangalyatra-visitors-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['time', 'visitor', 'logged_in', 'event', 'page', 'category', 'search', 'item', 'results', 'ok', 'ip', 'city', 'state', 'country', 'network', 'device', 'os', 'browser', 'language', 'timezone', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign']);
    $st = $db->prepare("SELECT e.created_at,e.vid,IF(e.uid IS NULL,'no','yes'),e.ev,e.page,e.cat,e.q,e.item,e.results,e.ok,e.ip,g.city,g.region,g.country,g.isp,e.dev,e.os,e.br,e.lang,e.tz,e.ref,e.utm_source,e.utm_medium,e.utm_campaign
        FROM an_events e LEFT JOIN an_geo g ON g.ip=e.ip AND g.ok=1 WHERE e.created_at>=NOW()-INTERVAL $d DAY ORDER BY e.id");
    $st->execute(); while ($r = $st->fetch(PDO::FETCH_NUM)) fputcsv($o, $r); fclose($o); exit;
}
