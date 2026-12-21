<?php
/**
 * The ability that asks the WordPress AI Client for headlines or summaries.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

namespace ZWKoppen;

/**
 * Uses the AI provider set up under Settings → Connectors.
 */
final class Generator
{
    public const ABILITY = 'zw-koppen/suggest';

    /** How many suggestions each type gives. */
    public const COUNTS = ['headlines' => 5, 'summaries' => 3];

    /** Used after the model picked in the settings: mid-sized models that follow the headline rules well. */
    private const MODELS = ['claude-sonnet-5-6', 'gpt-6.2-sol'];

    /** Characters of article text the model gets. */
    private const MAX_TEXT = 12000;

    private const SYSTEM = 'Je bent eindredacteur van ZuidWest Update, de regionale nieuwssite voor West-Brabant. Je schrijft helder Nederlands. Gebruik alleen feiten uit het artikel, behalve voor de plaats als de plaatsregel dat vraagt.';

    private const SCHEMA = [
        'type'                 => 'object',
        'properties'           => ['suggestions' => ['type' => 'array', 'items' => ['type' => 'string']]],
        'required'             => ['suggestions'],
        'additionalProperties' => false,
    ];

    /**
     * Register the ability. The editor runs it through core's REST route.
     */
    public static function register(): void
    {
        wp_register_ability(self::ABILITY, [
            'label'               => __('Suggest headlines or summaries', 'zw-koppen'),
            'description'         => __('Suggests headlines or summaries for a post from its unsaved title, text and regions.', 'zw-koppen'),
            'category'            => 'content',
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => [
                    'post_id' => ['type' => 'integer', 'minimum' => 1],
                    'type'    => ['type' => 'string', 'enum' => array_keys(self::COUNTS)],
                    'title'   => ['type' => 'string', 'maxLength' => 1000],
                    'content' => ['type' => 'string', 'maxLength' => 500000],
                    'regions' => ['type' => 'array', 'items' => ['type' => 'integer']],
                    'primary' => ['type' => 'integer'],
                ],
                'required'             => ['post_id', 'type', 'content'],
                'additionalProperties' => false,
            ],
            'output_schema'       => ['type' => 'array', 'items' => ['type' => 'string']],
            'execute_callback'    => [self::class, 'suggest'],
            'permission_callback' => static function ($input): bool {
                $post = (int) ($input['post_id'] ?? 0);
                return get_post_type($post) === 'post' && current_user_can('edit_post', $post);
            },
            'meta'                => ['show_in_rest' => true],
        ]);
    }

    /**
     * Ask the model for suggestions.
     *
     * @param array{post_id: int, type: 'headlines'|'summaries', title?: string, content: string, regions?: list<int>, primary?: int} $input Input checked against the schema by core.
     * @return list<string>|\WP_Error
     */
    public static function suggest(array $input): array|\WP_Error
    {
        $type = $input['type'];
        $text = self::plain($input['content']);
        if ($text === '') {
            return new \WP_Error('zw_koppen_empty', __('Write the article first.', 'zw-koppen'), ['status' => 400]);
        }

        $title = self::plain($input['title'] ?? '');
        $one   = $type === 'headlines' ? 'kop' : 'samenvatting';
        $place = self::place($input['regions'] ?? [], $input['primary'] ?? 0);
        $lines = [
            sprintf('Schrijf %d verschillende %s voor dit nieuwsbericht.', self::COUNTS[$type], $type === 'headlines' ? 'koppen' : 'samenvattingen'),
            '',
            'Regels:',
            Settings::rules($type),
            "- Elke {$one} noemt een plaats, als locatie en niet als onderwerp als die plaats zelf niets doet. Begin niet elke {$one} met de plaats of met \"In\".",
            $place !== null
                ? "- PLAATS: {$place}. Gebruik deze plaats of streek, of een plaats daarin die in het artikel staat."
                : '- Neem de plaats uit het artikel. Staat er geen plaats in, kies dan de plaats of streek in West-Brabant waar het nieuws het meest over gaat.',
        ];
        array_push($lines, '', $title !== '' ? "KOP: {$title}" : '', 'ARTIKEL:', $text);

        $models = self::MODELS;
        $saved  = (string) get_option(Settings::MODEL, '');
        if (str_contains($saved, ':')) {
            array_unshift($models, explode(':', $saved, 2));
        }

        $answer = wp_ai_client_prompt(implode("\n", $lines))
            ->using_system_instruction(self::SYSTEM)
            ->using_model_preference(...$models)
            ->as_json_response(self::SCHEMA)
            ->generate_text();
        if (is_wp_error($answer)) {
            return $answer;
        }

        $data        = json_decode($answer, true);
        $suggestions = is_array($data) && is_array($data['suggestions'] ?? null) ? $data['suggestions'] : [];
        $suggestions = array_unique(array_filter(array_map(static fn ($s): string => is_string($s) ? trim($s) : '', $suggestions)));
        if ($suggestions === []) {
            return new \WP_Error('zw_koppen_answer', __('The AI model gave no usable suggestions. Try again.', 'zw-koppen'), ['status' => 502]);
        }
        return array_slice(array_values($suggestions), 0, self::COUNTS[$type]);
    }

    /**
     * Block markup or a title as plain text: entities decoded, one line per paragraph, cut at a word.
     *
     * @param string $html Post content or title as the editor has it.
     */
    private static function plain(string $html): string
    {
        $html = (string) preg_replace('#<br\s*/?>|</(?:p|h[1-6]|li|td|th|blockquote|figcaption|div)>#i', "\n", strip_shortcodes($html));
        $text = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace(['/[^\S\n]+/u', '/\s*\n\s*/u'], [' ', "\n"], $text));
        return mb_strlen($text) > self::MAX_TEXT ? (string) preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, self::MAX_TEXT)) : $text;
    }

    /**
     * The Yoast primary region if it is picked, else the first picked region.
     *
     * @param list<int> $regions Region term IDs picked in the editor.
     * @param int       $primary Yoast primary region in the editor, 0 for none.
     */
    private static function place(array $regions, int $primary): ?string
    {
        if ($regions === []) {
            return null;
        }
        $term = get_term(in_array($primary, $regions, true) ? $primary : $regions[0], 'regio');
        return $term instanceof \WP_Term ? html_entity_decode($term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
    }
}
