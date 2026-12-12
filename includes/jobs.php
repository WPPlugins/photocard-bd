<?php
// খবর প্রকাশ → কাজ তৈরি → অ্যাডমিনের ব্রাউজারে কার্ড আঁকা → ফল সংরক্ষণ
defined('ABSPATH') || exit;

// ── খবর প্রকাশ হলে (ক্লাসিক, ব্লক এডিটর, শিডিউল, মোবাইল অ্যাপ — সব ক্ষেত্রে) ──
add_action('wp_after_insert_post', function ($post_id, $post, $update, $post_before) {
    if (!pcbd_token() || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    if ($post->post_status !== 'publish' || ($post_before && $post_before->post_status === 'publish')) return;
    if (!in_array($post->post_type, pcbd_types(), true) || $post->post_password !== '') return;
    $on = (string) get_post_meta($post_id, '_pcbd_on', true);
    if ($on === '0' || ($on === '' && !pcbd_opt('auto'))) return;
    if (get_post_meta($post_id, '_pcbd_job', true)) return;
    pcbd_create_job($post_id, false);
}, 20, 4);

// খবরের ছবি: ফিচার্ড ইমেজ → লেখার প্রথম ছবি → পোস্টে যুক্ত ছবি → SEO/বাইরের-ছবি প্লাগইনের ঘর (Yoast, Rank Math, FIFU)
// $page = true হলে শেষ চেষ্টায় খবরের পাতা খুলে og:image (কিছু থিম/অ্যাপ ছবি পরে বসায়)
function pcbd_post_image($post_id, $page = false) {
    $tid = get_post_thumbnail_id($post_id);
    if ($tid) {
        $src = wp_get_attachment_image_src($tid, '1536x1536') ?: wp_get_attachment_image_src($tid, 'full');
        if ($src) return ['id' => (int) $tid, 'url' => $src[0]];
    }
    if (preg_match('/<img[^>]+(?:data-src|src)=["\']([^"\']+)["\']/i', (string) get_post_field('post_content', $post_id), $m)) {
        return ['id' => 0, 'url' => esc_url_raw($m[1])];
    }
    $att = get_attached_media('image', $post_id);
    if ($att) { $a = reset($att); $src = wp_get_attachment_image_src($a->ID, '1536x1536') ?: wp_get_attachment_image_src($a->ID, 'full'); if ($src) return ['id' => (int) $a->ID, 'url' => $src[0]]; }
    foreach (['fifu_image_url', '_yoast_wpseo_opengraph-image', 'rank_math_facebook_image', '_knawatfibu_url'] as $k) {
        $u = trim((string) get_post_meta($post_id, $k, true));
        if (preg_match('#^https?://#i', $u)) return ['id' => 0, 'url' => esc_url_raw($u)];
    }
    if ($page) {
        $r = wp_remote_get(get_permalink($post_id), ['timeout' => 10, 'redirection' => 3]);
        $html = is_wp_error($r) ? '' : (string) wp_remote_retrieve_body($r);
        // একাধিক og:image থাকলে সাইটের নিজের ছবিটা (অন্য সাইটের আইকন নয়)
        if ($html && preg_match_all('/<meta[^>]+property=["\']og:image["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $mm)) {
            $host = wp_parse_url(home_url(), PHP_URL_HOST);
            // .svg আর নিউজ পাইলট থিমের লোগো-বসানো শেয়ার-ছবি (/np-share/) বাদ — ফটোকার্ডে আসল ছবি যাবে
            $list = array_values(array_filter($mm[1], function ($u) { return !preg_match('/\.svg(\?|$)|\/np-share\//i', $u); }));
            foreach ($list as $u) if (wp_parse_url($u, PHP_URL_HOST) === $host) return ['id' => 0, 'url' => esc_url_raw($u)];
            if ($list) return ['id' => 0, 'url' => esc_url_raw($list[0])];
        }
    }
    return null;
}

// ── নিজস্ব সারি (queue) — WP-Cron অনেক হোস্টিংয়ে বন্ধ/আটকানো থাকে (401, পাসওয়ার্ড), তাই সাধারণ পাতা খোলার শেষেও চলে ──
// ধাপ: img1 = ১ মিনিট পর ছবি আবার দেখা · img2 = আরও ২ মিনিট পর শেষ চেষ্টা (খবরের পাতা থেকেও) · net = সার্ভারে পৌঁছানো যায়নি, পরে আবার
function pcbd_queue_add($post_id, $delay, $stage) {
    $q = get_option('pcbd_queue', []);
    $q = is_array($q) ? $q : [];
    $q[(int) $post_id] = ['due' => time() + (int) $delay, 'stage' => (string) $stage];
    update_option('pcbd_queue', $q, false);
    if (!wp_next_scheduled('pcbd_queue_run')) wp_schedule_single_event(time() + (int) $delay, 'pcbd_queue_run');
}
function pcbd_queue_key() {
    $k = (string) get_option('pcbd_qkey', '');
    if ($k === '') { $k = wp_generate_password(32, false, false); update_option('pcbd_qkey', $k, false); }
    return $k;
}
function pcbd_queue_due() {
    $q = get_option('pcbd_queue', []);
    if (!is_array($q) || !$q) return [];
    $now = time();
    return array_filter($q, function ($it) use ($now) { return is_array($it) && (int) ($it['due'] ?? 0) <= $now; });
}
function pcbd_queue_run() {
    if (!pcbd_token() || get_transient('pcbd_q_lock')) return;
    set_transient('pcbd_q_lock', 1, 150);
    $n = 0;
    foreach (pcbd_queue_due() as $pid => $it) {
        if ($n++ >= 4) break;
        $q = get_option('pcbd_queue', []);
        unset($q[$pid]);
        update_option('pcbd_queue', $q, false);
        pcbd_queue_item((int) $pid, (string) $it['stage']);
    }
    delete_transient('pcbd_q_lock');
    $left = get_option('pcbd_queue', []);
    if (is_array($left) && $left && !wp_next_scheduled('pcbd_queue_run')) wp_schedule_single_event(max(time() + 30, (int) min(array_column($left, 'due'))), 'pcbd_queue_run');
}
function pcbd_queue_item($post_id, $stage) {
    if (get_post_meta($post_id, '_pcbd_job', true) || get_post_status($post_id) !== 'publish') return;
    if ($stage === 'img1' && !pcbd_post_image($post_id)) { pcbd_queue_add($post_id, 120, 'img2'); return; }   // এখনো ছবি নেই
    pcbd_create_job($post_id, false, $stage === 'img2');
}
add_action('pcbd_queue_run', 'pcbd_queue_run');
// ১.১.৫-এর রেখে যাওয়া সময়সূচি
add_action('pcbd_retry_image', function ($post_id, $last = false) { pcbd_queue_item((int) $post_id, $last ? 'img2' : 'img1'); }, 10, 2);
// সাধারণ পাতা খোলার শেষে (ভিজিটর পাতা পেয়ে যাওয়ার পর) সময় হয়ে যাওয়া কাজ
add_action('shutdown', function () {
    if (wp_doing_cron() || !pcbd_token() || !pcbd_queue_due() || get_transient('pcbd_q_lock') || get_transient('pcbd_q_kick')) return;
    set_transient('pcbd_q_kick', 1, 30);
    if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); pcbd_queue_run(); return; }
    if (function_exists('litespeed_finish_request')) { @litespeed_finish_request(); pcbd_queue_run(); return; }
    wp_remote_post(admin_url('admin-ajax.php'), ['blocking' => false, 'timeout' => 0.5, 'sslverify' => false,
        'body' => ['action' => 'pcbd_queue', 'k' => pcbd_queue_key()]]);
}, 1000);
function pcbd_queue_ajax() {
    $k = isset($_POST['k']) ? sanitize_text_field(wp_unslash($_POST['k'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- নিজের গোপন চাবি দিয়ে যাচাই
    if ($k === '' || !hash_equals(pcbd_queue_key(), $k)) wp_die('', '', ['response' => 403]);
    ignore_user_abort(true);
    pcbd_queue_run();
    wp_die('ok');
}
add_action('wp_ajax_pcbd_queue', 'pcbd_queue_ajax');
add_action('wp_ajax_nopriv_pcbd_queue', 'pcbd_queue_ajax');

// খবরের ছবির ফাইল নিজেই পাঠানো — তখন সাইট বাইরের সার্ভারকে ছবি দিতে না চাইলেও (হটলিংক/ফায়ারওয়াল/401) কার্ড হয়
// বড় বা অচেনা ধরনের ছবি (AVIF, ৩ MB+) ছোট JPEG বানিয়ে নেওয়া
function pcbd_image_bytes($img) {
    require_once ABSPATH . 'wp-admin/includes/file.php';   // wp_tempnam (ক্রন/সাধারণ পাতায় লোড থাকে না)
    $file = '';
    if (!empty($img['id'])) {
        $meta = image_get_intermediate_size($img['id'], '1536x1536') ?: image_get_intermediate_size($img['id'], 'large');
        $up = wp_get_upload_dir();
        if ($meta && !empty($meta['path'])) $file = trailingslashit($up['basedir']) . $meta['path'];
        if (!$file || !is_file($file)) $file = (string) get_attached_file($img['id']);
    }
    $tmp = '';
    if (!$file || !is_file($file)) {
        if (empty($img['url'])) return '';
        $res = wp_remote_get($img['url'], ['timeout' => 15, 'redirection' => 3, 'limit_response_size' => 10 * MB_IN_BYTES]);
        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) return '';
        $body = (string) wp_remote_retrieve_body($res);
        if ($body === '') return '';
        $tmp = wp_tempnam('pcbd-img');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- অস্থায়ী ফাইল
        if (!$tmp || @file_put_contents($tmp, $body) === false) return strlen($body) < 4 * MB_IN_BYTES ? $body : '';
        $file = $tmp;
    }
    $info = @getimagesize($file);
    $ok_type = $info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true);
    $bytes = '';
    if (!$ok_type || filesize($file) > 3 * MB_IN_BYTES) {
        $ed = wp_get_image_editor($file);
        if (!is_wp_error($ed)) {
            $ed->resize(1600, 1600, false);
            $ed->set_quality(85);
            $saved = $ed->save(wp_tempnam('pcbd-jpg') . '.jpg', 'image/jpeg');
            if (!is_wp_error($saved) && !empty($saved['path']) && is_file($saved['path'])) {
                $bytes = (string) file_get_contents($saved['path']); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- নিজের অস্থায়ী ফাইল
                wp_delete_file($saved['path']);
            }
        }
    } else {
        $bytes = (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- নিজের সাইটের ছবি
    }
    if ($tmp) wp_delete_file($tmp);
    return strlen($bytes) > 6 * MB_IN_BYTES ? '' : $bytes;
}

// কোনোভাবেই ছবি না পেলে সেটিংসে রাখা "ডিফল্ট ছবি" (যেমন প্রতিষ্ঠানের ব্যানার)
function pcbd_fallback_image() {
    $id = (int) pcbd_opt('fallback');
    if (!$id || !wp_attachment_is_image($id)) return null;
    $src = wp_get_attachment_image_src($id, '1536x1536') ?: wp_get_attachment_image_src($id, 'full');
    return $src ? ['id' => $id, 'url' => $src[0], 'fallback' => true] : null;
}

function pcbd_post_category($post_id) {
    $cats = get_the_category($post_id);
    $def = (int) get_option('default_category');
    foreach ($cats as $c) if ((int) $c->term_id !== $def) return $c->name;
    return '';
}

function pcbd_set_state($post_id, $status, $msg = '', $fb_url = null) {
    update_post_meta($post_id, '_pcbd_status', sanitize_key($status));
    update_post_meta($post_id, '_pcbd_msg', sanitize_text_field($msg));
    if ($fb_url !== null) update_post_meta($post_id, '_pcbd_fb_url', esc_url_raw($fb_url));
    update_post_meta($post_id, '_pcbd_time', time());
}

function pcbd_create_job($post_id, $force, $page = false) {
    $img = pcbd_post_image($post_id, $page || $force);
    if (!$img) {
        if (!$force && !$page) {   // প্রকাশের মুহূর্তে ছবি নেই — অনেক থিম/অ্যাপ ছবি কয়েক সেকেন্ড পরে বসায়
            pcbd_set_state($post_id, 'waiting', 'ছবির অপেক্ষায় — ১–৩ মিনিটের মধ্যে নিজে থেকে আবার চেষ্টা হবে।');
            pcbd_queue_add($post_id, 60, 'img1');
            return ['ok' => false, 'message' => 'ছবির অপেক্ষায়।'];
        }
        // ডিফল্ট ছবি না থাকলে ছবি ছাড়াই পাঠানো — সার্ভার খবরের বিষয় মিলিয়ে "ছবি ছাড়া" ডিজাইনে কার্ড বানায়
        $img = pcbd_fallback_image() ?: ['id' => 0, 'url' => ''];
    }
    // বাংলা স্লাগের লিংক ফেসবুক ক্যাপশনে অনেক লম্বা (%E0%A6…) দেখায় — তখন ছোট লিংক (?p=123)
    $link = (string) get_permalink($post_id);
    if (strpos($link, '%') !== false) $link = (string) (wp_get_shortlink($post_id) ?: $link);
    $bytes = $img['url'] !== '' || !empty($img['id']) ? pcbd_image_bytes($img) : '';
    $r = pcbd_api('job', [
        'ext_id'     => (string) $post_id,
        'headline'   => wp_strip_all_tags(html_entity_decode(get_the_title($post_id), ENT_QUOTES, 'UTF-8')),
        'post_url'   => $link,
        'image_url'  => $img['url'],
        'image_data' => $bytes !== '' ? base64_encode($bytes) : '', // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- ছবির বাইট পাঠানো
        'category'   => pcbd_post_category($post_id),
        'fb'         => 1,
        'an'         => get_post_meta($post_id, '_pcbd_autonews_id', true) ? 1 : 0, // অটো নিউজের খবর (সাইটে "শুধু অটো নিউজ" চালু থাকলে শুধু এগুলোর কার্ড)
        'force'      => $force ? 1 : 0,
    ], 30);
    if (empty($r['ok'])) {
        // আমাদের সার্ভারে পৌঁছানো যায়নি (নেট/হোস্টিং) — নিজে থেকে পরে আবার: ২, ৫, ১০, ৩০, ৬০, ৬০ মিনিট
        if (!$force && in_array($r['code'] ?? '', ['network', 'bad'], true)) {
            $tries = (int) get_post_meta($post_id, '_pcbd_tries', true);
            $wait = [2, 5, 10, 30, 60, 60];
            if ($tries < count($wait)) {
                update_post_meta($post_id, '_pcbd_tries', $tries + 1);
                pcbd_set_state($post_id, 'retry', 'Photo Card BD-তে পৌঁছানো যায়নি — ' . pcbd_bn($wait[$tries]) . ' মিনিট পরে নিজে থেকে আবার চেষ্টা হবে।');
                pcbd_queue_add($post_id, $wait[$tries] * 60, 'net');
                return $r;
            }
        }
        pcbd_set_state($post_id, 'failed', $r['message'] ?? 'কাজ তৈরি হয়নি।');
        return $r;
    }
    delete_post_meta($post_id, '_pcbd_tries');
    $job = $r['job'];
    update_post_meta($post_id, '_pcbd_job', (int) $job['id']);
    pcbd_set_state($post_id, $job['status'], $r['note'] ?? '', $job['fb_url'] ?? '');
    if (in_array($job['status'], ['queued', 'working'], true)) update_option('pcbd_pending', time(), false);
    delete_transient('pcbd_dash');
    return $r;
}

// ── অ্যাডমিন পেজে রানার (এডিটর আর অন্য সব অ্যাডমিন পেজ; বাকি থাকা কাজও এখানে শেষ হয়) ──
add_action('admin_enqueue_scripts', function () {
    if (!pcbd_token() || !current_user_can('edit_posts')) return;
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $post_id = ($screen && $screen->base === 'post' && isset($GLOBALS['post'])) ? (int) $GLOBALS['post']->ID : 0;
    wp_enqueue_script('pcbd-runner', PCBD_URL . 'assets/runner.js', [], PCBD_VERSION, true);
    wp_localize_script('pcbd-runner', 'PCBD', [
        'ajax'    => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('pcbd'),
        // WordPress.org-এর সংস্করণে (updater.php নেই) বাইরের কোনো স্ক্রিপ্ট চলে না — কার্ড আমাদের সার্ভারের রোবট আঁকে (১–২ মিনিট)
        'runner'  => '',   // WordPress.org সংস্করণ: কার্ড photocardbd.com-এর সার্ভারে আঁকা হয়
        'pending' => get_option('pcbd_pending') ? 1 : 0,
        'post_id' => $post_id,
        'block'   => ($screen && method_exists($screen, 'is_block_editor') && $screen->is_block_editor()) ? 1 : 0,
    ]);
});

// নিরাপত্তা যাচাই আগে, তারপর খবরের আইডি — ফেরত: post_id (০ = পুরো সাইট)
function pcbd_ajax_check() {
    check_ajax_referer('pcbd', 'nonce');
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    if (!current_user_can($post_id ? 'edit_post' : 'edit_posts', $post_id)) wp_send_json(['ok' => false, 'message' => 'অনুমতি নেই'], 403);
    return $post_id;
}

function pcbd_state($post_id) {
    return [
        'post_id' => (int) $post_id,
        'status'  => (string) get_post_meta($post_id, '_pcbd_status', true),
        'message' => (string) get_post_meta($post_id, '_pcbd_msg', true),
        'fb_url'  => (string) get_post_meta($post_id, '_pcbd_fb_url', true),
        'card'    => ($cid = (int) get_post_meta($post_id, '_pcbd_card_id', true)) ? (string) wp_get_attachment_image_url($cid, 'medium') : '',
        'html'    => pcbd_status_html($post_id),
    ];
}

// বাকি থাকা কাজ: একটা খবরের (post_id) বা পুরো সাইটের
add_action('wp_ajax_pcbd_pending', function () {
    $pid = pcbd_ajax_check();
    $r = pcbd_api('jobs', [], 10);
    if (empty($r['ok'])) wp_send_json(['ok' => false, 'message' => $r['message'] ?? '']);
    $list = [];
    foreach ((array) $r['jobs'] as $j) {
        $post = (int) $j['ext_id'];
        if (!$post || ($pid && $post !== $pid) || !current_user_can('edit_post', $post)) continue;
        if ((int) get_post_meta($post, '_pcbd_job', true) !== (int) $j['id']) continue;   // পুরনো কাজ
        $list[] = ['post_id' => $post, 'job' => (int) $j['id'], 'data_url' => $j['data_url'], 'title' => get_the_title($post),
                   'image' => add_query_arg(['action' => 'pcbd_image', 'post_id' => $post, 'nonce' => wp_create_nonce('pcbd')], admin_url('admin-ajax.php'))];
    }
    if (!$r['jobs']) delete_option('pcbd_pending');
    wp_send_json(['ok' => true, 'jobs' => $list]);
});

// খবরের ছবি একই ডোমেইন থেকে (ক্যানভাসে আঁকতে; অন্য CDN-এর ছবিও সার্ভার হয়ে)
add_action('wp_ajax_pcbd_image', function () {
    check_ajax_referer('pcbd', 'nonce');
    $pid = isset($_GET['post_id']) ? absint($_GET['post_id']) : 0;
    if (!$pid || !current_user_can('edit_post', $pid)) { status_header(403); exit; }
    $img = pcbd_post_image($pid);
    $file = '';
    if ($img && $img['id']) {
        $meta = image_get_intermediate_size($img['id'], '1536x1536');
        $up = wp_get_upload_dir();
        if ($meta && !empty($meta['path'])) $file = trailingslashit($up['basedir']) . $meta['path'];
        if (!$file || !is_file($file)) $file = (string) get_attached_file($img['id']);
    }
    nocache_headers();
    if ($file && is_file($file)) {
        $type = wp_check_filetype($file);
        header('Content-Type: ' . ($type['type'] ?: 'image/jpeg'));
        header('Content-Length: ' . filesize($file));
        echo file_get_contents($file); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ছবির বাইট, HTML নয়
        exit;
    }
    if ($img && $img['url']) {
        $res = wp_remote_get($img['url'], ['timeout' => 20, 'limit_response_size' => 8 * MB_IN_BYTES]);
        $ct = (string) wp_remote_retrieve_header($res, 'content-type');
        if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200 && strpos($ct, 'image/') === 0) {
            header('Content-Type: ' . $ct);
            echo wp_remote_retrieve_body($res); // phpcs:ignore -- ছবির বাইট
            exit;
        }
    }
    status_header(404);
    exit;
});

// ব্রাউজার থেকে ফল: অবস্থা সেভ, কার্ড মিডিয়া লাইব্রেরিতে
// phpcs:disable WordPress.Security.NonceVerification.Missing -- pcbd_ajax_check() শুরুতেই check_ajax_referer() দিয়ে যাচাই করে
add_action('wp_ajax_pcbd_result', function () {
    $pid = pcbd_ajax_check();
    $job = isset($_POST['job']) ? absint($_POST['job']) : 0;
    if (!$pid || (int) get_post_meta($pid, '_pcbd_job', true) !== $job) wp_send_json(['ok' => false]);
    // আসল অবস্থা সার্ভার থেকে মিলিয়ে নেওয়া
    $r = pcbd_api('job_status', ['ids' => $job], 10);
    $j = !empty($r['jobs'][0]) ? $r['jobs'][0] : null;
    $posted_msg = isset($_POST['message']) ? sanitize_text_field(wp_unslash($_POST['message'])) : '';
    $status = $j ? $j['status'] : (isset($_POST['status']) ? sanitize_key($_POST['status']) : 'failed');
    $msg = $j ? $j['message'] : $posted_msg;
    if ($status === 'working' || $status === 'queued') {
        $status = 'failed';
        $msg = $posted_msg ?: 'কার্ড তৈরি হয়নি।';
    }
    pcbd_set_state($pid, $status, $msg, $j['fb_url'] ?? '');
    delete_transient('pcbd_account');   // কার্ড বাকির হিসাব বদলেছে
    $tmp = isset($_FILES['card']['tmp_name']) && is_string($_FILES['card']['tmp_name']) ? $_FILES['card']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- আপলোড হওয়া অস্থায়ী ফাইলের পথ
    $size = isset($_FILES['card']['size']) ? (int) $_FILES['card']['size'] : 0;
    if ($status === 'done' && (pcbd_opt('media') || pcbd_opt('og')) && $tmp !== '' && is_uploaded_file($tmp) && !get_post_meta($pid, '_pcbd_card_id', true)) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $info = @getimagesize($tmp);
        if ($info && $info[2] === IMAGETYPE_JPEG && $size > 0 && $size < 6 * MB_IN_BYTES) {
            $file = ['name' => 'photocard-' . $pid . '-' . time() . '.jpg', 'tmp_name' => $tmp, 'type' => 'image/jpeg', 'error' => 0, 'size' => $size];
            $aid = media_handle_sideload($file, $pid, 'ফটোকার্ড: ' . get_the_title($pid));
            if (!is_wp_error($aid)) update_post_meta($pid, '_pcbd_card_id', (int) $aid);
        }
    }
    wp_send_json(['ok' => true, 'state' => pcbd_state($pid)]);
});
// phpcs:enable

