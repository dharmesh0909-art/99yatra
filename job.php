<?php
/* One job page (served as /job/12-outstation-driver-indore) with JobPosting data so it can show in Google's job search. */
require __DIR__ . '/seo_lib.php';
$id = (int)($_GET['id'] ?? 0);
$j = tbl_exists('y99_jobs') ? q_one("SELECT j.*,COALESCE(a.brand,a.name) org,a.slug,a.city acity FROM y99_jobs j JOIN agencies a ON a.id=j.agency_id AND a.status='active' WHERE j.id=? AND j.adm_ok=1", [$id]) : null;
if (!$j) not_found('This job is not available.');
$open = $j['status'] === 'active' && $j['expires'] >= date('Y-m-d');
$canon = 'job/' . $j['id'] . '-' . slugify($j['title'] . ' ' . $j['city']);
$per = ['month' => 'MONTH', 'day' => 'DAY', 'trip' => 'DAY'][$j['sal_per']] ?? 'MONTH';
$type = ['full' => 'FULL_TIME', 'part' => 'PART_TIME', 'contract' => 'CONTRACTOR', 'seasonal' => 'TEMPORARY'][$j['jtype']] ?? 'FULL_TIME';
$sal = $j['sal_min'] || $j['sal_max'] ? inr($j['sal_min'] ?: $j['sal_max']) . ($j['sal_max'] && $j['sal_min'] ? ' – ' . inr($j['sal_max']) : '') . ' per ' . $j['sal_per'] : '';
$ld = ['@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => $j['title'], 'description' => nl2br(h($j['descr'] ?: $j['title'])), 'datePosted' => substr($j['created'], 0, 10), 'validThrough' => $j['expires'] . 'T23:59', 'employmentType' => $type,
       'hiringOrganization' => ['@type' => 'Organization', 'name' => $j['org'], 'sameAs' => abs_url(u_agency($j))], 'directApply' => true,
       'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $j['city'], 'addressCountry' => 'IN']]];
if ($j['sal_min'] || $j['sal_max']) $ld['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => 'INR', 'value' => ['@type' => 'QuantitativeValue', 'minValue' => (int)($j['sal_min'] ?: $j['sal_max']), 'maxValue' => (int)($j['sal_max'] ?: $j['sal_min']), 'unitText' => $per]];
if ((int)$j['exp_min']) $ld['experienceRequirements'] = ['@type' => 'OccupationalExperienceRequirements', 'monthsOfExperience' => 12 * (int)$j['exp_min']];
seo_head(['title' => $j['title'] . ' job in ' . $j['city'] . ' – ' . $j['org'] . ' | ' . SEO_BRAND, 'desc' => $j['title'] . ' at ' . $j['org'] . ', ' . $j['city'] . '. ' . ($sal ? $sal . '. ' : '') . trim_text($j['descr'], 100), 'canonical' => $canon, 'noindex' => !$open,
          'ld' => $open ? [$ld] : [], 'crumbs' => [['Home', './'], ['Jobs', './#jobs'], [$j['title']]]]);
?>
<section class="hero"><div class="wrap"><h1><?= h($j['title']) ?></h1><p><?= h($j['org']) ?> · <?= h($j['city']) ?><?= $sal ? ' · ' . h($sal) : '' ?></p></div></section>
<main id="main" class="wrap seo-page">
 <?php if (!$open): ?><p><b>This job is closed.</b> <a href="<?= h(abs_url('./#jobs')) ?>">See open travel jobs</a></p><?php endif ?>
 <ul class="seo-facts"><li><?= (int)$j['exp_min'] ? (int)$j['exp_min'] . '+ years experience' : 'Freshers can apply' ?></li><li><?= (int)$j['openings'] ?> opening(s)</li><li>Posted <?= h(date('j M Y', strtotime($j['created']))) ?></li></ul>
 <h2>About the job</h2><p style="white-space:pre-line"><?= h($j['descr']) ?></p>
 <?php if ($open): ?><p><a class="btn" href="<?= h(abs_url('./#job-' . $j['id'])) ?>">Apply on <?= SEO_BRAND ?></a></p><?php endif ?>
 <p>Employer: <a href="<?= h(abs_url(u_agency($j))) ?>"><?= h($j['org']) ?></a></p>
 <?= seo_share($canon, $j['title'] . ' job in ' . $j['city']) ?>
</main>
<?php seo_foot();
