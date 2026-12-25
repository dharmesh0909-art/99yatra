<?php
/* 99yatra — admin add-ons (Threadline style):
   sub-admins with permissions, view-as member, demo data, announcements, travel events.
   Included by api.php before the main switch. Uses its own a2_* helpers (no clash with crm_actions.php). */
if (!isset($db)) exit;

function a2_rows($sql, $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function a2_one($sql, $p = []) { $r = a2_rows($sql, $p); return $r ? $r[0] : null; }
function a2_run($sql, $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s->rowCount(); }
function a2_s($k, $n = 200) { global $in; return mb_substr(trim((string)($in[$k] ?? '')), 0, $n); }
function a2_i($k) { global $in; return (int)($in[$k] ?? 0); }

/* ---------- one-time database update (runs once, marker file in private/) ---------- */
function a2_migrate() {
    global $db;
    $mark = __DIR__ . '/private/admin2.v1';
    if (is_file($mark)) return;
    $col = function ($t, $c) use ($db) {
        $s = $db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        $s->execute([$t, $c]); return (int)$s->fetchColumn() > 0;
    };
    if (!$col('users', 'perms')) $db->exec('ALTER TABLE users ADD COLUMN perms VARCHAR(255) NULL');
    if (!$col('users', 'demo'))  $db->exec('ALTER TABLE users ADD COLUMN demo TINYINT NOT NULL DEFAULT 0');
    if (!$col('agencies', 'demo')) $db->exec('ALTER TABLE agencies ADD COLUMN demo TINYINT NOT NULL DEFAULT 0');
    $db->exec("CREATE TABLE IF NOT EXISTS announcements(id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160) NOT NULL,body VARCHAR(600) NULL,link VARCHAR(300) NULL,audience ENUM('all','customers','partners') DEFAULT 'all',level ENUM('info','success','warning') DEFAULT 'info',active TINYINT DEFAULT 1,starts DATE NULL,ends DATE NULL,created_by INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS travel_events(id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(200) NOT NULL,kind VARCHAR(30) DEFAULT 'festival',city VARCHAR(80) NULL,place VARCHAR(200) NULL,starts DATE NOT NULL,ends DATE NULL,body VARCHAR(800) NULL,link VARCHAR(300) NULL,active TINYINT DEFAULT 1,demo TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY(starts)) DEFAULT CHARSET=utf8mb4");
    /* seed the major upcoming travel events once */
    if (!(int)$db->query('SELECT COUNT(*) FROM travel_events')->fetchColumn()) {
        $ev = [
          ['SATTE 2027 — South Asia travel & tourism exhibition', 'expo', 'New Delhi', 'Yashobhoomi (IICC), Dwarka', '2027-01-19', '2027-01-21', 'India\'s biggest travel trade show: tour operators, hotels, state tourism boards. Good place for agencies to find partners.', 'https://www.satte.in'],
          ['OTM Mumbai 2027 — Outbound Travel Mart', 'expo', 'Mumbai', 'Jio World Convention Centre, BKC', '2027-02-01', '2027-02-03', 'Asia\'s leading travel trade show for tour operators and travel agents (trade visitors only).', 'https://www.otm.co.in'],
          ['Nashik-Trimbakeshwar Simhastha Kumbh — 1st Amrit Snan', 'mela', 'Nashik', 'Ramkund (Nashik) & Kushavarta (Trimbakeshwar)', '2027-08-02', '2027-08-02', 'First main holy dip. Expect very heavy rush and road diversions — book cabs and stays early.', ''],
          ['Nashik-Trimbakeshwar Simhastha Kumbh — 2nd Amrit Snan', 'mela', 'Nashik', 'Ramkund & Kushavarta', '2027-08-31', '2027-08-31', 'Second main holy dip (Shravan Amavasya).', ''],
          ['Nashik-Trimbakeshwar Simhastha Kumbh — 3rd Amrit Snan', 'mela', 'Nashik / Trimbakeshwar', 'Nashik (11 Sep), Trimbakeshwar (12 Sep)', '2027-09-11', '2027-09-12', 'Third and final main holy dip.', ''],
          ['Ujjain Simhastha 2028 (Mahakal Kumbh)', 'mela', 'Ujjain', 'Kshipra river ghats, Ujjain', '2028-03-27', '2028-05-27', 'Once-in-12-years Kumbh in Ujjain, close to Indore. Proposed Shahi Snan days: 9 Apr, 23 Apr and 8 May 2028 (check official notice). Huge demand for Indore–Ujjain–Omkareshwar cabs.', ''],
        ];
        $s = $db->prepare('INSERT INTO travel_events(title,kind,city,place,starts,ends,body,link) VALUES(?,?,?,?,?,?,?,?)');
        foreach ($ev as $e) $s->execute($e);
    }
    if (is_dir(__DIR__ . '/private')) @file_put_contents($mark, date('c'));
}
try { a2_migrate(); } catch (Throwable $e) { app_log('admin2 migrate: ' . $e->getMessage()); }
/* v7.5.1: demo stays must not carry real brand names — rename any loaded earlier */
if (!is_file(__DIR__ . '/private/demo-names.v1')) { try {
    $t = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='stays'")->fetchColumn();
    if ($t) foreach (['Zostel-style Ujjain Hostel' => 'Sample Hostel Ujjain', 'Backpacker Panda Hostel' => 'Sample Hostel Indore', 'Mandu Nomads Hostel' => 'Sample Hostel Mandu', 'Bhopal Lake Hostel' => 'Sample Hostel Bhopal',
                     'Hotel Mahakal Residency' => 'Sample Hotel Ujjain', 'Narmada Dharamshala' => 'Sample Dharamshala Omkareshwar', 'Rajwada Inn' => 'Sample Hotel Indore', 'Maheshwar Riverside Homestay' => 'Sample Homestay Maheshwar'] as $o => $n)
        a2_run("UPDATE stays SET name=REPLACE(name,?,?),near=REPLACE(near,'Near Sayaji, cafés','Near cafés') WHERE demo=1 AND name LIKE ?", [$o, $n, $o . '%']);
    if (is_dir(__DIR__ . '/private')) @file_put_contents(__DIR__ . '/private/demo-names.v1', date('c'));
} catch (Throwable $e) { app_log('demo rename: ' . $e->getMessage()); } }

/* ---------- permissions for sub-admins ---------- */
const A2_PERMS = ['agencies' => 'Agencies', 'vehicles' => 'Vehicles', 'users' => 'Users', 'bookings' => 'Bookings',
                  'disputes' => 'Disputes', 'moderation' => 'Moderation & reports', 'finance' => 'Platform fees',
                  'announcements' => 'Announcements', 'events' => 'Travel events', 'ads' => 'Ads approval', 'stays' => 'Stays (hotels & hostels)', 'analytics' => 'Visitor analytics',
                  'verify' => 'Verify numbers & password resets', 'kyc' => 'KYC & driver checks', 'trust' => 'Complaints & trust score', 'content' => 'Home page, offers, announcements & apps page', 'listings' => 'Approve listings & jobs'];
const A2_ACTION_PERM = [
  'a_list' => 'agencies', 'a_status' => 'agencies',
  'v_status' => 'vehicles', 'v_list' => 'vehicles',
  'u_list' => 'users', 'u_status' => 'users',
  'bookings' => 'bookings',
  'dsp_list' => 'disputes', 'dsp_get' => 'disputes', 'dsp_msg' => 'disputes', 'dsp_resolve' => 'disputes', 'dsp_close' => 'disputes',
  'mod_list' => 'moderation', 'mod_act' => 'moderation', 'mod_banned' => 'moderation', 'mod_unban' => 'moderation', 'bug_list' => 'moderation', 'bug_done' => 'moderation',
  'plat_list' => 'finance', 'plat_pay' => 'finance', 'fin_report' => 'finance',
  'ann_list' => 'announcements', 'ann_save' => 'announcements', 'ann_del' => 'announcements',
  'ev_list' => 'events', 'ev_save' => 'events', 'ev_del' => 'events',
  'ad_admin_list' => 'ads', 'ad_admin_set' => 'ads',
  'stay_admin_list' => 'stays', 'stay_admin_set' => 'stays',
  'vf_list' => 'agencies', 'vf_set' => 'agencies',
];
const A2_FULL_ONLY = ['sa_list', 'sa_save', 'sa_del', 'demo_status', 'demo_load', 'demo_remove', 'viewas', 'va_list', 'va_agencies'];

function a2_me() {
    global $db; if (empty($_SESSION['uid'])) return null;
    $s = $db->prepare("SELECT id,name,phone,role,agency_id,status,perms FROM users WHERE id=?"); $s->execute([$_SESSION['uid']]);
    $u = $s->fetch(); return ($u && $u['status'] === 'active') ? $u : null;
}
function a2_is_full($u) { return $u && $u['role'] === 'admin' && ($u['perms'] === null || $u['perms'] === ''); }
function a2_perm_list($u) { return array_filter(explode(',', (string)($u['perms'] ?? ''))); }
function a2_need_admin($perm = null) {
    $u = a2_me(); if (!$u) fail('Please log in.', 401);
    if ($u['role'] !== 'admin') fail('Not allowed.', 403);
    if ($perm === 'full') { if (!a2_is_full($u)) fail('Only the main admin can do this.', 403); }
    elseif ($perm && !a2_is_full($u) && !in_array($perm, a2_perm_list($u), true)) fail('Your admin role does not include this section.', 403);
    return $u;
}

/* central guard: a sub-admin can only use the admin actions of the sections given to them */
if (!empty($_SESSION['uid']) && !empty($a)) {
    $gu = a2_me();
    if ($gu && $gu['role'] === 'admin' && !a2_is_full($gu)) {
        if (in_array($a, A2_FULL_ONLY, true)) fail('Only the main admin can do this.', 403);
        $p = A2_ACTION_PERM[$a] ?? null;
        if ($p && !in_array($p, a2_perm_list($gu), true)) fail('Your admin role does not include this section.', 403);
    }
}

/* ---------- demo data ---------- */
const A2_DEMO_PHONE = '50000';   // demo phones start with 5 (not a real Indian mobile prefix), so they can never clash
function a2_demo_counts() {
    return [
      'agencies' => (int)a2_one('SELECT COUNT(*) c FROM agencies WHERE demo=1')['c'],
      'users'    => (int)a2_one('SELECT COUNT(*) c FROM users WHERE demo=1')['c'],
      'vehicles' => (int)a2_one('SELECT COUNT(*) c FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE a.demo=1')['c'],
      'bookings' => (int)a2_one('SELECT COUNT(*) c FROM bookings b JOIN agencies a ON a.id=b.agency_id WHERE a.demo=1')['c'],
      'posts'    => (int)a2_one('SELECT COUNT(*) c FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE u.demo=1')['c'],
      'tours'    => (int)(a2_one('SELECT COUNT(*) c FROM tours WHERE demo=1')['c'] ?? 0),
      'stays'    => (int)(a2_one('SELECT COUNT(*) c FROM stays WHERE demo=1')['c'] ?? 0),
    ];
}
function a2_demo_load($batch) {
    global $db;
    mt_srand(4242 + $batch);
    $cities = ['Indore', 'Ujjain', 'Bhopal', 'Dewas', 'Omkareshwar', 'Mhow', 'Khandwa', 'Ratlam', 'Jabalpur', 'Gwalior'];
    $routes = [['Indore', 'Ujjain'], ['Indore', 'Omkareshwar'], ['Indore', 'Bhopal'], ['Ujjain', 'Omkareshwar'], ['Indore', 'Mandu'], ['Indore', 'Maheshwar'], ['Bhopal', 'Sanchi'], ['Indore', 'Shirdi'], ['Indore', 'Nashik'], ['Ujjain', 'Nalkheda']];
    $agn = ['Shree Ganesh Travels', 'Mahakal Cabs', 'Narmada Tours', 'Malwa Yatra', 'Om Sai Travels', 'Jai Ambe Tours', 'Rajwada Cabs', 'Kshipra Travels', 'Sanwariya Tours', 'Avantika Yatra', 'Holkar Travels', 'Shiv Shakti Cabs'];
    $first = ['Rahul', 'Priya', 'Amit', 'Neha', 'Suresh', 'Kavita', 'Rohit', 'Pooja', 'Vikas', 'Anjali', 'Manoj', 'Sneha', 'Deepak', 'Ritu', 'Arjun', 'Meena', 'Sanjay', 'Divya', 'Nitin', 'Seema'];
    $last  = ['Sharma', 'Verma', 'Patel', 'Joshi', 'Yadav', 'Choudhary', 'Malviya', 'Rathore', 'Jain', 'Agrawal', 'Tiwari', 'Pandey'];
    $cars  = [['Swift Dzire', 'taxi', 4, 11], ['Toyota Innova Crysta', 'taxi', 7, 17], ['Maruti Ertiga', 'taxi', 6, 13], ['Tempo Traveller 12 seat', 'taxi', 12, 24], ['Honda City (self drive)', 'rent', 5, 2200], ['Activa scooter', 'rent', 2, 450], ['Royal Enfield Classic', 'rent', 2, 1100], ['Mahindra Scorpio', 'taxi', 7, 16]];
    $hash = password_hash('Demo@12345', PASSWORD_DEFAULT);
    $base = $batch * 1000;
    $db->beginTransaction();
    try {
        /* 6 agencies per batch, each with an owner, a driver and 3-4 vehicles */
        $agIds = [];
        for ($k = 0; $k < 6; $k++) {
            $n = $base + $k; $city = $cities[$n % count($cities)];
            $name = $agn[$n % count($agn)] . ($batch ? ' ' . ($batch + 1) : '');
            a2_run("INSERT INTO agencies(name,city,types,status,demo,pub_phone) VALUES(?,?,?,?,1,?)", [$name, $city, 'taxi,rent', 'active', A2_DEMO_PHONE . sprintf('%05d', $n)]);
            $ag = (int)$db->lastInsertId(); $agIds[] = $ag;
            a2_run('UPDATE agencies SET slug=? WHERE id=?', [substr('d' . $ag . '-' . trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)), '-'), 0, 30), $ag]);
            a2_demo_tour($ag, $n, $city);
            a2_run("INSERT INTO users(name,phone,password_hash,role,agency_id,status,demo) VALUES(?,?,?,?,?,?,1)", [$first[$n % 20] . ' ' . $last[$n % 12] . ' (owner)', '5' . sprintf('%09d', 100000 + $n), $hash, 'owner', $ag, 'active']);
            a2_run("INSERT INTO users(name,phone,password_hash,role,agency_id,status,demo) VALUES(?,?,?,?,?,?,1)", [$first[($n + 7) % 20] . ' ' . $last[($n + 3) % 12] . ' (driver)', '5' . sprintf('%09d', 200000 + $n), $hash, 'driver', $ag, 'active']);
            $nv = 3 + ($n % 2);
            for ($j = 0; $j < $nv; $j++) {
                $c = $cars[($n + $j) % count($cars)];
                a2_run("INSERT INTO vehicles(agency_id,type,mode,name,plate,seats,rate,city,status) VALUES(?,?,?,?,?,?,?,?,?)",
                    [$ag, $c[1] === 'rent' && $c[2] == 2 ? 'bike' : 'car', $c[1], $c[0], 'MP09 D' . sprintf('%04d', ($n * 7 + $j) % 10000), $c[2], $c[3], $city, 'approved']);
            }
        }
        /* 2 stays per batch: a hotel/dharamshala and a backpacker hostel */
        a2_demo_stays($agIds, $batch, $cities);
        /* 100 customers per batch */
        $cust = [];
        for ($k = 0; $k < 100; $k++) {
            $n = $base + $k;
            a2_run("INSERT INTO users(name,phone,password_hash,role,status,demo) VALUES(?,?,?,?,?,1)", [$first[$n % 20] . ' ' . $last[($n * 5) % 12], '5' . sprintf('%09d', 300000 + $n), $hash, 'customer', 'active']);
            $cust[] = (int)$db->lastInsertId();
        }
        /* a few stay bookings per batch */
        foreach (a2_rows('SELECT r.id,r.stay_id,r.price,s.agency_id FROM stay_rooms r JOIN stays s ON s.id=r.stay_id WHERE s.agency_id IN (' . implode(',', $agIds) . ')') as $i => $rm) {
            for ($j = 0; $j < 3; $j++) { $ci = date('Y-m-d', strtotime('+' . (2 + ($i * 3 + $j) % 20) . ' days')); $nn = 1 + $j % 3;
                a2_run("INSERT INTO stay_bookings(stay_id,room_id,agency_id,customer_id,checkin,checkout,nights,units,guests,amount,status) VALUES(?,?,?,?,?,?,?,1,2,?,?)",
                    [$rm['stay_id'], $rm['id'], $rm['agency_id'], $cust[($i * 3 + $j) % 100], $ci, date('Y-m-d', strtotime($ci . " +$nn day")), $nn, $nn * (int)$rm['price'], ['requested', 'confirmed', 'confirmed'][$j]]); } }
        /* past stays with guest reviews */
        $rvt = ['Very clean and exactly like the photos.', 'Host was helpful, great location near the temple.', 'Good value, would stay again.', 'Comfortable beds and hot water, staff polite.', 'Nice and quiet, easy check-in.'];
        foreach (a2_rows('SELECT r.id,r.stay_id,r.price,s.agency_id FROM stay_rooms r JOIN stays s ON s.id=r.stay_id WHERE s.agency_id IN (' . implode(',', $agIds) . ') GROUP BY r.stay_id') as $i => $rm) {
            for ($j = 0; $j < 3; $j++) { $co = date('Y-m-d', strtotime('-' . (3 + $i * 4 + $j * 9) . ' days'));
                a2_run("INSERT INTO stay_bookings(stay_id,room_id,agency_id,customer_id,checkin,checkout,nights,units,guests,amount,status,pay_status) VALUES(?,?,?,?,?,?,1,1,2,?,'completed','paid')",
                    [$rm['stay_id'], $rm['id'], $rm['agency_id'], $cust[(50 + $i * 3 + $j) % 100], date('Y-m-d', strtotime($co . ' -1 day')), $co, (int)$rm['price']]);
                a2_run('INSERT INTO stay_reviews(booking_id,stay_id,customer_id,rating,clean,comment) VALUES(?,?,?,?,?,?)', [(int)$db->lastInsertId(), $rm['stay_id'], $cust[(50 + $i * 3 + $j) % 100], 4 + ($i + $j) % 2, 4 + $j % 2, $rvt[($i + $j) % 5]]); } }
        /* ~170 bookings per batch, spread over the last 60 and next 30 days */
        $veh = a2_rows('SELECT id,agency_id,rate,mode FROM vehicles WHERE agency_id IN (' . implode(',', $agIds) . ')');
        $st  = ['completed', 'completed', 'completed', 'confirmed', 'requested', 'cancelled', 'ongoing'];
        for ($k = 0; $k < 170; $k++) {
            $v = $veh[$k % count($veh)]; $r = $routes[$k % count($routes)]; $s = $st[$k % count($st)];
            $day = date('Y-m-d', strtotime(($s === 'completed' ? '-' . (1 + $k % 60) : '+' . (1 + $k % 30)) . ' days'));
            $qty = $v['mode'] === 'rent' ? 1 + $k % 3 : 40 + ($k * 13) % 260; $amt = (int)round($v['rate'] * $qty);
            a2_run("INSERT INTO bookings(vehicle_id,agency_id,customer_id,from_city,to_city,trip_date,qty,amount,status,pay_status,pay_mode,pickup_time,pin) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$v['id'], $v['agency_id'], $cust[$k % 100], $r[0], $r[1], $day, $qty, $amt, $s, $s === 'completed' ? 'verified' : 'unpaid', $s === 'completed' ? ($k % 2 ? 'upi' : 'cash') : null, sprintf('%02d:%02d', 6 + $k % 14, ($k % 4) * 15), sprintf('%04d', 1000 + ($k * 37) % 9000)]);
            if ($s === 'completed' && $k % 3 === 0) {
                $bid = (int)$db->lastInsertId();
                a2_run('INSERT INTO reviews(booking_id,vehicle_id,agency_id,customer_id,rating,comment) VALUES(?,?,?,?,?,?)',
                    [$bid, $v['id'], $v['agency_id'], $cust[$k % 100], 3 + $k % 3, ['Driver was on time and polite.', 'Clean car, smooth ride to Ujjain.', 'Good service, fair bill.', 'AC worked well, will book again.'][$k % 4]]);
            }
        }
        /* 40 social posts per batch */
        $txt = ['Mahakal darshan done, roads clear from Indore to Ujjain this morning 🙏', 'Omkareshwar ghat is crowded today, go early.', 'Anyone know a good dhaba on the Indore–Bhopal highway?', 'Road work near Dewas naka, expect 20 min delay.', 'Our family trip to Mandu was lovely, monsoon views!', 'Tip: book Innova a day early for weekend Ujjain trips.', 'Maheshwar fort sunset is a must see.', 'Which is better for Omkareshwar — morning or evening?'];
        $types = ['story', 'tip', 'question', 'tip', 'story', 'tip', 'story', 'question'];
        for ($k = 0; $k < 40; $k++) {
            a2_run("INSERT INTO soc_posts(user_id,body,vis,status,ptype,place,created_at) VALUES(?,?,?,?,?,?,?)",
                [$cust[($k * 3) % 100], $txt[$k % 8], 'public', 'live', $types[$k % 8], $cities[$k % count($cities)], date('Y-m-d H:i:s', time() - $k * 5400)]);
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
function a2_demo_tour($ag, $n, $city) {
    global $db;
    $T = [
      ['Ujjain Mahakal & Omkareshwar darshan', 'Ujjain · Omkareshwar', 2, 1, 3499, '🛕', 'Mahakal Bhasma Aarti help, Omkareshwar boat ride, Indore pickup',
       ['Day 1: Indore pickup 6 AM, Mahakaleshwar darshan, Kal Bhairav, Harsiddhi, night stay in Ujjain', 'Day 2: Drive to Omkareshwar, darshan and Narmada boat ride, drop at Indore by 8 PM'],
       ['AC cab with driver', '1 night hotel (standard)', 'Toll, parking, driver allowance'], ['Meals', 'Darshan tickets', 'Personal expenses']],
      ['Mandu & Maheshwar heritage tour', 'Mandu · Maheshwar', 2, 1, 2999, '🏰', 'Jahaz Mahal, Rani Roopmati pavilion, Maheshwar ghat and fort',
       ['Day 1: Indore to Mandu, Jahaz Mahal, Hindola Mahal, Roopmati pavilion sunset', 'Day 2: Maheshwar fort and ghat, handloom market, back to Indore'],
       ['AC cab', '1 night hotel', 'Guide at Mandu (2 hrs)'], ['Meals', 'Entry tickets']],
      ['Shirdi – Shani Shingnapur yatra', 'Shirdi · Shani Shingnapur', 3, 2, 5499, '🙏', 'Sai Baba darshan, Shani Shingnapur, Nashik Trimbakeshwar stop',
       ['Day 1: Indore to Shirdi (night drive option)', 'Day 2: Sai darshan, Shani Shingnapur', 'Day 3: Trimbakeshwar darshan, return to Indore'],
       ['AC cab with driver', '2 nights hotel', 'Driver allowance'], ['Meals', 'Darshan passes']],
    ];
    $t = $T[$n % 3];
    a2_run("INSERT INTO tours(agency_id,title,dest,start_city,days,nights,price_pp,child_pp,min_pax,max_pax,cover,highlights,itinerary,inclusions,exclusions,status,demo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'active',1)",
        [$ag, $t[0], $t[1], $city, $t[2], $t[3], $t[4] + ($n % 4) * 250, (int)round(($t[4] + ($n % 4) * 250) * .6), 2, 12, $t[5], $t[6], json_encode($t[7], JSON_UNESCAPED_UNICODE), json_encode($t[8], JSON_UNESCAPED_UNICODE), json_encode($t[9], JSON_UNESCAPED_UNICODE)]);
    $tid = (int)$db->lastInsertId();
    foreach ([['Hotel upgrade to 3-star deluxe', 'hotel', 900, 'night'], ['Veg meals (breakfast + dinner)', 'food', 450, 'person_night'], ['Local guide', 'guide', 800, 'booking'], ['Upgrade to Innova Crysta', 'transport', 1500, 'booking'], ['VIP darshan pass', 'darshan', 300, 'person']] as $i => $x) {
        if ($i === 4 && $n % 3 !== 0) continue;
        a2_run('INSERT INTO tour_addons(tour_id,name,kind,price,per) VALUES(?,?,?,?,?)', [$tid, $x[0], $x[1], $x[2], $x[3]]);
    }
    if ($n % 2 === 0) a2_run("INSERT INTO ads(agency_id,title,body,cta,target,tour_id,placement,start_date,days,status,pay_status,impressions,clicks,demo) VALUES(?,?,?,?,'tour',?,?,CURDATE(),30,'active','free',?,?,1)",
        [$ag, $t[0] . ' from ' . inr_s($t[4]), 'Pickup from ' . $city . ' · hotel and cab included', 'See package', $tid, ['all', 'home', 'tours', 'social', 'events'][$n % 5], 120 + ($n % 1000) * 37 % 900, 6 + $n % 9]);
}
function a2_demo_stays($agIds, $batch, $cities) {
    global $db;
    $H = [['Sample Hotel Ujjain', 'hotel', 'Ujjain', 'Near Mahakal Lok', '5 min walk to Mahakaleshwar temple', '🏨', 'wifi,ac,parking,hot_water,lift,restaurant,temple_near,pure_veg,power_backup',
            [['Deluxe AC double', 'room', 2, 12, 1800, 2400, 400, 'breakfast', 1], ['Family room (4 guests)', 'room', 4, 4, 3200, 4000, 400, 'breakfast', 1], ['Non-AC standard', 'room', 2, 8, 1100, 1400, 300, 'room_only', 0]]],
          ['Sample Dharamshala Omkareshwar', 'dharamshala', 'Omkareshwar', 'Mamleshwar side', 'Near the ghat and the jhula pul', '🛕', 'hot_water,parking,temple_near,pure_veg,cctv',
            [['Simple room (3 guests)', 'room', 3, 20, 650, 800, 150, 'room_only', 0], ['AC room', 'room', 2, 6, 1200, 1500, 200, 'room_only', 1]]],
          ['Sample Hotel Indore', 'hotel', 'Indore', 'Rajwada', 'Walk to Sarafa night food market', '🏨', 'wifi,ac,parking,lift,restaurant,power_backup',
            [['Executive AC room', 'room', 2, 15, 2200, 2600, 500, 'breakfast', 1], ['Suite', 'room', 3, 3, 4200, 4800, 600, 'half_board', 1]]],
          ['Sample Homestay Maheshwar', 'homestay', 'Maheshwar', 'Ahilya ghat', 'Narmada view, home-cooked food', '🏡', 'wifi,hot_water,parking,kitchen,pure_veg',
            [['River view room', 'room', 2, 3, 1600, 2000, 300, 'half_board', 1]]]];
    $B = [['Sample Hostel Indore', 'Indore', 'Vijay Nagar', 'Near cafés and the BRTS stop'], ['Sample Hostel Ujjain', 'Ujjain', 'Freeganj', 'Shared autos to Mahakal from the gate'], ['Sample Hostel Mandu', 'Mandu', 'Near Jahaz Mahal', 'Cycle on rent, sunset point walk'], ['Sample Hostel Bhopal', 'Bhopal', 'Upper lake', 'Lake view terrace']];
    $mk = function ($ag, $x, $kind, $rooms) use ($db) {
        a2_run("INSERT INTO stays(agency_id,name,kind,city,area,near,cover,amenities,about,rules,checkin,checkout,status,demo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'active',1)",
            [$ag, $x[0], $kind, $x[2], $x[3], $x[4], $x[5], $x[6], 'Clean rooms, friendly staff and easy cabs from 99yatra agencies.', 'Valid photo ID for every guest. No smoking inside rooms.', $kind === 'hostel' ? '13:00' : '12:00', $kind === 'hostel' ? '10:30' : '11:00']);
        $sid = (int)$db->lastInsertId();
        foreach ($rooms as $r) a2_run('INSERT INTO stay_rooms(stay_id,name,unit,guests,qty,price,weekend_price,extra_guest,meals,ac,gender) VALUES(?,?,?,?,?,?,?,?,?,?,?)', array_merge([$sid], $r));
    };
    $h = $H[$batch % 4]; $mk($agIds[0], [$h[0] . ($batch >= 4 ? ' ' . ($batch + 1) : ''), 0, $h[2], $h[3], $h[4], $h[5], $h[6]], $h[1], array_map(fn($r) => array_merge($r, ['any']), $h[7]));
    /* a short-stay home (Airbnb style): entire flat, villa or private room — instant book, min nights, cleaning fee */
    $HM = [['Sample 2BHK Flat Indore', 'home', 'Indore', 'Vijay Nagar', 'Close to malls and cafés', '🏠', 'wifi,ac,kitchen,washing,tv,workspace,parking,self_checkin,family', 2, 3, 2, 5, 'Entire 2BHK flat', 2600, 3200, 5, 500, 2000],
           ['Sample Farmhouse Villa Mandu', 'villa', 'Mandu', 'Near Sagar talab', 'Private lawn, great for families and groups', '🌳', 'wifi,ac,kitchen,garden,pool,parking,family,pets', 3, 5, 3, 10, 'Entire villa', 6500, 8000, 10, 1200, 5000],
           ['Sample Private Room Ujjain', 'private_room', 'Ujjain', 'Nanakheda', 'Room in a family home, 15 min to Mahakal', '🛏️', 'wifi,ac,hot_water,pure_veg,family,couple', 1, 1, 1, 2, 'Private room with attached bath', 1200, 1400, 2, 0, 0],
           ['Sample Studio Bhopal', 'home', 'Bhopal', 'Arera Colony', 'Quiet studio near the lake road', '🏠', 'wifi,ac,kitchen,tv,workspace,self_checkin,couple', 1, 1, 1, 2, 'Entire studio', 1800, 2100, 2, 300, 1000]];
    $m = $HM[$batch % 4];
    a2_run("INSERT INTO stays(agency_id,name,kind,city,area,near,cover,amenities,about,rules,checkin,checkout,status,demo,instant,min_nights,cleaning_fee,deposit,cancel_policy,bedrooms,beds,baths,max_guests,host_note) VALUES(?,?,?,?,?,?,?,?,?,?,'14:00','11:00','active',1,1,?,?,?,?,?,?,?,?,?)",
        [$agIds[2], $m[0] . ($batch >= 4 ? ' ' . ($batch + 1) : ''), $m[1], $m[2], $m[3], $m[4], $m[5], $m[6], 'A clean, homely place with everything you need for a short stay.', 'No parties. Valid ID for every guest. Quiet after 10 PM.',
         $m[1] === 'villa' ? 2 : 1, $m[15], $m[16], ['flexible', 'moderate', 'strict', 'moderate'][$batch % 4], $m[7], $m[8], $m[9], $m[10], 'I live nearby and reply on WhatsApp within an hour.']);
    $hid = (int)$db->lastInsertId();
    a2_run("INSERT INTO stay_rooms(stay_id,name,unit,guests,qty,price,weekend_price,extra_guest,meals,ac,gender) VALUES(?,?,'room',?,1,?,?,0,'room_only',1,'any')", [$hid, $m[11], $m[14], $m[12], $m[13]]);
    $b = $B[$batch % 4];
    $mk($agIds[1], [$b[0] . ($batch >= 4 ? ' ' . ($batch + 1) : ''), 0, $b[1], $b[2], $b[3], '🎒', 'wifi,ac,lockers,kitchen,laundry,common_room,hot_water,cctv'], 'hostel',
        [['6-bed mixed dorm', 'bed', 1, 18, 499, 599, 0, 'room_only', 1, 'any'], ['4-bed female dorm', 'bed', 1, 8, 599, 699, 0, 'room_only', 1, 'female'], ['Private double room', 'room', 2, 4, 1499, 1799, 0, 'breakfast', 1, 'any']]);
}
function a2_demo_remove() {
    global $db;
    $ag = array_column(a2_rows('SELECT id FROM agencies WHERE demo=1'), 'id');
    $us = array_column(a2_rows('SELECT id FROM users WHERE demo=1'), 'id');
    $in = fn($ids) => $ids ? implode(',', array_map('intval', $ids)) : '0';
    $A = $in($ag); $U = $in($us);
    $tables = [
      "DELETE FROM tour_bookings WHERE agency_id IN ($A) OR customer_id IN ($U)", "DELETE FROM tour_addons WHERE tour_id IN (SELECT id FROM tours WHERE agency_id IN ($A))",
      "DELETE FROM tours WHERE agency_id IN ($A)", "DELETE FROM ads WHERE agency_id IN ($A)",
      "DELETE FROM stay_reviews WHERE stay_id IN (SELECT id FROM stays WHERE agency_id IN ($A)) OR customer_id IN ($U)", "DELETE FROM stay_wish WHERE customer_id IN ($U)", "DELETE FROM stay_photos WHERE stay_id IN (SELECT id FROM stays WHERE agency_id IN ($A))",
      "DELETE FROM stay_blocks WHERE room_id IN (SELECT r.id FROM stay_rooms r JOIN stays s ON s.id=r.stay_id WHERE s.agency_id IN ($A))",
      "DELETE FROM stay_bookings WHERE agency_id IN ($A) OR customer_id IN ($U)", "DELETE FROM stay_rooms WHERE stay_id IN (SELECT id FROM stays WHERE agency_id IN ($A))", "DELETE FROM stays WHERE agency_id IN ($A)",
      "DELETE FROM reviews WHERE agency_id IN ($A) OR customer_id IN ($U)",
      "DELETE FROM bookings WHERE agency_id IN ($A) OR customer_id IN ($U)",
      "DELETE FROM vehicles WHERE agency_id IN ($A)",
      "DELETE FROM soc_likes WHERE user_id IN ($U)", "DELETE FROM soc_react WHERE user_id IN ($U)", "DELETE FROM soc_comments WHERE user_id IN ($U)",
      "DELETE FROM soc_posts WHERE user_id IN ($U)", "DELETE FROM soc_follow WHERE follower_id IN ($U) OR followee_id IN ($U)",
      "DELETE FROM soc_profile WHERE user_id IN ($U)", "DELETE FROM profiles WHERE user_id IN ($U)",
      "DELETE FROM users WHERE demo=1", "DELETE FROM agencies WHERE demo=1",
    ];
    foreach ($tables as $q) { try { $db->exec($q); } catch (Throwable $e) { /* table may not exist on older setups */ } }
}

/* ---------- actions ---------- */
require_once __DIR__ . '/safety_actions.php';  // v7.8: SOS alerts, verified badge, peak days for stays/tours, UPI for stays/tours
require_once __DIR__ . '/analytics_actions.php'; // v7.9: visitor analytics (searches, not-found, location, devices)
require_once __DIR__ . '/requests_actions.php';  // v8.1: travel requests when a search finds nothing
require_once __DIR__ . '/invites_actions.php';   // v8.2: invite links for onboarding agencies and hosts
require_once __DIR__ . '/tours_actions.php';   // tour packages + ads (needs the helpers above)
require_once __DIR__ . '/y99_actions.php';   // v9.0: home page editor, listing approval, paid/free features (before stays/tours so its checks run first)
require_once __DIR__ . '/stays_actions.php';   // hotels, hostels, dharamshalas, homestays
switch ($a) {
  /* public */
  case 'ann_active':
    $aud = ($_GET['aud'] ?? '') === 'partner' ? 'partners' : 'customers';
    out(a2_rows("SELECT id,title,body,link,level FROM announcements WHERE active=1 AND audience IN('all',?) AND (starts IS NULL OR starts<=CURDATE()) AND (ends IS NULL OR ends>=CURDATE()) ORDER BY id DESC LIMIT 3", [$aud]));
  case 'ev_public':
    out(a2_rows("SELECT id,title,kind,city,place,starts,ends,body,link FROM travel_events WHERE active=1 AND COALESCE(ends,starts)>=CURDATE() ORDER BY starts LIMIT 60"));

  /* announcements */
  case 'ann_list': a2_need_admin('announcements'); out(a2_rows('SELECT * FROM announcements ORDER BY id DESC LIMIT 100'));
  case 'ann_save':
    $u = a2_need_admin('announcements'); $t = a2_s('title', 160); if (mb_strlen($t) < 3) fail('Write a title.');
    $aud = in_array($in['audience'] ?? '', ['all', 'customers', 'partners'], true) ? $in['audience'] : 'all';
    $lvl = in_array($in['level'] ?? '', ['info', 'success', 'warning'], true) ? $in['level'] : 'info';
    $st = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['starts'] ?? '') ? $in['starts'] : null; $en = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['ends'] ?? '') ? $in['ends'] : null;
    $link = a2_s('link', 300); if ($link && !preg_match('#^(https?://|/|[a-z0-9_-]+\.html)#i', $link)) fail('Link must start with https:// or be a page like events.html');
    if (a2_i('id')) a2_run('UPDATE announcements SET title=?,body=?,link=?,audience=?,level=?,starts=?,ends=?,active=? WHERE id=?', [$t, a2_s('body', 600), $link, $aud, $lvl, $st, $en, empty($in['active']) ? 0 : 1, a2_i('id')]);
    else a2_run('INSERT INTO announcements(title,body,link,audience,level,starts,ends,active,created_by) VALUES(?,?,?,?,?,?,?,1,?)', [$t, a2_s('body', 600), $link, $aud, $lvl, $st, $en, $u['id']]);
    out(['ok' => 1]);
  case 'ann_del': a2_need_admin('announcements'); a2_run('DELETE FROM announcements WHERE id=?', [a2_i('id')]); out(['ok' => 1]);

  /* travel events */
  case 'ev_list': a2_need_admin('events'); out(a2_rows('SELECT * FROM travel_events ORDER BY starts DESC LIMIT 200'));
  case 'ev_save':
    a2_need_admin('events'); $t = a2_s('title', 200); if (mb_strlen($t) < 3) fail('Write the event name.');
    $st = $in['starts'] ?? ''; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $st)) fail('Choose the start date.');
    $en = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['ends'] ?? '') ? $in['ends'] : null; if ($en && $en < $st) fail('End date is before the start date.');
    $kind = in_array($in['kind'] ?? '', ['festival', 'mela', 'expo', 'yatra', 'other'], true) ? $in['kind'] : 'festival';
    $link = a2_s('link', 300); if ($link && !preg_match('#^https?://#i', $link)) fail('Website link must start with https://');
    $vals = [$t, $kind, a2_s('city', 80), a2_s('place', 200), $st, $en, a2_s('body', 800), $link];
    if (a2_i('id')) a2_run('UPDATE travel_events SET title=?,kind=?,city=?,place=?,starts=?,ends=?,body=?,link=?,active=? WHERE id=?', array_merge($vals, [empty($in['active']) ? 0 : 1, a2_i('id')]));
    else a2_run('INSERT INTO travel_events(title,kind,city,place,starts,ends,body,link) VALUES(?,?,?,?,?,?,?,?)', $vals);
    out(['ok' => 1]);
  case 'ev_del': a2_need_admin('events'); a2_run('DELETE FROM travel_events WHERE id=?', [a2_i('id')]); out(['ok' => 1]);

  /* sub-admins */
  case 'sa_list':
    a2_need_admin('full');
    out(['perms' => A2_PERMS, 'list' => a2_rows("SELECT id,name,phone,status,perms,created_at FROM users WHERE role='admin' AND perms IS NOT NULL AND perms<>'' ORDER BY id DESC")]);
  case 'sa_save':
    a2_need_admin('full');
    $perms = array_values(array_intersect(array_keys(A2_PERMS), (array)($in['perms'] ?? [])));
    if (!$perms) fail('Tick at least one section for this sub-admin.');
    $pl = implode(',', $perms);
    if (a2_i('id')) {
        $st = ($in['status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
        a2_run("UPDATE users SET perms=?,status=? WHERE id=? AND role='admin' AND perms IS NOT NULL AND perms<>''", [$pl, $st, a2_i('id')]);
        $pw = (string)($in['password'] ?? ''); if ($pw !== '') { if (strlen($pw) < 8) fail('Password must be at least 8 characters.'); a2_run('UPDATE users SET password_hash=? WHERE id=? AND role=\'admin\' AND perms IS NOT NULL', [password_hash($pw, PASSWORD_DEFAULT), a2_i('id')]); }
        out(['ok' => 1]);
    }
    $n = a2_s('name', 100); $p = a2_s('phone', 20); $pw = (string)($in['password'] ?? '');
    if (mb_strlen($n) < 2) fail('Enter a name.'); if (!ph_ok($p = ph_norm($p))) fail('Enter a valid mobile number (with country code outside India).');
    if (strlen($pw) < 8) fail('Password must be at least 8 characters.');
    if (a2_one('SELECT id FROM users WHERE phone=?', [$p])) fail('This mobile number already has an account.');
    a2_run("INSERT INTO users(name,phone,password_hash,role,status,perms) VALUES(?,?,?,'admin','active',?)", [$n, $p, password_hash($pw, PASSWORD_DEFAULT), $pl]);
    out(['ok' => 1]);
  case 'sa_del': a2_need_admin('full'); a2_run("DELETE FROM users WHERE id=? AND role='admin' AND perms IS NOT NULL AND perms<>''", [a2_i('id')]); out(['ok' => 1]);

  /* view as any member (full admin) */
  case 'va_list':
    a2_need_admin('full'); $q = '%' . a2_s('q', 60) . '%'; $r = $in['role'] ?? '';
    $w = "u.role<>'admin' AND (u.name LIKE ? OR u.phone LIKE ? OR a.name LIKE ?)"; $p = [$q, $q, $q];
    if (in_array($r, ['owner', 'manager', 'driver', 'customer'], true)) { $w .= ' AND u.role=?'; $p[] = $r; }
    out(a2_rows("SELECT u.id,u.name,u.phone,u.role,u.status,u.demo,a.name agency FROM users u LEFT JOIN agencies a ON a.id=u.agency_id WHERE $w ORDER BY u.demo,u.id DESC LIMIT 60", $p));
  case 'va_agencies':
    a2_need_admin('full'); $q = '%' . a2_s('q', 60) . '%';
    out(a2_rows("SELECT a.id,a.name,a.city,a.status,a.slug,a.demo,(SELECT u.id FROM users u WHERE u.agency_id=a.id AND u.role='owner' ORDER BY u.id LIMIT 1) owner_id,(SELECT u.name FROM users u WHERE u.agency_id=a.id AND u.role='owner' ORDER BY u.id LIMIT 1) owner,(SELECT u.phone FROM users u WHERE u.agency_id=a.id AND u.role='owner' ORDER BY u.id LIMIT 1) phone,(SELECT COUNT(*) FROM vehicles v WHERE v.agency_id=a.id) vehicles,(SELECT COUNT(*) FROM tours t WHERE t.agency_id=a.id) tours FROM agencies a WHERE a.name LIKE ? OR a.city LIKE ? OR EXISTS(SELECT 1 FROM users u WHERE u.agency_id=a.id AND u.role='owner' AND (u.name LIKE ? OR u.phone LIKE ?)) ORDER BY a.demo,a.id DESC LIMIT 60", [$q, $q, $q, $q]));
  case 'viewas':
    $adm = a2_need_admin('full'); $t = a2_one("SELECT id,role,status FROM users WHERE id=? AND role<>'admin'", [a2_i('id')]);
    if (!$t) fail('Member not found.'); if ($t['status'] !== 'active') fail('This member is suspended. Reactivate first to view as them.');
    $_SESSION['su_admin'] = (int)$adm['id']; $_SESSION['uid'] = (int)$t['id']; session_regenerate_id(true);
    out(['ok' => 1, 'role' => $t['role'], 'go' => $t['role'] === 'customer' ? '../index.html' : 'index.html']);
  case 'unview':
    if (empty($_SESSION['su_admin'])) fail('Not viewing as a member.');
    $_SESSION['uid'] = (int)$_SESSION['su_admin']; unset($_SESSION['su_admin']); session_regenerate_id(true);
    out(['ok' => 1, 'go' => 'crm/index.html']);

  /* demo data (full admin) */
  case 'demo_status': a2_need_admin('full'); out(a2_demo_counts());
  case 'demo_load':
    a2_need_admin('full'); @set_time_limit(120);
    $have = (int)a2_one('SELECT COUNT(*) c FROM agencies WHERE demo=1')['c'];
    $batch = intdiv($have, 6); if ($batch >= 10) fail('Demo data is already full (60 agencies, 1000 customers). Remove it first to load again.');
    a2_demo_load($batch); out(['ok' => 1, 'batch' => $batch + 1, 'of' => 10, 'counts' => a2_demo_counts()]);
  case 'demo_remove': a2_need_admin('full'); a2_demo_remove(); out(['ok' => 1, 'counts' => a2_demo_counts()]);
}
