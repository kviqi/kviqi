<?php

namespace App\Actions\Skill\Helpers;

use App\Actions\GitHub\Helpers\ReadGitHubFolder;
use App\Actions\Skill\Data\ImportedSkillData;
use App\Actions\Skill\Data\SaveSkillData;
use Illuminate\Validation\ValidationException;

/**
 * Reads a skill's folder from GitHub: its `SKILL.md` and the text files beside it, within the
 * limits a skill has. It signs in with `$token` when there is one, so private repositories work.
 */
class ReadGitHubSkill
{
    public function __construct(
        private readonly ReadGitHubFolder $readGitHubFolder,
    ) {}

    /**
     * @throws ValidationException under `url` when the repository or the skill can't be read
     */
    public function handle(SkillLink $link, ?string $token): ImportedSkillData
    {
        $repository = "{$link->owner}/{$link->repository}";
        $ref = $link->ref ?? 'HEAD';
        $folder = $link->folder ?? $this->folderNamed($token, $repository, $ref, (string) $link->skill);
        $read = $this->readGitHubFolder->read($token, $repository, $ref, $folder, SaveSkillData::MAX_FILES + 1, SaveSkillData::MAX_FILE_LENGTH, required: ['SKILL.md']);

        if ($read === null || ! isset($read['files']['SKILL.md'])) {
            $this->fail("Couldn't read a SKILL.md for that skill from {$repository} on GitHub. If the repository is private, a stack admin can add a GitHub token in settings.");
        }

        $files = array_values(collect($read['files'])->except('SKILL.md')
            ->map(fn (string $content, string $path): array => ['path' => $path, 'content' => $content])
            ->all());

        return new ImportedSkillData(
            SaveSkillData::fromSkillFile($read['files']['SKILL.md'], $files, field: 'url'),
            skipped_files: $read['skipped'],
        );
    }

    /**
     * The folder of the skill called `$name`, the shortest path when several match.
     *
     * @throws ValidationException when there's none
     */
    private function folderNamed(?string $token, string $repository, string $ref, string $name): string
    {
        $skillFile = collect($this->readGitHubFolder->paths($token, $repository, $ref) ?? [])
            ->filter(fn (string $path): bool => $path === "{$name}/SKILL.md" || str_ends_with($path, "/{$name}/SKILL.md"))
            ->sortBy(fn (string $path): int => strlen($path))
            ->first();
        $folder = $skillFile === null ? null : substr($skillFile, 0, -strlen('/SKILL.md'));

        return $folder ?? $this->fail("Couldn't find the skill {$name} in {$repository} on GitHub. If the repository is private, a stack admin can add a GitHub token in settings.");
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['url' => [$message]]);
    }
}
