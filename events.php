<?php
/* Server-rendered list of upcoming melas, festivals and travel expos, with Event structured data. */
require __DIR__ . '/seo_lib.php';
$ev = tbl_exists('travel_events') ? q_rows("SELECT * FROM travel_events WHERE active=1 AND COALESCE(demo,0)=0 AND COALESCE(ends,starts)>=CURDATE() ORDER BY starts LIMIT 60") : [];
$K = ['festival' => '🎉 Festival', 'mela' => '🛕 Mela / Kumbh', 'expo' => '🏛️ Travel expo', 'yatra' => '🚩 Yatra', 'other' => '📌 Event'];
$ld = array_map(fn($e) => array_filter(['@context' => 'https://schema.org', '@type' => 'Event', 'name' => $e['title'], 'startDate' => $e['starts'], 'endDate' => $e['ends'] ?: $e['starts'],
    'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'description' => $e['body'] ?: null,
    'location' => ['@type' => 'Place', 'name' => $e['place'] ?: $e['city'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $e['city'], 'addressCountry' => 'IN']],
    'url' => $e['link'] ?: abs_url('events.php'), 'image' => abs_url('assets/og-default.png')]), $ev);
seo_head(['title' => 'Upcoming melas, Kumbh snan dates, festivals & travel expos | ' . SEO_BRAND, 'desc' => 'Dates and places of upcoming melas, Kumbh snan days, festivals and travel expos — plan early and book your cab, stay or tour package with local agencies.',
          'canonical' => 'events.php', 'brand_sub' => 'Events', 'ld' => $ld, 'crumbs' => [['Home', './'], ['Events']]]);
?>
<main id="main" class="wrap seo-page">
 <section class="yx-evhero"><h1>📅 Melas, festivals &amp; travel events</h1><p>Big days mean big crowds and full cabs. Plan early and book with a trusted local agency.</p></section>
 <?php if (!$ev): ?><div class="card"><p class="mut" style="margin:0">No upcoming events listed right now.</p></div><?php endif ?>
 <div class="yx-evgrid"><?php foreach ($ev as $e): $n = (int)floor((strtotime($e['starts']) - strtotime(date('Y-m-d'))) / 86400); ?>
  <article class="yx-ev"><span class="d<?= $n <= 30 ? ' soon' : '' ?>"><?= $n <= 0 ? 'Happening now' : ($n === 1 ? 'Tomorrow' : 'In ' . $n . ' days') ?></span><span class="k"><?= h($K[$e['kind']] ?? $K['other']) ?><?= $e['city'] ? ' · ' . h($e['city']) : '' ?></span>
   <h2 style="font-size:18px;margin:2px 0"><?= h($e['title']) ?></h2><div><b><time datetime="<?= h($e['starts']) ?>"><?= h(date('j M Y', strtotime($e['starts']))) ?></time><?= $e['ends'] && $e['ends'] !== $e['starts'] ? ' – <time datetime="' . h($e['ends']) . '">' . h(date('j M Y', strtotime($e['ends']))) . '</time>' : '' ?></b><?= $e['place'] ? '<br><span class="mut">' . h($e['place']) . '</span>' : '' ?></div>
   <?php if ($e['body']): ?><p style="margin:4px 0 0"><?= h($e['body']) ?></p><?php endif ?>
   <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:8px"><a class="btn pri sm" href="<?= h(abs_url('./')) ?>">🚖 Book a cab</a><a class="btn sm" href="<?= h(abs_url('stays.html?q=' . rawurlencode((string)$e['city']))) ?>">🏨 Find a stay</a><?php if ($e['link']): ?><a class="btn sm" href="<?= h($e['link']) ?>" target="_blank" rel="noopener nofollow">Official site ↗</a><?php endif ?></div></article>
 <?php endforeach ?></div>
 <p class="mut" style="font-size:14px">Dates are taken from official announcements and organisers. Always re-check before you travel.</p>
 <?= seo_share('events.php', 'Upcoming melas, Kumbh snan dates and travel events') ?>
</main>
<?php seo_foot();