// "আবার চেষ্টা" / প্রকাশিত পুরনো খবরে এখন কার্ড
add_action('wp_ajax_pcbd_create', function () {
    $pid = pcbd_ajax_check();
    if (!$pid || get_post_status($pid) !== 'publish') wp_send_json(['ok' => false, 'message' => 'আগে খবরটা প্রকাশ করুন।']);
    delete_post_meta($pid, '_pcbd_card_id');
    $r = pcbd_create_job($pid, true);
    $out = ['ok' => !empty($r['ok']), 'message' => $r['message'] ?? '', 'state' => pcbd_state($pid)];
    if (!empty($r['ok']) && !empty($r['job']['data_url'])) {
        $out['run'] = ['post_id' => $pid, 'job' => (int) $r['job']['id'], 'data_url' => $r['job']['data_url'], 'title' => get_the_title($pid),
                       'image' => add_query_arg(['action' => 'pcbd_image', 'post_id' => $pid, 'nonce' => wp_create_nonce('pcbd')], admin_url('admin-ajax.php'))];
    }
    wp_send_json($out);
});

add_action('wp_ajax_pcbd_state', function () {
    $pid = pcbd_ajax_check();
    wp_send_json(['ok' => true, 'state' => pcbd_state($pid)]);
});

// ── অবস্থা দেখানো ──
function pcbd_status_html($post_id) {
    $s = (string) get_post_meta($post_id, '_pcbd_status', true);
    $msg = (string) get_post_meta($post_id, '_pcbd_msg', true);
    $fb = (string) get_post_meta($post_id, '_pcbd_fb_url', true);
    $cid = (int) get_post_meta($post_id, '_pcbd_card_id', true);
    if ($s === '') return '<span class="pcbd-st none">—</span>';
    $card = $cid ? ' <a href="' . esc_url((string) wp_get_attachment_url($cid)) . '" target="_blank" rel="noopener">কার্ড</a>' : '';
    if ($s === 'done') {
        return $fb ? '<span class="pcbd-st ok" title="' . esc_attr($msg) . '">✅ <a href="' . esc_url($fb) . '" target="_blank" rel="noopener">ফেসবুকে দেখুন</a>' . $card . '</span>'
                   : '<span class="pcbd-st ok" title="' . esc_attr($msg) . '">🖼️ কার্ড তৈরি' . $card . '</span>' . ($msg && strpos($msg, 'ফেসবুক') !== false ? '<small class="pcbd-st-msg">' . esc_html($msg) . '</small>' : '');
    }
    if ($s === 'queued' || $s === 'working') return '<span class="pcbd-st wait">⏳ তৈরি হচ্ছে…</span>';
    if ($s === 'retry') return '<span class="pcbd-st wait" title="' . esc_attr($msg) . '">🔁 একটু পরে আবার চেষ্টা</span><small class="pcbd-st-msg">' . esc_html($msg) . '</small>';
    if ($s === 'waiting') return '<span class="pcbd-st wait" title="' . esc_attr($msg) . '">🕒 ছবির অপেক্ষায়…</span>';
    if ($s === 'skipped') return '<span class="pcbd-st off" title="' . esc_attr($msg) . '">⏭️ অটো নিউজ নয় — কার্ড বন্ধ</span>';
    if ($s === 'expired') return '<span class="pcbd-st off" title="' . esc_attr($msg) . '">⌛ সময় পেরিয়ে গেছে</span>';
    return '<span class="pcbd-st err">⚠️ হয়নি</span><small class="pcbd-st-msg">' . esc_html($msg) . '</small>';
}

