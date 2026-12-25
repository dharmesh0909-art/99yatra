<?php
/* Public, server-rendered page for one stay (hotel, hostel, homestay, entire home, villa…). Booking happens on stays.html. */
require __DIR__ . '/seo_lib.php';
if (!tbl_exists('stays')) not_found();
$id = (int)($_GET['id'] ?? 0);
$s = q_one("SELECT s.*,COALESCE(a.brand,a.name) partner,a.slug agency_slug,YEAR(a.created_at) since,COALESCE(a.verified,0) verified FROM stays s JOIN agencies a ON a.id=s.agency_id AND a.status='active' WHERE s.id=? AND s.status='active'", [$id]);
if (!$s) not_found('This stay is not listed any more. See other stays nearby.');
$canon = u_stay($s);
$rooms = q_rows('SELECT name,unit,guests,price,weekend_price,meals,ac,gender FROM stay_rooms WHERE stay_id=? AND active=1 ORDER BY price', [$id]);
$photos = tbl_exists('stay_photos') ? array_column(q_rows('SELECT file FROM stay_photos WHERE stay_id=? ORDER BY sort,id LIMIT 12', [$id]), 'file') : [];
$rt = tbl_exists('stay_reviews') ? q_one('SELECT ROUND(AVG(rating),1) r,COUNT(*) n FROM stay_reviews WHERE stay_id=?', [$id]) : ['r' => null, 'n' => 0];
$revs = tbl_exists('stay_reviews') ? q_rows('SELECT rv.rating,rv.comment,rv.reply,rv.created_at,u.name FROM stay_reviews rv JOIN users u ON u.id=rv.customer_id WHERE rv.stay_id=? ORDER BY rv.id DESC LIMIT 10', [$id]) : [];
$KIND = ['hotel' => 'Hotel', 'hostel' => 'Backpacker hostel', 'homestay' => 'Homestay', 'home' => 'Entire home / flat', 'villa' => 'Villa / farmhouse', 'private_room' => 'Private room', 'guesthouse' => 'Guest house', 'dharamshala' => 'Dharamshala', 'resort' => 'Resort', 'camp' => 'Camp'];
$TYPE = ['hotel' => 'Hotel', 'hostel' => 'Hostel', 'resort' => 'Resort', 'camp' => 'Campground', 'homestay' => 'BedAndBreakfast', 'guesthouse' => 'BedAndBreakfast', 'home' => 'VacationRental', 'villa' => 'VacationRental'];
$AM = ['wifi' => 'Wi-Fi', 'ac' => 'Air conditioning', 'parking' => 'Parking', 'hot_water' => 'Hot water', 'lift' => 'Lift', 'restaurant' => 'Restaurant', 'lockers' => 'Lockers', 'kitchen' => 'Kitchen', 'washing' => 'Washing machine', 'laundry' => 'Laundry service', 'common_room' => 'Common room', 'workspace' => 'Workspace', 'tv' => 'TV', 'balcony' => 'Balcony / terrace', 'garden' => 'Garden', 'pool' => 'Swimming pool', 'pets' => 'Pets allowed', 'family' => 'Family friendly', 'couple' => 'Couple friendly', 'temple_near' => 'Near temple', 'pickup' => 'Station pickup', 'pure_veg' => 'Pure veg food', 'cctv' => 'CCTV', 'power_backup' => 'Power backup', 'self_checkin' => 'Self check-in'];
$MEALS = ['room_only' => 'Room only', 'breakfast' => 'With breakfast', 'half_board' => 'Breakfast + dinner', 'full_board' => 'All meals'];
$am = array_values(array_filter(array_map(fn($k) => $AM[$k] ?? null, explode(',', (string)$s['amenities']))));
$from = $rooms ? min(array_column($rooms, 'price')) : 0;
$kind = $KIND[$s['kind']] ?? 'Stay';
$facts = array_filter([$s['bedrooms'] ? $s['bedrooms'] . ' bedroom' . ($s['bedrooms'] > 1 ? 's' : '') : '', $s['beds'] ? $s['beds'] . ' beds' : '', $s['baths'] ? $s['baths'] . ' bath' . ($s['baths'] > 1 ? 's' : '') : '', $s['max_guests'] ? 'up to ' . $s['max_guests'] . ' guests' : '']);
$title = $s['name'] . ' – ' . $kind . ' in ' . $s['city'] . ($from ? ' from ' . inr($from) . '/night' : '') . ' | ' . SEO_BRAND;
$desc = $kind . ' in ' . ($s['area'] ? $s['area'] . ', ' : '') . $s['city'] . ($from ? ' from ' . inr($from) . ' per night' : '') . ($rt['n'] ? ', rated ' . $rt['r'] . '/5 by ' . $rt['n'] . ' guests' : '') . '. ' . ($s['near'] ? $s['near'] . '. ' : '') . ($am ? implode(', ', array_slice($am, 0, 5)) . '. ' : '') . 'Book directly with the host on ' . SEO_BRAND . '.';
$ld = ['@context' => 'https://schema.org', '@type' => $TYPE[$s['kind']] ?? 'LodgingBusiness', '@id' => abs_url($canon), 'name' => $s['name'], 'url' => abs_url($canon), 'description' => trim_text($s['about'] ?: $desc, 300),
       'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $s['city'], 'streetAddress' => $s['area'] ?: null, 'addressRegion' => 'Madhya Pradesh', 'addressCountry' => 'IN']),
       'checkinTime' => $s['checkin'], 'checkoutTime' => $s['checkout'], 'priceRange' => $from ? inr($from) . '+ per night' : null,
       'amenityFeature' => array_map(fn($x) => ['@type' => 'LocationFeatureSpecification', 'name' => $x, 'value' => true], $am)];
