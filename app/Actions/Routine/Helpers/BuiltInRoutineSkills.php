<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Skill\Helpers\ReadSkillFile;
use App\Enums\RoutineTemplate;
use App\Models\Skill;
use Illuminate\Support\Facades\File;

/**
 * The skills kviqi ships for its routine templates, kept as SKILL.md files in
 * `resources/routine-skills/`. They are the lowest level of skills (`ResolveAgentSkills`): a
 * routine that names one gets it, unless the workspace, project or agent has one of that name.
 * Each file is read once per process.
 */
class BuiltInRoutineSkills
{
    /**
     * @var array<string, Skill>
     */
    private static array $read = [];

    public function __construct(
        private readonly ReadSkillFile $readSkillFile,
    ) {}

    public function has(string $name): bool
    {
        return in_array($name, array_map(fn (RoutineTemplate $template): string => $template->skillName(), RoutineTemplate::cases()), true);
    }

    /**
     * One built-in skill, as an unsaved workspace-level skill, or null when there is none of that name.
     */
    public function find(string $name): ?Skill
    {
        if (! $this->has($name)) {
            return null;
        }

        return self::$read[$name] ??= new Skill([
            ...$this->readSkillFile->handle(File::get(resource_path("routine-skills/{$name}.md"))),
            'files' => [],
        ]);
    }
}