// পোস্টের তালিকায় "ফটোকার্ড" কলাম
add_action('admin_init', function () {
    if (!pcbd_token()) return;
    foreach (pcbd_types() as $type) {
        add_filter("manage_{$type}_posts_columns", function ($cols) { $cols['pcbd'] = 'ফটোকার্ড'; return $cols; });
        add_action("manage_{$type}_posts_custom_column", function ($col, $post_id) { if ($col === 'pcbd') echo wp_kses_post(pcbd_status_html($post_id)); }, 10, 2);
    }
});

// ── ফেসবুকে লিংক শেয়ারে কার্ড (ঐচ্ছিক) ──
function pcbd_og_card() {
    if (!pcbd_opt('og') || !is_singular()) return '';
    $cid = (int) get_post_meta(get_queried_object_id(), '_pcbd_card_id', true);
    return $cid ? (string) wp_get_attachment_image_url($cid, 'full') : '';
}
add_filter('wpseo_opengraph_image', function ($img) { return pcbd_og_card() ?: $img; });
add_filter('rank_math/opengraph/facebook/image', function ($img) { return pcbd_og_card() ?: $img; });
add_action('wp_head', function () {
    if (defined('WPSEO_VERSION') || class_exists('RankMath')) return;
    $u = pcbd_og_card();
    if ($u) echo '<meta property="og:image" content="' . esc_url($u) . '">' . "\n";
}, 1);
