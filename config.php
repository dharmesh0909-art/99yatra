<?php
// ===== 99yatra config.php — ready for 99yatra.in (Hostinger) =====
// Never share this file or put it in a zip.
// Filled in by deploy/install.sh on the server
define('DB_HOST','localhost');
define('DB_NAME','yatra');
define('DB_USER','yatra');
define('DB_PASS','Dharmesh0909');
// Used once by setup.php. Change all of these, run setup, then DELETE setup.php.
define('SETUP_KEY','__SETUP_KEY__');
define('ADMIN_NAME','Admin');
define('ADMIN_PHONE','9826660155');
define('ADMIN_PASS','__ADMIN_PASS__');
// Not used: 99yatra is always 0% commission (api.php fee() returns 0). Kept only for old code.
define('FREE_UNTIL','2027-01-21');
define('FEE_PCT',0);
// Private messages inside the site (the full social network). true = on, false = off.
// Messages are read when a person opens them and the page checks for new ones every 15 seconds only while a conversation is open.
// Some free hosts (InfinityFree) block scripts that look like live messaging. If messages stop working after you switch this on, set it back to false or move to a paid host.
define('MSG_ENABLED',true);
// Platform limits for what partners may set. Defaults follow the 2025 aggregator guidelines. Raise them only after legal advice.
// define('CANCEL_MAX_PCT',10);   // highest cancellation fee a partner may set, percent of fare
// define('CANCEL_MAX_CAP',100);  // highest fee cap a partner may set, rupees
// define('SURGE_MAX',2.0);       // highest peak-time multiplier

// WhatsApp OTP (Meta WhatsApp Cloud API). Switch OTP on or off in CRM > Admin > WhatsApp OTP.
// Needs a verified Meta business account and an approved AUTHENTICATION template with a one-time-code body.
define('WA_PHONE_ID','1368509956355483');          // Phone number ID from Meta > WhatsApp > API setup
define('WA_TOKEN','EAAer4EZAXVd8BTKdV1DZA75ETZCTGjFSeYxgc2l3FeZCpmJZAg99fcCOK5yzQf2aXln6qK3wilvnmBIBgTSi5paPb4dfpAUNKdpp74oBsDj76rHMwzOed3ZAZCKDqXg51iG6vRTIIgzE6NgIZBZAgCpWFdfvm5Sxug2K9Ake0bdPfHZAYsK17ZBh9a49EgzREm0TQZDZD');             // Permanent access token (system user). Never put it in any other file.
define('WA_TEMPLATE','');          // Approved template name, e.g. mangalyatra_otp
define('WA_LANG','en');            // Language code the template was approved in
define('WA_OTP_BUTTON',true);      // Authentication templates have a Copy code button; keep true unless yours has none

// Backups: run "php backup.php" from a daily cron job on your host. BACKUP_KEY also allows backup.php?key=... from a web cron.
define('BACKUP_KEY','241ee552a7bd9f7fb94da2452793ab27');           // long random text, leave empty to allow command line only
define('BACKUP_KEEP',7);
define('BACKUP_DIR','');           // best: a folder OUTSIDE htdocs if your host allows it. Empty uses htdocs/backups (protected by .htaccess on Apache)           // how many days of backups to keep on the server
// Optional off-server copy by FTP (another host or storage). Leave empty to skip.
define('BACKUP_FTP_HOST','');define('BACKUP_FTP_USER','');define('BACKUP_FTP_PASS','');define('BACKUP_FTP_DIR','/');

// WhatsApp updates (optional). One approved message template with ONE variable, for example:
//   Template name: mangalyatra_update   Category: Utility   Body: "99yatra: {{1}}"
// WA_TOKEN, WA_PHONE_ID and WA_LANG are the same ones used for the login code.
define('WA_TPL_UPDATE','');          // the template name above. Leave empty to turn updates off.
// Reminders: call api.php?a=v7_cron&key=CRON_KEY every 15 minutes from a free web cron (cron-job.org).
define('CRON_KEY','a1b3884971e06c84ab652ea492eb1e55');               // long random text. Leave empty to turn reminders off.

// Paid hosting: everything is on. Lower or switch off anything your host cannot handle.
// Live messages: a new message shows up within about a second. The page keeps a request open for up to this many seconds (max 25).
// 0 = ordinary checking every 15 seconds instead.
define('LIVE_WAIT',20);
// Video posts: true or false, and the biggest file in MB. Your host's upload_max_filesize and post_max_size must be at least this big.
define('VIDEO_ENABLED',true);
define('VIDEO_MAX_MB',40);


// Your live website address (used in Google/WhatsApp previews, sitemap and llms.txt). No slash at the end.
define('SITE_URL','https://99yatra.in');

// Visitor analytics: approximate location from IP (ipwho.is, free ~1,000 lookups/day, commercial use allowed). Set to false to switch off.
define('GEO_LOOKUP', true);
// define('GEO_API_URL', 'https://ipwho.is/{ip}?fields=success,country,country_code,region,city,latitude,longitude,connection');
