<?php

namespace App\Actions\Skill\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The names of the skills agents get while they work in a project. */
#[TypeScript]
class ProjectSkillNamesData extends Data
{
    /**
     * @param  list<string>  $names
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly array $names,
    ) {}
}
