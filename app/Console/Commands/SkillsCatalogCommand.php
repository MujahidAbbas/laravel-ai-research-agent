<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Ai\Agents\SupportAgent;
use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Skills\Skill;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\Request;

/**
 * H0 of the skills-cost post: what the LoadSkill catalog adds to every
 * step before any skill is loaded. Captures the exact request body the
 * Anthropic gateway builds (HTTP faked), then sends it to Anthropic's
 * count_tokens endpoint, which is free and generates nothing.
 */
class SkillsCatalogCommand extends Command
{
    protected $signature = 'skills:catalog {--model=claude-haiku-5-5}';

    protected $description = 'Count the tokens the LoadSkill catalog adds per step, at 1, 5 and 20 skills';

    /**
     * Support-desk skills a real agent might carry next to refund-policy.
     * Descriptions sit near the median of 136 real SKILL.md files (188
     * characters; refund-policy's is 168).
     */
    private const OTHERS = [
        'shipping-delays' => 'Use when a customer asks why an order is late, where a parcel is, or when it will arrive. Covers carrier delays, lost parcels, reshipping and tracking numbers.',
        'warranty-claims' => 'Use when an item stopped working after the refund window and the customer needs the manufacturer warranty. Covers proof of purchase, claim steps and repair times.',
        'order-cancellation' => 'Use when a customer wants to cancel an order before it ships, or asks whether it is too late to cancel. Covers cancellation windows and partial cancellations.',
        'address-changes' => 'Use when a customer needs to change the delivery address or recipient on an order. Covers what can change before and after dispatch, and carrier redirects.',
        'payment-failures' => 'Use when a payment was declined, charged twice, or is pending. Covers card declines, authorisation holds, duplicate charges and when to escalate to billing.',
        'gift-cards' => 'Use when a customer asks about buying, redeeming or checking the balance of a gift card. Covers expiry, lost codes, partial payments and gift-card refunds.',
        'loyalty-points' => 'Use when a customer asks how many points they have, why points are missing, or how to spend them. Covers earning rules, expiry and points on returned items.',
        'product-compatibility' => 'Use when a customer asks whether a product works with their device, outlet or another product. Covers Bluetooth versions, voltages, apps and accessory fit.',
        'size-guides' => 'Use when a customer asks which size to order for shoes, apparel or wearable straps. Covers size charts, fit notes by brand and exchanges for a different size.',
        'account-access' => 'Use when a customer cannot log in, did not get a reset email, or thinks their account was used by someone else. Covers resets, two-factor and account locks.',
        'subscription-changes' => 'Use when a customer wants to pause, skip, change or cancel a subscription box. Covers billing dates, skipped boxes, plan changes and cancellation timing.',
        'bulk-orders' => 'Use when a customer wants to buy ten or more of an item, asks for a quote, or orders for a company. Covers bulk pricing, lead times and invoicing.',
        'price-matching' => 'Use when a customer saw a lower price on our site or elsewhere and asks us to match it. Covers our price adjustment window and what we do not match.',
        'international-customs' => 'Use when a customer outside the US asks about customs duties, import taxes or held parcels. Covers who pays duties, customs forms and parcels held at the border.',
        'pre-orders' => 'Use when a customer asks about a pre-order: when it ships, whether they were charged, or how to cancel it. Covers release dates, charge timing and delays.',
        'data-requests' => 'Use when a customer asks for a copy of their data, wants their account deleted, or asks how their data is used. Covers privacy requests and their deadlines.',
        'product-safety' => 'Use when a customer reports an item that overheated, sparked, smoked or caused an injury. Covers stopping use, the safety team and what to collect from the customer.',
        'order-status' => 'Use when a customer asks whether their order was received, paid, packed or shipped. Covers order states, confirmation emails and processing times.',
        'accessibility' => 'Use when a customer asks for help in an accessible format, needs larger print instructions, or reports a problem using the site with assistive technology.',
    ];

