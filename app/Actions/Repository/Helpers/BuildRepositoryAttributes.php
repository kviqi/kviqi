<?php

namespace App\Actions\Repository\Helpers;

use App\Actions\Repository\Data\UpsertRepositoryData;

class BuildRepositoryAttributes
{
    public const string DEFAULT_BRANCH = 'main';

    /**
     * Turn repository input into column values: a default branch, commands without blank lines,
     * and no stored remote when none was given (it is derived from the name).
     *
     * @return array{name: string, remote_url: string|null, default_branch: string, setup_commands: array<int, string>, test_commands: array<int, string>}
     */
    public function handle(UpsertRepositoryData $data): array
    {
        $name = trim($data->name);

        return [
            'name' => $name,
            'remote_url' => filled($data->remote_url) ? trim($data->remote_url) : null,
            'default_branch' => filled($data->default_branch) ? trim($data->default_branch) : self::DEFAULT_BRANCH,
            'setup_commands' => $this->commands($data->setup_commands),
            'test_commands' => $this->commands($data->test_commands),
        ];
    }

    /**
     * @param  array<int, string|null>  $commands
     * @return array<int, string>
     */
    private function commands(array $commands): array
    {
        return collect($commands)
            ->map(fn (?string $command): string => trim((string) $command))
            ->filter(fn (string $command): bool => $command !== '')
            ->values()
            ->all();
    }
}