if ($photos) $ld['image'] = array_map(fn($f) => abs_url('uploads/' . $f), array_slice($photos, 0, 6));
if ($s['max_guests']) $ld['occupancy'] = ['@type' => 'QuantitativeValue', 'maxValue' => (int)$s['max_guests']];
if ($s['bedrooms']) $ld['numberOfRooms'] = (int)$s['bedrooms'];
if ($s['kind'] === 'pets' || strpos((string)$s['amenities'], 'pets') !== false) $ld['petsAllowed'] = true;
if ($rt['n'] && empty($s['demo'])) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (float)$rt['r'], 'reviewCount' => (int)$rt['n'], 'bestRating' => 5, 'worstRating' => 1];
    $ld['review'] = array_map(fn($r) => ['@type' => 'Review', 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5], 'author' => ['@type' => 'Person', 'name' => explode(' ', trim($r['name']))[0]], 'datePublished' => substr($r['created_at'], 0, 10), 'reviewBody' => $r['comment'] ?: null], array_slice($revs, 0, 5)); }
if ($from) $ld['makesOffer'] = array_map(fn($r) => ['@type' => 'Offer', 'name' => $r['name'], 'price' => (int)$r['price'], 'priceCurrency' => 'INR', 'availability' => 'https://schema.org/InStock', 'url' => abs_url('stays.html#s' . $id)], array_slice($rooms, 0, 6));
$ld = array_filter($ld, fn($v) => $v !== null && $v !== []);
$faq = [['How much does ' . $s['name'] . ' cost per night?', $from ? 'Prices start at ' . inr($from) . ' per night' . (count($rooms) > 1 ? ' (' . count($rooms) . ' options)' : '') . '. Friday and Saturday prices can be higher. The exact total for your dates is shown before you book.' : 'Check the booking page for prices for your dates.'],
        ['What are the check-in and check-out times?', 'Check-in is from ' . $s['checkin'] . ' and check-out is by ' . $s['checkout'] . '.'],
        ['How do I book?', 'Open the booking page, choose your dates and guests, and send the request' . ((int)$s['instant'] ? ' — this place confirms instantly' : ' — the host confirms it') . '. You pay the host directly.']];
if ($s['cancel_policy'] ?? null) $faq[] = ['What is the cancellation policy?', ['flexible' => 'Free cancellation up to 1 day before check-in.', 'moderate' => 'Free cancellation up to 5 days before check-in.', 'strict' => 'Free cancellation up to 14 days before check-in.'][$s['cancel_policy']]];
seo_head(['title' => $title, 'desc' => $desc, 'canonical' => $canon, 'image' => $photos ? 'uploads/' . $photos[0] : 'assets/og-stays.png', 'image_alt' => $s['name'], 'type' => 'place', 'geo' => $s['city'], 'noindex' => !empty($s['demo']), 'brand_sub' => 'Stays',
          'ld' => [$ld, seo_faq_ld($faq)], 'crumbs' => [['Home', './'], ['Stays', 'stays.html'], [$s['city'], u_city($s['city'])], [$s['name']]]]);
