<?php

namespace Tests\Feature;

use App\Ai\Agents\CachedSupportAgent;
use App\Ai\Agents\SupportAgent;
use App\Ai\Middleware\StubLoadedSkills;
use App\Ai\Tools\LookupOrder;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Promptable;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Laravel\Ai\Skills\Skill;
use Tests\TestCase;

/**
 * The arms of the skills-cost runs, checked against the real Anthropic
 * request mapping with HTTP faked: each arm sends what the post says it
 * sends, before any paid run measures what that costs.
 */
class SkillsCostArmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.providers.anthropic.key' => 'sk-ant-test']);
        Http::preventStrayRequests();
    }

    public function test_arm_a_sends_the_policy_and_the_reference_in_the_system_prompt_and_no_load_skill_tool(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()->push($this->text('Hi.'))]);

        (new SupportAgent(policy: 'instructions'))->prompt('Hello', provider: 'anthropic', model: 'claude-haiku-5-5');

        $body = $this->sent()[0];

        $this->assertSame(['LookupOrder'], array_column($body['tools'], 'name'));
        $this->assertStringContainsString('# Refund policy', $this->system($body));
        $this->assertStringContainsString('## Gift orders', $this->system($body));
    }

    public function test_arm_b_sends_the_catalog_and_none_of_the_policy(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()->push($this->text('Hi.'))]);

        (new SupportAgent(policy: 'skill'))->prompt('Hello', provider: 'anthropic', model: 'claude-haiku-5-5');

        $body = $this->sent()[0];
        $loadSkill = collect($body['tools'])->firstWhere('name', 'LoadSkill');

        $this->assertSame(['LookupOrder', 'LoadSkill'], array_column($body['tools'], 'name'));
        $this->assertStringContainsString('- refund-policy: Use when a customer asks for a refund', $loadSkill['description']);
        $this->assertSame(['refund-policy'], $loadSkill['input_schema']['properties']['name']['enum']);
        $this->assertStringNotContainsString('# Refund policy', $this->system($body));
    }

    public function test_a_loaded_skill_arrives_whole_with_its_reference_listed(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->toolUse('toolu_1', 'LoadSkill', ['name' => 'refund-policy']))
            ->push($this->text('Done.'))]);

        (new SupportAgent(policy: 'skill'))->prompt('Refund for 1001?', provider: 'anthropic', model: 'claude-haiku-5-5');

        $result = $this->toolResults($this->sent()[1])['toolu_1'];

        $this->assertStringStartsWith('<skill_content name="refund-policy">', $result);
        $this->assertStringContainsString("<skill_resources>\nreferences/EDGE-CASES.md\n</skill_resources>", $result);
    }

    public function test_the_cached_arms_put_breakpoints_on_tools_instructions_and_the_whole_request(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()->push($this->text('Hi.'))->push($this->text('Hi.'))]);

        (new CachedSupportAgent(policy: 'instructions'))->prompt('Hello', provider: 'anthropic', model: 'claude-haiku-5-5');
        (new CachedSupportAgent(policy: 'skill'))->prompt('Hello', provider: 'anthropic', model: 'claude-haiku-5-5');

        foreach ($this->sent() as $body) {
            $this->assertSame(['type' => 'ephemeral'], $body['cache_control']);
            $this->assertArrayHasKey('cache_control', end($body['tools']));
            $this->assertArrayHasKey('cache_control', end($body['system']));
        }
    }

    public function test_arm_d_stubs_skills_loaded_in_earlier_turns_and_sends_this_turns_load_whole(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->toolUse('toolu_now', 'LoadSkill', ['name' => 'refund-policy']))
            ->push($this->text('Partial refund.'))]);

        (new RememberedSkillAgent)->prompt('And the lamp from 1006?', provider: 'anthropic', model: 'claude-haiku-5-5');

        [$step1, $step2] = $this->sent();

        // The earlier turn's skill is a stub on every step; its order lookup is untouched.
        foreach ([$step1, $step2] as $body) {
            $results = $this->toolResults($body);
            $this->assertStringStartsWith('[cleared from context]', $results['toolu_old_skill']);
            $this->assertSame('{"order_id":"1001"}', $results['toolu_old_lookup']);
        }

        // This turn's load reaches the step that applies it whole.
        $this->assertStringContainsString('REFUND BODY', $this->toolResults($step2)['toolu_now']);

        // Every call is still sent, so every tool_result answers a tool_use.
        $this->assertSame(['toolu_old_skill', 'toolu_old_lookup', 'toolu_now'], $this->toolUseIds($step2));
    }

    /** @return list<array<string, mixed>> */
    private function sent(): array
    {
        return Http::recorded()->map(fn (array $pair) => json_decode(json_encode($pair[0]->data()), true))->values()->all();
    }

    /** @param array<string, mixed> $body */
    private function system(array $body): string
    {
        return is_array($body['system']) ? implode("\n", array_column($body['system'], 'text')) : (string) $body['system'];
    }

    /** @return array<string, mixed> */
    private function text(string $text): array
    {
        return [
            'id' => 'msg_'.md5($text.microtime()), 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => $text]],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function toolUse(string $id, string $name, array $input): array
    {
        return [
            'id' => "msg_{$id}", 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $input]],
            'stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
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
            ->mapWithKeys(fn (array $block) => [$block['tool_use_id'] => is_array($block['content']) ? implode('', array_column($block['content'], 'text')) : $block['content']])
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

/**
 * A remembered conversation whose earlier turn loaded the skill and looked
 * up an order, with StubLoadedSkills as its only middleware.
 */
final class RememberedSkillAgent implements Agent, Conversational, HasMiddleware, HasSkills, HasTools
{
    use Promptable;

    public function instructions(): string
    {
        return 'Answer refund questions.';
    }

    public function messages(): iterable
    {
        return [
            new UserMessage('Refund for 1001?'),
            new AssistantMessage('', collect([new ToolCall('toolu_old_skill', 'LoadSkill', ['name' => 'refund-policy'])])),
            new ToolResultMessage(collect([new ToolResult('toolu_old_skill', 'LoadSkill', ['name' => 'refund-policy'], "<skill_content name=\"refund-policy\">\nREFUND BODY\n</skill_content>")])),
            new AssistantMessage('', collect([new ToolCall('toolu_old_lookup', 'LookupOrder', ['order_id' => '1001'])])),
            new ToolResultMessage(collect([new ToolResult('toolu_old_lookup', 'LookupOrder', ['order_id' => '1001'], '{"order_id":"1001"}')])),
            new AssistantMessage('Full refund. VERDICT: full AMOUNT: 120.00 METHOD: original'),
        ];
    }

    public function skills(): iterable
    {
        return [new Skill('refund-policy', 'Use for refunds.', 'REFUND BODY')];
    }

    public function tools(): iterable
    {
        return [new LookupOrder];
    }

    public function middleware(): array
    {
        return [new StubLoadedSkills];
    }

    public function maxSteps(): int
    {
        return 3;
    }
}
