<?php
/* Travel news (served as /news and /news/<slug>). Written by the 99yatra team in CRM → 📰 News. */
require __DIR__ . '/seo_lib.php';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['n'] ?? '')));
$has = tbl_exists('y99_news');
if ($slug !== '') {
    $n = $has ? q_one("SELECT * FROM y99_news WHERE slug=? AND status='live'", [$slug]) : null; if (!$n) not_found('This news item is not available.');
    try { q_rows('UPDATE y99_news SET views=views+1 WHERE id=?', [$n['id']]); } catch (Throwable $e) {}
    $ld = ['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $n['title'], 'datePublished' => date('c', strtotime($n['created'])), 'dateModified' => date('c', strtotime($n['updated'] ?: $n['created'])),
           'publisher' => ['@type' => 'Organization', 'name' => '99yatra.in'], 'mainEntityOfPage' => abs_url('news/' . $n['slug'])] + ($n['img'] ? ['image' => [$n['img']]] : []);
    seo_head(['title' => $n['title'] . ' | 99yatra news', 'desc' => $n['summary'] ?: $n['body'], 'canonical' => 'news/' . $n['slug'], 'image' => $n['img'] ?: 'assets/og-default.png', 'type' => 'article', 'ld' => [$ld],
              'crumbs' => [['Home', './'], ['News', 'news'], [$n['title']]]]);
    ?>
<section class="hero"><div class="wrap"><p class="mut" style="margin:0"><?= h($n['cat']) ?><?= $n['city'] ? ' · ' . h($n['city']) : '' ?> · <?= h(date('j M Y', strtotime($n['created']))) ?></p><h1><?= h($n['title']) ?></h1><?php if ($n['summary']): ?><p><?= h($n['summary']) ?></p><?php endif ?></div></section>
<main id="main" class="wrap seo-page">
<?php if ($n['img']): ?><img src="<?= h($n['img']) ?>" alt="" style="width:100%;max-height:420px;object-fit:cover;border-radius:16px;margin:10px 0" loading="lazy"><?php endif ?>
<div style="white-space:pre-line;line-height:1.7;font-size:16.5px"><?= h($n['body']) ?></div>
<?php if ($n['source']): ?><p class="mut">Source: <a href="<?= h($n['source']) ?>" rel="nofollow noopener" target="_blank"><?= h(parse_url($n['source'], PHP_URL_HOST)) ?></a></p><?php endif ?>
<p><a href="<?= h(abs_url('news')) ?>">← All travel news</a></p>
<?= seo_share('news/' . $n['slug'], $n['title']) ?>
</main>
<?php seo_foot(); exit; }
$list = $has ? q_rows("SELECT title,slug,summary,img,cat,city,created FROM y99_news WHERE status='live' ORDER BY pinned DESC,created DESC LIMIT 60") : [];
seo_head(['title' => 'Travel news, road alerts and festival updates | 99yatra', 'desc' => 'Latest travel news from 99yatra.in: road and weather alerts, festivals and melas, visa rules, offers and tips.', 'canonical' => 'news', 'noindex' => !$list,
          'crumbs' => [['Home', './'], ['News']]]);
?>
<section class="hero"><div class="wrap"><h1>📰 Travel news</h1><p>Road and weather alerts, festivals, visa rules, offers and tips — from the 99yatra team.</p></div></section>
<main id="main" class="wrap seo-page">
<?php if (!$list): ?><p>No news yet. Please check back soon.</p><?php else: ?><div class="seo-cards"><?php foreach ($list as $x): ?>
<a class="card seo-card" href="<?= h(abs_url('news/' . $x['slug'])) ?>"><?php if ($x['img']): ?><img src="<?= h($x['img']) ?>" alt="" loading="lazy" style="width:100%;height:150px;object-fit:cover;border-radius:10px"><?php endif ?><span class="mut"><?= h($x['cat']) ?> · <?= h(date('j M', strtotime($x['created']))) ?></span><b><?= h($x['title']) ?></b><?php if ($x['summary']): ?><span><?= h(trim_text($x['summary'], 120)) ?></span><?php endif ?></a>
<?php endforeach ?></div><?php endif ?>
</main>
<?php seo_foot();
