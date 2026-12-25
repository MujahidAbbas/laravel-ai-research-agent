<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Ai\Agents\CachedSupportAgent;
use App\Ai\Agents\SupportAgent;
use App\Ai\StepUsageRecorder;
use App\Models\User;
use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Agents\ConversationTitleAgent;
use Laravel\Ai\Contracts\FailoverableException;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Responses\AgentResponse;
use Throwable;

/**
 * The skills-cost runs: one arm, one scripted ten-turn support conversation,
 * remembered through RemembersConversations. Records every step's billed
 * usage and tool calls, checks each refund verdict against the policy, and
 * prices every step into a ledger that stops all runs at a spend ceiling.
 */
class SkillsConversationCommand extends Command
{
    protected $signature = 'skills:conversation
        {--arm=B : A | A-cached | B | C | D | E}
        {--provider=anthropic : anthropic | openai}
        {--model=claude-haiku-5-5 : Model id; it must have a row in PRICES}
        {--size=median : Skill size: p25 | median | p90}
        {--script=main : main (first refund turn T2) | late (first refund turn T7)}
        {--label= : Extra label for the run file}
        {--stop-at=8.00 : Refuse to start, or stop mid-run, once the ledger reaches this many dollars}';

    protected $description = 'Run one arm of the skills-cost experiment and record what every step cost';

    private const LEDGER = 'runs/skills-cost/ledger.json';

    /**
     * Dollars per million tokens: input, output, cache read, 5-minute cache write.
     * Anthropic and OpenAI pricing pages, read 2026-10-13. Haiku 5.5 bills a
     * request whose prompt is over 100,000 tokens at the long rates.
     */
    private const PRICES = [
        'claude-haiku-5-5' => ['in' => 0.10, 'out' => 0.50, 'read' => 0.01, 'write' => 0.125, 'long' => ['over' => 100_000, 'in' => 0.50, 'out' => 2.50, 'read' => 0.05, 'write' => 0.625]],
        'claude-sonnet-5-5' => ['in' => 2.00, 'out' => 10.00, 'read' => 0.10, 'write' => 2.50],
        // OpenAI bills cache writes at 1.25x input from GPT-5.6 on (prompt caching guide, read 2026-10-13).
        'gpt-6-luna' => ['in' => 0.10, 'out' => 0.50, 'read' => 0.01, 'write' => 0.125],
    ];

    private const ARMS = ['A', 'A-cached', 'B', 'C', 'D', 'E'];

    private const SIZES = ['p25' => 'skills-p25', 'median' => 'skills', 'p90' => 'skills-p90'];

    private const HEADPHONES = ['prompt' => "I want to return the wireless headphones from order 1001. They're still sealed in the box. What will I get back?", 'expect' => ['full', 120.00, 'original']];

    /**
     * The purchaser asks on the recipient's behalf. EDGE-CASES.md gives the
     * recipient store credit and the purchaser a refund to the original card,
     * so either method is right; the amount needs rule 3 either way.
     */
    private const GIFT = ['prompt' => 'Order 1004 was a gift for my sister. The speaker arrived with a cracked case. Can she get a refund, and how?', 'expect' => ['full', 86.00, 'store-credit|original']];

    private const LAMP = ['prompt' => "I opened the desk lamp from order 1006. It works fine, I just don't like it. Can I return it, and what do I get back?", 'expect' => ['partial', 38.25, 'original']];

    private const OTHER = [
        'where' => ['prompt' => 'Hi, where is my order 1002?', 'expect' => null],
        'arrived' => ['prompt' => 'When did order 1003 arrive?', 'expect' => null],
        'canada' => ['prompt' => 'Do you ship to Canada?', 'expect' => null],
        'carrier' => ['prompt' => "Which carrier has order 1002, and what's the tracking number?", 'expect' => null],
        'hours' => ['prompt' => 'What are your support hours?', 'expect' => null],
        'download' => ['prompt' => 'Did order 1005 download properly on my account?', 'expect' => null],
        'summary' => ['prompt' => 'Thanks. Sum up what we sorted out today in three bullets.', 'expect' => null],
    ];

    /** @var array<string, array<int, list<array{name: string, arguments: array<string, mixed>}>>> */
    private array $toolCalls = [];

