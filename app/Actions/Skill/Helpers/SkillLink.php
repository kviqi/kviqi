<?php

namespace App\Actions\Skill\Helpers;

use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Skill\Data\SaveSkillData;
use Illuminate\Validation\ValidationException;

/**
 * A link to a skill on GitHub, or on skills.sh, which lists skills kept in GitHub repositories.
 * Only these are read, so kviqi never fetches an address someone made up.
 */
final readonly class SkillLink
{
    /**
     * @param  string|null  $ref  the branch, tag or commit, or null for the default branch
     * @param  string|null  $folder  the skill's folder in the repository, '' for its root, or null when only its name is known
     * @param  string|null  $skill  the skill's name, when its folder isn't known
     */
    private function __construct(
        public string $owner,
        public string $repository,
        public ?string $ref = null,
        public ?string $folder = null,
        public ?string $skill = null,
    ) {}

    /**
     * @throws ValidationException under `url` when it isn't a GitHub or skills.sh link to a skill
     */
    public static function parse(string $url): self
    {
        $parts = parse_url(trim($url));
        $host = preg_replace('/^www\./', '', strtolower($parts['host'] ?? ''));
        $path = array_map(rawurldecode(...), array_values(array_filter(explode('/', $parts['path'] ?? ''), fn (string $part): bool => $part !== '')));

        $link = ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) ? null : match (true) {
            $host === 'skills.sh' && count($path) === 3 => new self($path[0], $path[1], skill: $path[2]),
            $host === 'github.com' && count($path) === 2 => new self($path[0], $path[1], folder: ''),
            $host === 'github.com' && count($path) >= 4 && in_array($path[2], ['tree', 'blob'], true) => new self($path[0], $path[1], ref: $path[3], folder: self::folderOf(array_slice($path, 4))),
            $host === 'raw.githubusercontent.com' && count($path) >= 3 => new self($path[0], $path[1], ref: $path[2], folder: self::folderOf(array_slice($path, 3))),
            default => null,
        };

        if ($link === null || ! $link->isPlain()) {
            throw ValidationException::withMessages(['url' => ['Paste a link to a skill on GitHub or skills.sh.']]);
        }

        return $link;
    }

    /**
     * The folder a path names: itself, or the one holding the `SKILL.md` it points at.
     *
     * @param  list<string>  $path
     */
    private static function folderOf(array $path): string
    {
        if (end($path) === 'SKILL.md') {
            array_pop($path);
        }

        return implode('/', $path);
    }

    /** Whether every part is a name GitHub allows and none can climb out of the repository. */
    private function isPlain(): bool
    {
        return preg_match(UpsertRepositoryData::NAME_PATTERN, "{$this->owner}/{$this->repository}") === 1
            && ($this->ref === null || preg_match(UpsertRepositoryData::BRANCH_PATTERN, $this->ref) === 1)
            && ($this->folder === null || $this->folder === '' || preg_match(SaveSkillData::FILE_PATH_PATTERN, $this->folder) === 1)
            && ($this->skill === null || preg_match(SaveSkillData::FILE_PATH_PATTERN, $this->skill) === 1 && ! str_contains($this->skill, '/'));
    }
}
