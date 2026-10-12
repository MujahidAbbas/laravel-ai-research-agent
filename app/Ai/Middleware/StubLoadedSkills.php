<?php

declare(strict_types=1);

namespace App\Ai\Middleware;

use Closure;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\ToolResult;

/**
 * Keep the LoadSkill call, drop the skill it returned, for every turn
 * before the current one.
 *
 * RemembersConversations replays each stored tool result on every later
 * turn, so a skill loaded once rides along for the rest of the
 * conversation. This stubs those payloads on every step. The current turn
 * is everything after the last user message, which is the prompt the SDK
 * appends last, so a skill loaded in this turn reaches the steps that
 * apply it whole. Other tools' results are untouched.
 */
final class StubLoadedSkills
{
    public function handle(PendingStep $step, Closure $next): StepResult
    {
        $messages = $step->messages;
        $currentTurn = array_key_last(array_filter($messages, fn ($message) => $message instanceof UserMessage));

        foreach ($messages as $i => $message) {
            if ($i < $currentTurn && $message instanceof ToolResultMessage) {
                $messages[$i] = new ToolResultMessage(
                    $message->toolResults->map(fn (ToolResult $result) => $result->name === 'LoadSkill' ? new ToolResult(
                        id: $result->id,
                        name: $result->name,
                        arguments: $result->arguments,
                        result: '[cleared from context] This skill was loaded in an earlier turn. Load it again if you need it.',
                        resultId: $result->resultId,
                        denied: $result->denied,
                        failed: $result->failed,
                    ) : $result)
                );
            }
        }

        return $next($step->withMessages($messages));
    }
}