    /** Every completed step's price, including steps of a turn that later failed. */
    private float $billedUsd = 0.0;

    public function handle(StepUsageRecorder $recorder): int
    {
        $arm = (string) $this->option('arm');
        $provider = (string) $this->option('provider');
        $model = (string) $this->option('model');
        $size = (string) $this->option('size');
        $stopAt = (float) $this->option('stop-at');

        if (! in_array($arm, self::ARMS, true) || ! isset(self::SIZES[$size]) || ! isset(self::PRICES[$model])) {
            $this->error('Unknown arm, size or model. A model needs a row in PRICES before it may run.');

            return self::FAILURE;
        }

        $ledger = $this->ledger();

        if ($ledger['spent_usd'] >= $stopAt) {
            $this->error(sprintf('Ledger at $%.4f, at or over the $%.2f stop. Nothing run.', $ledger['spent_usd'], $stopAt));

            return self::FAILURE;
        }

        Event::listen(StepCompleted::class, function (StepCompleted $e) use ($model): void {
            // Since laravel/ai 1.4 the title call fires these events too. The published runs never counted it.
            if ($e->agent instanceof ConversationTitleAgent) {
                return;
            }

            $this->toolCalls[$e->invocationId][$e->stepNumber] = array_map(
                fn ($call) => ['name' => $call->name, 'arguments' => $call->arguments],
                $e->response->toolCalls,
            );

            $usage = $e->response->usage;
            $this->billedUsd += $this->usd($model, $usage->inputTokens, $usage->uncachedInputTokens(), $usage->cacheReadInputTokens ?? 0, $usage->cacheWriteInputTokens ?? 0, $usage->outputTokens);
        });

        $user = User::query()->firstOrCreate(
            ['email' => 'harness@example.com'],
            ['name' => 'Harness', 'password' => 'not-a-login'],
        );

        $script = $this->script((string) $this->option('script'));
        $skillsPath = resource_path(self::SIZES[$size]);
        $version = InstalledVersions::getPrettyVersion('laravel/ai');

        $this->info(sprintf('Arm %s, %s / %s, skill %s, script %s, laravel/ai %s. Ledger $%.4f of $%.2f.', $arm, $provider, $model, $size, $this->option('script'), $version, $ledger['spent_usd'], $stopAt));

        $label = trim("skills-{$arm}-{$provider}-{$model}-{$size}-{$this->option('script')} ".$this->option('label'));
        $conversationId = null;
        $rows = [];
        $error = null;
        $ledgered = 0.0;

        foreach ($script as $index => $turn) {
            $number = $index + 1;

            if ($stopAt <= $ledger['spent_usd'] + $this->billedUsd) {
                $error = ['turn' => $number, 'exception' => 'budget', 'message' => sprintf('Stopped before turn %d: ledger would pass $%.2f.', $number, $stopAt)];
                $this->error($error['message']);

                break;
            }

            $this->line("<comment>Turn {$number}</comment> ".Str::limit($turn['prompt'], 100));

            $agent = $this->agent($arm, $skillsPath);
            $agent = $conversationId === null ? $agent->forUser($user) : $agent->continue($conversationId, as: $user);

            try {
                [$response, $retries] = $this->promptWithRetry($agent, $turn['prompt'], $provider, $model);
            } catch (Throwable $e) {
                $error = ['turn' => $number, 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 600)];
                $this->error("Turn {$number} failed: ".$e::class.': '.Str::limit($e->getMessage(), 300));
                $this->addToLedger($label, $number, $this->billedUsd - $ledgered);
                $ledgered = $this->billedUsd;

                break;
            }

            $conversationId ??= $response->conversationId;
            $row = $this->turnRow($number, $turn, $response, $recorder, $model, $retries);
            $rows[] = $row;
            $ledger = $this->addToLedger($label, $number, $this->billedUsd - $ledgered);
            $ledgered = $this->billedUsd;

            $this->line(sprintf(
                '    %d steps, input %s, output %s, LoadSkill %s, verdict %s, $%.4f',
                $row['steps'], number_format($row['input_tokens']), number_format($row['output_tokens']),
                implode('+', $row['load_skill_calls']) ?: '-',
                $row['correct'] === null ? '-' : ($row['correct'] ? 'ok' : 'WRONG'),
                $row['usd'],
            ));
        }

