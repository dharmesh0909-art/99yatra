<?php
/* City landing page: cabs, stays, tours and events in one place — built only from real listings on the site.
   Pages for places with no real listing are noindex, so search engines never see empty pages. */
require __DIR__ . '/seo_lib.php';
$cs = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['c'] ?? '')));
$city = null; foreach (seo_cities(500) as $c) if (city_slug($c['city']) === $cs) { $city = $c['city']; break; }
$demoOnly = false;
if (!$city) {   /* a place that only has demo data: show it, but tell search engines not to index it */
    $parts = ["SELECT city FROM agencies WHERE status='active'"]; if (tbl_exists('stays')) $parts[] = "SELECT city FROM stays WHERE status='active'";
    foreach (q_rows('SELECT DISTINCT city FROM (' . implode(' UNION ALL ', $parts) . ') x') as $c) if (city_slug($c['city']) === $cs) { $city = $c['city']; $demoOnly = true; break; }
}
if (!$city) not_found('We do not have listings in this place yet.');
$canon = u_city($city); $like = $city;
$ag = q_rows("SELECT a.name,a.brand,a.slug,a.types,(SELECT COUNT(*) FROM vehicles v WHERE v.agency_id=a.id AND v.status='approved') veh,(SELECT MIN(rate) FROM vehicles v WHERE v.agency_id=a.id AND v.status='approved' AND v.mode='taxi') km,(SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.agency_id=a.id) rating FROM agencies a WHERE a.city=? AND a.status='active' AND a.slug IS NOT NULL" . ($demoOnly ? '' : ' AND COALESCE(a.demo,0)=0') . " ORDER BY rating DESC,veh DESC LIMIT 30", [$like]);
$st = tbl_exists('stays') ? q_rows("SELECT s.id,s.name,s.kind,s.city,s.area,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) from_price,(SELECT ROUND(AVG(rating),1) FROM stay_reviews rv WHERE rv.stay_id=s.id) rating FROM stays s WHERE s.city=? AND s.status='active'" . ($demoOnly ? '' : ' AND s.demo=0') . " ORDER BY rating DESC LIMIT 30", [$like]) : [];
$to = tbl_exists('tours') ? q_rows("SELECT t.id,t.title,t.days,t.nights,t.price_pp,t.cover FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE (a.city=? OR t.start_city=? OR t.dest LIKE ?) AND t.status='active' AND a.status='active'" . ($demoOnly ? '' : ' AND t.demo=0') . " ORDER BY t.price_pp LIMIT 20", [$like, $like, '%' . $like . '%']) : [];
$ev = tbl_exists('travel_events') ? q_rows("SELECT title,starts,ends,place FROM travel_events WHERE active=1 AND COALESCE(demo,0)=0 AND city LIKE ? AND COALESCE(ends,starts)>=CURDATE() ORDER BY starts LIMIT 6", ['%' . $like . '%']) : [];
$KIND = ['hotel' => 'Hotel', 'hostel' => 'Hostel', 'homestay' => 'Homestay', 'home' => 'Entire home', 'villa' => 'Villa', 'private_room' => 'Private room', 'guesthouse' => 'Guest house', 'dharamshala' => 'Dharamshala', 'resort' => 'Resort', 'camp' => 'Camp'];
$stayFrom = $st ? min(array_filter(array_column($st, 'from_price')) ?: [0]) : 0; $kmFrom = $ag ? min(array_filter(array_column($ag, 'km')) ?: [0]) : 0; $tourFrom = $to ? min(array_column($to, 'price_pp')) : 0;
$hostels = array_filter($st, fn($s) => $s['kind'] === 'hostel');
$title = 'Cabs, stays & tour packages in ' . $city . ($stayFrom ? ' – stays from ' . inr($stayFrom) : '') . ' | ' . SEO_BRAND;
$desc = 'Book in ' . $city . ' directly with local businesses: ' . count($ag) . ' cab & travel agencies' . ($kmFrom ? ' (from ' . inr($kmFrom) . '/km)' : '') . ', ' . count($st) . ' stays' . ($stayFrom ? ' from ' . inr($stayFrom) . '/night' : '') . ' and ' . count($to) . ' tour packages' . ($tourFrom ? ' from ' . inr($tourFrom) : '') . '. ' . $city . ' में टैक्सी, होटल और टूर पैकेज।';
$faq = [];
if ($kmFrom) $faq[] = ['How much does a cab cost in ' . $city . '?', 'On ' . SEO_BRAND . ', cab fares in ' . $city . ' start at ' . inr($kmFrom) . ' per km with a driver. Each agency shows its own rate, and you see the estimated fare before booking.'];
if ($stayFrom) $faq[] = ['What is the cheapest stay in ' . $city . '?', 'Stays listed in ' . $city . ' start at ' . inr($stayFrom) . ' per night' . ($hostels ? ', including backpacker hostel dorm beds' : '') . '. There are ' . count($st) . ' places to choose from, including ' . implode(', ', array_unique(array_map(fn($s) => strtolower($KIND[$s['kind']] ?? 'stay') . 's', $st))) . '.'];
if ($tourFrom) $faq[] = ['Are there tour packages from ' . $city . '?', count($to) . ' tour packages are available, starting at ' . inr($tourFrom) . ' per person, with optional add-ons like hotel upgrades and meals.'];
$faq[] = ['How do I pay?', 'You book on ' . SEO_BRAND . ' and pay the agency or host directly, by UPI or cash. ' . SEO_BRAND . ' does not hold your money.'];
$ld = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Travel in ' . $city, 'url' => abs_url($canon), 'description' => $desc, 'about' => ['@type' => 'City', 'name' => $city, 'containedInPlace' => ['@type' => 'State', 'name' => 'Madhya Pradesh']],
       'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_merge(array_map(fn($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url(u_stay($s)), 'name' => $s['name']], $st, array_keys($st)),
           array_map(fn($t, $i) => ['@type' => 'ListItem', 'position' => count($st) + $i + 1, 'url' => abs_url(u_tour($t)), 'name' => $t['title']], $to, array_keys($to)))]];
