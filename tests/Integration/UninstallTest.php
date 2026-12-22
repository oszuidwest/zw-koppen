<?php
/**
 * Uninstall removes the settings unless the admin chose to keep them.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

namespace ZWKoppen\Tests\Integration;

use ZWKoppen\Settings;

final class UninstallTest extends \WP_UnitTestCase
{
    public function test_keeps_settings_only_when_asked(): void
    {
        defined('WP_UNINSTALL_PLUGIN') || define('WP_UNINSTALL_PLUGIN', 'zw-koppen/zw-koppen.php');
        $settings = [
            Settings::MODEL              => 'openai:gpt-4.1',
            Settings::PINNED             => '1',
            Settings::RULES['headlines'] => '- Eigen kopregel.',
            Settings::RULES['summaries'] => '- Eigen samenvattingsregel.',
        ];
        foreach ($settings as $option => $value) {
            update_option($option, $value);
        }

        update_option(Settings::KEEP, true);
        include dirname(__DIR__, 2) . '/uninstall.php';
        foreach ($settings as $option => $value) {
            $this->assertSame($value, get_option($option));
        }
        $this->assertTrue((bool) get_option(Settings::KEEP));

        update_option(Settings::KEEP, false);
        include dirname(__DIR__, 2) . '/uninstall.php';
        foreach ([...array_keys($settings), Settings::KEEP] as $option) {
            $this->assertNull(get_option($option, null), $option);
        }
    }
}
