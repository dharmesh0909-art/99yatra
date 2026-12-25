<?php
/* Public, server-rendered profile of an agency / host: cabs, tours and stays. Booking happens on index.html?a=slug. */
require __DIR__ . '/seo_lib.php';
$sl = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['a'] ?? '')));
$a = $sl !== '' ? q_one("SELECT * FROM agencies WHERE slug=? AND status='active'", [$sl]) : null;
if (!$a) not_found('This agency page is not available.');
$name = $a['brand'] ?: $a['name']; $canon = u_agency($a);
$veh = q_rows("SELECT name,mode,seats,rate,ac,fuel FROM vehicles WHERE agency_id=? AND status='approved' ORDER BY mode,rate LIMIT 40", [$a['id']]);
$tours = tbl_exists('tours') ? q_rows("SELECT id,title,days,nights,price_pp,cover,dest FROM tours WHERE agency_id=? AND status='active' ORDER BY id DESC", [$a['id']]) : [];
$stays = tbl_exists('stays') ? q_rows("SELECT id,name,kind,city,area,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) from_price FROM stays s WHERE agency_id=? AND status='active'", [$a['id']]) : [];
$rt = q_one('SELECT ROUND(AVG(rating),1) r,COUNT(*) n FROM reviews WHERE agency_id=?', [$a['id']]) ?: ['r' => null, 'n' => 0];
$revs = q_rows('SELECT r.rating,r.comment,r.created_at,u.name FROM reviews r JOIN users u ON u.id=r.customer_id WHERE r.agency_id=? AND r.comment<>\'\' ORDER BY r.id DESC LIMIT 6', [$a['id']]);
$types = array_filter(explode(',', (string)$a['types'])); $TL = ['taxi' => 'Taxi & outstation cabs', 'bike' => 'Bike rental', 'rent' => 'Self-drive rental', 'bus' => 'Bus & tempo traveller', 'stay' => 'Stays', 'tour' => 'Tour packages'];
$offer = implode(', ', array_map(fn($t) => $TL[$t] ?? $t, $types));
$cars = array_values(array_filter($veh, fn($v) => $v['mode'] === 'taxi')); $minkm = $cars ? min(array_column($cars, 'rate')) : 0;
$title = $name . ' – ' . ($offer ?: 'Travel agency') . ' in ' . $a['city'] . ' | ' . SEO_BRAND;
$desc = $name . ' in ' . $a['city'] . ': ' . ($offer ?: 'cabs and travel') . '. ' . ($a['tagline'] ? $a['tagline'] . '. ' : '') . ($veh ? count($veh) . ' vehicles' . ($minkm ? ' from ' . inr($minkm) . '/km' : '') . '. ' : '') . ($tours ? count($tours) . ' tour packages. ' : '') . ($rt['n'] ? 'Rated ' . $rt['r'] . '/5 by ' . $rt['n'] . ' customers. ' : '') . 'Book directly on ' . SEO_BRAND . '.';
$ld = array_filter(['@context' => 'https://schema.org', '@type' => 'TravelAgency', '@id' => abs_url($canon), 'name' => $name, 'url' => abs_url($canon), 'description' => trim_text($desc, 300),
       'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $a['address'] ?: null, 'addressLocality' => $a['city'], 'addressRegion' => 'Madhya Pradesh', 'addressCountry' => 'IN']),
       'telephone' => $a['pub_phone'] && empty($a['demo']) ? '+91' . $a['pub_phone'] : null, 'areaServed' => $a['city'], 'priceRange' => $minkm ? inr($minkm) . '/km+' : null,
       'aggregateRating' => $rt['n'] && empty($a['demo']) ? ['@type' => 'AggregateRating', 'ratingValue' => (float)$rt['r'], 'reviewCount' => (int)$rt['n'], 'bestRating' => 5] : null,
       'makesOffer' => array_merge(array_map(fn($t) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'TouristTrip', 'name' => $t['title'], 'url' => abs_url(u_tour($t))], 'price' => (int)$t['price_pp'], 'priceCurrency' => 'INR'], array_slice($tours, 0, 10)),
                                  array_map(fn($v) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $v['name'] . ($v['mode'] === 'taxi' ? ' cab with driver' : ' on rent')], 'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (int)$v['rate'], 'priceCurrency' => 'INR', 'unitText' => $v['mode'] === 'taxi' ? 'km' : 'day']], array_slice($veh, 0, 10)))]);
seo_head(['title' => $title, 'desc' => $desc, 'canonical' => $canon, 'type' => 'business.business', 'geo' => $a['city'], 'noindex' => !empty($a['demo']), 'brand_sub' => 'Agency',
          'ld' => [$ld], 'crumbs' => [['Home', './'], [$a['city'], u_city($a['city'])], [$name]]]);
?>
<main id="main" class="wrap seo-page"><div class="s4-dgrid"><article>
 <h1 class="seo-h1"><?= h($name) ?><?php if (!empty($a['verified'])): ?> <span class="vbadge" title="Documents checked by 99yatra">✓ Verified</span><?php endif ?></h1>
 <p class="mut"><?= h($offer ?: 'Travel agency') ?> · <?= h($a['city']) ?><?= $rt['n'] ? ' · ★ ' . h($rt['r']) . ' (' . (int)$rt['n'] . ' reviews)' : '' ?></p>
 <?php if ($a['tagline']): ?><p><?= h($a['tagline']) ?></p><?php endif ?>
 <?php if ($veh): ?><h2>Vehicles and fares</h2><table class="seo-table"><thead><tr><th>Vehicle</th><th>Seats</th><th>Fare</th></tr></thead><tbody><?php foreach ($veh as $v): ?><tr><td><?= h($v['name']) ?><?= $v['ac'] ? ' · AC' : '' ?><?= $v['mode'] === 'rent' ? ' · self-drive' : '' ?></td><td><?= (int)$v['seats'] ?></td><td><b><?= inr($v['rate']) ?></b> <span class="mut"><?= $v['mode'] === 'taxi' ? 'per km' : 'per day' ?></span></td></tr><?php endforeach ?></tbody></table><?php endif ?>
 <?php if ($tours): ?><h2>Tour packages</h2><ul class="seo-links"><?php foreach ($tours as $t): ?><li><a href="<?= h(abs_url(u_tour($t))) ?>"><?= h($t['cover'] . ' ' . $t['title']) ?></a> — <?= (int)$t['days'] ?>D/<?= (int)$t['nights'] ?>N from <?= inr($t['price_pp']) ?></li><?php endforeach ?></ul><?php endif ?>
 <?php if ($stays): ?><h2>Stays</h2><ul class="seo-links"><?php foreach ($stays as $s): ?><li><a href="<?= h(abs_url(u_stay($s))) ?>"><?= h($s['name']) ?></a> — <?= h($s['city']) ?><?= $s['from_price'] ? ' from ' . inr($s['from_price']) . '/night' : '' ?></li><?php endforeach ?></ul><?php endif ?>
 <?php if ($revs): ?><h2>What customers say</h2><div class="s4-revs"><?php foreach ($revs as $r): ?><div class="s4-rev"><b><?= h(explode(' ', trim($r['name']))[0]) ?></b> <span class="s4-st"><?= str_repeat('★', (int)$r['rating']) ?></span><p><?= h($r['comment']) ?></p></div><?php endforeach ?></div><?php endif ?>
 <?= seo_share($canon, $name . ' – ' . $a['city']) ?>
</article><aside class="s4-box"><p style="margin:0 0 10px"><b>Book <?= h($name) ?></b></p><a class="btn pri block" href="<?= h(abs_url('index.html?a=' . rawurlencode($a['slug']))) ?>">🚖 Book a ride</a><?php if ($tours): ?><a class="btn block" style="margin-top:8px" href="<?= h(abs_url('tours.html')) ?>">🧳 See tour packages</a><?php endif ?><p class="mut" style="font-size:13px">You book and pay the agency directly.</p></aside></div></main>
<?php seo_foot();
