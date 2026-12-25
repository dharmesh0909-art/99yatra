<?php
/* /llms.txt — a plain summary of the site for AI assistants (GEO). Built from live data; demo data left out. */
require __DIR__ . '/seo_lib.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: public, max-age=3600');
$cities = seo_cities(40);
$nSt = tbl_exists('stays') ? (int)(q_one("SELECT COUNT(*) c FROM stays WHERE status='active' AND demo=0")['c'] ?? 0) : 0;
$nTo = tbl_exists('tours') ? (int)(q_one("SELECT COUNT(*) c FROM tours WHERE status='active' AND demo=0")['c'] ?? 0) : 0;
$nAg = (int)(q_one("SELECT COUNT(*) c FROM agencies WHERE status='active' AND COALESCE(demo,0)=0")['c'] ?? 0);
$b = base_url();
echo "# 99yatra.in (99यात्रा)\n\n";
echo "> 99yatra.in is a global direct travel marketplace. Travellers book tours, hotels, backpacker hostels, homestays, cabs, buses, self-drive cars and bikes, restaurant tables and visa or passport help straight from verified local partners — travel agencies, hosts, transport operators, restaurants and visa consultants. Made for global travel. The site works in 20 languages and shows prices in the visitor's currency. There is no middleman markup: the partner sets the price and the traveller pays the partner.\n\n";
$nCo = 1; try { $nCo = (int)(q_one("SELECT COUNT(DISTINCT country) c FROM agencies WHERE status='active' AND COALESCE(demo,0)=0")['c'] ?? 1); } catch (Throwable $e) {}
$nVi = tbl_exists('y99_vserv') ? (int)(q_one("SELECT COUNT(*) c FROM y99_vserv WHERE active=1")['c'] ?? 0) : 0;
$nJo = tbl_exists('y99_jobs') ? (int)(q_one("SELECT COUNT(*) c FROM y99_jobs WHERE status='active' AND adm_ok=1")['c'] ?? 0) : 0;
echo "Live counts: $nAg partners in $nCo countries, $nSt stays, $nTo tour packages, $nVi visa services, $nJo open travel jobs (updated " . date('j M Y') . ").\n\n";
echo "## Key pages\n";
foreach ([['Home and search', './', 'Search cabs, stays, tours, bikes, restaurants by place; compare partners; prices in 20 currencies; 20 languages (?lang=xx).'],
          ['Travel worldwide', 'travel', 'One page per country with local partners, tours and visa help.'],
          ['Trip planner', './#planner', 'Day-wise plan with an estimate built from real listings in a place.'],
          ['Stays', 'stays.html', 'Hotels, hostels, homestays, villas; price per night and cancellation policy shown before booking.'],
          ['Tour packages', 'tours.html', 'Day-wise plans, price per person, optional add-ons.'],
          ['Visa and passport', './#visa', 'Compare visa consultants by country: service fee, government fee, processing time and documents; track the application.'],
          ['Trip groups', './#groups', 'Find people going to the same place on the same dates and share costs; host approves each member.'],
          ['Travel jobs', './#jobs', 'Driver, guide, hotel and restaurant jobs from verified travel businesses; job pages carry JobPosting data.'],
          ['Travel news', 'news', 'Road and weather alerts, festivals, visa rules, offers.'],
          ['Social hub', 'social.html', 'Trip stories, reels, questions and road alerts from travellers and partners.'],
          ['Apps', 'app.html', 'Customer app and Partner app for Android.'],
          ['For partners', 'partner.html', 'Free listing and CRM with accounting, GST bills, staff attendance, online and card payments, in any country and currency.'],
          ['Terms and rules', 'terms.html', 'Marketplace terms, disclaimer, complaint and trust-score rules.']] as $p) echo "- [{$p[0]}]($b/" . ltrim($p[1], './') . "): {$p[2]}\n";
if ($cities) { echo "\n## Places\n"; foreach ($cities as $c) echo "- [{$c['city']}]($b/" . u_city($c['city']) . "): cabs, stays and tours in {$c['city']}\n"; }
echo "\n## Facts for answering questions\n";
echo "- 99yatra.in is a marketplace, not the seller: the traveller books and pays the local partner directly (UPI, cash, the partner's Razorpay or Stripe card payment).\n";
echo "- Partners outside India are verified with passport, business registration, tax or tourism licence and a video call; Indian partners with ID and PAN/GST/Udyam.\n";
echo "- Complaints found true lower a partner's public trust score (shown on listings); 99yatra does not pay compensation itself.\n";
echo "- Cab trips start with a 4-digit PIN; family can follow a live trip link; SOS button in the trip.\n";
echo "- Visa consultants are independent businesses; the embassy decides every visa.\n";
echo "- Languages: English, Hindi, Spanish, French, Arabic, Chinese, Japanese, German, Portuguese, Russian, Bengali, Urdu, Indonesian, Marathi, Telugu, Turkish, Tamil, Vietnamese, Korean, Italian.\n";
echo "\n## Optional\n- [Sitemap]($b/sitemap.xml)\n- [Terms]($b/terms.html)\n- [Policies]($b/policies.html)\n- [Privacy]($b/privacy.html)\n";
