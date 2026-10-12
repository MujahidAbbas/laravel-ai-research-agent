<?php

namespace Tests\Feature;

use App\Ai\Middleware\StubSeenToolResults;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

/**
 * The in-run lever from the context-hygiene post, proven on laravel/ai 1.2
 * against the real Anthropic gateway mapping with the HTTP layer faked:
 * two tool calls, then an answer, so step three is the first step that
 * carries a result the model has already read.
 */
class StubSeenToolResultsTest extends TestCase
{
    public function test_each_step_sends_the_newest_result_whole_and_stubs_the_ones_already_read(): void
    {
        config(['ai.providers.anthropic.key' => 'sk-ant-test']);

        Http::preventStrayRequests();
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->toolUse('toolu_a', 'https://example.com/a'))
            ->push($this->toolUse('toolu_b', 'https://example.com/b'))
            ->push([
                'id' => 'msg_3',
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'claude-sonnet-4-6',
                'content' => [['type' => 'text', 'text' => 'Both pages compared.']],
                'stop_reason' => 'end_turn',
                'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
            ]),
        ]);

        $response = (new StepTrimmedAgent)->prompt('Compare example.com/a with example.com/b', provider: 'anthropic');

        $sent = Http::recorded()->map(fn (array $pair) => $pair[0]->data())->values();

        $this->assertCount(3, $sent);

        // Step two: a's result arrives and has not been read yet, so it goes whole.
        $this->assertSame(['toolu_a' => FakeScrape::page('https://example.com/a')], $this->toolResults($sent[1]));

        // Step three: the model read a at step two, so a is a stub; b is new, so it goes whole.
        $step3 = $this->toolResults($sent[2]);
        $this->assertStringStartsWith('[cleared from context] FakeScrape ran at an earlier step.', $step3['toolu_a']);
        $this->assertSame(FakeScrape::page('https://example.com/b'), $step3['toolu_b']);

        // Both calls are still sent, so every tool_result still answers a tool_use.
        $this->assertSame(['toolu_a', 'toolu_b'], $this->toolUseIds($sent[2]));

        // The middleware trims what a step sends, not what the run keeps.
        $this->assertSame(FakeScrape::page('https://example.com/a'), $response->steps[0]->toolResults[0]->result);
        $this->assertSame('Both pages compared.', $response->text);
    }

    /**
     * @return array<string, mixed>
     */
    private function toolUse(string $id, string $url): array
    {
        return [
            'id' => "msg_{$id}",
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-sonnet-4-6',
            'content' => [['type' => 'tool_use', 'id' => $id, 'name' => 'FakeScrape', 'input' => ['url' => $url]]],
            'stop_reason' => 'tool_use',
            'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, string>
     */
    private function toolResults(array $body): array
    {
        return collect($body['messages'])
            ->flatMap(fn (array $message) => is_array($message['content']) ? $message['content'] : [])
            ->where('type', 'tool_result')
            ->mapWithKeys(fn (array $block) => [$block['tool_use_id'] => $block['content']])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<string>
     */
    private function toolUseIds(array $body): array
    {
        return collect($body['messages'])
            ->flatMap(fn (array $message) => is_array($message['content']) ? $message['content'] : [])
            ->where('type', 'tool_use')
            ->pluck('id')
            ->values()
            ->all();
    }
}

// One tool defaults to round(1 * 1.5) = 2 steps; the test needs a third.
#[MaxSteps(3)]
final class StepTrimmedAgent implements Agent, HasMiddleware, HasTools
{
    use Promptable;

    public function instructions(): string
    {
        return 'Scrape both pages, then compare them.';
    }

    public function tools(): iterable
    {
        return [new FakeScrape];
    }

    public function middleware(): array
    {
        return [new StubSeenToolResults];
    }
}

final class FakeScrape implements Tool
{
    public static function page(string $url): string
    {
        return str_repeat("Body of {$url}. ", 5000);
    }

    public function description(): string
    {
        return 'Scrape a page and return its text.';
    }

    public function handle(Request $request): string
    {
        return self::page((string) $request->string('url'));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['url' => $schema->string()->required()];
    }
}
