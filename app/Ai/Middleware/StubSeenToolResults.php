<?php

declare(strict_types=1);

namespace App\Ai\Middleware;

use Closure;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\ToolResult;

/**
 * Inside one run, replace the body of every tool result the model has
 * already read with a one-line stub, and send the newest result whole.
 *
 * laravel/ai 1.x runs agent middleware on every generation step and builds
 * each step from the run's full message list, so this trims what each step
 * sends without touching what the run returns or the store keeps. The call
 * stays (same id, name and arguments), so the tool_use pairing survives.
 *
 * This is StubStaleToolResults with steps for turns. That policy counts
 * turns by user messages, and none falls between steps, so it stubs
 * nothing inside the run in progress.
 */
final class StubSeenToolResults
{
    public function handle(PendingStep $step, Closure $next): StepResult
    {
        $messages = $step->messages;
        $newest = array_key_last(array_filter($messages, fn ($message) => $message instanceof ToolResultMessage));

        foreach ($messages as $i => $message) {
            if ($message instanceof ToolResultMessage && $i !== $newest) {
                $messages[$i] = new ToolResultMessage(
                    $message->toolResults->map(fn (ToolResult $result) => new ToolResult(
                        id: $result->id,
                        name: $result->name,
                        arguments: $result->arguments,
                        result: "[cleared from context] {$result->name} ran at an earlier step. Call it again if you need the details.",
                        resultId: $result->resultId,
                        denied: $result->denied,
                        failed: $result->failed,
                    ))
                );
            }
        }

        return $next($step->withMessages($messages));
    }
}
