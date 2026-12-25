<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The run harness on fakes: a full ten-turn conversation, the verdict
 * check, and the spend ledger, before any run costs money.
 */
class SkillsConversationCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.providers.anthropic.key' => 'sk-ant-test']);
        Storage::fake();
        Http::preventStrayRequests();
    }

    public function test_a_run_records_ten_turns_checks_each_verdict_and_prices_every_step(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => "Sealed, so a full refund.\nVERDICT: full AMOUNT: 120.00 METHOD: original"]],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 1000, 'output_tokens' => 100],
        ])]);

        $this->artisan('skills:conversation', ['--arm' => 'B'])->assertSuccessful();

        $file = collect(Storage::files('runs/skills-cost'))->first(fn (string $path) => str_contains($path, 'skills-B-anthropic'));
        $run = json_decode(Storage::get($file), true);
        $ledger = json_decode(Storage::get('runs/skills-cost/ledger.json'), true);

        $this->assertSame(\Composer\InstalledVersions::getPrettyVersion('laravel/ai'), $run['laravel_ai']);
        $this->assertCount(10, $run['turns']);
        $this->assertSame(3891, $run['skill_bytes']);

        // T2 asks about the sealed headphones; T5 and T8 expect other verdicts.
        $this->assertTrue($run['turns'][1]['correct']);
        $this->assertFalse($run['turns'][4]['correct']);
        $this->assertFalse($run['turns'][7]['correct']);
        $this->assertNull($run['turns'][0]['correct']);

        // 1,000 input at $0.10 and 100 output at $0.50 per million, ten steps.
        $this->assertEqualsWithDelta(0.0015, $run['run_usd'], 1e-9);
        $this->assertEqualsWithDelta(0.0015, $ledger['spent_usd'], 1e-9);
        $this->assertCount(10, $ledger['runs']);
    }

    public function test_it_refuses_to_start_once_the_ledger_reaches_the_stop(): void
    {
        Storage::put('runs/skills-cost/ledger.json', json_encode(['spent_usd' => 8.0, 'runs' => []]));

        $this->artisan('skills:conversation', ['--arm' => 'A'])->assertFailed();

        Http::assertNothingSent();
    }

    public function test_it_refuses_a_model_without_a_price(): void
    {
        $this->artisan('skills:conversation', ['--model' => 'claude-opus-5-5'])->assertFailed();

        Http::assertNothingSent();
    }
}
