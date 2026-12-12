<?php
// অটো নিউজ — Photo Card BD-তে তৈরি খবর (যাচাই করা, নিজের ভাষায় লেখা) এই সাইটে প্রকাশ
// প্রতি ৫ মিনিটে (WordPress-এর নিজস্ব সময়সূচি) সার্ভার থেকে টেনে আনে; প্রকাশ হলেই আগের মতো কার্ড → ফেসবুক
// চালু/বন্ধ ও নিয়ম: photocardbd.com/news-card/auto-news-setup (সার্ভারে বন্ধ থাকলে কিছুই আসে না)
defined('ABSPATH') || exit;

add_filter('cron_schedules', function ($s) {
    $s['pcbd_5min'] = ['interval' => 300, 'display' => 'Photo Card BD — প্রতি ৫ মিনিট'];
    return $s;
});
add_action('init', function () {
    if (!wp_next_scheduled('pcbd_autonews_pull') && pcbd_token()) wp_schedule_event(time() + 60, 'pcbd_5min', 'pcbd_autonews_pull');
});
add_action('pcbd_autonews_pull', 'pcbd_autonews_pull');
register_deactivation_hook(PCBD_FILE, function () { wp_clear_scheduled_hook('pcbd_autonews_pull'); });

// WP-Cron আটকানো থাকলে (হোস্টিংয়ের "Brute Force Protection" wp-cron.php-তে 401 দেয়, বা DISABLE_WP_CRON) — সাধারণ পাতা/admin-ajax
// খোলার শেষে, ভিজিটর পাতা পেয়ে যাওয়ার পর, ৫ মিনিটে একবার নিজেই টানা (WP-Cron ঠিক চললে সময়মতো ঘটনাই চলে, এটা চুপ থাকে)
add_action('shutdown', function () {
    if (wp_doing_cron() || !pcbd_token() || get_transient('pcbd_autonews_busy') || get_transient('pcbd_an_kick')) return;
    $next = wp_next_scheduled('pcbd_autonews_pull');
    if ($next && $next > time() - 120) return;   // ক্রন ঠিকঠাক চলছে
    set_transient('pcbd_an_kick', 1, 5 * MINUTE_IN_SECONDS);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    else return;   // ভিজিটরকে আটকে রাখা নয়
    ignore_user_abort(true);
    pcbd_autonews_pull();
}, 1001);

function pcbd_autonews_on() {
    $a = get_option('pcbd_autonews', []);
    return is_array($a) && !empty($a['on']);
}

// বিভাগ: সাইটে আগে থেকে থাকা একই বিভাগ (অন্য বানান/নামেও) — না থাকলে নতুন।
// কয়েকটা মিললে যেটায় খবর বেশি সেটা: যেমন সাইটে "খেলার খবর" (২০০+ খবর) থাকলে নতুন বানানো খালি "খেলা" নয় —
// প্রচ্ছদের বিভাগের ঘর পুরোনো বিভাগ দেখায়, তাই নতুন খবর সেখানেই যেতে হবে।
function pcbd_autonews_cat($name) {
    $name = sanitize_text_field($name);
    if ($name === '') return [];
    $alias = [
        'চাকরি'       => ['চাকুরি', 'চাকরির খবর', 'চাকুরির খবর', 'চাকরি-বাকরি', 'জব', 'Jobs', 'Job'],
        'শিক্ষা'       => ['শিক্ষাঙ্গন', 'দৈনিক শিক্ষা', 'শিক্ষা সংবাদ', 'Education'],
        'খেলা'        => ['খেলাধুলা', 'খেলার খবর', 'খেলার সংবাদ', 'Sports'],
        'আন্তর্জাতিক'   => ['বিশ্ব', 'বিশ্ব সংবাদ', 'আন্তর্জাতিক খবর', 'International', 'World'],
        'বিনোদন'      => ['বিনোদন খবর', 'বিনোদন সংবাদ', 'Entertainment'],
        'স্বাস্থ্য'      => ['স্বাস্থ্য চিকিৎসা', 'স্বাস্থ্য ও চিকিৎসা', 'স্বাস্থ্য খবর', 'Health'],
        'জাতীয়'       => ['জাতীয় খবর', 'জাতীয় সংবাদ', 'বাংলাদেশ', 'National'],
        'রাজনীতি'     => ['রাজনীতির খবর', 'Politics'],
        'অর্থনীতি'     => ['অর্থ-বাণিজ্য', 'অর্থনীতি ও বাণিজ্য', 'বাণিজ্য', 'Economy', 'Business'],
        'প্রযুক্তি'      => ['তথ্যপ্রযুক্তি', 'বিজ্ঞান ও প্রযুক্তি', 'প্রযুক্তি খবর', 'Technology', 'Tech'],
        'সারাদেশ'     => ['সারা দেশ', 'দেশজুড়ে', 'জেলার খবর', 'Country'],
        'ভ্রমণ'        => ['পর্যটন', 'ভ্রমণ ও পর্যটন', 'বেড়ানো', 'Travel', 'Tourism'],
        'জীবনযাপন'    => ['লাইফস্টাইল', 'জীবনধারা', 'জীবনযাত্রা', 'Lifestyle'],
        'প্রবাস'       => ['প্রবাসী', 'প্রবাস জীবন', 'প্রবাসের খবর', 'Probash', 'Expatriate'],
        'কৃষি'         => ['কৃষি ও কৃষক', 'কৃষি সংবাদ', 'কৃষি খবর', 'Agriculture'],
        'পরিবেশ'      => ['পরিবেশ ও জলবায়ু', 'জলবায়ু', 'Environment'],
    ];
    $best = null;
    foreach (array_merge([$name], $alias[$name] ?? []) as $n) {
        $t = get_term_by('name', $n, 'category');
        if ($t && (!$best || $t->count > $best->count)) $best = $t;
    }
    if (!$best) { $n = wp_insert_term($name, 'category'); return is_wp_error($n) ? [] : [(int) $n['term_id']]; }
    return [(int) $best->term_id];
}

