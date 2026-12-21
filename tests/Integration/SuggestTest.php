<?php
/**
 * The suggest ability, run the way the editor runs it, with the OpenAI API faked.
 *
 * @package ZW_Koppen
 */

declare(strict_types=1);

namespace ZWKoppen\Tests\Integration;

final class SuggestTest extends \WP_UnitTestCase
{
    private int $post;

    /** @var list<array<string, mixed>> Bodies sent to the Responses API. */
    private array $requests = [];

    /** @var string|array<string, mixed> Reply of the Responses API. A string is the answer text. */
    private string|array $reply = '{"suggestions":["Brand verwoest garage in Putte"]}';

    public function set_up(): void
    {
        parent::set_up();
        add_filter('pre_http_request', [$this, 'interceptOpenAi'], 10, 3);
        $author     = self::factory()->user->create(['role' => 'author']);
        $this->post = self::factory()->post->create(['post_author' => $author]);
        wp_set_current_user($author);
    }

    public function test_headlines(): void
    {
        $putte = self::factory()->term->create(['taxonomy' => 'regio', 'name' => 'Putte']);
        $this->reply = '{"suggestions":[" Kop een ","Kop twee","Kop een","","Kop drie","Kop vier","Kop vijf","Kop zes"]}';

        $response = $this->ask(['title' => 'Oude kop', 'regions' => [$putte]]);

        $this->assertSame(['Kop een', 'Kop twee', 'Kop drie', 'Kop vier', 'Kop vijf'], $response->get_data());
        $this->assertStringContainsString('Schrijf 5 verschillende koppen', $this->prompt());
        $this->assertStringContainsString('- Hooguit 100 tekens.', $this->prompt());
        $this->assertStringContainsString('PLAATS: Putte.', $this->prompt());
        $this->assertStringContainsString("KOP: Oude kop\nARTIKEL:\nKaas & wijn\nTweede alinea\nPutte\nWouw", $this->prompt());
        $this->assertSame('gpt-6.2-sol', $this->requests[0]['model']);
        $this->assertSame('json_schema', $this->requests[0]['text']['format']['type']);
    }

    /**
     * @return array<string, array{list<string>, string, string}>
     */
    public static function places(): array
    {
        return [
            'no region'               => [[], 'Wouw', 'Neem de plaats uit het artikel.'],
            'primary region picked'   => [['Wouw', 'Roosendaal'], 'Roosendaal', 'PLAATS: Roosendaal.'],
            'primary region unpicked' => [['Wouw', 'Putte'], 'Roosendaal', 'PLAATS: Wouw.'],
        ];
    }

    /**
     * @dataProvider places
     * @param list<string> $picked  Regions picked in the editor.
     * @param string       $primary Yoast primary region, picked or not.
     */
    public function test_place(array $picked, string $primary, string $expected): void
    {
        $ids = [];
        foreach (array_unique([...$picked, $primary]) as $name) {
            $ids[$name] = self::factory()->term->create(['taxonomy' => 'regio', 'name' => $name]);
        }

        $this->ask(['regions' => array_map(static fn (string $name): int => $ids[$name], $picked), 'primary' => $ids[$primary]]);

        $this->assertStringContainsString($expected, $this->prompt());
    }

    public function test_summaries_with_saved_model_and_rules(): void
    {
        update_option('zw_koppen_model', 'openai:gpt-4.1');
        update_option('zw_koppen_summary_rules', '- Eigen regel.');
        $this->reply = '{"suggestions":["Een","Twee","Drie","Vier"]}';

        $this->assertSame(['Een', 'Twee', 'Drie'], $this->ask(['type' => 'summaries'])->get_data());
        $this->assertStringContainsString("Schrijf 3 verschillende samenvattingen voor dit nieuwsbericht.\n\nRegels:\n- Eigen regel.\n", $this->prompt());
        $this->assertStringContainsString('- Elke samenvatting noemt een plaats', $this->prompt());
        $this->assertSame('gpt-4.1', $this->requests[0]['model']);
    }

    /**
     * @return array<string, array{string|array<string, mixed>, string, int}>
     */
    public static function failures(): array
    {
        return [
            'no JSON'         => ['Hier zijn vijf koppen', '<p>Tekst</p>', 502],
            'empty list'      => ['{"suggestions":[" "]}', '<p>Tekst</p>', 502],
            'rate limit'      => [self::json(429, ['error' => ['message' => 'Rate limit']]), '<p>Tekst</p>', 429],
            'no article text' => ['{"suggestions":["Kop"]}', '<!-- wp:paragraph --><p> </p><!-- /wp:paragraph -->', 400],
        ];
    }

    /**
     * @dataProvider failures
     * @param string|array<string, mixed> $reply
     */
    public function test_failure(string|array $reply, string $content, int $status): void
    {
        $this->reply = $reply;

        $this->assertSame($status, $this->ask(['content' => $content])->get_status());
    }

    public function test_denied_for_other_authors_post_and_for_page(): void
    {
        $editor = self::factory()->user->create(['role' => 'editor']);
        $page   = self::factory()->post->create(['post_type' => 'page', 'post_author' => $editor]);
        wp_set_current_user(self::factory()->user->create(['role' => 'author']));
        $this->assertSame(403, $this->ask([])->get_status());

        wp_set_current_user($editor);
        $this->assertSame(403, $this->ask(['post_id' => $page])->get_status());
        $this->assertSame([], $this->requests);
    }

    /**
     * @param array<string, mixed> $input Overrides of a headline request for the test post.
     */
    private function ask(array $input): \WP_REST_Response
    {
        $request = new \WP_REST_Request('POST', '/wp-abilities/v1/abilities/zw-koppen/suggest/run');
        $request->set_header('Content-Type', 'application/json');
        $request->set_body((string) wp_json_encode(['input' => $input + [
            'post_id' => $this->post,
            'type'    => 'headlines',
            'content' => '<!-- wp:paragraph --><p>Kaas &amp; wijn</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Tweede alinea</p><!-- /wp:paragraph --><table><tr><td>Putte</td><td>Wouw</td></tr></table>',
        ]]));
        return rest_do_request($request);
    }

    /**
     * @param false|array<string, mixed>|\WP_Error $pre
     * @param array<string, mixed>                 $args
     * @return false|array<string, mixed>|\WP_Error
     */
    public function interceptOpenAi($pre, array $args, string $url)
    {
        if ($url === 'https://api.openai.com/v1/models') {
            return self::json(200, ['data' => [['id' => 'gpt-6.2-sol'], ['id' => 'gpt-4.1']]]);
        }
        if ($url !== 'https://api.openai.com/v1/responses') {
            return $pre;
        }
        $this->requests[] = (array) json_decode((string) $args['body'], true);
        return is_string($this->reply) ? self::json(200, ['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $this->reply]]]]]) : $this->reply;
    }

    private function prompt(): string
    {
        return (string) $this->requests[0]['input'][0]['content'][0]['text'];
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private static function json(int $code, array $body): array
    {
        return ['response' => ['code' => $code, 'message' => ''], 'headers' => ['content-type' => 'application/json'], 'body' => (string) wp_json_encode($body), 'cookies' => []];
    }
}
