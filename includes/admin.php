<?php
// প্লাগইনের নিজের মেনু ও পাতা: ড্যাশবোর্ড · ফটোকার্ড · ডিজাইন · সেটিংস · প্যাকেজ · সাহায্য
// সব হিসাব আসে photocardbd.com থেকে (pcbd_dashboard) — প্লাগইন শুধু দেখায়
defined('ABSPATH') || exit;

function pcbd_pages() {
    return [
        ''         => ['ড্যাশবোর্ড', 'dashicons-dashboard'],
        'cards'    => ['ফটোকার্ড', 'dashicons-format-gallery'],
        'daily'    => ['আজকের কার্ড', 'dashicons-calendar-alt'],
        'design'   => ['ডিজাইন', 'dashicons-art'],
        'settings' => ['সেটিংস', 'dashicons-admin-generic'],
        'plans'    => ['প্যাকেজ', 'dashicons-star-filled'],
        'help'     => ['সাহায্য', 'dashicons-sos'],
    ];
}

add_action('admin_menu', function () {
    $bad = pcbd_token() && get_option('pcbd_auth_error');
    $badge = (!pcbd_token() || $bad) ? ' <span class="awaiting-mod">!</span>' : '';
    add_menu_page('Photo Card BD', 'Photo Card BD' . $badge, 'manage_options', 'photocard-bd', 'pcbd_render_page', PCBD_URL . 'assets/menu-icon.png', 26);
    foreach (pcbd_pages() as $slug => $p) {
        add_submenu_page('photocard-bd', $p[0] . ' — ফটো কার্ড বিডি', $p[0], 'manage_options', 'photocard-bd' . ($slug !== '' ? '-' . $slug : ''), 'pcbd_render_page');
    }
});

// প্লাগইনের তালিকায় "ড্যাশবোর্ড" লিংক photocard-bd.php-তে; মেনু আইকনের মাপ সব অ্যাডমিন পাতায়
add_action('admin_enqueue_scripts', function ($hook) {
    wp_enqueue_style('pcbd-admin', PCBD_URL . 'assets/admin.css', [], PCBD_VERSION);
    wp_add_inline_style('pcbd-admin', '#toplevel_page_photocard-bd .wp-menu-image img{width:20px;height:20px;padding:7px 0 0;opacity:1}');
    if (strpos((string) $hook, 'photocard-bd') === false) return;
    if (strpos((string) $hook, 'photocard-bd-settings') !== false) wp_enqueue_media();
    wp_enqueue_script('pcbd-app', PCBD_URL . 'assets/app.js', [], PCBD_VERSION, true);
});

function pcbd_current_page() {
    $p = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'photocard-bd'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- কোন পাতা
    $slug = $p === 'photocard-bd' ? '' : substr($p, strlen('photocard-bd-'));
    return array_key_exists($slug, pcbd_pages()) ? $slug : '';
}

function pcbd_render_page() {
    if (!current_user_can('manage_options')) return;
    $page = pcbd_current_page();
    $connected = pcbd_token() && !get_option('pcbd_auth_error');
    $dash = $connected ? pcbd_dashboard() : null;
    $acc = $dash['account'] ?? ($connected ? pcbd_account() : null);
    echo '<div class="wrap pcbd-wrap pcbd-app">';
    pcbd_topbar($acc, $connected);
    echo '<hr class="wp-header-end">';
    pcbd_notices();
    if (!$connected && !in_array($page, ['help', 'plans'], true)) {
        pcbd_page_welcome();
    } else {
        pcbd_nav($page);
        $fn = 'pcbd_page_' . ($page === '' ? 'dashboard' : $page);
        $fn($dash, $acc);
    }
    echo '<p class="pcbd-foot">ফটো কার্ড বিডি ' . esc_html(PCBD_VERSION) . ' · <a href="' . esc_url(pcbd_page_url('help')) . '">সাহায্য</a> · WhatsApp <a href="https://wa.me/8801580578930" target="_blank" rel="noopener">01580-578930</a></p>';
    echo '</div>';
}

// ── উপরের দাগ: লোগো, নাম, প্যাকেজ ──
function pcbd_topbar($acc, $connected) {
    $pkg = $acc ? ($acc['package'] !== '' ? $acc['package'] : 'ফ্রি') : '';
    echo '<div class="pcbd-top">';
    echo '<img class="pcbd-top-logo" src="' . esc_url(PCBD_URL . 'assets/logo.png') . '" alt="" width="46" height="46">';
    echo '<div class="pcbd-top-t"><h1>ফটো কার্ড <span>বিডি</span></h1><p>খবর প্রকাশ হলেই নিউজ ফটোকার্ড — আপনার লোগো, আপনার ডিজাইন, সরাসরি ফেসবুক পেজে</p></div>';
    echo '<div class="pcbd-top-r">';
    if ($connected && $acc) {
        $cls = $acc['package'] === '' ? 'free' : (!empty($acc['trial']) ? 'trial' : 'pro');
        echo '<span class="pcbd-plan ' . esc_attr($cls) . '"><span class="dashicons dashicons-awards"></span>' . esc_html($pkg)
            . (!empty($acc['trial']) ? ' · ট্রায়াল' : '') . '</span>';
    } elseif (!$connected) {
        echo '<span class="pcbd-plan free">যুক্ত নেই</span>';
    }
    echo '</div></div>';
}

function pcbd_nav($cur) {
    echo '<nav class="pcbd-nav">';
    foreach (pcbd_pages() as $slug => $p) {
        echo '<a class="' . ($slug === $cur ? 'on' : '') . '" href="' . esc_url(pcbd_page_url($slug)) . '"><span class="dashicons ' . esc_attr($p[1]) . '"></span>' . esc_html($p[0]) . '</a>';
    }
    echo '</nav>';
}

