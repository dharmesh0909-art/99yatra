<?php
/* 99yatra.in v10 — global sign-up: phone numbers from any country (+country code), account opens at once,
   the admin verifies the number by hand on WhatsApp (within 3 days, at the admin's choice), and resets forgotten passwords by hand.
   Later an OTP API can switch this off (Admin → WhatsApp OTP). Loaded first from api.php. */
if (!function_exists('ph_ok')) {
    function ph_norm($raw) {   /* India stays as 10 digits (old accounts), every other country as +digits */
        $s = trim((string)$raw); if ($s === '') return '';
        $plus = $s[0] === '+' || substr($s, 0, 2) === '00'; $d = preg_replace('/\D/', '', $s); if (substr($s, 0, 2) === '00') $d = substr($d, 2);
        if ($plus) { if (strlen($d) === 12 && substr($d, 0, 2) === '91') return substr($d, 2); return '+' . $d; }
        if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
        if (strlen($d) === 12 && substr($d, 0, 2) === '91') $d = substr($d, 2);
        return $d;
    }
    function ph_ok($p) { return (bool)(preg_match('/^[6-9]\d{9}$/', (string)$p) || preg_match('/^\+[1-9]\d{6,14}$/', (string)$p)); }
    function ph_wa($p) { $p = (string)$p; return $p !== '' && $p[0] === '+' ? substr($p, 1) : '91' . $p; }   /* number for wa.me links */
}
if (isset($in) && is_array($in)) {
    if (isset($in['cc']) && isset($in['phone']) && $in['phone'] !== '' && $in['phone'][0] !== '+' && preg_match('/^\+?\d{1,4}$/', (string)$in['cc']) && ltrim((string)$in['cc'], '+') !== '91')
        $in['phone'] = '+' . ltrim((string)$in['cc'], '+') . preg_replace('/\D/', '', ltrim((string)$in['phone'], '0'));
    if (isset($in['phone']) && is_string($in['phone'])) $in['phone'] = ph_norm($in['phone']);
}
