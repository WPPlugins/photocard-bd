<?php
/**
 * Plugin Name:       Photo Card BD
 * Plugin URI:        https://photocardbd.com/news-card/setup#website
 * Description:       Publish a news post and get a branded Bangla news photocard, posted to your Facebook Page automatically. Needs a photocardbd.com account.
 * Version:           1.4.1
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Photo Card BD
 * Author URI:        https://photocardbd.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       photocard-bd
 */

defined('ABSPATH') || exit;

define('PCBD_VERSION', '1.4.1');
define('PCBD_FILE', __FILE__);
define('PCBD_DIR', plugin_dir_path(__FILE__));
define('PCBD_URL', plugin_dir_url(__FILE__));
// পরীক্ষার জন্য wp-config.php-তে অন্য সার্ভার দেওয়া যায়: define('PCBD_SERVER', 'https://...');
if (!defined('PCBD_SERVER')) define('PCBD_SERVER', 'https://photocardbd.com');

require_once PCBD_DIR . 'includes/api.php';
require_once PCBD_DIR . 'includes/settings.php';
require_once PCBD_DIR . 'includes/admin.php';
require_once PCBD_DIR . 'includes/jobs.php';
require_once PCBD_DIR . 'includes/editor.php';
require_once PCBD_DIR . 'includes/autonews.php';
// photocardbd.com থেকে সরাসরি নামানো সংস্করণে নিজে থেকে আপডেট (WordPress.org সংস্করণে এই ফাইল থাকে না)
if (is_file(PCBD_DIR . 'includes/updater.php')) require_once PCBD_DIR . 'includes/updater.php';

// প্লাগইনের তালিকায় "ড্যাশবোর্ড" লিংক
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(pcbd_settings_url()) . '">ড্যাশবোর্ড</a>');
    return $links;
});

// চালু করলে ডিফল্ট সেটিংস (যুক্ত করার কথা প্লাগইন ও ড্যাশবোর্ড পেজে বার্তায় থাকে)
register_activation_hook(__FILE__, function () {
    add_option('pcbd_options', pcbd_default_options());
});
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('pcbd_queue_run'); });
