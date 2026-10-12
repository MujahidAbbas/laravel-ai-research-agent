<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\CacheInstructions;
use Laravel\Ai\Attributes\CacheToolDefinitions;

/**
 * Arms A-cached and C: the same cache configuration on both sides, so the
 * only difference between them is where the refund policy lives. Attributes
 * are read off the concrete class, hence a subclass.
 */
#[CacheInstructions]
#[CacheToolDefinitions]
class CachedSupportAgent extends SupportAgent
{
    public function __construct(string $policy = 'skill', string $skillsPath = '')
    {
        parent::__construct($policy, $skillsPath, trim: 'none', cache: true);
    }
}
