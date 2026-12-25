
## v9.0 — New home page, home page editor, listing approval, paid / free features
- New home page (index.html): 10 languages, currency, dark/light, 12 categories, live listings from approved partners, filter & sort, wishlist, live translator, 7-role login hub, mobile bottom tabs, feed / reels / chat / trust / CRM links. The old cab booking page is now cabs.html (old ?a=agency links and #trips open it automatically).
- CRM › Admin › 🏠 Home page: announcement bar, heading (English / हिन्दी), 3 numbers, 3 hero photos (https or Google Drive share links), sections on/off, pinned listings, number of cards.
- CRM › Admin › ✅ Approve listings: new vehicles, stays and tours show on the website only after approval.
- CRM › Admin › 💰 Paid / free features: switch each partner feature off, free or paid (price per month/year/listing), and unlock paid features per partner.
- New tables are created by the site itself; deploy/y99_tables.sql has the same SQL for running by hand.

## v10 — Global platform
- **Any country can sign up**: phone with country code (+44…, +971…); Indian numbers still 10 digits. Accounts open at once.
- **Manual WhatsApp verification** (until an OTP API is added): CRM → 📱 Verify numbers & resets → "Send code on WhatsApp" opens your WhatsApp with the code; the person enters it (home → My account, or CRM banner). Forgot password → reset.html → request → admin sends code → user sets a new password.
- **Admin 2-step login** (authenticator app): CRM → 🔐 2-step login.
- **Country, currency, time zone** per partner (CRM → 🌍 Country & currency); admin exchange rates (CRM → 💱 Currency rates); visitors see prices in 20 currencies and can filter by country.
- **Stripe card payments** (partner's own Stripe key) next to UPI/Razorpay.
- **20 languages**: home page translated; other pages auto-translated in the browser (marked, with "Show original"); ?lang=xx links and hreflang in the sitemap.
- **Trust score & complaints**: CRM → ⚠️ Trust & complaints. 99yatra does not compensate; upheld complaints lower the partner's public trust score (warning on cards and pages; suspended at 0). Partners see ⭐ My trust score.
- **Terms, disclaimer & rules**: terms.html (linked in footer and on sign-up forms).
- **Women-only trip groups** need a self-declared "Woman" profile + verified number; the host still approves.
- **Storage & backups** on the dashboard (nightly server backup already runs at 3 am, 7 kept).
- Home page script moved to assets/home.js (cached by the browser).
- APK workflow: signed release + Play Store .aab when the keystore secrets are added (see 99yatra-apps README).

## v9.5 — A panel for every partner + customer side
- **🧭 Business type** (CRM, owner): taxi, bus, two-wheeler rental, self-drive, hotel, backpacker hostel, homestay, other stay, tour operator, travel agency (B2B), restaurant. The CRM shows only the tabs for what they do, main work first.
- **🍽️ Restaurants**: restaurant page (restaurant.html?r=slug), menu (one by one or paste many), table bookings with confirm/decline, "Restaurants & Dhabas" category on the home page.
- **🛵 Rental handover** (bike / self-drive): licence check, last 4 ID digits only, km, fuel, deposit, helmets, return, extra charge, deposit back.
- **🪪 Driver verification**: drivers upload their own DL, police verification, ID in CRM → My verification; admin approves in Driver checks.
- **Customer side**: My account → 🍽️ Table bookings; bookings show "✓ Verified driver" and the rental handover log (km, deposit returned); login page lists every partner type.
- **📣 Announcements & offers** (admin) and editable **📲 Apps page**.

## v9.4 — Plans, boost, KYC, policy, referrals, coupons, driver app, GST bills, WhatsApp bot, apps page
- **💎 Plans & boost** (CRM, owner): Silver/Gold plans and single paid features unlock automatically after Razorpay payment; "Sponsored" boost puts a listing first. Money goes to **99yatra's** Razorpay — admin sets keys, plans, prices in CRM → 💎 Plans, boost & referrals.
- **✓ KYC**: partners upload owner ID + business proof (private on server); admin approves in 🪪 KYC review → Verified badge.
- **📜 Cancellation policy**: partner writes it in CRM; shown on cab, stay and tour pages (assets/ypolicy.js).
- **🎁 Referrals**: 99yatra.in/?r=CODE; admin sees friends who took a first trip and marks the reward paid.
- **🏷️ Coupons** now also on stay and tour bookings (My bookings → Coupon, before paying).
- **🕒 Driver**: CRM → My attendance & pay (mark present, see salary balance).
- **🧾 GST bills** for stays and tours (CRM → Stay & tour bills; y99bill.html).
- **🤖 WhatsApp bot**: wa_hook.php — set the callback URL and verify token shown in CRM → 📈 dashboard.
- **📲 app.html**: Customer app & Partner app downloads (APKs built from the `99yatra-apps` GitHub repo).

## v9.3 — Payments, reviews, trip cart, planner, alerts, staff salary, tie-up commission, dashboard, backup
- **Online payment**: each partner pastes their own Razorpay keys in CRM → 💳 Online payment (secret stored encrypted with `private/y99.key`). Money goes straight to the partner; 99yatra never holds it. Customers pay from 👤 My account → My bookings.
- **Reviews**: cab, stay and tour reviews from My bookings, only after the trip/stay/travel date (real customers only).
- **Trip cart + 🗺️ Trip Planner**: one request for cab + stay + tours; each partner gets it as a lead ("tripcart").
- **Alerts 🔔**: new jobs in your city (if "open to work"), price drops on ♡ saved items (hourly). WhatsApp too when `WA_TPL_UPDATE` is set.
- **CRM**: 🗓️ Staff attendance & salary · 🤝 Tie-ups & commission · 📈 99yatra dashboard (admin) with encrypted backup (download or private Google Drive). Open a backup: `php deploy/restore_backup.php FILE.y99bak > backup.sql`.
- **SEO**: `/cab/indore-to-ujjain` route pages and `/job/12-...` pages (Google Jobs data) + sitemap entries.

## v9.2 — Travel jobs + Travel network
- **Jobs** (home page → 💼 Jobs): partners post jobs in CRM → "💼 Jobs & hiring"; admin approves in Approvals; anyone logged in applies; partner shortlists / hires / rejects and WhatsApps the applicant. Jobs close after 45 days. Admin can switch "Post jobs" off or make it paid in Features.
- **Network** (home page → 🤝 Network): directory of agencies, hotels, drivers and travellers; filters; Connect requests; phone shown only after both agree; partners send 🤝 business tie-up requests (feature "tieup").
- Public feed for other job sites: `api.php?a=jobs_feed` (JSON).
- New tables are created automatically on first visit: y99_jobs, y99_apps, y99_people, y99_conn.

## v9.1 — Google Drive photos, videos & catalogue · Check my data · AI import kit · Payment reminders
- CRM › 📷 Photos, videos & catalogue (partners): logo, catalogue PDF, vehicle / stay / tour photos and tour videos upload straight to the partner's own Google Drive (folder "99yatra", view-only link) — nothing stored on the server. Paste-a-link also works. Shown on the home page, stays, storefront (📘 Catalogue button).
- Travel feed: "📁 Add photo / video from my Google Drive" under the post box; Drive links in a post play inside the feed.
- CRM › ✅ Check my data: health % with Fix buttons (brand, description, phone, UPI, logo, catalogue, verified, vehicle photos / approvals / insurance, stay photos & rooms, tour plans & photos, unpaid money).
- CRM › 🤖 Import with AI: sample CSV + AI prompt for vehicles and tour packages; tours CSV upload here (new tours wait for admin approval).
- CRM › ⏰ Payment reminders: unpaid completed bookings (cab, stay, tour) with one-tap WhatsApp; automatic WhatsApp every 2/3/7 days, max 1/3/5, 9 am–8 pm, when WA_TPL_UPDATE is set in config.php.
- Google Drive needs GDRIVE_CLIENT_ID in assets/config.js (set) and https://99yatra.in added to that client's Authorised JavaScript origins in Google Cloud.

## v10.2 — Global GEO/SEO
- Home: global title, description, og tags + JSON-LD (Organization, WebSite, TravelAgency, areaServed Worldwide, 20 languages).
- `/travel` and `/travel/<country>` (country.php + y99_countries.php, 111 countries): partners, tours, visa help, FAQ + TouristDestination/FAQPage data. Empty countries are noindex. In sitemap; nginx/.htaccess rewrites added.
- `/llms.txt` rewritten as a worldwide marketplace summary for AI assistants; seo_lib Organization now worldwide.
- install.sh copies the new nginx conf (travel rewrites) automatically.

## v10.3 — One theme for the whole site + 5 admin themes
- `assets/ytheme.css` + `ytheme.js`: every public page (stays, tours, cabs, social, partner, terms, SEO/country/news/job pages) now uses the home page look — colours, fonts, header, brand mark, cards, inputs; visitor's dark/light choice is shared.
- `assets/ysite.css`: 5 site themes — Midnight Gold (default), Ocean Blue, Emerald, Royal Purple, Saffron Sunset.
- Admin CRM → 🎨 Site theme (permission `content`): pick one; actions `site_theme` (public) and `site_theme_save` (stored in `site_cfg`).

## v10.4 — 10 site themes
- Kept the 5 classic themes (Midnight Gold default, Ocean Blue, Emerald, Royal Purple, Saffron Sunset).
- Added 5 global themes, each with Light · Medium · Dark tone: Aegean Breeze, Nordic Crisp, Sandstone Warm, Twilight Slate, Saffron Heritage (`heritage`).
- Admin CRM → 🎨 Site theme: pick theme + tone (`site_theme_save` stores `site_theme` and `site_tone`). On global themes the visitor's ☀️/🌙 button switches light/dark tone.
