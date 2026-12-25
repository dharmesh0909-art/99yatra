<?php
/* Country travel pages (served as /travel and /travel/<country>): partners, tours, stays, cabs and visa consultants for one country,
   with facts and FAQ for search engines and AI assistants. A country with nothing listed yet is shown but not indexed. */
require __DIR__ . '/seo_lib.php';
require __DIR__ . '/y99_countries.php';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['c'] ?? '')));
$hasCol = (bool)q_one("SELECT 1 x FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='agencies' AND column_name='country'");
$cnt = function ($code) use ($hasCol) {
    $ag = $hasCol ? (int)(q_one("SELECT COUNT(*) n FROM agencies WHERE status='active' AND COALESCE(demo,0)=0 AND country=?", [$code])['n'] ?? 0) : ($code === 'IN' ? (int)(q_one("SELECT COUNT(*) n FROM agencies WHERE status='active' AND COALESCE(demo,0)=0")['n'] ?? 0) : 0);
    return $ag; };

if ($slug === '') {   /* hub: all countries */
    $rows = []; foreach (Y99_COUNTRY_LIST as $code => $c) $rows[] = ['code' => $code, 'name' => $c[0], 'n' => $cnt($code)];
    usort($rows, fn($a, $b) => $b['n'] <=> $a['n'] ?: strcmp($a['name'], $b['name']));
    seo_head(['title' => 'Made for global travel – local partners worldwide | 99yatra.in', 'desc' => '99yatra.in is a global direct travel marketplace: book cabs, hotels, hostels, tours and visa help straight from verified local partners. Made for global travel, in 20 languages and many currencies.',
              'canonical' => 'travel', 'crumbs' => [['Home', './'], ['Travel worldwide']]]);
    ?>
<section class="hero"><div class="wrap"><h1>Made for global travel</h1><p>Cabs, hotels, hostels, homestays, tours, restaurants and visa help — booked directly with verified local businesses. 20 languages, prices in your currency.</p></div></section>
<main id="main" class="wrap seo-page"><div class="seo-cards"><?php foreach ($rows as $r): ?>
<a class="card seo-card" href="<?= h(abs_url('travel/' . y99_cslug($r['name']))) ?>"><b><?= h($r['name']) ?></b><span class="mut"><?= $r['n'] ? $r['n'] . ' local partner' . ($r['n'] > 1 ? 's' : '') : 'Partners joining soon' ?></span></a>
<?php endforeach ?></div>
<p class="mut" style="margin-top:20px">Are you a travel agency, hotel, hostel, restaurant or visa consultant? <a href="<?= h(abs_url('partner.html')) ?>">List your business free</a>.</p></main>
<?php seo_foot(); exit; }

$code = null; foreach (Y99_COUNTRY_LIST as $k => $c) if (y99_cslug($c[0]) === $slug) { $code = $k; $C = $c; break; }
if (!$code) not_found('We do not have this country yet.');
$name = $C[0]; $cur = $C[1]; $n = $cnt($code);
$ags = $hasCol ? q_rows("SELECT a.name,a.brand,a.slug,a.city,a.types,a.verified FROM agencies a WHERE a.status='active' AND COALESCE(a.demo,0)=0 AND a.country=? ORDER BY a.verified DESC,a.id DESC LIMIT 40", [$code]) : [];
$tours = tbl_exists('tours') ? q_rows("SELECT t.id,t.title,t.dest,t.days,t.price_pp FROM tours t JOIN agencies a ON a.id=t.agency_id WHERE t.status='active' AND COALESCE(t.demo,0)=0 AND (t.dest LIKE ? OR t.title LIKE ?" . ($hasCol ? " OR a.country=?" : "") . ") ORDER BY t.id DESC LIMIT 12", $hasCol ? ["%$name%", "%$name%", $code] : ["%$name%", "%$name%"]) : [];
$visa = tbl_exists('y99_vserv') ? q_rows("SELECT s.country,s.vtype,s.fee,s.govt_fee,s.days,COALESCE(a.brand,a.name) org,a.city FROM y99_vserv s JOIN agencies a ON a.id=s.agency_id AND a.status='active' WHERE s.active=1 AND s.kind='visa' AND s.country LIKE ? ORDER BY s.fee LIMIT 12", ["%$name%"]) : [];
$index = $n > 0 || $tours || $visa;
$TL = ['taxi' => 'cabs', 'bus' => 'buses', 'bike' => 'two-wheeler rental', 'rent' => 'self-drive', 'hotel' => 'hotels', 'hostel' => 'hostels', 'homestay' => 'homestays', 'stay' => 'stays', 'tour' => 'tours', 'agent' => 'travel agency', 'restaurant' => 'restaurant', 'visa' => 'visa & passport'];
$faq = [["How do I book travel in $name on 99yatra?", "Choose a local partner in $name — a travel agency, hotel, hostel, cab company or tour operator — and book directly with them on 99yatra.in. The partner confirms and you pay them directly; card payment is available where the partner has switched it on."],
        ["Which currency are prices in?", "Partners in $name usually price in $cur. 99yatra shows an approximate price in your own currency; the partner's price is the one you pay."],
        ["Do I need a visa for $name?", $visa ? count($visa) . " visa consultant service(s) for $name are listed on 99yatra with their service fee, government fee and processing time. The decision is always the embassy's." : "Visa rules depend on your passport. Check the official government or embassy website of $name, or a visa consultant on 99yatra."],
        ["Is it safe to book with partners on 99yatra?", "Partners can get a Verified badge after document checks (and a video call for partners outside India). Complaints that are found true lower a partner's public trust score. Read the terms before you book."]];
