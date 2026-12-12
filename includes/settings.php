<?php
// যুক্ত করা / সংযোগ সরানো / সেটিংস সেভ — পাতাগুলো includes/admin.php-তে
defined('ABSPATH') || exit;

// ১.১.x-এর পুরনো ঠিকানা (Settings → Photo Card BD) → নতুন মেনু; যুক্ত করার ফেরত কোডসহ
add_action('admin_init', function () {
    global $pagenow;
    if ($pagenow === 'options-general.php' && isset($_GET['page']) && $_GET['page'] === 'photocard-bd') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- শুধু ঠিকানা বদল
        $args = wp_unslash($_GET); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- একই প্রশ্নগুলো নতুন ঠিকানায়
        wp_safe_redirect(add_query_arg(array_map('rawurlencode', (array) $args), admin_url('admin.php')));
        exit;
    }
}, 1);

add_action('admin_init', function () {
    register_setting('pcbd', 'pcbd_options', ['type' => 'array', 'sanitize_callback' => 'pcbd_sanitize_options', 'default' => pcbd_default_options()]);

    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- photocardbd.com থেকে ফেরা; যাচাই হয় সেভ করা এককালীন "state" মিলিয়ে
    if (!isset($_GET['page']) || $_GET['page'] !== 'photocard-bd' || !current_user_can('manage_options')) return;

    // photocardbd.com থেকে ফেরা: এককালীন কোড → টোকেন (সার্ভার-টু-সার্ভারে)
    if (isset($_GET['state']) && (isset($_GET['pcbd_code']) || isset($_GET['pcbd_error']))) {
        $state = sanitize_text_field(wp_unslash($_GET['state']));
        $saved = get_transient('pcbd_state_' . get_current_user_id());
        delete_transient('pcbd_state_' . get_current_user_id());
        if (!$saved || !hash_equals($saved, $state)) { wp_safe_redirect(add_query_arg('pcbd_msg', 'state', pcbd_settings_url())); exit; }
        if (isset($_GET['pcbd_error'])) { wp_safe_redirect(add_query_arg('pcbd_msg', 'cancel', pcbd_settings_url())); exit; }
        $code = sanitize_text_field(wp_unslash($_GET['pcbd_code']));
        $r = pcbd_api('exchange', ['code' => $code, 'site_url' => home_url()], 20);
        // হোস্টিংয়ের নিরাপত্তা সার্ভার-টু-সার্ভার উত্তর আটকালে (403 পেজ / নেটওয়ার্ক) — অ্যাডমিনের ব্রাউজার দিয়ে যুক্ত করা
        if (empty($r['ok']) && in_array($r['code'] ?? '', ['bad', 'network'], true) && preg_match('/^[a-f0-9]{32}$/', $code)) {
            set_transient('pcbd_bx_' . get_current_user_id(), $code, 10 * MINUTE_IN_SECONDS);
            set_transient('pcbd_bxwhy_' . get_current_user_id(), sanitize_text_field((string) ($r['message'] ?? '')), 10 * MINUTE_IN_SECONDS);   // কেন সার্ভার থেকে হলো না — পাতায় দেখানো
            wp_safe_redirect(add_query_arg('pcbd_msg', 'browser', pcbd_settings_url())); exit;
        }
        if (empty($r['ok']) || empty($r['token']) || !preg_match('/^pcbd_[A-Za-z0-9]{20,80}$/', (string) $r['token'])) {
            set_transient('pcbd_err_' . get_current_user_id(), sanitize_text_field((string) ($r['message'] ?? 'যুক্ত করা যায়নি।')), 120);
            wp_safe_redirect(add_query_arg('pcbd_msg', 'failed', pcbd_settings_url())); exit;
        }
        update_option('pcbd_token', $r['token'], false);
        delete_option('pcbd_auth_error');
        $acc = pcbd_clean_account($r['account'] ?? []);
        set_transient('pcbd_account', $acc, 10 * MINUTE_IN_SECONDS);
        update_option('pcbd_account_last', $acc, false);
        wp_safe_redirect(add_query_arg('pcbd_msg', 'connected', pcbd_settings_url())); exit;
    }
    // photocardbd.com হয়ে ফেরা (পুরো পাতা দিয়ে যুক্ত করা): টোকেন বা কারণ
    if (isset($_GET['pcbd_tok']) || isset($_GET['pcbd_bxerr'])) {
        if (!get_transient('pcbd_bx_' . get_current_user_id())) { wp_safe_redirect(add_query_arg('pcbd_msg', 'state', pcbd_settings_url())); exit; }
        if (isset($_GET['pcbd_bxerr'])) {
            set_transient('pcbd_err_' . get_current_user_id(), sanitize_text_field(wp_unslash($_GET['pcbd_bxerr'])), 120);
            wp_safe_redirect(add_query_arg('pcbd_msg', 'failed', pcbd_settings_url())); exit;
        }
        $n = isset($_GET['pcbd_n']) ? sanitize_text_field(wp_unslash($_GET['pcbd_n'])) : '';
        $token = sanitize_text_field(wp_unslash($_GET['pcbd_tok']));
        if (!wp_verify_nonce($n, 'pcbd_bxgo') || !preg_match('/^pcbd_[A-Za-z0-9]{20,80}$/', $token)) { wp_safe_redirect(add_query_arg('pcbd_msg', 'state', pcbd_settings_url())); exit; }
        delete_transient('pcbd_bx_' . get_current_user_id());
        update_option('pcbd_token', $token, false);
        delete_option('pcbd_auth_error');
        delete_transient('pcbd_account');
        wp_safe_redirect(add_query_arg('pcbd_msg', 'connected', pcbd_settings_url())); exit;
    }
    // phpcs:enable
});