    public function handle(): int
    {
        $model = (string) $this->option('model');
        $refund = Skill::fromDirectory(resource_path('skills/refund-policy'));

        $configs = [
            'no skills (arm A without the policy)' => [],
            '1 skill (arm B)' => [$refund],
            '5 skills, median descriptions' => [$refund, ...$this->others(4)],
            '20 skills, median descriptions' => [$refund, ...$this->others(19)],
        ];

        $rows = [];
        $baseline = null;

        foreach ($configs as $label => $skills) {
            $body = $this->capture($skills);
            $tokens = $this->countTokens($model, $body);
            $baseline ??= $tokens;
            $loadSkill = collect($body['tools'])->firstWhere('name', 'LoadSkill');

            $rows[] = [
                'config' => $label,
                'skills' => count($skills),
                'request_tokens' => $tokens,
                'catalog_tokens' => $tokens - $baseline,
                'load_skill_description_chars' => $loadSkill === null ? 0 : strlen($loadSkill['description']),
            ];
        }

        $content = [
            'skill_body_as_loaded' => (new LoadSkill([$refund]))->handle(new Request(['name' => 'refund-policy'])),
            'reference_file' => (string) file_get_contents(resource_path('skills/refund-policy/references/EDGE-CASES.md')),
            'arm_a_policy_in_instructions' => (new SupportAgent(policy: 'instructions'))->policyText(),
        ];

        $sizes = [];
        $empty = $this->countTokens($model, ['messages' => [['role' => 'user', 'content' => '.']]]);

        foreach ($content as $label => $text) {
            $sizes[$label] = [
                'chars' => strlen($text),
                'tokens' => $this->countTokens($model, ['messages' => [['role' => 'user', 'content' => $text]]]) - $empty,
            ];
        }

        $this->table(['Config', 'Skills', 'Request tokens', 'Catalog adds per step', 'Description chars'], array_map(fn ($r) => array_values($r), $rows));
        $this->table(['Content', 'Chars', 'Tokens'], array_map(fn ($k, $v) => [$k, $v['chars'], $v['tokens']], array_keys($sizes), $sizes));

        $path = sprintf('runs/skills-cost/%s-catalog-%s.json', now()->format('Y-m-d-His'), $model);
        Storage::put($path, json_encode([
            'recorded_at' => now()->toIso8601String(),
            'laravel_ai' => InstalledVersions::getPrettyVersion('laravel/ai'),
            'model' => $model,
            'method' => 'Request body captured from the Anthropic gateway with HTTP faked, then counted by POST /v1/messages/count_tokens (free). Each config is one first-step request: instructions, tools, and the prompt "Hello".',
            'catalog' => $rows,
            'content_tokens' => $sizes,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->comment('Saved: '.Storage::path($path));

        return self::SUCCESS;
    }

    /**
     * The first-step request body the Anthropic gateway builds for the support
     * agent with these skills and no policy in its instructions.
     *
     * @param  list<Skill>  $skills
     * @return array<string, mixed>
     */
    private function capture(array $skills): array
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'id' => 'msg_capture', 'type' => 'message', 'role' => 'assistant', 'model' => 'capture',
            'content' => [['type' => 'text', 'text' => 'ok']], 'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => 0, 'output_tokens' => 0],
        ])]);

        $agent = new class($skills) extends SupportAgent
        {
            /** @param list<Skill> $catalog */
            public function __construct(private array $catalog)
            {
                parent::__construct(policy: 'skill');
            }

            public function skills(): iterable
            {
                return $this->catalog;
            }
        };

        $agent->prompt('Hello', provider: 'anthropic', model: (string) $this->option('model'));

        $body = json_decode(json_encode(Http::recorded()->last()[0]->data()), true);

        Http::swap(new Factory);

        return $body;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function countTokens(string $model, array $body): int
    {
        $request = array_filter([
            'model' => $model,
            'system' => $body['system'] ?? null,
            'tools' => $body['tools'] ?? null,
            'messages' => $body['messages'],
        ]);

        return (int) (new Factory)
            ->withHeaders([
                'x-api-key' => config('ai.providers.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->post(rtrim(config('ai.providers.anthropic.url'), '/').'/messages/count_tokens', $request)
            ->throw()
            ->json('input_tokens');
    }

    /**
     * @return list<Skill>
     */
    private function others(int $count): array
    {
        return collect(self::OTHERS)
            ->take($count)
            ->map(fn (string $description, string $name) => new Skill($name, $description, 'Instructions for '.$name.'.'))
            ->values()
            ->all();
    }
}
