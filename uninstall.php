<?php
/**
 * Remove plugin-owned data on uninstall, unless the settings page says to keep it.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

if (get_option('zw_koppen_keep_settings')) {
    return;
}

delete_option('zw_koppen_model');
delete_option('zw_koppen_pinned');
delete_option('zw_koppen_headline_rules');
delete_option('zw_koppen_summary_rules');
delete_option('zw_koppen_keep_settings');
