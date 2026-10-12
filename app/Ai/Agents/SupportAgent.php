<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Middleware\StubLoadedSkills;
use App\Ai\Middleware\StubSeenToolResults;
use App\Ai\Tools\LookupOrder;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Laravel\Ai\Skills\Skill;

/**
 * The support agent from the skills-cost post. One class covers the arms:
 * the refund policy either sits in instructions() (arm A) or is a skill the
 * agent loads on demand (arms B to E). With the policy in instructions,
 * skills() returns nothing, so LoadSkill::mergeInto() adds no tool and no
 * catalog. Arm A's instructions carry SKILL.md's body and the reference
 * file verbatim, which is what the agent had before the move to skills.
 */
class SupportAgent implements Agent, Conversational, HasMiddleware, HasProviderOptions, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * @param  'skill'|'instructions'  $policy
     * @param  'none'|'loaded-skills'|'seen'  $trim
     */
    public function __construct(
        public string $policy = 'skill',
        public string $skillsPath = '',
        public string $trim = 'none',
        public bool $cache = false,
    ) {
        $this->skillsPath = $skillsPath ?: resource_path('skills');
    }

    public function instructions(): string
    {
        $base = <<<'TXT'
            You are the customer support agent for Larkspur, an online store that sells audio, home, kitchen and wearable goods, plus a few digital products.

            Store facts:
            - We ship to the United States, Canada and the United Kingdom.
            - Support hours are Monday to Friday, 9:00 to 18:00 Eastern Time. This chat is open around the clock.
            - Standard delivery takes 3 to 5 business days in the US and 7 to 10 business days abroad.

            How to work:
            - For anything about a specific order, call LookupOrder with the order number. Never guess an order's details.
            - Keep replies short: two to five sentences unless the customer asks for more.
            - Do not invent policies. If you are not sure what applies, say so and offer a human agent.

            When a reply decides a refund or a return, end it with exactly one line in this format, and nothing after it:
            VERDICT: <full|partial|none> AMOUNT: <amount in dollars, two decimals> METHOD: <original|store-credit|n/a>
            TXT;

        if ($this->policy !== 'instructions') {
            return $base;
        }

        return $base."\n\n".$this->policyText();
    }

    /**
     * The skill's body, as LoadSkill would return it without the wrapper,
     * followed by the bundled reference file.
     */
    public function policyText(): string
    {
        $directory = $this->skillsPath.'/refund-policy';

        return Skill::fromDirectory($directory)->instructions
            ."\n\nThe file references/EDGE-CASES.md follows.\n\n"
            .trim((string) file_get_contents($directory.'/references/EDGE-CASES.md'));
    }

    public function skills(): iterable
    {
        return $this->policy === 'skill' ? [$this->skillsPath] : [];
    }

    public function tools(): iterable
    {
        return [new LookupOrder];
    }

    public function middleware(): array
    {
        return match ($this->trim) {
            'loaded-skills' => [new StubLoadedSkills],
            'seen' => [new StubSeenToolResults],
            default => [],
        };
    }

    /**
     * The default budget is round(tools x 1.5): 2 steps with the policy in
     * instructions, 3 with LoadSkill. A turn that loads the skill, reads the
     * reference and looks up the order needs 4, so every arm gets the same 6.
     */
    public function maxSteps(): int
    {
        return 6;
    }

    public function providerOptions(Lab|string $provider): array
    {
        $provider = is_string($provider) ? Lab::tryFrom($provider) : $provider;

        // Anthropic's advancing breakpoint, on top of the class attributes in
        // CachedSupportAgent. OpenAI caches prefixes without being asked.
        return $this->cache && $provider === Lab::Anthropic
            ? ['cache_control' => ['type' => 'ephemeral']]
            : [];
    }
}
