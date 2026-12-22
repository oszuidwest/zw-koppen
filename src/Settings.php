<?php
/**
 * Settings page and the editor panel's script.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

namespace ZWKoppen;

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Models\DTO\ModelRequirements;
use WordPress\AiClient\Providers\Models\DTO\RequiredOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;

/**
 * Model choice and style rules, editable by administrators.
 */
final class Settings
{
    /** `provider:model`, or empty for automatic. */
    public const MODEL = 'zw_koppen_model';

    /** Whether editors always get the light bulb in the editor toolbar. */
    public const PINNED = 'zw_koppen_pinned';

    public const RULES = ['headlines' => 'zw_koppen_headline_rules', 'summaries' => 'zw_koppen_summary_rules'];

    /** When set, uninstall.php leaves the settings in place. */
    public const KEEP = 'zw_koppen_keep_settings';

    private const PAGE = 'zw-koppen';

    private const DEFAULT_RULES = [
        'headlines' => "- Hooguit 100 tekens.\n- Concreet, met het belangrijkste nieuws voorop.\n- Tegenwoordige tijd en actieve zinnen.\n- Geen vraagkoppen en geen uitroeptekens.\n- Alleen een hoofdletter aan het begin en bij namen.",
        'summaries' => "- Eén of twee zinnen, samen hooguit 30 woorden.\n- Vul de kop aan en herhaal hem niet.\n- Zakelijke toon, geen mening.",
    ];

    /**
     * The saved rules, or the defaults when the field is empty.
     *
     * @param 'headlines'|'summaries' $type Kind of suggestion.
     */
    public static function rules(string $type): string
    {
        $rules = trim((string) get_option(self::RULES[$type], ''));
        return $rules !== '' ? $rules : self::DEFAULT_RULES[$type];
    }

    /**
     * Add Settings > Headline suggestions.
     */
    public static function addPage(): void
    {
        add_options_page(__('Headline suggestions', 'zw-koppen'), __('Headline suggestions', 'zw-koppen'), 'manage_options', self::PAGE, [self::class, 'render']);
    }

    /**
     * Register the options of the settings page.
     */
    public static function register(): void
    {
        register_setting(self::PAGE, self::MODEL, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::PAGE, self::PINNED, ['sanitize_callback' => 'rest_sanitize_boolean']);
        foreach (self::RULES as $option) {
            register_setting(self::PAGE, $option, ['sanitize_callback' => 'sanitize_textarea_field']);
        }
        register_setting(self::PAGE, self::KEEP, ['sanitize_callback' => 'rest_sanitize_boolean']);
    }

    /**
     * Print the settings page.
     */
    public static function render(): void
    {
        $saved   = (string) get_option(self::MODEL, '');
        $models  = self::models();
        $parts   = explode(':', $saved, 2);
        $missing = $saved !== '' && !isset($models[$parts[0]]['models'][$parts[1] ?? '']);
        $labels  = ['headlines' => __('Headline rules', 'zw-koppen'), 'summaries' => __('Summary rules', 'zw-koppen')];
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields(self::PAGE); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="zw-koppen-model"><?php esc_html_e('Model', 'zw-koppen'); ?></label></th>
                        <td>
                            <select id="zw-koppen-model" name="<?php echo esc_attr(self::MODEL); ?>">
                                <option value=""><?php esc_html_e('Automatic', 'zw-koppen'); ?></option>
                                <?php if ($missing) : ?>
                                    <option value="<?php echo esc_attr($saved); ?>" selected><?php echo esc_html($saved); ?></option>
                                <?php endif; ?>
                                <?php foreach ($models as $provider => $group) : ?>
                                    <optgroup label="<?php echo esc_attr($group['label']); ?>">
                                        <?php foreach ($group['models'] as $id => $name) : ?>
                                            <option value="<?php echo esc_attr("{$provider}:{$id}"); ?>" <?php selected($saved, "{$provider}:{$id}"); ?>><?php echo esc_html($name); ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php
                                printf(
                                    /* translators: %s: link to the Connectors screen */
                                    esc_html__('Automatic asks for Claude Sonnet, then gpt-6.2-sol. You can pick from the models of the AI providers under %s. If your model is gone, Automatic takes over.', 'zw-koppen'),
                                    '<a href="' . esc_url(admin_url('options-connectors.php')) . '">' . esc_html__('Settings > Connectors', 'zw-koppen') . '</a>'
                                );
                                ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Toolbar', 'zw-koppen'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr(self::PINNED); ?>" value="1" <?php checked((bool) get_option(self::PINNED)); ?>> <?php esc_html_e('Always show the light bulb in the editor toolbar', 'zw-koppen'); ?></label>
                            <p class="description"><?php esc_html_e('Editors can then no longer unpin it. A change applies the next time the editor opens.', 'zw-koppen'); ?></p>
                        </td>
                    </tr>
                    <?php foreach (self::RULES as $type => $option) : ?>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr($option); ?>"><?php echo esc_html($labels[$type]); ?></label></th>
                            <td><textarea id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" rows="8" class="large-text"><?php echo esc_textarea(self::rules($type)); ?></textarea></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('Delete plugin', 'zw-koppen'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::KEEP); ?>" value="1" <?php checked((bool) get_option(self::KEEP)); ?>>
                                <?php esc_html_e('Keep all settings when the plugin is deleted', 'zw-koppen'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                <p><?php esc_html_e('Leave a field empty to use the default rules. The prompt always asks for a place name in headlines and summaries.', 'zw-koppen'); ?></p>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Load the suggestions panel in the block editor for posts.
     */
    public static function enqueueEditor(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'post' || $screen->post_type !== 'post' || !wp_supports_ai()) {
            return;
        }

        $file = dirname(__DIR__) . '/assets/editor.js';
        wp_enqueue_script(
            'zw-koppen-editor',
            plugins_url('editor.js', $file),
            ['wp-api-fetch', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-plugins'],
            (string) filemtime($file),
            true
        );
        wp_localize_script('zw-koppen-editor', 'zwKoppen', [
            'panel'          => __('Headline suggestions', 'zw-koppen'),
            'headlinesTitle' => __('Headlines', 'zw-koppen'),
            'summariesTitle' => __('Summaries', 'zw-koppen'),
            'headlines'      => __('Suggest headlines', 'zw-koppen'),
            'summaries'      => __('Suggest summaries', 'zw-koppen'),
            'help'           => __('Pick a suggestion to use it.', 'zw-koppen'),
            'error'          => __('Something went wrong. Try again.', 'zw-koppen'),
            'pinned'         => (bool) get_option(self::PINNED),
        ]);
    }

    /**
     * Text models of every working provider that can answer with JSON, by provider.
     *
     * @return array<string, array{label: string, models: array<string, string>}>
     */
    private static function models(): array
    {
        if (!wp_supports_ai()) {
            return [];
        }

        $requirements = new ModelRequirements(
            [CapabilityEnum::textGeneration()],
            [new RequiredOption(OptionEnum::outputMimeType(), 'application/json'), new RequiredOption(OptionEnum::outputSchema(), [])]
        );
        $result = [];
        try {
            foreach (AiClient::defaultRegistry()->findModelsMetadataForSupport($requirements) as $found) {
                foreach ($found->getModels() as $model) {
                    $result[$found->getProvider()->getId()]['label']                  = $found->getProvider()->getName();
                    $result[$found->getProvider()->getId()]['models'][$model->getId()] = $model->getName();
                }
            }
        } catch (\Throwable) {
            return [];
        }
        return $result;
    }
}
