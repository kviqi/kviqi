<?php

namespace App\Actions\Release\Helpers;

use Illuminate\Support\Facades\File;

/**
 * Removes the paths `.publishignore` lists from an exported copy of the repo, so they never reach
 * the public repo. A line is a path from the repo root; blank lines and `#` comments are skipped.
 * The list comes from the repo itself, so a line that would step outside the export is skipped
 * rather than guarded against further.
 */
class RemovePrivatePaths
{
    public const string LIST = '.publishignore';

    /**
     * @return list<string> the paths removed
     */
    public function handle(string $exportPath): array
    {
        $list = $exportPath.'/'.self::LIST;
        $lines = File::exists($list) ? explode("\n", File::get($list)) : [];
        $removed = [];

        foreach ($lines as $line) {
            $path = trim(trim($line), '/');

            if ($path === '' || str_starts_with($path, '#') || str_contains($path, '..')) {
                continue;
            }

            $full = $exportPath.'/'.$path;

            if (is_dir($full) && ! is_link($full)) {
                File::deleteDirectory($full);
            } elseif (file_exists($full) || is_link($full)) {
                File::delete($full);
            } else {
                continue;
            }

            $removed[] = $path;
        }

        return $removed;
    }
}
