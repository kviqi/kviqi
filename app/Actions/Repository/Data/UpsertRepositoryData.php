<?php

namespace App\Actions\Repository\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Input for adding or changing a repository. Names, remotes and branches end up in git commands
 * on agent machines (slice 2), so they are kept to shapes that cannot be read as options or unsafe refs.
 */
#[TypeScript]
class UpsertRepositoryData extends Data
{
    /** `owner/repo`, where the repository is not `.` or `..`. */
    public const string NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9-]{0,38}\/(?!\.\.?$)[A-Za-z0-9._-]{1,100}$/';

    /** Only GitHub, over HTTPS or SSH, so a host can never start with `-`. */
    public const string REMOTE_URL_PATTERN = '#^(?:https://github\.com/|git@github\.com:)[A-Za-z0-9][A-Za-z0-9-]{0,38}/(?!\.\.?(?:\.git)?$)[A-Za-z0-9._-]{1,100}$#';

    /**
     * A safe git ref name: no leading `-`, `/` or `.`, no `..`, `@{`, `//` or `/.`, no trailing
     * `/`, `.` or `.lock`, not `@`, and no spaces, control characters or `~^:?*[\`.
     */
    public const string BRANCH_PATTERN = '/^(?!-)(?!\/)(?!\.)(?!.*\.\.)(?!.*@\{)(?!.*\/\/)(?!.*\/\.)(?!.*\.lock(?:\/|$))(?!.*[\/.]$)(?!@$)[^\x00-\x20\x7F~^:?*\[\\\\]+$/';

    /**
     * @param  list<string>  $setup_commands
     * @param  list<string>  $test_commands
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $remote_url = null,
        public readonly ?string $default_branch = null,
        public readonly array $setup_commands = [],
        public readonly array $test_commands = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:140', 'regex:'.self::NAME_PATTERN],
            'remote_url' => ['nullable', 'string', 'max:500', 'regex:'.self::REMOTE_URL_PATTERN],
            'default_branch' => ['nullable', 'string', 'max:255', 'regex:'.self::BRANCH_PATTERN],
            'setup_commands' => ['sometimes', 'array', 'max:20'],
            'setup_commands.*' => ['nullable', 'string', 'max:1000'],
            'test_commands' => ['sometimes', 'array', 'max:20'],
            'test_commands.*' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
