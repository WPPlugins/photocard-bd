<?php
// প্লাগইন মুছে ফেললে সেটিংস পরিষ্কার (খবরের সাথে রাখা কার্ডের ছবি থেকে যায়)
defined('WP_UNINSTALL_PLUGIN') || exit;

foreach (['pcbd_token', 'pcbd_options', 'pcbd_auth_error', 'pcbd_account_last', 'pcbd_pending', 'pcbd_latest', 'pcbd_queue', 'pcbd_qkey', 'pcbd_last_ok', 'pcbd_autonews'] as $pcbd_opt) delete_option($pcbd_opt);
foreach (['pcbd_account', 'pcbd_remote_info', 'pcbd_dash', 'pcbd_q_lock', 'pcbd_q_kick'] as $pcbd_tr) delete_transient($pcbd_tr);
