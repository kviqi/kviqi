<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A reference file beside a skill's `SKILL.md`, at a relative path in the skill's folder. */
#[TypeScript]
class RunSkillFileData extends Data
{
    public function __construct(
        public readonly string $path,
        public readonly string $content,
    ) {}
}
