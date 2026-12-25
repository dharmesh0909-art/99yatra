<?php
/* 99yatra — SEO / GEO helpers for the server-rendered public pages
   (stay.php, tour.php, agency.php, city.php, events.php, explore.php, sitemap, robots, llms.txt).
   These pages are plain HTML that Google, Bing, AI assistants and WhatsApp/Facebook previews can read
   without running JavaScript. Demo data is never indexed. */
if (!is_file(__DIR__ . '/config.php')) { http_response_code(503); exit('Site is being set up.'); }
require_once __DIR__ . '/config.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
try { $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); $db->exec("SET time_zone='+05:30'"); }
catch (Throwable $e) { http_response_code(503); exit('Temporarily unavailable. Please try again in a minute.'); }

const SEO_BRAND = '99yatra.in';
const SEO_BRAND_HI = '99यात्रा';
function q_rows($sql, $p = []) { global $db; try { $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(); } catch (Throwable $e) { return []; } }
function q_one($sql, $p = []) { $r = q_rows($sql, $p); return $r ? $r[0] : null; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function inr($n) { return '₹' . number_format((float)$n, 0, '.', ','); }
function base_url() {
    if (defined('SITE_URL') && SITE_URL) return rtrim(SITE_URL, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = preg_replace('/[^a-z0-9.\-:]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
function asset_url($p) { $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'); return $b . '/' . ltrim($p, '/'); }   /* CSS/JS from the same host the page was opened on */
function abs_url($path) { return preg_match('#^https?://#', $path) ? $path : base_url() . '/' . ltrim(preg_replace('~^\./?~', '', $path), '/'); }
function slugify($s) { $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$s) ?: (string)$s), '-')); return $s !== '' ? substr($s, 0, 60) : 'page'; }
function city_slug($c) { return slugify($c); }
/* clean URLs work through .htaccess; if the host has no mod_rewrite, the ?id= links still work */
function u_stay($s) { return 'stay/' . (int)$s['id'] . '-' . slugify($s['name'] . ' ' . ($s['city'] ?? '')); }
function u_tour($t) { return 'tour/' . (int)$t['id'] . '-' . slugify($t['title']); }
function u_agency($a) { return 'agency/' . rawurlencode($a['slug']); }
function u_city($c) { return 'city/' . city_slug($c); }
function tbl_exists($t) { return (bool)q_one('SELECT 1 x FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?', [$t]); }
function trim_text($s, $n = 155) { $s = trim(preg_replace('/\s+/', ' ', strip_tags((string)$s))); return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s; }
function not_found($msg = 'This page is not available.') {
    http_response_code(404);
    seo_head(['title' => 'Not found – ' . SEO_BRAND, 'desc' => $msg, 'canonical' => 'explore.php', 'noindex' => true]);
    echo '<main class="wrap"><div class="card" style="margin:30px 0"><h1>Page not found</h1><p>' . h($msg) . '</p><p><a class="btn pri" href="' . h(abs_url('explore.php')) . '">Explore stays, tours and cabs</a></p></div></main>';
    seo_foot(); exit;
}

/* <head> with title, description, canonical, Open Graph, Twitter card and JSON-LD */
function seo_head($o) {
    $title = $o['title']; $desc = trim_text($o['desc'] ?? '', 160); $canon = abs_url($o['canonical'] ?? '');
    $img = abs_url($o['image'] ?? 'assets/og-default.png'); $type = $o['type'] ?? 'website';
    header('Content-Type: text/html; charset=utf-8');
    if (empty($o['noindex'])) header('Cache-Control: public, max-age=600');
    echo "<!doctype html>\n<html lang=\"en-IN\"><head><meta charset=\"utf-8\">\n<meta name=\"viewport\" content=\"width=device-width,initial-scale=1,viewport-fit=cover\">\n";
    echo '<title>' . h($title) . "</title>\n<meta name=\"description\" content=\"" . h($desc) . "\">\n";
    echo '<link rel="canonical" href="' . h($canon) . "\">\n";
    echo '<meta name="robots" content="' . (!empty($o['noindex']) ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1') . "\">\n";
    echo '<meta property="og:site_name" content="' . SEO_BRAND . '"><meta property="og:locale" content="en_IN"><meta property="og:type" content="' . h($type) . '">' . "\n";
    echo '<meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h($desc) . '"><meta property="og:url" content="' . h($canon) . '">' . "\n";
    echo '<meta property="og:image" content="' . h($img) . '"><meta property="og:image:alt" content="' . h($o['image_alt'] ?? $title) . '">' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . h($title) . '"><meta name="twitter:description" content="' . h($desc) . '"><meta name="twitter:image" content="' . h($img) . '">' . "\n";
    if (!empty($o['geo'])) echo '<meta name="geo.region" content="IN-MP"><meta name="geo.placename" content="' . h($o['geo']) . '">' . "\n";
    echo '<meta name="theme-color" content="#070C1E"><link rel="icon" href="' . h(abs_url('icons/icon-192.png')) . '"><link rel="manifest" href="' . h(abs_url('manifest.webmanifest')) . '">' . "\n";
    echo '<link rel="alternate" type="text/plain" title="LLM summary" href="' . h(abs_url('llms.txt')) . '">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700&family=Yatra+One&display=swap" rel="stylesheet">' . "\n";
    echo '<link rel="stylesheet" href="' . h(asset_url('assets/app.css')) . '"><link rel="stylesheet" href="' . h(asset_url('assets/yfx.css')) . '"><link rel="stylesheet" href="' . h(asset_url('assets/seo.css')) . '"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="' . h(asset_url('assets/ytheme.css')) . '"><link rel="stylesheet" href="' . h(asset_url('assets/ysite.css')) . '"><script src="' . h(asset_url('assets/ytheme.js')) . '"></script><script src="' . h(asset_url('assets/track.js')) . '"></script>' . "\n";
    $ld = $o['ld'] ?? []; $ld[] = seo_org();
    if (!empty($o['crumbs'])) $ld[] = seo_crumbs($o['crumbs']);
    foreach ($ld as $x) echo '<script type="application/ld+json">' . json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
    echo "</head>\n<body>\n<a class=\"skip\" href=\"#main\">Skip to content</a>\n";
    echo '<header class="bar"><a class="brand" href="' . h(abs_url('./')) . '"><b>' . SEO_BRAND_HI . '</b><small>' . h($o['brand_sub'] ?? 'Travel') . '</small></a>';
    echo '<nav class="nav" aria-label="Main"><a href="' . h(abs_url('./')) . '">Book a ride</a><a href="' . h(abs_url('stays.html')) . '">Stays</a><a href="' . h(abs_url('tours.html')) . '">Tour packages</a><a href="' . h(abs_url('events.php')) . '">Events</a><a href="' . h(abs_url('explore.php')) . '">Explore</a></nav></header>' . "\n";
    if (!empty($o['crumbs'])) { echo '<nav class="wrap seo-crumbs" aria-label="Breadcrumb">'; $i = 0;
        foreach ($o['crumbs'] as $c) { echo ($i++ ? ' › ' : '') . (isset($c[1]) ? '<a href="' . h(abs_url($c[1])) . '">' . h($c[0]) . '</a>' : '<span>' . h($c[0]) . '</span>'); } echo "</nav>\n"; }
}
function seo_foot() {
    $cities = seo_cities(12);
    echo '<footer class="foot"><div class="wrap">';
    if ($cities) { echo '<p class="seo-cities"><b>Popular places:</b> '; echo implode(' · ', array_map(fn($c) => '<a href="' . h(abs_url(u_city($c['city']))) . '">' . h($c['city']) . '</a>', $cities)); echo '</p>'; }
    echo '<p><a href="' . h(abs_url('./')) . '">Book a ride</a> · <a href="' . h(abs_url('stays.html')) . '">Stays</a> · <a href="' . h(abs_url('tours.html')) . '">Tour packages</a> · <a href="' . h(abs_url('events.php')) . '">Melas &amp; events</a> · <a href="' . h(abs_url('host.html')) . '">Become a host</a> · <a href="' . h(abs_url('partner.html')) . '">For agencies</a> · <a href="' . h(abs_url('policies.html')) . '">Policies</a> · <a href="' . h(abs_url('privacy.html')) . '">Privacy</a></p>';
    echo '<p class="mut">' . SEO_BRAND . ' (' . SEO_BRAND_HI . ') connects travellers directly with local cab agencies, tour operators and stay hosts. The agency or host provides the service.</p></div></footer>' . "\n";
    echo '<script src="' . h(asset_url('assets/yfx.js')) . '" defer></script>' . "\n" . seo_share_js() . "</body></html>";
}
function seo_org() {
    return ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => abs_url('#org'), 'name' => SEO_BRAND, 'alternateName' => SEO_BRAND_HI, 'url' => abs_url('./'),
            'logo' => abs_url('icons/icon-512.png'), 'description' => 'Global direct travel marketplace: book tours, stays, cabs, restaurants and visa help directly with verified local partners. Made for global travel, in 20 languages.', 'areaServed' => 'Worldwide'];
}
function seo_crumbs($c) {
    $L = []; $i = 1; foreach ($c as $x) { $it = ['@type' => 'ListItem', 'position' => $i++, 'name' => $x[0]]; if (isset($x[1])) $it['item'] = abs_url($x[1]); $L[] = $it; }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $L];
}
/* cities that have at least one real (non-demo) listing */
function seo_cities($limit = 200) {
    $parts = ["SELECT city FROM agencies WHERE status='active' AND COALESCE(demo,0)=0 AND city<>''"];
    if (tbl_exists('stays')) $parts[] = "SELECT city FROM stays WHERE status='active' AND demo=0";
    if (tbl_exists('tours')) $parts[] = "SELECT a.city FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE t.status='active' AND t.demo=0 AND a.status='active'";
    return q_rows('SELECT city,COUNT(*) n FROM (' . implode(' UNION ALL ', $parts) . ') x WHERE city IS NOT NULL AND city<>\'\' GROUP BY city ORDER BY n DESC,city LIMIT ' . (int)$limit);
}
function seo_share($url, $text) {
    $u = rawurlencode(abs_url($url)); $t = rawurlencode($text);
    return '<div class="seo-share" aria-label="Share"><span>Share:</span><a target="_blank" rel="noopener" href="https://wa.me/?text=' . $t . '%20' . $u . '">WhatsApp</a><a target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '">Facebook</a><a target="_blank" rel="noopener" href="https://x.com/intent/post?url=' . $u . '&text=' . $t . '">X</a><a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $u . '">LinkedIn</a><a target="_blank" rel="noopener" href="https://t.me/share/url?url=' . $u . '&text=' . $t . '">Telegram</a><button type="button" class="seo-copy" data-url="' . h(abs_url($url)) . '">Copy link</button></div>';
}
function seo_share_js() {
    return '<script>document.addEventListener("click",function(e){var b=e.target.closest(".seo-copy");if(!b)return;var u=b.dataset.url;if(navigator.share){navigator.share({url:u,title:document.title}).catch(function(){});return}navigator.clipboard&&navigator.clipboard.writeText(u).then(function(){b.textContent="Copied ✓"})});</script>';
}
function seo_faq_ld($qa) { return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($x) => ['@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $qa)]; }
function seo_faq_html($qa) { $o = '<section class="seo-faq"><h2>Frequently asked questions</h2>'; foreach ($qa as $x) $o .= '<details><summary>' . h($x[0]) . '</summary><p>' . h($x[1]) . '</p></details>'; return $o . '</section>'; }
