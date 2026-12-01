<?php

namespace App\Actions\Changelog;

use App\Actions\Changelog\Data\ChangelogEntryData;
use Illuminate\Support\Facades\File;

/**
 * The releases in `CHANGELOG.md`, newest first. Each release is a `## <version> - <date>`
 * heading, and its text runs until the next one. The release skill
 * (`.agents/skills/app-release`) writes them.
 */
class ListChangelog
{
    public const string PATH = 'CHANGELOG.md';

    /** A release heading: `## 0.2.0 - 2026-12-14`. */
    public const string HEADING = '/^## (\d+\.\d+\.\d+) - (\d{4}-\d{2}-\d{2})\s*$/m';

    /**
     * @return list<ChangelogEntryData>
     */
    public function handle(): array
    {
        $path = base_path(self::PATH);
        $text = File::exists($path) ? File::get($path) : '';
        $parts = preg_split(self::HEADING, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $entries = [];

        // The text before the first release, then each release's version, date and text.
        for ($index = 1; $index + 2 < count($parts); $index += 3) {
            $entries[] = new ChangelogEntryData(
                version: $parts[$index],
                date: $parts[$index + 1],
                body: trim($parts[$index + 2]),
            );
        }

        return $entries;
    }

    /**
     * The text of one release, for its GitHub release notes, or null when there is none.
     */
    public function notesFor(string $version): ?string
    {
        foreach ($this->handle() as $entry) {
            if ($entry->version === $version) {
                return $entry->body;
            }
        }

        return null;
    }
}
