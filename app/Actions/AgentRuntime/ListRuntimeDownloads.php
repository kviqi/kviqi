<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\RuntimeDownloadData;

class ListRuntimeDownloads
{
    /**
     * The Rust targets the release workflow builds, with each one's system and label.
     *
     * @var array<string, array{0: 'macos'|'linux'|'windows', 1: string}>
     */
    public const array TARGETS = [
        'aarch64-apple-darwin' => ['macos', 'macOS, Apple silicon'],
        'x86_64-apple-darwin' => ['macos', 'macOS, Intel'],
        'x86_64-unknown-linux-musl' => ['linux', 'Linux, x86_64'],
        'aarch64-unknown-linux-musl' => ['linux', 'Linux, ARM64'],
        'x86_64-pc-windows-msvc' => ['windows', 'Windows, x64 and Arm'],
    ];

    /**
     * The newest published build for each system, from the public releases
     * repo or `KVIQI_RELEASES_URL`.
     *
     * @return list<RuntimeDownloadData>
     */
    public function handle(): array
    {
        $releasesUrl = self::releasesUrl();

        return array_map(
            fn (string $target, array $platform): RuntimeDownloadData => new RuntimeDownloadData(
                platform: $platform[0],
                label: $platform[1],
                url: "{$releasesUrl}/kviqi-{$target}.".($platform[0] === 'windows' ? 'zip' : 'tar.gz'),
            ),
            array_keys(self::TARGETS),
            self::TARGETS,
        );
    }

    /** Where the newest builds are downloaded from, without a trailing slash. */
    public static function releasesUrl(): string
    {
        return rtrim((string) config('services.kviqi_releases.url'), '/');
    }
}
