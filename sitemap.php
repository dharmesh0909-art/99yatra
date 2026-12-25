<?php
/* XML sitemap (served as /sitemap.xml). Lists only real, active listings — demo data is left out. */
require __DIR__ . '/seo_lib.php';
header('Content-Type: application/xml; charset=utf-8'); header('Cache-Control: public, max-age=3600');
$u = [['./', 'daily', '1.0'], ['stays.html', 'daily', '0.9'], ['tours.html', 'daily', '0.9'], ['events.php', 'weekly', '0.8'], ['explore.php', 'daily', '0.8'], ['host.html', 'monthly', '0.6'], ['partner.html', 'monthly', '0.6'], ['social.html', 'daily', '0.5'], ['policies.html', 'yearly', '0.3'], ['privacy.html', 'yearly', '0.3'], ['guidelines.html', 'yearly', '0.3']];
foreach (seo_cities(500) as $c) $u[] = [u_city($c['city']), 'daily', '0.8'];
foreach (q_rows("SELECT slug FROM agencies WHERE status='active' AND COALESCE(demo,0)=0 AND slug IS NOT NULL") as $a) $u[] = [u_agency($a), 'weekly', '0.7'];
if (tbl_exists('stays')) foreach (q_rows("SELECT s.id,s.name,s.city FROM stays s JOIN agencies a ON a.id=s.agency_id AND a.status='active' WHERE s.status='active' AND s.demo=0") as $s) $u[] = [u_stay($s), 'weekly', '0.8'];
if (tbl_exists('tours')) foreach (q_rows("SELECT t.id,t.title FROM tours t JOIN agencies a ON a.id=t.agency_id AND a.status='active' WHERE t.status='active' AND t.demo=0") as $t) $u[] = [u_tour($t), 'weekly', '0.8'];
foreach (q_rows("SELECT b.from_city f,b.to_city t,COUNT(*) n FROM bookings b JOIN agencies a ON a.id=b.agency_id AND COALESCE(a.demo,0)=0 WHERE b.to_city<>'' AND b.from_city<>b.to_city AND b.status IN('completed','confirmed','ongoing') GROUP BY b.from_city,b.to_city ORDER BY n DESC LIMIT 300") as $r) $u[] = ['cab/' . city_slug($r['f']) . '-to-' . city_slug($r['t']), 'weekly', '0.7'];
$u[] = ['travel', 'weekly', '0.8'];
if (is_file(__DIR__ . '/y99_countries.php')) { require_once __DIR__ . '/y99_countries.php';
    $cc = (bool)q_one("SELECT 1 x FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='agencies' AND column_name='country'");
    $live = $cc ? array_column(q_rows("SELECT DISTINCT country FROM agencies WHERE status='active' AND COALESCE(demo,0)=0"), 'country') : ['IN'];
    $vis = tbl_exists('y99_vserv') ? array_column(q_rows("SELECT DISTINCT country FROM y99_vserv WHERE active=1"), 'country') : [];
    foreach (Y99_COUNTRY_LIST as $code => $c) { $hit = in_array($code, $live, true); foreach ($vis as $v) if (stripos($v, $c[0]) !== false) $hit = true; if ($hit) $u[] = ['travel/' . y99_cslug($c[0]), 'weekly', '0.7']; } }
if (tbl_exists('y99_news')) { $u[] = ['news', 'daily', '0.7']; foreach (q_rows("SELECT slug FROM y99_news WHERE status='live' ORDER BY id DESC LIMIT 500") as $n) $u[] = ['news/' . $n['slug'], 'weekly', '0.6']; }
if (tbl_exists('y99_jobs')) foreach (q_rows("SELECT j.id,j.title,j.city FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id AND a.status='active' WHERE j.adm_ok=1 AND j.status='active' AND j.expires>=CURDATE()") as $j) $u[] = ['job/' . $j['id'] . '-' . slugify($j['title'] . ' ' . $j['city']), 'daily', '0.6'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
$today = date('Y-m-d');
/* home page in 20 languages (menus and headings are really translated) */
$LG = ['en', 'hi', 'es', 'fr', 'ar', 'zh', 'ja', 'de', 'pt', 'ru', 'bn', 'ur', 'id', 'mr', 'te', 'tr', 'ta', 'vi', 'ko', 'it'];
$alt = ''; foreach ($LG as $l) $alt .= '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . h(abs_url($l === 'en' ? './' : './?lang=' . $l)) . '"/>';
$alt .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . h(abs_url('./')) . '"/>';
foreach ($LG as $l) echo '<url><loc>' . h(abs_url($l === 'en' ? './' : './?lang=' . $l)) . '</loc><lastmod>' . date('Y-m-d') . '</lastmod>' . $alt . "</url>\n";
array_shift($u);
foreach ($u as $x) echo '<url><loc>' . h(abs_url($x[0])) . '</loc><lastmod>' . $today . '</lastmod><changefreq>' . $x[1] . '</changefreq><priority>' . $x[2] . "</priority></url>\n";
echo '</urlset>';
