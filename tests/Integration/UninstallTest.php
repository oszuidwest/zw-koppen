<?php
/**
 * Uninstall removes the settings unless the admin chose to keep them.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

namespace ZWKoppen\Tests\Integration;

final class UninstallTest extends \WP_UnitTestCase
{
    public function test_keeps_settings_only_when_asked(): void
    {
        defined('WP_UNINSTALL_PLUGIN') || define('WP_UNINSTALL_PLUGIN', 'zw-koppen/zw-koppen.php');
        update_option('zw_koppen_headline_rules', '- Eigen regel.');

        update_option('zw_koppen_keep_settings', true);
        include dirname(__DIR__, 2) . '/uninstall.php';
        $this->assertSame('- Eigen regel.', get_option('zw_koppen_headline_rules'));

        update_option('zw_koppen_keep_settings', false);
        include dirname(__DIR__, 2) . '/uninstall.php';
        $this->assertFalse(get_option('zw_koppen_headline_rules'));
        $this->assertNull(get_option('zw_koppen_keep_settings', null));
    }
}
