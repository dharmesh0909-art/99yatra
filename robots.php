<?php
/* robots.txt (served as /robots.txt). Search engines and AI assistants may read the public pages;
   private areas (CRM, API, uploads of documents, backups, setup) stay closed. */
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: public, max-age=86400');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$base = defined('SITE_URL') && SITE_URL ? rtrim(SITE_URL, '/') : ($https ? 'https' : 'http') . '://' . preg_replace('/[^a-z0-9.\-:]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
$private = ['/crm/', '/api.php', '/private/', '/backups/', '/setup.php', '/backup.php', '/bill.html', '/doc.html', '/trip.html', '/classic.html', '/*?*token=', '/live/'];
echo "# 99yatra — public travel pages are open to search engines and AI assistants\n";
echo "User-agent: *\n"; foreach ($private as $p) echo "Disallow: $p\n"; echo "Allow: /\n\n";
foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'CCBot', 'meta-externalagent'] as $b) {
    echo "User-agent: $b\n"; foreach ($private as $p) echo "Disallow: $p\n"; echo "Allow: /\n\n"; }
echo "Sitemap: $base/sitemap.xml\n";
