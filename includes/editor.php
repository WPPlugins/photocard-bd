<?php
// খবর লেখার পাতায় "Photo Card BD" বক্স — ব্লক এডিটরে সাইডবার প্যানেল, ক্লাসিক এডিটরে মেটা বক্স
defined('ABSPATH') || exit;

add_action('init', function () {
    foreach (pcbd_types() as $type) {
        register_post_meta($type, '_pcbd_on', [
            'type' => 'string', 'single' => true, 'show_in_rest' => true, 'default' => '',
            'sanitize_callback' => function ($v) { return in_array((string) $v, ['0', '1'], true) ? (string) $v : ''; },
            'auth_callback' => function ($allowed, $key, $post_id) { return current_user_can('edit_post', $post_id); },
        ]);
    }
});

function pcbd_editor_data($post_id) {
    $acc = pcbd_token() ? pcbd_account() : null;
    [$fb_cls, $fb_txt] = $acc ? pcbd_fb_text($acc) : ['info', ''];
    return [
        'connected' => (bool) $acc,
        'settings'  => pcbd_settings_url(),
        'auto'      => (int) pcbd_opt('auto'),
        'fb_ok'     => $fb_cls === 'ok',
        'fb_text'   => $fb_txt,
        'left'      => $acc ? $acc['cards_left'] : null,
        'favs'      => $acc ? $acc['favorites'] : [],
        'state'     => $post_id ? pcbd_state($post_id) : null,
    ];
}

// ── ব্লক এডিটর ──
add_action('enqueue_block_editor_assets', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, pcbd_types(), true) || !current_user_can('edit_posts')) return;
    $post_id = isset($GLOBALS['post']) ? (int) $GLOBALS['post']->ID : 0;
    wp_enqueue_script('pcbd-editor', PCBD_URL . 'assets/editor.js', ['wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-edit-post', 'wp-core-data'], PCBD_VERSION, true);
    wp_localize_script('pcbd-editor', 'PCBDEditor', pcbd_editor_data($post_id));
});

// ── ক্লাসিক এডিটর (ব্লক এডিটরে এই বক্স লুকানো থাকে) ──
add_action('add_meta_boxes', function () {
    if (!pcbd_token()) return;
    foreach (pcbd_types() as $type) {
        add_meta_box('pcbd-box', 'Photo Card BD', 'pcbd_meta_box', $type, 'side', 'high', ['__back_compat_meta_box' => true]);
    }
});

function pcbd_meta_box($post) {
    $d = pcbd_editor_data($post->ID);
    $on = (string) get_post_meta($post->ID, '_pcbd_on', true);
    $checked = $on === '' ? (bool) $d['auto'] : $on === '1';
    $published = $post->post_status === 'publish';
    wp_nonce_field('pcbd_box', 'pcbd_box_nonce');
    echo '<div class="pcbd-box" data-post="' . esc_attr($post->ID) . '">';
    if (!$d['connected']) {
        echo '<p>অ্যাকাউন্ট যুক্ত নেই। <a href="' . esc_url($d['settings']) . '">যুক্ত করুন</a></p></div>';
        return;
    }
    if (!$published || !get_post_meta($post->ID, '_pcbd_job', true)) {
        echo '<input type="hidden" name="pcbd_on_present" value="1">';
        echo '<label class="pcbd-check"><input type="checkbox" name="pcbd_on" value="1" ' . checked($checked, true, false) . '> <b>' . ($d['fb_ok'] ? 'প্রকাশের সময় ফটোকার্ড বানিয়ে ফেসবুকে পোস্ট' : 'প্রকাশের সময় ফটোকার্ড বানান') . '</b></label>';
    }
    echo '<p class="pcbd-help">' . esc_html($d['fb_text']) . '</p>';
    echo '<div class="pcbd-box-state">' . wp_kses_post(pcbd_status_html($post->ID)) . '</div>';
    if ($published) echo '<button type="button" class="button pcbd-again">' . (get_post_meta($post->ID, '_pcbd_job', true) ? 'আবার কার্ড বানিয়ে পোস্ট' : 'এখন কার্ড বানিয়ে পোস্ট') . '</button>';
    echo '<p class="pcbd-help">ডিজাইন: ' . ($d['favs'] ? '⭐ ' . esc_html(implode(', ', $d['favs'])) : 'বেশি ব্যবহার করা ডিজাইন') . '</p>';
    echo '</div>';
}

add_action('save_post', function ($post_id) {
    if (!isset($_POST['pcbd_box_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pcbd_box_nonce'])), 'pcbd_box')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id) || empty($_POST['pcbd_on_present'])) return;
    update_post_meta($post_id, '_pcbd_on', empty($_POST['pcbd_on']) ? '0' : '1');
}, 5);
