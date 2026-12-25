<?php
/* Cab route page (served as /cab/indore-to-ujjain): agencies in the start city with their real per-km rates,
   and the usual distance only when real trips on this route exist. No real agency → noindex. */
require __DIR__ . '/seo_lib.php';
$fs = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['f'] ?? ''))); $ts = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['t'] ?? '')));
$from = null; foreach (seo_cities(500) as $c) if (city_slug($c['city']) === $fs) { $from = $c['city']; break; }
$to = null; foreach (q_rows("SELECT DISTINCT to_city c FROM bookings WHERE to_city<>'' UNION SELECT DISTINCT dest FROM tours WHERE status='active' UNION SELECT DISTINCT city FROM stays WHERE status='active'") as $c) if (city_slug($c['c']) === $ts) { $to = $c['c']; break; }
if (!$to) foreach (seo_cities(500) as $c) if (city_slug($c['city']) === $ts) { $to = $c['city']; break; }
if (!$from || !$to || $fs === $ts) not_found('We do not have cabs on this route yet.');
$ag = q_rows("SELECT a.name,a.brand,a.slug,(SELECT MIN(rate) FROM vehicles v WHERE v.agency_id=a.id AND v.status='approved' AND v.mode='taxi') km,(SELECT COUNT(*) FROM vehicles v WHERE v.agency_id=a.id AND v.status='approved') veh,(SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.agency_id=a.id) rating FROM agencies a WHERE a.city=? AND a.status='active' AND a.slug IS NOT NULL AND COALESCE(a.demo,0)=0 HAVING veh>0 ORDER BY rating DESC,km LIMIT 30", [$from]);
$trip = q_one("SELECT COUNT(*) n,ROUND(AVG(NULLIF(COALESCE(act_km,est_km),0))) km FROM bookings WHERE from_city=? AND to_city=? AND status IN('completed','confirmed','ongoing')", [$from, $to]);
$kmFrom = $ag ? min(array_filter(array_column($ag, 'km')) ?: [0]) : 0; $dist = (int)($trip['km'] ?? 0);
$canon = 'cab/' . city_slug($from) . '-to-' . city_slug($to);
$title = $from . ' to ' . $to . ' cab' . ($kmFrom ? ' – from ' . inr($kmFrom) . '/km' : '') . ' | ' . SEO_BRAND;
$desc = 'Book a ' . $from . ' to ' . $to . ' taxi directly with ' . count($ag) . ' local agencies in ' . $from . ($kmFrom ? ', fares from ' . inr($kmFrom) . ' per km' : '') . ($dist ? ', about ' . $dist . ' km one way' : '') . '. One-way and round trips, pay the agency directly.';
$faq = [];
if ($kmFrom) $faq[] = ['What is the cab fare from ' . $from . ' to ' . $to . '?', 'Agencies on ' . SEO_BRAND . ' charge from ' . inr($kmFrom) . ' per km' . ($dist ? '. The route is about ' . $dist . ' km one way, so the base fare starts near ' . inr($kmFrom * $dist) . ' before tolls, parking and driver allowance' : '') . '. Each agency shows its own full fare before you book.'];
$faq[] = ['How do I book?', 'Choose an agency below, pick the car and date, and send the booking. The agency confirms it and you pay the agency by UPI, cash or online where the agency offers it.'];
$ld = ['@context' => 'https://schema.org', '@type' => 'Service', 'serviceType' => 'Taxi', 'name' => $from . ' to ' . $to . ' cab', 'url' => abs_url($canon), 'areaServed' => [['@type' => 'City', 'name' => $from], ['@type' => 'City', 'name' => $to]],
       'provider' => array_map(fn($a) => ['@type' => 'TaxiService', 'name' => $a['brand'] ?: $a['name'], 'url' => abs_url(u_agency($a))], array_slice($ag, 0, 10))];
seo_head(['title' => $title, 'desc' => $desc, 'canonical' => $canon, 'noindex' => !$ag, 'brand_sub' => $from . ' → ' . $to, 'ld' => [$ld, seo_faq_ld($faq)],
          'crumbs' => [['Home', './'], [$from, u_city($from)], [$from . ' to ' . $to . ' cab']]]);
?>
<section class="hero"><div class="wrap"><h1><?= h($from) ?> to <?= h($to) ?> cab</h1><p>Book directly with local taxi agencies in <?= h($from) ?>. One-way, round trip and outstation.</p>
 <ul class="seo-facts seo-facts-hero"><li>🚖 <?= count($ag) ?> agencies</li><?php if ($kmFrom): ?><li>from <?= inr($kmFrom) ?>/km</li><?php endif ?><?php if ($dist): ?><li>about <?= $dist ?> km</li><?php endif ?></ul></div></section>
<main id="main" class="wrap seo-page">
 <?php if ($ag): ?><h2>Agencies for this route</h2><div class="seo-cards"><?php foreach ($ag as $x): ?><a class="card seo-card" href="<?= h(abs_url('cabs.html?a=' . rawurlencode($x['slug']))) ?>"><b><?= h($x['brand'] ?: $x['name']) ?></b><span class="mut"><?= (int)$x['veh'] ?> vehicles<?= $x['km'] ? ' · from ' . inr($x['km']) . '/km' : '' ?></span><span><?= $x['rating'] ? '★ ' . h($x['rating']) : 'New' ?></span></a><?php endforeach ?></div>
 <?php else: ?><p>No agency in <?= h($from) ?> is listed yet. <a href="<?= h(abs_url('./')) ?>">Send a free callback request</a> and a partner will call you.</p><?php endif ?>
 <p>Also see: <a href="<?= h(abs_url(u_city($from))) ?>">travel in <?= h($from) ?></a><?php foreach (seo_cities(500) as $c) if ($c['city'] === $to): ?> · <a href="<?= h(abs_url(u_city($to))) ?>">travel in <?= h($to) ?></a><?php endif ?> · <a href="<?= h(abs_url('cab/' . city_slug($to) . '-to-' . city_slug($from))) ?>"><?= h($to) ?> to <?= h($from) ?> cab</a></p>
 <?= seo_faq_html($faq) ?>
 <?= seo_share($canon, $from . ' to ' . $to . ' cab') ?>
</main>
<?php seo_foot();