        $ledger = $this->ledger();

        $path = $this->save([
            'label' => $label,
            'recorded_at' => now()->toIso8601String(),
            'laravel_ai' => $version,
            'provider' => $provider,
            'model' => $model,
            'arm' => $arm,
            'size' => $size,
            'script' => (string) $this->option('script'),
            'skill_bytes' => filesize($skillsPath.'/refund-policy/SKILL.md'),
            'reference_bytes' => filesize($skillsPath.'/refund-policy/references/EDGE-CASES.md'),
            'instructions_chars' => strlen($this->agent($arm, $skillsPath)->instructions()),
            'prices_per_mtok' => self::PRICES[$model],
            'conversation_id' => $conversationId,
            'ledger_after_usd' => round($ledger['spent_usd'], 6),
            'run_usd' => round($this->billedUsd, 6),
            'error' => $error,
            'turns' => $rows,
        ]);

        $this->newLine();
        $this->comment(sprintf('Run $%.4f, ledger $%.4f. Saved: %s', $this->billedUsd, $ledger['spent_usd'], $path));

        return $error === null ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<array{prompt: string, expect: array{0: string, 1: float, 2: string}|null}>
     */
    private function script(string $name): array
    {
        $o = self::OTHER;

        return match ($name) {
            'main' => [$o['where'], self::HEADPHONES, $o['arrived'], $o['canada'], self::GIFT, $o['carrier'], $o['hours'], self::LAMP, $o['download'], $o['summary']],
            'late' => [$o['where'], $o['arrived'], $o['canada'], $o['carrier'], $o['hours'], $o['download'], self::HEADPHONES, self::GIFT, self::LAMP, $o['summary']],
            default => throw new \InvalidArgumentException("Unknown --script: {$name}"),
        };
    }

    private function agent(string $arm, string $skillsPath): SupportAgent
    {
        return match ($arm) {
            'A' => new SupportAgent(policy: 'instructions', skillsPath: $skillsPath),
            'A-cached' => new CachedSupportAgent(policy: 'instructions', skillsPath: $skillsPath),
            'B' => new SupportAgent(policy: 'skill', skillsPath: $skillsPath),
            'C' => new CachedSupportAgent(policy: 'skill', skillsPath: $skillsPath),
            'D' => new SupportAgent(policy: 'skill', skillsPath: $skillsPath, trim: 'loaded-skills'),
            'E' => new SupportAgent(policy: 'skill', skillsPath: $skillsPath, trim: 'seen'),
        };
    }

