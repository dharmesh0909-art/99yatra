<?php
/* Explore hub: every place, stay, tour and agency on one crawlable page (strong internal linking for search engines and AI assistants). */
require __DIR__ . '/seo_lib.php';
$cities = seo_cities(200);
$st = tbl_exists('stays') ? q_rows("SELECT s.id,s.name,s.city,s.kind,(SELECT MIN(price) FROM stay_rooms r WHERE r.stay_id=s.id AND r.active=1) from_price FROM stays s JOIN agencies a ON a.id=s.agency_id AND a.status='active' WHERE s.status='active' AND s.demo=0 ORDER BY s.city,s.name LIMIT 300") : [];
$to = tbl_exists('tours') ? q_rows("SELECT t.id,t.title,t.price_pp,t.days FROM tours t JOIN agencies a ON a.id=t.agency_id AND a.status='active' WHERE t.status='active' AND t.demo=0 ORDER BY t.title LIMIT 200") : [];
$ag = q_rows("SELECT name,brand,slug,city FROM agencies WHERE status='active' AND COALESCE(demo,0)=0 AND slug IS NOT NULL ORDER BY city,name LIMIT 300");
seo_head(['title' => 'Explore cabs, stays and tour packages by place | ' . SEO_BRAND, 'desc' => 'All places, stays (hotels, hostels, homestays, homes, villas), tour packages and travel agencies on ' . SEO_BRAND . ' — book directly with local businesses.',
          'canonical' => 'explore.php', 'brand_sub' => 'Explore', 'crumbs' => [['Home', './'], ['Explore']]]);
?>
<main id="main" class="wrap seo-page">
 <h1 class="seo-h1">Explore <?= SEO_BRAND ?></h1>
 <p>Book cabs, stays and tour packages directly with local agencies and hosts. Pick a place:</p>
 <?php if ($cities): ?><div class="seo-chips"><?php foreach ($cities as $c): ?><a href="<?= h(abs_url(u_city($c['city']))) ?>"><?= h($c['city']) ?> <span class="mut">(<?= (int)$c['n'] ?>)</span></a><?php endforeach ?></div><?php else: ?><p class="mut">Listings are coming soon.</p><?php endif ?>
 <?php if ($st): ?><h2>Stays</h2><ul class="seo-links seo-cols"><?php foreach ($st as $s): ?><li><a href="<?= h(abs_url(u_stay($s))) ?>"><?= h($s['name']) ?></a> <span class="mut"><?= h($s['city']) ?><?= $s['from_price'] ? ' · ' . inr($s['from_price']) : '' ?></span></li><?php endforeach ?></ul><?php endif ?>
 <?php if ($to): ?><h2>Tour packages</h2><ul class="seo-links seo-cols"><?php foreach ($to as $t): ?><li><a href="<?= h(abs_url(u_tour($t))) ?>"><?= h($t['title']) ?></a> <span class="mut"><?= (int)$t['days'] ?>D · <?= inr($t['price_pp']) ?></span></li><?php endforeach ?></ul><?php endif ?>
 <?php if ($ag): ?><h2>Agencies &amp; hosts</h2><ul class="seo-links seo-cols"><?php foreach ($ag as $a): ?><li><a href="<?= h(abs_url(u_agency($a))) ?>"><?= h($a['brand'] ?: $a['name']) ?></a> <span class="mut"><?= h($a['city']) ?></span></li><?php endforeach ?></ul><?php endif ?>
 <p><a href="<?= h(abs_url('events.php')) ?>">📅 Upcoming melas and events →</a></p>
</main>
<?php seo_foot();