seo_head(['title' => $title, 'desc' => $desc, 'canonical' => $canon, 'image' => 'assets/og-default.png', 'geo' => $city, 'noindex' => $demoOnly || (!$ag && !$st && !$to), 'brand_sub' => $city,
          'ld' => [$ld, seo_faq_ld($faq)], 'crumbs' => [['Home', './'], ['Explore', 'explore.php'], [$city]]]);
?>
<section class="hero"><div class="wrap"><h1>Travel in <?= h($city) ?></h1><p>Cabs, stays and tour packages from local businesses in <?= h($city) ?> — book directly, pay the agency or host.</p>
 <ul class="seo-facts seo-facts-hero"><?php if ($ag): ?><li>🚖 <?= count($ag) ?> agencies<?= $kmFrom ? ' · from ' . inr($kmFrom) . '/km' : '' ?></li><?php endif ?><?php if ($st): ?><li>🏨 <?= count($st) ?> stays<?= $stayFrom ? ' · from ' . inr($stayFrom) . '/night' : '' ?></li><?php endif ?><?php if ($to): ?><li>🧳 <?= count($to) ?> tours<?= $tourFrom ? ' · from ' . inr($tourFrom) : '' ?></li><?php endif ?></ul></div></section>
<main id="main" class="wrap seo-page">
 <?php if ($st): ?><h2>Stays in <?= h($city) ?></h2><div class="seo-cards"><?php foreach ($st as $s): ?><a class="card seo-card" href="<?= h(abs_url(u_stay($s))) ?>"><b><?= h($s['name']) ?></b><span class="mut"><?= h(($KIND[$s['kind']] ?? 'Stay') . ($s['area'] ? ' · ' . $s['area'] : '')) ?></span><span><?= $s['from_price'] ? 'from <b>' . inr($s['from_price']) . '</b>/night' : '' ?><?= $s['rating'] ? ' · ★ ' . h($s['rating']) : '' ?></span></a><?php endforeach ?></div><p><a href="<?= h(abs_url('stays.html?q=' . rawurlencode($city))) ?>">Check dates and book a stay in <?= h($city) ?> →</a></p><?php endif ?>
 <?php if ($ag): ?><h2>Cab &amp; travel agencies in <?= h($city) ?></h2><div class="seo-cards"><?php foreach ($ag as $x): ?><a class="card seo-card" href="<?= h(abs_url(u_agency($x))) ?>"><b><?= h($x['brand'] ?: $x['name']) ?></b><span class="mut"><?= (int)$x['veh'] ?> vehicles<?= $x['km'] ? ' · from ' . inr($x['km']) . '/km' : '' ?></span><span><?= $x['rating'] ? '★ ' . h($x['rating']) : '' ?></span></a><?php endforeach ?></div><?php endif ?>
 <?php if ($to): ?><h2>Tour packages</h2><div class="seo-cards"><?php foreach ($to as $t): ?><a class="card seo-card" href="<?= h(abs_url(u_tour($t))) ?>"><b><?= h($t['cover'] . ' ' . $t['title']) ?></b><span class="mut"><?= (int)$t['days'] ?> days / <?= (int)$t['nights'] ?> nights</span><span>from <b><?= inr($t['price_pp']) ?></b> per person</span></a><?php endforeach ?></div><?php endif ?>
 <?php if ($ev): ?><h2>Upcoming events in <?= h($city) ?></h2><ul class="seo-links"><?php foreach ($ev as $e): ?><li><b><?= h($e['title']) ?></b> — <?= h(date('j M Y', strtotime($e['starts']))) ?><?= $e['ends'] && $e['ends'] !== $e['starts'] ? ' to ' . h(date('j M Y', strtotime($e['ends']))) : '' ?><?= $e['place'] ? ', ' . h($e['place']) : '' ?></li><?php endforeach ?></ul><p><a href="<?= h(abs_url('events.php')) ?>">All melas and events →</a></p><?php endif ?>
 <?= seo_faq_html($faq) ?>
 <?= seo_share($canon, 'Cabs, stays and tours in ' . $city) ?>
</main>
<?php seo_foot();
