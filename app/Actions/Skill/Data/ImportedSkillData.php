<?php

namespace App\Actions\Skill\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A skill read from somewhere, to look over before saving it, and the files left out. */
#[TypeScript]
class ImportedSkillData extends Data
{
    /**
     * @param  list<string>  $skipped_files  links, binary files and files over the limits
     */
    public function __construct(
        public readonly SaveSkillData $skill,
        public readonly array $skipped_files,
    ) {}
}