$ld = ['@context' => 'https://schema.org', '@type' => 'TouristDestination', 'name' => $name, 'url' => abs_url('travel/' . $slug), 'containedInPlace' => ['@type' => 'Country', 'name' => $name]];
seo_head(['title' => "Travel in $name – local tours, stays, cabs" . ($visa ? ' & visa help' : '') . ' | 99yatra', 'desc' => "Plan a trip to $name with 99yatra.in: book " . ($n ? "$n local partner" . ($n > 1 ? 's' : '') : 'local partners') . " for tours, hotels, hostels and cabs directly" . ($visa ? ', and compare visa consultants' : '') . ". Prices in $cur and your currency, 20 languages.",
          'canonical' => 'travel/' . $slug, 'noindex' => !$index, 'ld' => [$ld, seo_faq_ld($faq)], 'crumbs' => [['Home', './'], ['Travel worldwide', 'travel'], [$name]]]);
?>
<section class="hero"><div class="wrap"><h1>Travel in <?= h($name) ?></h1><p>Book local tours, stays, cabs and more directly with partners in <?= h($name) ?>. Prices in <?= h($cur) ?>, shown in your currency too.</p>
<ul class="seo-facts seo-facts-hero"><li>🏢 <?= $n ?> local partner<?= $n === 1 ? '' : 's' ?></li><?php if ($tours): ?><li>🧳 <?= count($tours) ?> tours</li><?php endif ?><?php if ($visa): ?><li>🛂 <?= count($visa) ?> visa services</li><?php endif ?><li>💱 <?= h($cur) ?></li></ul></div></section>
<main id="main" class="wrap seo-page">
<?php if ($ags): ?><h2>Local partners</h2><div class="seo-cards"><?php foreach ($ags as $a): ?><a class="card seo-card" href="<?= h(abs_url('cabs.html?a=' . rawurlencode((string)$a['slug']))) ?>"><b><?= h($a['brand'] ?: $a['name']) ?><?= $a['verified'] ? ' ✓' : '' ?></b><span class="mut"><?= h($a['city'] ?? '') ?></span><span><?= h(implode(', ', array_map(fn($t) => $TL[$t] ?? $t, array_filter(explode(',', (string)$a['types']))))) ?></span></a><?php endforeach ?></div><?php endif ?>
<?php if ($tours): ?><h2>Tours</h2><div class="seo-cards"><?php foreach ($tours as $t): ?><a class="card seo-card" href="<?= h(abs_url('tours.html#t' . $t['id'])) ?>"><b><?= h($t['title']) ?></b><span class="mut"><?= h($t['dest']) ?> · <?= (int)$t['days'] ?> days</span></a><?php endforeach ?></div><?php endif ?>
<?php if ($visa): ?><h2>Visa help for <?= h($name) ?></h2><div class="seo-cards"><?php foreach ($visa as $v): ?><a class="card seo-card" href="<?= h(abs_url('./#visa')) ?>"><b><?= h($v['vtype']) ?></b><span class="mut"><?= h($v['org']) ?><?= $v['city'] ? ' · ' . h($v['city']) : '' ?></span><span><?= $v['days'] ? h($v['days']) : '' ?></span></a><?php endforeach ?></div><?php endif ?>
<?php if (!$index): ?><p>Partners in <?= h($name) ?> are joining soon. Are you a travel business in <?= h($name) ?>? <a href="<?= h(abs_url('partner.html')) ?>">List it free</a> — 20 languages, your own currency, card payments.</p><?php endif ?>
<p><a href="<?= h(abs_url('./#planner')) ?>">Plan a trip</a> · <a href="<?= h(abs_url('./#groups')) ?>">Find a travel group</a> · <a href="<?= h(abs_url('travel')) ?>">All countries</a></p>
<?= seo_faq_html($faq) ?>
<?= seo_share('travel/' . $slug, "Travel in $name") ?>
</main>
<?php seo_foot();
