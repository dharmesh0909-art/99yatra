<?php
/* Public, server-rendered page for one tour package. Booking happens on tours.html. */
require __DIR__ . '/seo_lib.php';
if (!tbl_exists('tours')) not_found();
$id = (int)($_GET['id'] ?? 0);
$t = q_one("SELECT t.*,COALESCE(a.brand,a.name) agency,a.slug agency_slug,a.city agency_city,COALESCE(a.verified,0) verified FROM tours t JOIN agencies a ON a.id=t.agency_id AND a.status='active' WHERE t.id=? AND t.status='active'", [$id]);
if (!$t) not_found('This tour package is not available any more. See other tours.');
$canon = u_tour($t);
$it = json_decode((string)$t['itinerary'], true) ?: []; $inc = json_decode((string)$t['inclusions'], true) ?: []; $exc = json_decode((string)$t['exclusions'], true) ?: [];
$add = q_rows('SELECT name,price,per FROM tour_addons WHERE tour_id=? AND active=1 ORDER BY price', [$id]);
$PER = ['person' => 'per person', 'booking' => 'per booking', 'night' => 'per night', 'person_night' => 'per person per night'];
$dur = $t['days'] . ' day' . ($t['days'] > 1 ? 's' : '') . ($t['nights'] ? ' / ' . $t['nights'] . ' night' . ($t['nights'] > 1 ? 's' : '') : '');
$title = $t['title'] . ' (' . $t['days'] . 'D/' . $t['nights'] . 'N) from ' . inr($t['price_pp']) . ' | ' . SEO_BRAND;
$desc = $t['title'] . ': ' . $dur . ($t['dest'] ? ' covering ' . $t['dest'] : '') . ($t['start_city'] ? ', starting from ' . $t['start_city'] : '') . '. From ' . inr($t['price_pp']) . ' per person. ' . ($t['highlights'] ? $t['highlights'] . '. ' : '') . 'By ' . $t['agency'] . '.';
$ld = ['@context' => 'https://schema.org', '@type' => 'TouristTrip', '@id' => abs_url($canon), 'name' => $t['title'], 'url' => abs_url($canon), 'description' => trim_text($desc, 300),
       'touristType' => ['Pilgrims', 'Families', 'Groups'],
       'provider' => ['@type' => 'TravelAgency', 'name' => $t['agency'], 'url' => $t['agency_slug'] ? abs_url(u_agency(['slug' => $t['agency_slug']])) : abs_url('./'), 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $t['agency_city'], 'addressCountry' => 'IN']],
       'offers' => ['@type' => 'Offer', 'price' => (int)$t['price_pp'], 'priceCurrency' => 'INR', 'availability' => 'https://schema.org/InStock', 'url' => abs_url('tours.html#t' . $id), 'eligibleQuantity' => ['@type' => 'QuantitativeValue', 'minValue' => (int)$t['min_pax'], 'maxValue' => (int)$t['max_pax']]]];
if ($it) $ld['itinerary'] = ['@type' => 'ItemList', 'numberOfItems' => count($it), 'itemListElement' => array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => ['@type' => 'TouristAttraction', 'name' => trim_text($x, 110)]], $it, array_keys($it))];
$faq = [['How much does the ' . $t['title'] . ' cost?', 'It starts at ' . inr($t['price_pp']) . ' per adult' . ((int)$t['child_pp'] ? ' and ' . inr($t['child_pp']) . ' per child' : '') . '. Optional add-ons such as hotel upgrades or meals are added only if you choose them.'],
        ['How many days is the tour?', 'The tour is ' . $dur . ($t['start_city'] ? ', starting from ' . $t['start_city'] : '') . '.']];
if ($inc) $faq[] = ['What is included?', implode('; ', $inc) . '.'];
seo_head(['title' => $title, 'desc' => $desc, 'canonical' => $canon, 'image' => 'assets/og-tours.png', 'type' => 'product', 'geo' => $t['start_city'] ?: $t['agency_city'], 'noindex' => !empty($t['demo']), 'brand_sub' => 'Tour packages',
          'ld' => [$ld, seo_faq_ld($faq)], 'crumbs' => [['Home', './'], ['Tour packages', 'tours.html'], [$t['title']]]]);
?>
<main id="main" class="wrap seo-page">
 <div class="s4-dgrid"><article>
  <div class="t3-cov big" style="margin-top:18px"><?= h($t['cover']) ?></div>
  <h1 class="seo-h1"><?= h($t['title']) ?></h1><?php if ((int)$t['verified']): ?><p><span class="vbadge" title="Agency documents checked by 99yatra">✓ Verified agency</span></p><?php endif ?>
  <ul class="seo-facts"><li><b>From <?= inr($t['price_pp']) ?></b> per adult<?= (int)$t['child_pp'] ? ' · ' . inr($t['child_pp']) . ' per child' : '' ?></li><li><?= h($dur) ?></li><?php if ($t['dest']): ?><li>Places: <?= h($t['dest']) ?></li><?php endif ?><?php if ($t['start_city']): ?><li>Starts from <?= h($t['start_city']) ?></li><?php endif ?><li><?= (int)$t['min_pax'] ?>–<?= (int)$t['max_pax'] ?> travellers</li><li>By <?= $t['agency_slug'] ? '<a href="' . h(abs_url(u_agency(['slug' => $t['agency_slug']]))) . '">' . h($t['agency']) . '</a>' : h($t['agency']) ?></li></ul>
  <?php if ($t['highlights']): ?><p><?= h($t['highlights']) ?></p><?php endif ?>
  <?php if ($it): ?><h2>Day-wise plan</h2><ol class="t3-it"><?php foreach ($it as $x): ?><li><?= h($x) ?></li><?php endforeach ?></ol><?php endif ?>
  <?php if ($inc || $exc): ?><div class="t3-two"><?php if ($inc): ?><div><h2>Included</h2><ul class="t3-ok"><?php foreach ($inc as $x): ?><li><?= h($x) ?></li><?php endforeach ?></ul></div><?php endif ?><?php if ($exc): ?><div><h2>Not included</h2><ul class="t3-no"><?php foreach ($exc as $x): ?><li><?= h($x) ?></li><?php endforeach ?></ul></div><?php endif ?></div><?php endif ?>
  <?php if ($add): ?><h2>Optional add-ons</h2><table class="seo-table"><tbody><?php foreach ($add as $x): ?><tr><td><?= h($x['name']) ?></td><td><b><?= inr($x['price']) ?></b> <span class="mut"><?= h($PER[$x['per']] ?? '') ?></span></td></tr><?php endforeach ?></tbody></table><?php endif ?>
  <?= seo_faq_html($faq) ?>
  <?= seo_share($canon, $t['title'] . ' from ' . inr($t['price_pp'])) ?>
 </article>
 <aside class="s4-box"><div class="s4-boxp"><b><?= inr($t['price_pp']) ?></b> <span class="mut">/ person</span></div><p class="mut" style="margin:4px 0 12px"><?= h($dur) ?></p><a class="btn pri block" href="<?= h(abs_url('tours.html#t' . $id)) ?>">Choose date &amp; book</a><p class="mut" style="font-size:13px">The agency confirms availability and calls you. Pay the agency directly.</p></aside></div>
</main>
<?php seo_foot();