// ব্রাউজার দিয়ে পাওয়া টোকেন সেভ (সেটিংস পেজের স্ক্রিপ্ট ডাকে; কোডটা আগে এই অ্যাডমিনের নামেই রাখা থাকতে হবে)
add_action('wp_ajax_pcbd_save_token', function () {
    if (!current_user_can('manage_options')) wp_send_json(['ok' => false], 403);
    check_ajax_referer('pcbd_bx', 'nonce');
    if (!get_transient('pcbd_bx_' . get_current_user_id())) wp_send_json(['ok' => false, 'message' => 'সময় শেষ — আবার "যুক্ত করুন" চাপুন।']);
    $token = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
    if (!preg_match('/^pcbd_[A-Za-z0-9]{20,80}$/', $token)) wp_send_json(['ok' => false, 'message' => 'টোকেন ঠিক নেই।']);
    delete_transient('pcbd_bx_' . get_current_user_id());
    update_option('pcbd_token', $token, false);
    delete_option('pcbd_auth_error');
    // অ্যাকাউন্টের তথ্য ব্রাউজার থেকে নেওয়া হয় না — নতুন টোকেন দিয়ে সার্ভার থেকে আনা হয় (পরিষ্কার করে রাখা হয়)
    delete_transient('pcbd_account');
    pcbd_account(true);
    wp_send_json(['ok' => true]);
});

function pcbd_sanitize_options($in) {
    $in = is_array($in) ? $in : [];
    $types = array_values(array_filter(array_map('sanitize_key', (array) ($in['types'] ?? [])), 'post_type_exists'));
    $fb = isset($in['fallback']) ? absint($in['fallback']) : 0;
    delete_transient('pcbd_dash');
    return ['auto' => empty($in['auto']) ? 0 : 1, 'media' => empty($in['media']) ? 0 : 1, 'og' => empty($in['og']) ? 0 : 1, 'types' => $types ?: ['post'],
            'fallback' => ($fb && wp_attachment_is_image($fb)) ? $fb : 0];
}

// "যুক্ত করুন" → photocardbd.com-এর অনুমতির পেজ
add_action('admin_post_pcbd_connect', function () {
    if (!current_user_can('manage_options')) wp_die('অনুমতি নেই');
    check_admin_referer('pcbd_connect');
    $state = wp_generate_password(32, false, false);
    set_transient('pcbd_state_' . get_current_user_id(), $state, 15 * MINUTE_IN_SECONDS);
    $url = add_query_arg([
        'site'   => rawurlencode(home_url()),
        'name'   => rawurlencode(wp_strip_all_tags(get_bloginfo('name'))),
        'return' => rawurlencode(pcbd_settings_url()),
        'state'  => $state,
    ], pcbd_server_url('news-card/wp-connect'));
    add_filter('allowed_redirect_hosts', function ($hosts) { $hosts[] = (string) wp_parse_url(PCBD_SERVER, PHP_URL_HOST); return $hosts; });
    wp_safe_redirect($url);
    exit;
});

add_action('admin_post_pcbd_disconnect', function () {
    if (!current_user_can('manage_options')) wp_die('অনুমতি নেই');
    check_admin_referer('pcbd_disconnect');
    if (pcbd_token()) pcbd_api('disconnect', [], 10);
    delete_option('pcbd_token');
    delete_option('pcbd_auth_error');
    delete_option('pcbd_account_last');
    delete_option('pcbd_pending');
    delete_transient('pcbd_account');
    wp_safe_redirect(add_query_arg('pcbd_msg', 'disconnected', pcbd_settings_url()));
    exit;
});

add_action('admin_post_pcbd_refresh', function () {
    if (!current_user_can('manage_options')) wp_die('অনুমতি নেই');
    check_admin_referer('pcbd_refresh');
    pcbd_account(true);
    delete_transient('pcbd_dash');
    $back = isset($_POST['back']) ? sanitize_key(wp_unslash($_POST['back'])) : '';
    wp_safe_redirect($back !== '' ? pcbd_page_url($back) : pcbd_settings_url());
    exit;
});

// সংযোগ না থাকলে / বাতিল হলে প্লাগইন ও ড্যাশবোর্ডে মনে করানো
add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->id, ['plugins', 'dashboard'], true)) return;
    if (!pcbd_token()) {
        echo '<div class="notice notice-info"><p><b>Photo Card BD:</b> খবর প্রকাশ হলেই ফটোকার্ড বানাতে <a href="' . esc_url(pcbd_settings_url()) . '">অ্যাকাউন্ট যুক্ত করুন</a>।</p></div>';
    } elseif (get_option('pcbd_auth_error')) {
        echo '<div class="notice notice-error"><p><b>Photo Card BD:</b> সংযোগ বাতিল হয়ে গেছে — <a href="' . esc_url(pcbd_settings_url()) . '">আবার যুক্ত করুন</a>।</p></div>';
    }
});
