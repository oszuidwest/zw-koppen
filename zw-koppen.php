<?php
/**
 * Plugin Name:       ZuidWest Koppen
 * Plugin URI:        https://github.com/oszuidwest/zw-koppen
 * Description:       Suggests headlines and summaries for posts in the block editor, made by AI.
 * Version:           0.0.1
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Author:            Streekomroep ZuidWest
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       zw-koppen
 * Domain Path:       /languages
 * Update URI:        https://github.com/oszuidwest/zw-koppen
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/src/Generator.php';
require_once __DIR__ . '/src/Settings.php';

add_action('wp_abilities_api_init', [\ZWKoppen\Generator::class, 'register']);
add_action('enqueue_block_editor_assets', [\ZWKoppen\Settings::class, 'enqueueEditor']);
add_action('admin_menu', [\ZWKoppen\Settings::class, 'addPage']);
add_action('admin_init', [\ZWKoppen\Settings::class, 'register']);
