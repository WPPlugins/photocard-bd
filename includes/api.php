<?php
// Photo Card BD সার্ভারের সাথে কথা বলা, আর সাধারণ হেল্পার
defined('ABSPATH') || exit;

function pcbd_default_options() {
    return ['auto' => 1, 'media' => 0, 'og' => 0, 'types' => ['post'], 'fallback' => 0];   // কার্ড গ্রাহকের মিডিয়া লাইব্রেরিতে রাখা ডিফল্ট বন্ধ (১.৩.১)
}
// ১.৩.১: আগের সাইটেও কার্ড মিডিয়ায় জমা বন্ধ — শুধু একবার (লিংক শেয়ারে কার্ড চালু থাকলে কার্ড রাখা লাগে, তখন ছোঁয়া নয়)
add_action('init', function () {
    if (get_option('pcbd_media_off_131')) return;
    $o = get_option('pcbd_options', []);
    if (is_array($o) && empty($o['og'])) { $o['media'] = 0; update_option('pcbd_options', $o); }
    update_option('pcbd_media_off_131', 1, true);
});
function pcbd_options() {
    $o = get_option('pcbd_options', []);
    return wp_parse_args(is_array($o) ? $o : [], pcbd_default_options());
}
function pcbd_opt($k) { $o = pcbd_options(); return $o[$k] ?? null; }
function pcbd_types() {
    $t = pcbd_opt('types');
    return is_array($t) && $t ? array_values(array_filter($t, 'post_type_exists')) : ['post'];
}
function pcbd_token() { return (string) get_option('pcbd_token', ''); }
function pcbd_settings_url() { return admin_url('admin.php?page=photocard-bd'); }
function pcbd_page_url($page = '') { return admin_url('admin.php?page=photocard-bd' . ($page !== '' ? '-' . $page : '')); }
function pcbd_server_url($path = '') { return rtrim(PCBD_SERVER, '/') . '/' . ltrim($path, '/'); }

/**
 * সার্ভারে অনুরোধ। ফেরত: ['ok' => bool, ...] — নেটওয়ার্ক সমস্যায় ok=false ও message।
 */
function pcbd_api($action, $params = [], $timeout = 15) {
    $token = pcbd_token();
    $args = [
        'timeout' => $timeout,
        'headers' => $token ? ['Authorization' => 'Bearer ' . $token] : [],
        'body'    => array_merge($params, ['action' => $action, 'token' => $token, 'plugin_ver' => PCBD_VERSION, 'auto' => pcbd_opt('auto') ? 1 : 0]),   // অটো চালু কি না — সার্ভারের নিরাপত্তা জাল মানে
    ];
    $url = pcbd_server_url('news-card/wp-api?action=' . rawurlencode($action));
    $res = wp_remote_post($url, $args);
    // কিছু হোস্টিংয়ের নিরাপত্তা "WordPress" পরিচয়ের সার্ভার-অনুরোধ আটকায় — তখন সাধারণ পরিচয়ে আরেকবার
    if (!is_wp_error($res) && in_array((int) wp_remote_retrieve_response_code($res), [403, 406, 429], true) && !is_array(json_decode(wp_remote_retrieve_body($res), true))) {
        $res = wp_remote_post($url, $args + ['user-agent' => 'Mozilla/5.0 (compatible; PhotoCardBD-WP/' . PCBD_VERSION . '; +' . home_url() . ')']);
    }
    if (is_wp_error($res)) return ['ok' => false, 'code' => 'network', 'message' => 'Photo Card BD-তে পৌঁছানো যায়নি: ' . $res->get_error_message()];
    $j = json_decode(wp_remote_retrieve_body($res), true);
    if (!is_array($j)) {
        // কে আটকাল বোঝার জন্য: উত্তর দেওয়া সার্ভারের নাম আর লেখার শুরু
        $srv = (string) wp_remote_retrieve_header($res, 'server');
        $hint = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(substr((string) wp_remote_retrieve_body($res), 0, 400))));
        return ['ok' => false, 'code' => 'bad', 'message' => 'Photo Card BD থেকে ঠিক উত্তর আসেনি (' . wp_remote_retrieve_response_code($res)
            . ($srv !== '' ? ', সার্ভার: ' . $srv : '') . ')।' . ($hint !== '' ? ' — ' . mb_substr($hint, 0, 120) : '') . ' সাহায্যের জন্য এই লেখাটা WhatsApp 01580-578930-এ পাঠান।'];
    }
    if (($j['code'] ?? '') === 'auth') update_option('pcbd_auth_error', 1, false);
    // অটো নিউজ চালু/বন্ধ — সার্ভার যেকোনো উত্তরে জানালে মনে রাখা (চালুর পর খবর টানতে দেরি হয় না)
    if (isset($j['autonews']) && is_array($j['autonews'])) update_option('pcbd_autonews', pcbd_clean_account($j['autonews']), false);
    return $j;
}

