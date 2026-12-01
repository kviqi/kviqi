<?php

use Illuminate\Support\Facades\File;

it('has a page component for every Inertia page the server renders', function (): void {
    $sources = collect(File::allFiles(app_path()))
        ->merge(File::allFiles(base_path('routes')))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php');

    $missingPages = $sources
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all(
                "/(?:Inertia::render\(\s*|Route::inertia\(\s*'[^']+',\s*)'([^']+)'/",
                File::get($file->getPathname()),
                $matches,
            );

            return $matches[1];
        })
        ->unique()
        ->filter(function (string $page): bool {
            try {
                app('inertia.view-finder')->find($page);

                return false;
            } catch (InvalidArgumentException) {
                return true;
            }
        })
        ->values()
        ->all();

    expect($missingPages)->toBe([]);
});