?>
<main id="main" class="wrap seo-page">
 <?php if ($photos): ?><div class="s4-gal n<?= min(count($photos), 5) ?> seo-gal"><?php foreach (array_slice($photos, 0, 5) as $i => $f): ?><img src="<?= h(abs_url('uploads/' . $f)) ?>" alt="<?= h($s['name'] . ' photo ' . ($i + 1)) ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>><?php endforeach ?></div><?php endif ?>
 <div class="s4-dgrid">
 <article>
  <h1 class="seo-h1"><?= h($s['name']) ?></h1><?php if ((int)$s['verified']): ?><p><span class="vbadge" title="Host documents checked by 99yatra">✓ Verified host</span></p><?php endif ?>
  <p class="mut"><?= h($kind) ?> · <?= h(($s['area'] ? $s['area'] . ', ' : '') . $s['city']) ?><?= $rt['n'] ? ' · ★ ' . h($rt['r']) . ' (' . (int)$rt['n'] . ' reviews)' : '' ?></p>
  <ul class="seo-facts"><?php if ($from): ?><li><b>From <?= inr($from) ?></b> per night</li><?php endif ?><?php if ($facts): ?><li><?= h(implode(' · ', $facts)) ?></li><?php endif ?><li>Check-in <?= h($s['checkin']) ?> · check-out <?= h($s['checkout']) ?></li><?php if ((int)$s['min_nights'] > 1): ?><li>Minimum <?= (int)$s['min_nights'] ?> nights</li><?php endif ?><li><?= (int)$s['instant'] ? '⚡ Instant booking' : 'Host confirms each request' ?></li><li>Hosted by <?= h($s['partner']) ?> (on <?= SEO_BRAND ?> since <?= h($s['since']) ?>)</li></ul>
  <?php if ($s['near']): ?><p>📍 <?= h($s['near']) ?></p><?php endif ?>
  <?php if ($s['about']): ?><p><?= nl2br(h($s['about'])) ?></p><?php endif ?>
  <?php if ($am): ?><h2>Facilities</h2><ul class="s4-amg seo-list"><?php foreach ($am as $x): ?><li><?= h($x) ?></li><?php endforeach ?></ul><?php endif ?>
  <?php if ($rooms): ?><h2>Rooms and prices</h2><table class="seo-table"><thead><tr><th>Option</th><th>Guests</th><th>Meals</th><th>Price / night</th></tr></thead><tbody><?php foreach ($rooms as $r): ?><tr><td><?= h($r['name']) ?><?= $r['unit'] === 'bed' ? ' (dorm bed' . ($r['gender'] !== 'any' ? ', ' . h($r['gender']) . ' only' : '') . ')' : '' ?><?= $r['ac'] ? ' · AC' : '' ?></td><td><?= $r['unit'] === 'bed' ? '1' : (int)$r['guests'] ?></td><td><?= h($MEALS[$r['meals']] ?? '') ?></td><td><b><?= inr($r['price']) ?></b><?= (int)$r['weekend_price'] ? '<br><small class="mut">Fri/Sat ' . inr($r['weekend_price']) . '</small>' : '' ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
  <?php if ($s['rules']): ?><h2>House rules</h2><p><?= h($s['rules']) ?></p><?php endif ?>
  <?php if ($revs): ?><h2>Guest reviews</h2><div class="s4-revs"><?php foreach ($revs as $r): ?><div class="s4-rev"><b><?= h(explode(' ', trim($r['name']))[0]) ?></b> <span class="s4-st"><?= str_repeat('★', (int)$r['rating']) ?></span><div class="mut" style="font-size:13px"><?= h(date('M Y', strtotime($r['created_at']))) ?></div><?php if ($r['comment']): ?><p><?= h($r['comment']) ?></p><?php endif ?><?php if ($r['reply']): ?><p class="mut">Host: <?= h($r['reply']) ?></p><?php endif ?></div><?php endforeach ?></div><?php endif ?>
  <?= seo_faq_html($faq) ?>
  <?= seo_share($canon, $s['name'] . ' – ' . $kind . ' in ' . $s['city']) ?>
 </article>
 <aside class="s4-box"><div class="s4-boxp"><?= $from ? '<b>' . inr($from) . '</b> <span class="mut">/ night</span>' : '' ?></div><p class="mut" style="margin:4px 0 12px"><?= h($kind) ?> in <?= h($s['city']) ?></p><a class="btn pri block" href="<?= h(abs_url('stays.html#s' . $id)) ?>">Check dates &amp; book</a><p class="mut" style="font-size:13px">You pay the host directly. Address and phone are shared after the booking is confirmed.</p>
 <p style="font-size:14px"><a href="<?= h(abs_url(u_city($s['city']))) ?>">More stays, cabs and tours in <?= h($s['city']) ?> →</a></p></aside>
 </div>
</main>
<?php seo_foot();