// সার্ভার/ব্রাউজার থেকে আসা অ্যাকাউন্টের তথ্য রাখার আগে পরিষ্কার করা — কী শুধু ছোট অক্ষর/সংখ্যা/_ , মান লেখা/সংখ্যা/হ্যাঁ-না
function pcbd_clean_account($a, $depth = 0) {
    if (!is_array($a) || $depth > 4) return [];
    $out = [];
    foreach ($a as $k => $v) {
        $k = is_int($k) ? $k : sanitize_key($k);
        if ($k === '') continue;
        if (is_array($v)) $out[$k] = pcbd_clean_account($v, $depth + 1);
        elseif (is_bool($v) || is_int($v) || is_float($v) || $v === null) $out[$k] = $v;
        elseif (is_string($v)) $out[$k] = preg_match('#^https?://#i', $v) ? esc_url_raw($v) : sanitize_text_field($v);
    }
    return $out;
}

// অ্যাকাউন্টের অবস্থা — ১০ মিনিট মনে রাখা হয়
function pcbd_account($fresh = false) {
    if (!pcbd_token()) return null;
    $c = $fresh ? false : get_transient('pcbd_account');
    if ($c !== false) return $c;
    $r = pcbd_api('status', [], 10);
    if (empty($r['ok'])) return ($r['code'] ?? '') === 'auth' ? null : (get_option('pcbd_account_last') ?: null);
    delete_option('pcbd_auth_error');
    $acc = pcbd_clean_account($r['account'] ?? []);
    set_transient('pcbd_account', $acc, 10 * MINUTE_IN_SECONDS);
    update_option('pcbd_account_last', $acc, false);
    if (!empty($r['latest'])) update_option('pcbd_latest', sanitize_text_field((string) $r['latest']), false);
    update_option('pcbd_autonews', isset($r['autonews']) && is_array($r['autonews']) ? pcbd_clean_account($r['autonews']) : ['on' => false], false);
    return $acc;
}

function pcbd_bn($n) { return strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']); }

// ফেসবুকে পোস্টের অবস্থা এক লাইনে
function pcbd_fb_text($acc) {
    $s = $acc['fb']['state'] ?? 'need_pro';
    if ($s === 'ok') return ['ok', 'ফেসবুক পেজ: ' . ($acc['fb']['page'] ?? '')];
    if ($s === 'no_page') return ['warn', 'ফেসবুক পেজ যুক্ত নেই — শুধু কার্ড তৈরি হবে'];
    if ($s === 'token_error') return ['warn', 'ফেসবুক পেজের সংযোগ কাজ করছে না — আবার যুক্ত করুন'];
    return ['info', 'ফেসবুকে সরাসরি পোস্ট প্রো প্যাকেজে — এখন শুধু কার্ড তৈরি হবে'];
}

// প্লাগইনের ড্যাশবোর্ডের তথ্য (হিসাব, সাম্প্রতিক কার্ড, প্যাকেজ) — ২ মিনিট মনে রাখা হয়
function pcbd_dashboard($fresh = false) {
    if (!pcbd_token()) return null;
    $c = $fresh ? false : get_transient('pcbd_dash');
    if ($c !== false) return $c;
    $r = pcbd_api('dashboard', [], 12);
    if (empty($r['ok'])) return null;
    update_option('pcbd_last_ok', time(), false);
    set_transient('pcbd_dash', $r, 2 * MINUTE_IN_SECONDS);
    if (!empty($r['account'])) { $r['account'] = pcbd_clean_account($r['account']); set_transient('pcbd_account', $r['account'], 10 * MINUTE_IN_SECONDS); update_option('pcbd_account_last', $r['account'], false); }
    return $r;
}