function pcbd_notices() {
    $msg = isset($_GET['pcbd_msg']) ? sanitize_key(wp_unslash($_GET['pcbd_msg'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- শুধু বার্তা দেখানো
    $list = [
        'connected'    => ['success', '🎉 যুক্ত হয়েছে! এখন থেকে খবর প্রকাশ করলেই ফটোকার্ড তৈরি হবে।'],
        'disconnected' => ['info', 'সংযোগ সরানো হয়েছে।'],
        'cancel'       => ['warning', 'যুক্ত করা বাতিল করা হয়েছে।'],
        'state'        => ['error', 'সময় শেষ হয়ে গেছে — আবার "যুক্ত করুন" চাপুন।'],
        'failed'       => ['error', get_transient('pcbd_err_' . get_current_user_id()) ?: 'যুক্ত করা যায়নি।'],
    ];
    if (isset($list[$msg])) echo '<div class="notice notice-' . esc_attr($list[$msg][0]) . ' is-dismissible"><p>' . esc_html($list[$msg][1]) . '</p></div>';
    if (isset($_GET['settings-updated'])) echo '<div class="notice notice-success is-dismissible"><p>সেভ হয়েছে।</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- শুধু বার্তা
}

function pcbd_btn_refresh($back) {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="pcbd-inline">';
    wp_nonce_field('pcbd_refresh');
    echo '<input type="hidden" name="action" value="pcbd_refresh"><input type="hidden" name="back" value="' . esc_attr($back) . '">';
    echo '<button class="button pcbd-ghost"><span class="dashicons dashicons-update"></span> হালনাগাদ</button></form>';
}

// ════════════════════════ যুক্ত নেই: স্বাগতম ════════════════════════
function pcbd_page_welcome() {
    $bx = isset($_GET['pcbd_msg']) && $_GET['pcbd_msg'] === 'browser' ? get_transient('pcbd_bx_' . get_current_user_id()) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- বার্তা
    if ($bx) { pcbd_browser_exchange($bx); return; }
    $again = pcbd_token() && get_option('pcbd_auth_error');
    ?>
    <div class="pcbd-welcome">
        <div class="pcbd-welcome-l">
            <span class="pcbd-kicker"><?php echo $again ? 'সংযোগ আবার লাগবে' : 'এক ক্লিকে শুরু'; ?></span>
            <h2><?php echo $again ? 'সংযোগ বাতিল হয়ে গেছে — আবার যুক্ত করুন' : 'খবর প্রকাশ করুন, বাকিটা আমাদের'; ?></h2>
            <p>প্রতিটা নতুন খবর থেকে আপনার লোগো ও ব্র্যান্ড রঙে ঝকঝকে নিউজ ফটোকার্ড — নিজে থেকেই ফেসবুক পেজে পোস্ট, খবরের লিংক প্রথম কমেন্টে।</p>
            <ul class="pcbd-ticks">
                <li>১০০+ বাংলা নিউজ ডিজাইন — ⭐ দিলেই সেই ডিজাইনে</li>
                <li>ছবি দেরিতে বসলেও অপেক্ষা করে, সাইট ছবি আটকালেও কার্ড হয়</li>
                <li>কোনো কোড, FTP বা পাসওয়ার্ড লাগে না</li>
            </ul>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('pcbd_connect'); ?>
                <input type="hidden" name="action" value="pcbd_connect">
                <button class="button button-primary button-hero pcbd-cta"><span class="dashicons dashicons-admin-links"></span> ফটো কার্ড বিডি-তে যুক্ত করুন</button>
            </form>
            <p class="pcbd-muted">🎁 নতুন অ্যাকাউন্টে প্রথম সাইট যুক্ত করলেই <b>ফ্রি ট্রায়াল</b> — কার্ড আর ফেসবুকে অটো পোস্টসহ, কার্ড/টাকা লাগে না।
                অ্যাকাউন্ট নেই? <a href="<?php echo esc_url(pcbd_server_url('user-register')); ?>" target="_blank" rel="noopener">ফ্রি রেজিস্টার করুন</a></p>
        </div>
        <div class="pcbd-welcome-r">
            <div class="pcbd-flow">
                <div><b>১</b><span>যুক্ত করুন</span><small>photocardbd.com-এ লগইন করে "হ্যাঁ"</small></div>
                <div><b>২</b><span>পেজ যুক্ত করুন</span><small>ফেসবুক নিজেই অনুমতি চাইবে</small></div>
                <div><b>৩</b><span>খবর প্রকাশ করুন</span><small>কার্ড তৈরি হয়ে পেজে চলে যাবে</small></div>
            </div>
        </div>
    </div>
    <?php
}

// হোস্টিং সার্ভার-টু-সার্ভার উত্তর আটকালে অ্যাডমিনের ব্রাউজার দিয়ে যুক্ত করা
function pcbd_browser_exchange($bx) {
    $why = (string) get_transient('pcbd_bxwhy_' . get_current_user_id());
    $go = add_query_arg([
        'action' => 'exchange_go', 'code' => $bx, 'site' => home_url(), 'plugin_ver' => PCBD_VERSION,
        'back' => pcbd_settings_url(), 'n' => wp_create_nonce('pcbd_bxgo'),
    ], pcbd_server_url('news-card/wp-api'));
    ?>
    <div class="pcbd-card pcbd-connect" id="pcbdBx">
        <h2>যুক্ত হচ্ছে…</h2>
        <p class="description">আপনার হোস্টিং সার্ভার থেকে ফটো কার্ড বিডি-র উত্তর আসতে বাধা পেয়েছে — তাই আপনার ব্রাউজার দিয়ে যুক্ত করা হচ্ছে। পাতাটা বন্ধ করবেন না।</p>
        <?php if ($why !== '') : ?><p class="description" style="opacity:.75">সার্ভারের কারণ: <?php echo esc_html($why); ?></p><?php endif; ?>
        <p id="pcbdBxAlt" style="margin-top:14px">আটকে থাকলে: <a class="button button-primary" href="<?php echo esc_url($go); ?>">ফটো কার্ড বিডি হয়ে যুক্ত করুন</a></p>
    </div>
    <?php
    // ব্রাউজার দিয়ে যুক্ত করা (WordPress.org-এর নিয়মে স্ক্রিপ্ট আলাদা করে যোগ — পাতায় সরাসরি <script> নয়)
    wp_add_inline_script('pcbd-app', 'window.PCBDBX = ' . wp_json_encode([
        'url' => pcbd_server_url('news-card/wp-api?action=exchange'), 'code' => $bx, 'site' => home_url(), 'ver' => PCBD_VERSION,
        'nonce' => wp_create_nonce('pcbd_bx'), 'done' => add_query_arg('pcbd_msg', 'connected', pcbd_settings_url()),
    ]) . ';' . "\n" . '    (function (C) {
        var box = document.getElementById(\'pcbdBx\'), alt = document.getElementById(\'pcbdBxAlt\').outerHTML;
        var fail = function (m) { box.innerHTML = \'<h2>এই পথে যুক্ত করা যায়নি</h2><p>\' + String(m || \'\').replace(/</g, \'&lt;\') + \'</p>\' + alt + \'<p class="description">এটাও না হলে এই লেখাটা WhatsApp 01580-578930-এ পাঠান।</p>\'; };
        var form = function (o) { var f = new URLSearchParams(); for (var k in o) f.append(k, o[k]); return f; };
        // ২০ সেকেন্ডে উত্তর না এলে আটকে না থেকে কারণ আর বিকল্প পথ দেখানো
        var ctl = window.AbortController ? new AbortController() : null, tm = setTimeout(function () { if (ctl) ctl.abort(); fail(\'২০ সেকেন্ডেও উত্তর আসেনি — ব্রাউজার বা কোনো প্লাগইন অনুরোধটা আটকাচ্ছে।\'); }, 20000);
        fetch(C.url, { method: \'POST\', signal: ctl ? ctl.signal : undefined, body: form({ action: \'exchange\', code: C.code, site_url: C.site, plugin_ver: C.ver, via: \'browser\' }) })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok || !j.token) throw new Error((j && j.message) || \'উত্তর ঠিক নেই\');
                return fetch(ajaxurl, { method: \'POST\', credentials: \'same-origin\', body: form({ action: \'pcbd_save_token\', nonce: C.nonce, token: j.token }) });
            })
            .then(function (r) { return r.json(); })
            .then(function (j) { clearTimeout(tm); if (!j || !j.ok) throw new Error((j && j.message) || \'সেভ করা যায়নি\'); location.href = C.done; })
            .catch(function (e) { clearTimeout(tm); if (e && e.name === \'AbortError\') return; fail(e && e.message); });
    })(window.PCBDBX);
');
    ?>
    <?php
}

// ════════════════════════ ড্যাশবোর্ড ════════════════════════
// প্যাকেজের বার্তা: ট্রায়াল / শেষ হতে চলেছে / ফ্রি
function pcbd_plan_banner($acc) {
    if (!$acc) return;
    $pricing = $acc['links']['pricing'] ?? pcbd_server_url('news-card/pricing');
    $days = isset($acc['days_left']) ? (int) $acc['days_left'] : -1;
    if ($acc['package'] === '') {
        $t = 'আপনি ফ্রিতে আছেন' . ($acc['cards_left'] !== null ? ' — আর ' . pcbd_bn((int) $acc['cards_left']) . 'টি কার্ড বাকি' : '') . '। কার্ডে ওয়াটারমার্ক থাকে, ফেসবুকে অটো পোস্ট হয় না।';
        $cls = 'warn'; $btn = 'প্যাকেজ নিন — ৳২৯৯ থেকে';
    } elseif (!empty($acc['trial'])) {
        $t = '🎁 ফ্রি ট্রায়াল চলছে — ' . ($days >= 0 ? 'আর ' . pcbd_bn($days) . ' দিন বাকি' : $acc['ends'] . ' পর্যন্ত') . '। এরপরও কার্ড আর অটো পোস্ট চালু রাখতে প্যাকেজ নিন।';
        $cls = 'trial'; $btn = 'এখনই প্যাকেজ নিন';
    } elseif ($days >= 0 && $days <= 5) {
        $t = '⏳ প্যাকেজের মেয়াদ আর ' . pcbd_bn($days) . ' দিন — শেষ হলে অটো পোস্ট থেমে যাবে।';
        $cls = 'warn'; $btn = 'নবায়ন করুন';
    } else {
        return;
    }
    echo '<div class="pcbd-banner ' . esc_attr($cls) . '"><span>' . esc_html($t) . '</span><a class="button button-primary" href="' . esc_url($pricing) . '" target="_blank" rel="noopener">' . esc_html($btn) . '</a></div>';
}

// পরীক্ষার জন্য সবচেয়ে নতুন প্রকাশিত খবর (ছবিসহ হলে ভালো)
function pcbd_test_post() {
    $q = get_posts(['post_type' => pcbd_types(), 'post_status' => 'publish', 'numberposts' => 5, 'orderby' => 'date', 'order' => 'DESC', 'has_password' => false, 'fields' => 'ids']);
    foreach ($q as $id) if (get_post_thumbnail_id($id)) return (int) $id;
    return $q ? (int) $q[0] : 0;
}

function pcbd_page_dashboard($dash, $acc) {
    pcbd_plan_banner($acc);
    $st = $dash['stats'] ?? null;
    $fb_ok = ($acc['fb']['state'] ?? '') === 'ok';
    $has_fav = !empty($acc['favorites']);
    $first = $st ? $st['total'] > 0 : false;
    $steps = [
        ['অ্যাকাউন্ট যুক্ত', true, $acc ? ($acc['org'] ?: $acc['name']) : '', ''],
        ['ফেসবুক পেজ', $fb_ok, $fb_ok ? $acc['fb']['page'] : (($acc['fb']['state'] ?? '') === 'need_pro' ? 'প্রো প্যাকেজে অটো পোস্ট' : 'এখনো যুক্ত নেই'), $acc['links']['setup'] ?? ''],
        ['পছন্দের ডিজাইন', $has_fav, $has_fav ? '⭐ ' . pcbd_bn(count($acc['favorites'])) . 'টি বাছাই' : 'মেকারে ⭐ দিন', $acc['links']['maker'] ?? ''],
        ['প্রথম ফটোকার্ড', $first, $first ? 'চালু আছে' : 'নিচের বাটনে পরীক্ষা করুন', ''],
    ];
    $done = count(array_filter(array_column($steps, 1)));
    $test = pcbd_test_post();

    if ($done < 4) {
        echo '<div class="pcbd-card pcbd-setup"><div class="pcbd-card-h"><h2>শুরু করুন</h2><span class="pcbd-muted">' . esc_html(pcbd_bn($done)) . '/৪ সম্পন্ন</span></div>';
        echo '<div class="pcbd-progress"><span style="width:' . esc_attr((string) ($done * 25)) . '%"></span></div><div class="pcbd-steps-grid">';
        foreach ($steps as $i => $s) {
            echo '<div class="pcbd-step ' . ($s[1] ? 'done' : '') . '"><i>' . ($s[1] ? '✓' : esc_html(pcbd_bn($i + 1))) . '</i><div><b>' . esc_html($s[0]) . '</b><small>' . esc_html($s[2]) . '</small>';
            if (!$s[1] && $s[3] !== '') echo '<a href="' . esc_url($s[3]) . '" target="_blank" rel="noopener">ঠিক করুন →</a>';
            echo '</div></div>';
        }
        echo '</div></div>';
    }

    // হিসাবের টাইল
    $left = $acc ? $acc['cards_left'] : null;
    $tiles = [
        ['আজকের কার্ড', $st ? pcbd_bn($st['today']) : '—', 'dashicons-format-image', 'g'],
        ['গত ৭ দিনে', $st ? pcbd_bn($st['week']) : '—', 'dashicons-chart-bar', 'b'],
        ['ফেসবুকে পোস্ট (৭ দিন)', $st ? pcbd_bn($st['fb_week']) : '—', 'dashicons-facebook-alt', 'f'],
        ['কার্ড বাকি', $left === null ? 'সীমাহীন' : pcbd_bn((int) $left), 'dashicons-tickets-alt', 'o'],
    ];
    echo '<div class="pcbd-tiles">';
    foreach ($tiles as $t) echo '<div class="pcbd-tile ' . esc_attr($t[3]) . '"><span class="dashicons ' . esc_attr($t[2]) . '"></span><b' . ($t[1] === 'সীমাহীন' ? ' class="txt"' : '') . '>' . esc_html($t[1]) . '</b><small>' . esc_html($t[0]) . '</small></div>';
    echo '</div>';

    // অবস্থা
    $auto = (int) pcbd_opt('auto');
    $queue = get_option('pcbd_queue', []);
    $health = [
        ['অটো ফটোকার্ড', $auto ? 'ok' : 'warn', $auto ? 'চালু — প্রতিটা নতুন খবরে' : 'বন্ধ — এডিটর থেকে চালু করতে হবে', pcbd_page_url('settings')],
        ['ফেসবুক পেজ', $fb_ok ? 'ok' : 'warn', $fb_ok ? $acc['fb']['page'] : pcbd_fb_text($acc ?: [])[1], $acc['links']['setup'] ?? ''],
        ['ছবির সুরক্ষা', 'ok', 'ছবি প্লাগইন নিজেই পাঠায় · দেরিতে বসা ছবির অপেক্ষা' . (pcbd_opt('fallback') ? ' · ডিফল্ট ছবি আছে' : ''), pcbd_page_url('settings')],
        pcbd_daily_health($dash),
        ['সারি', is_array($queue) && $queue ? 'warn' : 'ok', is_array($queue) && $queue ? pcbd_bn(count($queue)) . 'টি খবর অপেক্ষায় (নিজে থেকে হবে)' : 'কোনো খবর আটকে নেই', pcbd_page_url('cards')],
    ];
    echo '<div class="pcbd-grid2"><div class="pcbd-card"><div class="pcbd-card-h"><h2>অবস্থা</h2>';
    pcbd_btn_refresh('');
    echo '</div><ul class="pcbd-health">';
    foreach ($health as $h) echo '<li class="' . esc_attr($h[1]) . '"><span class="pcbd-dot ' . esc_attr($h[1]) . '"></span><b>' . esc_html($h[0]) . '</b><span>' . esc_html($h[2]) . '</span>' . ($h[3] !== '' ? '<a href="' . esc_url($h[3]) . '"' . (strpos($h[3], admin_url()) === 0 ? '' : ' target="_blank" rel="noopener"') . '>দেখুন</a>' : '') . '</li>';
    echo '</ul></div>';

    echo '<div class="pcbd-card pcbd-try"><h2>এক ক্লিকে পরীক্ষা</h2>';
    if ($test) {
        echo '<p>সবশেষ খবর দিয়ে এখনই একটা ফটোকার্ড বানিয়ে দেখুন' . ($fb_ok ? ' — ফেসবুক পেজেও পোস্ট হবে' : '') . '।</p><p class="pcbd-try-t">“' . esc_html(wp_trim_words(get_the_title($test), 14)) . '”</p>';
        echo '<button type="button" class="button button-primary pcbd-cta pcbd-run" data-post="' . esc_attr((string) $test) . '"><span class="dashicons dashicons-controls-play"></span> কার্ড বানিয়ে দেখুন</button>';
    } else {
        echo '<p class="pcbd-muted">এখনো কোনো প্রকাশিত খবর নেই — একটা খবর প্রকাশ করলেই কার্ড হবে।</p>';
    }
    echo '<p class="pcbd-muted pcbd-small">ডিজাইন বদলাতে <a href="' . esc_url(pcbd_page_url('design')) . '">ডিজাইন</a> পাতা দেখুন।</p></div></div>';

    pcbd_recent_grid($dash, 8, 'সাম্প্রতিক ফটোকার্ড');
    do_action('pcbd_settings_after');
}

// সাম্প্রতিক কার্ড — সার্ভারের তালিকা (ছোট ছবিসহ); খবরটা এই সাইটে থাকলে "আবার চেষ্টা"
function pcbd_recent_grid($dash, $limit, $title) {
    $list = array_slice((array) ($dash['recent'] ?? []), 0, $limit);
    echo '<div class="pcbd-card"><div class="pcbd-card-h"><h2>' . esc_html($title) . '</h2>';
    if ($limit < 24) echo '<a href="' . esc_url(pcbd_page_url('cards')) . '">সব দেখুন →</a>';
    echo '</div>';
    if (!$list) {
        echo '<div class="pcbd-empty"><span class="dashicons dashicons-format-image"></span><p>এখনো কোনো কার্ড হয়নি। একটা খবর প্রকাশ করুন — ফিচার্ড ইমেজ দিলে সবচেয়ে ভালো।</p></div></div>';
        return;
    }
    $labels = ['done' => ['তৈরি', 'ok'], 'failed' => ['হয়নি', 'err'], 'expired' => ['সময় পেরিয়েছে', 'off'], 'queued' => ['তৈরি হচ্ছে', 'wait'], 'working' => ['তৈরি হচ্ছে', 'wait']];
    echo '<div class="pcbd-cards">';
    foreach ($list as $j) {
        $lb = $labels[$j['status']] ?? ['—', 'off'];
        $pid = ctype_digit((string) $j['ext_id']) ? (int) $j['ext_id'] : 0;
        $local = $pid && get_post_status($pid) ? $pid : 0;
        $thumb = $j['card'] ?: ($local && ($cid = (int) get_post_meta($local, '_pcbd_card_id', true)) ? (string) wp_get_attachment_image_url($cid, 'medium') : '');
        if ($lb[1] === 'ok' && $j['fb_url'] !== '') $lb = ['পেজে পোস্ট', 'fb'];
        echo '<div class="pcbd-cc">';
        echo '<div class="pcbd-cc-img">' . ($thumb ? '<a href="' . esc_url($thumb) . '" target="_blank" rel="noopener"><img src="' . esc_url($thumb) . '" alt="" loading="lazy"></a>' : '<span class="dashicons dashicons-format-image"></span>') . '<em class="' . esc_attr($lb[1]) . '">' . esc_html($lb[0]) . '</em></div>';
        echo '<div class="pcbd-cc-b"><b title="' . esc_attr($j['headline']) . '">' . esc_html($j['headline']) . '</b>';
        echo '<small>' . esc_html(wp_date('j M, g:i a', (int) $j['time'])) . '</small>';
        if ($j['status'] === 'failed' && $j['message'] !== '') echo '<small class="pcbd-err">' . esc_html($j['message']) . '</small>';
        echo '<div class="pcbd-cc-a">';
        if ($j['fb_url'] !== '') echo '<a href="' . esc_url($j['fb_url']) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-facebook-alt"></span>পোস্ট</a>';
        if ($local) echo '<a href="' . esc_url((string) get_edit_post_link($local)) . '"><span class="dashicons dashicons-edit"></span>খবর</a>';
        if ($local && in_array($j['status'], ['failed', 'expired'], true)) echo '<button type="button" class="pcbd-run" data-post="' . esc_attr((string) $local) . '"><span class="dashicons dashicons-update"></span>আবার</button>';
        echo '</div></div></div>';
    }
    echo '</div></div>';
}

// ════════════════════════ ফটোকার্ড (পুরো তালিকা) ════════════════════════
function pcbd_page_cards($dash, $acc) {
    pcbd_recent_grid($dash, 24, 'শেষ ২৪টি ফটোকার্ড');
    $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- পাতা নম্বর
    $q = new WP_Query(['post_type' => pcbd_types(), 'post_status' => 'any', 'posts_per_page' => 20, 'paged' => $paged,
        'meta_key' => '_pcbd_status', 'orderby' => 'date', 'order' => 'DESC']); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- ২০টা, অ্যাডমিন পাতা
    echo '<div class="pcbd-card"><div class="pcbd-card-h"><h2>এই সাইটের খবর ও কার্ডের অবস্থা</h2></div>';
    if (!$q->have_posts()) { echo '<p class="pcbd-muted">এখনো কিছু নেই।</p></div>'; return; }
    echo '<table class="widefat striped pcbd-table"><thead><tr><th>খবর</th><th>অবস্থা</th><th>সময়</th><th></th></tr></thead><tbody>';
    while ($q->have_posts()) {
        $q->the_post();
        $id = get_the_ID();
        $s = (string) get_post_meta($id, '_pcbd_status', true);
        echo '<tr id="post-' . esc_attr((string) $id) . '"><td><a href="' . esc_url((string) get_edit_post_link()) . '">' . esc_html(get_the_title()) . '</a></td>';
        echo '<td class="column-pcbd">' . wp_kses_post(pcbd_status_html($id)) . '</td><td class="pcbd-muted">' . esc_html(get_the_date('j M, g:i a')) . '</td>';
        echo '<td>' . (get_post_status() === 'publish' && in_array($s, ['failed', 'expired', ''], true) ? '<button type="button" class="button pcbd-run" data-post="' . esc_attr((string) $id) . '">আবার চেষ্টা</button>' : '') . '</td></tr>';
    }
    wp_reset_postdata();
    echo '</tbody></table>';
    if ($q->max_num_pages > 1) {
        echo '<div class="pcbd-pager">' . wp_kses_post(paginate_links(['base' => add_query_arg('paged', '%#%', pcbd_page_url('cards')), 'current' => $paged, 'total' => $q->max_num_pages])) . '</div>';
    }
    echo '</div>';
}

// ════════════════════════ আজকের কার্ড ════════════════════════
// নামাজ, আবহাওয়া, তারিখ, ইতিহাস, দিবস, শুভ সকাল, রাতের সেরা ১০ — প্রতিদিন নিজে থেকে ফেসবুক পেজে
function pcbd_daily_health($dash) {
    $d = $dash['daily'] ?? null;
    $url = pcbd_page_url('daily');
    if (!$d) return ['আজকের কার্ড', 'info', 'নামাজ, তারিখ, ইতিহাস — প্রতিদিন নিজে থেকে পেজে', $url];
    if (!$d['eligible']) return ['আজকের কার্ড', 'info', 'প্রো ও বিজনেস প্যাকেজে ফ্রি ও সীমাহীন', $url];
    $on = array_filter($d['items'], function ($i) { return $i['on']; });
    $sent = array_filter($d['items'], function ($i) { return in_array($i['status'], ['posted', 'scheduled'], true); });
    if (!$d['page'] || !$d['auto']) return ['আজকের কার্ড', 'warn', !$d['page'] ? 'ফেসবুক পেজ যুক্ত নেই' : 'অটো পোস্ট বন্ধ', $url];
    return ['আজকের কার্ড', 'ok', 'আজ ' . pcbd_bn(count($sent)) . '/' . pcbd_bn(count($on)) . 'টি পেজে গেছে বা সময়মতো যাবে', $url];
}

function pcbd_page_daily($dash, $acc) {
    $d = $dash['daily'] ?? null;
    $make = $d['links']['make'] ?? pcbd_server_url('daily-card/');
    $set = $d['links']['settings'] ?? pcbd_server_url('daily-card/auto-post');
    $icons = ['prayer' => '🕌', 'weather' => '🌤', 'weather_bd' => '🇧🇩', 'date' => '📅', 'history' => '📜', 'occasion' => '🌸', 'morning' => '☀️', 'topten' => '🌙'];
    echo '<div class="pcbd-daily-hero"><div><span class="pcbd-kicker">প্রতিদিন, নিজে থেকে</span><h2>আজকের কার্ড</h2>'
        . '<p>নামাজের সময়সূচি, আবহাওয়া, আজকের তারিখ, ইতিহাসে আজকের দিনে, দিবসের শুভেচ্ছা, শুভ সকাল আর রাতের সেরা ১০ খবর — আপনার লোগোসহ কার্ড হয়ে সময়মতো ফেসবুক পেজে যায়। কিছু করতে হয় না।</p>'
        . '<p class="pcbd-row0"><a class="button button-primary pcbd-cta" href="' . esc_url($make) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-download"></span> আজকের কার্ড দেখুন ও নামান</a> '
        . '<a class="button pcbd-ghost" href="' . esc_url($set) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-clock"></span> সময়, স্টাইল ও জেলা বদলান</a></p></div>'
        . '<div class="pcbd-daily-ic">';
    foreach ($icons as $ic) echo '<span>' . esc_html($ic) . '</span>';
    echo '</div></div>';
    if (!$d) { echo '<div class="pcbd-card"><p class="pcbd-muted">তথ্য আনা যায়নি — একটু পরে হালনাগাদ করুন।</p></div>'; return; }
    if (!$d['eligible']) {
        echo '<div class="pcbd-banner warn"><span>আজকের কার্ড প্রো (৳৬৯৯) ও বিজনেস প্যাকেজে ফ্রি ও সীমাহীন — প্রতিদিন নিজে থেকে পেজে যায়।</span><a class="button button-primary" href="' . esc_url($acc['links']['pricing'] ?? pcbd_server_url('news-card/pricing')) . '" target="_blank" rel="noopener">প্রো নিন</a></div>';
    } elseif (!$d['page']) {
        echo '<div class="pcbd-banner warn"><span>ফেসবুক পেজ যুক্ত নেই — যুক্ত করলেই প্রতিদিনের কার্ড নিজে থেকে যাবে।</span><a class="button button-primary" href="' . esc_url($acc['links']['setup'] ?? $set) . '" target="_blank" rel="noopener">পেজ যুক্ত করুন</a></div>';
    } elseif (!$d['auto']) {
        echo '<div class="pcbd-banner warn"><span>অটো পোস্ট বন্ধ আছে — চালু করলে প্রতিদিন ভোরে কার্ড বানিয়ে পেজে শিডিউল হয়।</span><a class="button button-primary" href="' . esc_url($set) . '" target="_blank" rel="noopener">চালু করুন</a></div>';
    }
    $labels = ['posted' => ['পেজে গেছে', 'fb'], 'scheduled' => ['শিডিউল করা', 'ok'], 'failed' => ['হয়নি', 'err'], 'cancelled' => ['বাতিল', 'off']];
    echo '<div class="pcbd-card"><div class="pcbd-card-h"><h2>আজকের সময়সূচি — ' . esc_html(pcbd_bn((string) (int) substr($d['date'], 8, 2)) . ' ' . (['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][(int) substr($d['date'], 5, 2) - 1] ?? '')) . '</h2>';
    pcbd_btn_refresh('daily');
    echo '</div><div class="pcbd-timeline">';
    foreach ($d['items'] as $it) {
        $t = DateTime::createFromFormat('H:i', $it['time']);
        $h = $t ? (int) $t->format('G') : 0;
        $tl = $t ? ($h < 5 ? 'ভোর' : ($h < 12 ? 'সকাল' : ($h < 15 ? 'দুপুর' : ($h < 18 ? 'বিকাল' : 'রাত')))) . ' ' . pcbd_bn($t->format('g:i')) : $it['time'];
        $lb = !$it['on'] ? ['বন্ধ', 'off'] : ($labels[$it['status']] ?? ['এখনো বাকি', 'wait']);
        echo '<div class="pcbd-tl' . ($it['on'] ? '' : ' off') . '"><time>' . esc_html($tl) . '</time><i>' . esc_html($icons[$it['kind']] ?? '•') . '</i>'
            . '<div><b>' . esc_html($it['name']) . '</b>' . ($it['error'] !== '' ? '<small class="pcbd-err">' . esc_html($it['error']) . '</small>' : '') . '</div>'
            . '<em class="' . esc_attr($lb[1]) . '">' . esc_html($lb[0]) . '</em>'
            . ($it['fb_url'] !== '' ? '<a href="' . esc_url($it['fb_url']) . '" target="_blank" rel="noopener">দেখুন</a>' : '<span></span>') . '</div>';
    }
    echo '</div><p class="pcbd-muted pcbd-small">কোনটা চালু, কখন যাবে, কোন স্টাইলে — সব "সময়, স্টাইল ও জেলা বদলান" থেকে। রাতের সেরা ১০ খবর আপনার সাইটের আজকের খবর দিয়ে নিজে থেকে হয়।</p></div>';
}

// ════════════════════════ ডিজাইন ════════════════════════
function pcbd_page_design($dash, $acc) {
    $favs = $acc['favorites'] ?? [];
    $maker = $acc['links']['maker'] ?? pcbd_server_url('news-card/maker');
    $setup = $acc['links']['setup'] ?? pcbd_server_url('news-card/setup#website');
    echo '<div class="pcbd-grid2"><div class="pcbd-card"><h2>কোন ডিজাইনে কার্ড হবে</h2>';
    if ($favs) {
        echo '<p>এই ডিজাইনগুলো পালা করে আসবে:</p><div class="pcbd-chips">';
        foreach ($favs as $f) echo '<span>⭐ ' . esc_html($f) . '</span>';
        echo '</div>';
    } else {
        echo '<p class="pcbd-muted">এখনো ⭐ দেওয়া ডিজাইন নেই — আপনার সবচেয়ে বেশি ব্যবহার করা ডিজাইনে কার্ড হচ্ছে।</p>';
    }
    echo '<ol class="pcbd-ol"><li>মেকার খুলুন, পছন্দের ডিজাইনের কোণে <b>⭐</b> চাপুন।</li><li>একাধিক ⭐ দিলে খবরে খবরে পালা করে বদলাবে।</li><li>নতুন ডিজাইন এলে প্লাগইন আপডেট লাগে না — নিজে থেকেই পাবেন।</li></ol>';
    echo '<p><a class="button button-primary pcbd-cta" href="' . esc_url($maker) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-art"></span> ১০০+ ডিজাইন দেখুন ও ⭐ দিন</a></p></div>';
    echo '<div class="pcbd-card"><h2>কার্ড আর পোস্টের স্টাইল</h2><ul class="pcbd-ticks"><li>লোগো, ব্র্যান্ড রঙ, ফন্ট</li><li>ফেসবুক ক্যাপশন, হ্যাশট্যাগ</li><li>খবরের লিংক — প্রথম কমেন্টে না ক্যাপশনে</li><li>ক্যাটাগরি অনুযায়ী আলাদা ডিজাইন</li></ul>';
    echo '<p><a class="button pcbd-ghost" href="' . esc_url($setup) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-admin-appearance"></span> স্টাইল বদলান</a></p></div></div>';
    $cards = array_values(array_filter((array) ($dash['recent'] ?? []), function ($j) { return $j['card'] !== ''; }));
    if ($cards) {
        echo '<div class="pcbd-card"><h2>আপনার কার্ডগুলো দেখতে যেমন</h2><div class="pcbd-gallery">';
        foreach (array_slice($cards, 0, 12) as $j) echo '<a href="' . esc_url($j['card']) . '" target="_blank" rel="noopener"><img src="' . esc_url($j['card']) . '" alt="" loading="lazy"></a>';
        echo '</div></div>';
    }
}

// ════════════════════════ সেটিংস ════════════════════════
function pcbd_page_settings($dash, $acc) {
    $o = pcbd_options();
    $fb_id = (int) $o['fallback'];
    $fb_src = $fb_id ? (string) wp_get_attachment_image_url($fb_id, 'medium') : '';
    ?>
    <form method="post" action="options.php" class="pcbd-grid2">
        <?php settings_fields('pcbd'); ?>
        <div class="pcbd-card">
            <h2>কীভাবে চলবে</h2>
            <label class="pcbd-switch"><input type="checkbox" name="pcbd_options[auto]" value="1" <?php checked($o['auto'], 1); ?>><span></span>
                <b>প্রতিটা নতুন খবরে নিজে থেকেই ফটোকার্ড</b><small>বন্ধ রাখলে খবর লেখার সময় পাশের "ফটো কার্ড" বক্স থেকে চালু করতে হবে।</small></label>
            <label class="pcbd-switch"><input type="checkbox" name="pcbd_options[media]" value="1" <?php checked($o['media'], 1); ?>><span></span>
                <b>কার্ডটা মিডিয়া লাইব্রেরিতেও রাখা</b><small>সাধারণত দরকার নেই — কার্ড photocardbd.com-এ (আমার কার্ড) থাকে। চালু করলে প্রতিটা কার্ড আপনার হোস্টিংয়ে জায়গা নেবে। লিংক শেয়ারে কার্ড চালু থাকলে কার্ড এমনিতেই রাখা হয়।</small></label>
            <label class="pcbd-switch"><input type="checkbox" name="pcbd_options[og]" value="1" <?php checked($o['og'], 1); ?>><span></span>
                <b>লিংক শেয়ারে কার্ডটা দেখানো</b><small>কেউ খবরের লিংক শেয়ার করলে ছবির জায়গায় ফটোকার্ড (Yoast / Rank Math থাকলে তাদের মাধ্যমে)।</small></label>
            <div class="pcbd-types"><b>কোন ধরনের লেখায়:</b>
                <?php foreach (get_post_types(['public' => true], 'objects') as $pt): if ($pt->name === 'attachment') continue; ?>
                <label><input type="checkbox" name="pcbd_options[types][]" value="<?php echo esc_attr($pt->name); ?>" <?php checked(in_array($pt->name, (array) $o['types'], true)); ?>> <?php echo esc_html($pt->labels->singular_name); ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="pcbd-card">
            <h2>ছবির সুরক্ষা</h2>
            <ul class="pcbd-ticks">
                <li>খবরের ছবি প্লাগইন নিজেই পাঠায় — সাইটের ফায়ারওয়াল/হটলিংক বাধা দিলেও কার্ড হয়</li>
                <li>মোবাইল অ্যাপ বা থিম ছবি দেরিতে বসালে ৩ মিনিট পর্যন্ত অপেক্ষা</li>
                <li>ফিচার্ড ইমেজ না থাকলে লেখার ছবি, Yoast/Rank Math/FIFU-এর ছবি, শেষে খবরের পাতা</li>
                <li>সার্ভারে পৌঁছানো না গেলে ৬ বার পর্যন্ত নিজে থেকে আবার চেষ্টা</li>
                <li>কোনো ছবিই না থাকলে বিষয় মিলিয়ে "ছবি ছাড়া" ডিজাইনে কার্ড</li>
            </ul>
            <div class="pcbd-fallback">
                <div class="pcbd-fallback-img" id="pcbdFbImg"><?php echo $fb_src ? '<img src="' . esc_url($fb_src) . '" alt="">' : '<span class="dashicons dashicons-format-image"></span>'; ?></div>
                <div>
                    <b>ডিফল্ট ছবি (ঐচ্ছিক)</b><small>কোনো খবরে একদম ছবি না থাকলে এই ছবি দিয়ে কার্ড হবে। না রাখলে "ছবি ছাড়া" ডিজাইনে কার্ড হয়।</small>
                    <input type="hidden" name="pcbd_options[fallback]" id="pcbdFb" value="<?php echo esc_attr((string) $fb_id); ?>">
                    <p><button type="button" class="button" id="pcbdFbPick">ছবি বাছুন</button> <button type="button" class="button-link pcbd-danger-link" id="pcbdFbClear"<?php echo $fb_id ? '' : ' hidden'; ?>>সরান</button></p>
                </div>
            </div>
            <?php submit_button('সেভ করুন', 'primary pcbd-cta', 'submit', false); ?>
        </div>
    </form>
    <div class="pcbd-card">
        <div class="pcbd-card-h"><h2>সংযোগ</h2><span class="pcbd-pill ok"><span class="dashicons dashicons-yes-alt"></span> যুক্ত</span></div>
        <?php if ($acc): ?>
        <table class="pcbd-kv">
            <tr><th>প্রতিষ্ঠান</th><td><b><?php echo esc_html($acc['org'] ?: $acc['name']); ?></b></td></tr>
            <tr><th>সাইট</th><td><?php echo esc_html(home_url()); ?></td></tr>
            <tr><th>ফেসবুক</th><td><?php [$c, $t] = pcbd_fb_text($acc); echo '<span class="pcbd-dot ' . esc_attr($c) . '"></span>' . esc_html($t); ?></td></tr>
        </table>
        <?php endif; ?>
        <div class="pcbd-row">
            <a class="button pcbd-ghost" href="<?php echo esc_url($acc['links']['setup'] ?? pcbd_server_url('news-card/setup')); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> photocardbd.com-এ সেটআপ</a>
            <form method="post" class="pcbd-inline" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('সংযোগ সরাবেন? এরপর খবর প্রকাশে আর কার্ড হবে না।');"><?php wp_nonce_field('pcbd_disconnect'); ?><input type="hidden" name="action" value="pcbd_disconnect"><button class="button pcbd-danger">সংযোগ সরান</button></form>
        </div>
    </div>
    <?php
}

// ════════════════════════ প্যাকেজ ════════════════════════
function pcbd_page_plans($dash, $acc) {
    $pricing = $acc['links']['pricing'] ?? pcbd_server_url('news-card/pricing');
    if ($acc) {
        pcbd_plan_banner($acc);
        $left = $acc['cards_left'];
        echo '<div class="pcbd-card pcbd-current"><div><small>এখনকার প্যাকেজ</small><b>' . esc_html($acc['package'] !== '' ? $acc['package'] : 'ফ্রি') . (!empty($acc['trial']) ? ' <em>ট্রায়াল</em>' : '') . '</b></div>'
            . '<div><small>মেয়াদ</small><b>' . esc_html($acc['ends'] !== '' ? pcbd_bn(wp_date('j M Y', strtotime($acc['ends']))) : '—') . '</b></div>'
            . '<div><small>বাকি দিন</small><b>' . esc_html(isset($acc['days_left']) && $acc['package'] !== '' ? pcbd_bn((int) $acc['days_left']) : '—') . '</b></div>'
            . '<div><small>কার্ড বাকি</small><b>' . esc_html($left === null ? 'সীমাহীন' : pcbd_bn((int) $left)) . '</b></div></div>';
    }
    $plans = (array) ($dash['plans'] ?? []);
    if ($plans) {
        echo '<div class="pcbd-plans">';
        foreach ($plans as $p) {
            $is = $acc && $acc['package'] === $p['name'] && empty($acc['trial']);
            echo '<div class="pcbd-planc' . ($p['hot'] ? ' hot' : '') . '">' . ($p['badge'] !== '' ? '<span class="pcbd-badge">' . esc_html($p['badge']) . '</span>' : '');
            echo '<h3>' . esc_html($p['name']) . '</h3><p class="pcbd-muted">' . esc_html($p['desc']) . '</p>';
            echo '<div class="pcbd-price">৳' . esc_html(pcbd_bn($p['price'])) . '<small>/' . esc_html($p['days'] >= 30 ? 'মাস' : pcbd_bn($p['days']) . ' দিন') . '</small></div><ul class="pcbd-ticks">';
            foreach ($p['features'] as $f) echo '<li>' . esc_html($f) . '</li>';
            echo '</ul><a class="button ' . ($p['hot'] ? 'button-primary' : '') . ' pcbd-cta pcbd-full" href="' . esc_url($pricing) . '" target="_blank" rel="noopener">' . ($is ? 'নবায়ন করুন' : 'এই প্যাকেজ নিন') . '</a></div>';
        }
        echo '</div>';
    }
    echo '<p class="pcbd-muted">বার্ষিক প্যাকেজে ২ মাস ফ্রি — <a href="' . esc_url($pricing) . '" target="_blank" rel="noopener">সব দাম দেখুন</a>। পেমেন্ট বিকাশ/নগদ/কার্ডে, সাথে সাথে চালু।</p>';
}

// ════════════════════════ সাহায্য ════════════════════════
function pcbd_page_help($dash, $acc) {
    $faq = [
        ['খবরে ছবি না থাকলে কী হয়?', 'কার্ড বাদ পড়ে না — খবরের বিষয় মিলিয়ে (খেলা, রাজনীতি, আন্তর্জাতিক…) "ছবি ছাড়া" ডিজাইনে কার্ড হয়। চাইলে সেটিংসে একটা ডিফল্ট ছবি রাখতে পারেন, তখন সেই ছবি দিয়ে কার্ড হবে।'],
        ['ফেসবুকে পোস্ট হচ্ছে না', 'photocardbd.com-এর প্রতিষ্ঠান সেটআপে ফেসবুক পেজ যুক্ত আছে কি না আর প্যাকেজে অটো পোস্ট আছে কি না দেখুন (প্রো ও বিজনেস)।'],
        ['ডিজাইন বদলাব কীভাবে?', 'মেকারে পছন্দের ডিজাইনে ⭐ দিন — পরের খবর থেকেই সেই ডিজাইন।'],
        ['খবর মোবাইল অ্যাপ থেকে প্রকাশ করি', 'সমস্যা নেই — ছবি পরে বসলেও প্লাগইন ৩ মিনিট পর্যন্ত অপেক্ষা করে।'],
        ['আমার সাইটে WP-Cron বন্ধ', 'প্লাগইন নিজের সারি সাধারণ পাতা খোলার সময়ও চালায় — আলাদা কিছু করতে হবে না।'],
    ];
    echo '<div class="pcbd-grid2"><div class="pcbd-card"><h2>প্রায়ই জিজ্ঞেস করা</h2>';
    foreach ($faq as $f) echo '<details class="pcbd-faq"><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html($f[1]) . '</p></details>';
    echo '</div><div class="pcbd-card"><h2>সরাসরি সাহায্য</h2><p>সকাল ৯টা – রাত ১১টা, প্রতিদিন।</p>';
    echo '<p><a class="button button-primary pcbd-cta" href="https://wa.me/8801580578930" target="_blank" rel="noopener"><span class="dashicons dashicons-whatsapp"></span> WhatsApp 01580-578930</a></p>';
    echo '<p><a class="button pcbd-ghost" href="' . esc_url(pcbd_server_url('demo')) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-video-alt3"></span> নমুনা ও ভিডিও দেখুন</a></p>';
    // সমস্যা জানাতে তথ্য
    $queue = get_option('pcbd_queue', []);
    $last = (int) get_option('pcbd_last_ok', 0);
    $info = [
        'প্লাগইন' => PCBD_VERSION, 'WordPress' => get_bloginfo('version'), 'PHP' => PHP_VERSION, 'সাইট' => home_url(),
        'সংযোগ' => pcbd_token() ? (get_option('pcbd_auth_error') ? 'বাতিল' : 'যুক্ত') : 'নেই',
        'শেষ যোগাযোগ' => $last ? wp_date('j M, g:i a', $last) : '—',
        'সারিতে' => is_array($queue) ? count($queue) : 0,
        'WP-Cron' => (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) ? 'বন্ধ' : 'চালু',
        'GD/Imagick' => (extension_loaded('imagick') ? 'Imagick ' : '') . (extension_loaded('gd') ? 'GD' : ''),
    ];
    $txt = '';
    foreach ($info as $k => $v) $txt .= $k . ': ' . $v . "\n";
    echo '<h3>সমস্যা জানাতে এই তথ্য পাঠান</h3><textarea class="pcbd-diag" readonly rows="9">' . esc_textarea($txt) . '</textarea>';
    echo '<p><button type="button" class="button pcbd-copy" data-target=".pcbd-diag">কপি করুন</button></p></div></div>';
}

// ── WordPress-এর মূল ড্যাশবোর্ডে ছোট উইজেট ──
add_action('wp_dashboard_setup', function () {
    if (!current_user_can('manage_options') || !pcbd_token()) return;
    wp_add_dashboard_widget('pcbd_widget', 'ফটো কার্ড বিডি', function () {
        $d = pcbd_dashboard();
        if (!$d) { echo '<p>তথ্য আনা যায়নি — <a href="' . esc_url(pcbd_settings_url()) . '">ড্যাশবোর্ড খুলুন</a>।</p>'; return; }
        $s = $d['stats'];
        echo '<div class="pcbd-w-stats"><div><b>' . esc_html(pcbd_bn($s['today'])) . '</b><small>আজ</small></div><div><b>' . esc_html(pcbd_bn($s['week'])) . '</b><small>৭ দিনে</small></div><div><b>' . esc_html(pcbd_bn($s['fb_week'])) . '</b><small>ফেসবুকে</small></div></div>';
        if ($s['failed_week'] > 0) echo '<p class="pcbd-err">⚠️ গত ৭ দিনে ' . esc_html(pcbd_bn($s['failed_week'])) . 'টি কার্ড হয়নি — <a href="' . esc_url(pcbd_page_url('cards')) . '">দেখুন</a></p>';
        echo '<ul class="pcbd-w-list">';
        foreach (array_slice((array) $d['recent'], 0, 4) as $j) echo '<li><span class="pcbd-dot ' . ($j['status'] === 'done' ? 'ok' : ($j['status'] === 'failed' ? 'err' : 'warn')) . '"></span>' . esc_html(wp_trim_words($j['headline'], 10)) . '</li>';
        echo '</ul><p><a class="button button-primary" href="' . esc_url(pcbd_settings_url()) . '">ড্যাশবোর্ড</a></p>';
    });
});