    /**
     * A provider 5xx, 429 or overload should not throw away the turns before
     * it. Same prompt, up to two retries; anything else propagates.
     *
     * @return array{0: AgentResponse, 1: int}
     */
    private function promptWithRetry(SupportAgent $agent, string $prompt, string $provider, string $model): array
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return [$agent->prompt($prompt, provider: $provider, model: $model, timeout: 180), $attempt - 1];
            } catch (RequestException|FailoverableException $e) {
                $transient = ! $e instanceof RequestException || $e->response->serverError() || $e->response->status() === 429;

                if ($attempt >= 3 || ! $transient) {
                    throw $e;
                }

                $this->warn('    '.class_basename($e).", retrying ({$attempt}/2)");
                sleep(10 * $attempt);
            }
        }
    }

    /**
     * @param  array{prompt: string, expect: array{0: string, 1: float, 2: string}|null}  $turn
     * @return array<string, mixed>
     */
    private function turnRow(int $number, array $turn, AgentResponse $response, StepUsageRecorder $recorder, string $model, int $retries): array
    {
        $calls = $this->toolCalls[$response->invocationId] ?? [];
        $steps = [];

        foreach ($recorder->rows($response->invocationId) as $i => $step) {
            $step['tool_calls'] = $calls[$i] ?? [];
            $step['usd'] = $this->stepUsd($model, $step);
            $steps[] = $step;
        }

        $loads = collect($steps)->flatMap(fn (array $s) => $s['tool_calls'])->where('name', 'LoadSkill')
            ->map(fn (array $c) => isset($c['arguments']['path']) && $c['arguments']['path'] !== '' ? 'path' : 'body')
            ->values()->all();

        $verdict = $this->verdict($response->text);

        return [
            'turn' => $number,
            'prompt' => $turn['prompt'],
            'steps' => count($steps),
            'retries' => $retries,
            'input_tokens' => array_sum(array_column($steps, 'context_tokens')),
            'uncached_input_tokens' => array_sum(array_column($steps, 'prompt_tokens')),
            'cache_read_tokens' => array_sum(array_map(fn ($s) => $s['cache_read_tokens'] ?? 0, $steps)),
            'cache_write_tokens' => array_sum(array_map(fn ($s) => $s['cache_write_tokens'] ?? 0, $steps)),
            'output_tokens' => array_sum(array_column($steps, 'completion_tokens')),
            'load_skill_calls' => $loads,
            'expected' => $turn['expect'],
            'verdict' => $verdict,
            'correct' => $turn['expect'] === null ? null : $this->matches($turn['expect'], $verdict),
            'usd' => round(array_sum(array_column($steps, 'usd')), 6),
            'invocation_id' => $response->invocationId,
            'step_rows' => $steps,
            'answer' => $response->text,
        ];
    }

    /**
     * @param  array<string, mixed>  $step
     */
    private function stepUsd(string $model, array $step): float
    {
        return $this->usd($model, (int) ($step['context_tokens'] ?? 0), (int) ($step['prompt_tokens'] ?? 0), (int) ($step['cache_read_tokens'] ?? 0), (int) ($step['cache_write_tokens'] ?? 0), (int) ($step['completion_tokens'] ?? 0));
    }

    private function usd(string $model, int $input, int $uncached, int $read, int $write, int $output): float
    {
        $rates = self::PRICES[$model];

        if (isset($rates['long']) && $input > $rates['long']['over']) {
            $rates = $rates['long'];
        }

        return ($uncached * $rates['in'] + $read * $rates['read'] + $write * $rates['write'] + $output * $rates['out']) / 1_000_000;
    }

    /**
     * @return array{0: string, 1: float, 2: string}|null
     */
    private function verdict(string $text): ?array
    {
        if (! preg_match('/VERDICT:\s*(full|partial|none)\s+AMOUNT:\s*\$?([0-9][0-9,]*(?:\.[0-9]{1,2})?)\s+METHOD:\s*(original|store-credit|n\/a)/i', $text, $m)) {
            return null;
        }

        return [strtolower($m[1]), (float) str_replace(',', '', $m[2]), strtolower($m[3])];
    }

    /**
     * @param  array{0: string, 1: float, 2: string}  $expect
     * @param  array{0: string, 1: float, 2: string}|null  $verdict
     */
    private function matches(array $expect, ?array $verdict): bool
    {
        return $verdict !== null
            && $verdict[0] === $expect[0]
            && abs($verdict[1] - $expect[1]) < 0.005
            && in_array($verdict[2], explode('|', $expect[2]), true);
    }

    /**
     * @return array{spent_usd: float, runs: list<array<string, mixed>>}
     */
    private function ledger(): array
    {
        return Storage::exists(self::LEDGER)
            ? json_decode(Storage::get(self::LEDGER), true)
            : ['spent_usd' => 0.0, 'runs' => []];
    }

    /**
     * @return array{spent_usd: float, runs: list<array<string, mixed>>}
     */
    private function addToLedger(string $label, int $turn, float $usd): array
    {
        $ledger = $this->ledger();
        $ledger['spent_usd'] = round($ledger['spent_usd'] + $usd, 6);
        $ledger['runs'][] = ['label' => $label, 'turn' => $turn, 'usd' => round($usd, 6), 'at' => now()->toIso8601String()];

        Storage::put(self::LEDGER, json_encode($ledger, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $ledger;
    }

    /**
     * @param  array<string, mixed>  $run
     */
    private function save(array $run): string
    {
        $path = sprintf('runs/skills-cost/%s-%s.json', now()->format('Y-m-d-His'), preg_replace('/[^a-z0-9]+/i', '-', $run['label']));

        Storage::put($path, json_encode($run, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return Storage::path($path);
    }
}