// SEO প্লাগইন (Yoast / Rank Math / AIOSEO-র সহজ মেটা) — সারাংশ আর ফোকাস কিওয়ার্ড; প্লাগইন না থাকলে মেটা শুধু পড়ে থাকে, ক্ষতি নেই
function pcbd_autonews_seo_meta($it) {
    $d = sanitize_text_field((string) ($it['excerpt'] ?? ''));
    $f = sanitize_text_field((string) ($it['focus'] ?? ''));
    $m = [];
    if ($d !== '') { $m['_yoast_wpseo_metadesc'] = $d; $m['rank_math_description'] = $d; }
    if ($f !== '') { $m['_yoast_wpseo_focuskw'] = $f; $m['rank_math_focus_keyword'] = $f; }
    return $m;
}

function pcbd_autonews_pull() {
    if (!pcbd_token()) return;
    // বন্ধ থাকলে প্রতি ৫ মিনিটে নয় — ১০ মিনিটে একবার শুধু দেখা চালু হলো কি না
    if (!pcbd_autonews_on()) {
        if (get_transient('pcbd_autonews_check')) return;
        set_transient('pcbd_autonews_check', 1, 10 * MINUTE_IN_SECONDS);
        pcbd_account(true);
        if (!pcbd_autonews_on()) return;
    }
    if (get_transient('pcbd_autonews_busy')) return;
    set_transient('pcbd_autonews_busy', 1, 120);
    $r = pcbd_api('autonews_pull', [], 20);
    if (empty($r['ok']) || empty($r['items'])) { delete_transient('pcbd_autonews_busy'); return; }
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $author = (int) get_option('pcbd_autonews_author', 0);
    if (!$author) { $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']); $author = $admins ? (int) $admins[0] : 1; }
    foreach ((array) $r['items'] as $it) {
        $id = (int) ($it['id'] ?? 0);
        if (!$id) continue;
        // একই খবর দুইবার নয়
        $dup = get_posts(['post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_pcbd_autonews_id', 'meta_value' => $id, 'fields' => 'ids', 'numberposts' => 1]);
        if ($dup) { pcbd_api('autonews_ack', ['id' => $id, 'wp_post_id' => $dup[0], 'ok' => 1, 'url' => get_permalink($dup[0])], 10); continue; }
        $post_id = wp_insert_post([
            'post_title'    => wp_strip_all_tags((string) ($it['title'] ?? '')),
            'post_content'  => wp_kses_post((string) ($it['html'] ?? '')),
            'post_status'   => 'draft',          // আগে খসড়া — ছবি বসিয়ে তারপর প্রকাশ (কার্ডে ছবি লাগে)
            'post_author'   => $author,
            'post_category' => pcbd_autonews_cat((string) ($it['category'] ?? '')),
            'tags_input'    => array_map('sanitize_text_field', (array) ($it['tags'] ?? [])),
            'post_excerpt'  => sanitize_text_field((string) ($it['excerpt'] ?? '')),
            'post_name'     => sanitize_title((string) ($it['slug'] ?? '')),
            'meta_input'    => pcbd_autonews_seo_meta($it) + ['_pcbd_autonews_id' => $id, '_pcbd_on' => !empty($it['fb']) ? '1' : '0'],
        ], true);
        if (is_wp_error($post_id) || !$post_id) { pcbd_api('autonews_ack', ['id' => $id, 'ok' => 0, 'message' => is_wp_error($post_id) ? $post_id->get_error_message() : 'insert'], 10); continue; }
        if (!empty($it['image_url'])) {
            $att = media_sideload_image(esc_url_raw($it['image_url']), $post_id, wp_strip_all_tags((string) ($it['title'] ?? '')), 'id');
            if (!is_wp_error($att)) {
                set_post_thumbnail($post_id, (int) $att);
                // সূত্রের ছবি হলে ক্যাপশনে পত্রিকার নাম
                if (!empty($it['image_credit'])) wp_update_post(['ID' => (int) $att, 'post_excerpt' => 'ছবি: ' . sanitize_text_field((string) $it['image_credit'])]);
            }
        }
        // টেলিগ্রাম বট থেকে "খসড়া" — প্রকাশ নয়, সম্পাদক দেখে প্রকাশ করলে তখন কার্ড
        if (!empty($it['draft'])) {
            pcbd_api('autonews_ack', ['id' => $id, 'wp_post_id' => $post_id, 'ok' => 1, 'url' => admin_url('post.php?post=' . $post_id . '&action=edit')], 10);
            continue;
        }
        // বড় খবর (৮ ডিসেম্বর ২০২৬): সার্ভার lead/breaking চিহ্ন দিলে নিউজ পাইলট থিমে "প্রধান খবর" (১২ ঘণ্টা) ও ব্রেকিং বার —
        // অন্য থিমে sticky চিরকাল ওপরে আটকে থাকে, তাই শুধু নিউজ পাইলট চালু থাকলে
        $np = function_exists('np_lead');
        if ($np && !empty($it['breaking'])) update_post_meta($post_id, '_np_breaking', 1);
        wp_update_post(['ID' => $post_id, 'post_status' => 'publish']);   // প্রকাশ হলেই আগের মতো কার্ড ও ফেসবুক
        if ($np && !empty($it['lead'])) { update_post_meta($post_id, '_np_lead_at', time()); stick_post($post_id); }
        pcbd_api('autonews_ack', ['id' => $id, 'wp_post_id' => $post_id, 'ok' => 1, 'url' => get_permalink($post_id)], 10);
    }
    delete_transient('pcbd_autonews_busy');
}

// প্লাগইনের সেটিংস পেজে ছোট অংশ (সার্ভারে চালু থাকলে)
add_action('pcbd_settings_after', function () {
    if (!pcbd_autonews_on()) return;
    $a = get_option('pcbd_autonews', []);
    if (isset($a['news']) && !$a['news']) return;   // শুধু টেলিগ্রাম বটের জন্য টানা — অটো নিউজের অংশ দেখানোর দরকার নেই
    echo '<div class="pcbd-card" style="margin-top:16px"><h2 style="margin-top:0">🤖 অটো নিউজ</h2>'
       . '<p>যাচাই করা ট্রেন্ডিং খবর নিজের ভাষায় লিখে এই সাইটে প্রকাশ হয় — প্রতি ৫ মিনিটে নতুন খবর দেখে। নিয়ম, বিভাগ আর খসড়া দেখতে:</p>'
       . '<p><a class="button button-primary" target="_blank" href="' . esc_url($a['setup'] ?? 'https://photocardbd.com/news-card/auto-news-setup') . '">অটো নিউজের নিয়ম ও খবর</a> '
       . '<a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=pcbd_autonews_now'), 'pcbd_an')) . '">এখনই টানুন</a></p></div>';
});
add_action('admin_post_pcbd_autonews_now', function () {
    if (!current_user_can('manage_options') || !wp_verify_nonce(isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '', 'pcbd_an')) wp_die('না');
    delete_transient('pcbd_autonews_busy');
    pcbd_autonews_pull();
    wp_safe_redirect(add_query_arg('pcbd_an', 'done', pcbd_settings_url()));
    exit;
});
