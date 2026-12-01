<?php

namespace App\Actions\ProjectFile\Readers;

use App\Models\ProjectFileVersion;
use Illuminate\Support\Facades\Storage;

class ReadTextFile
{
    /**
     * The start of a text file, up to `files.read_max_bytes`, as UTF-8. Text that isn't UTF-8 is
     * taken as Windows-1252, as Danish spreadsheet exports often are, so æ, ø and å survive. A
     * file with NUL bytes isn't text after all.
     */
    public function handle(ProjectFileVersion $version): ProjectFileReading
    {
        $stream = Storage::disk($version->disk)->readStream($version->path);

        if ($stream === null) {
            return ProjectFileReading::unreadable('kviqi couldn\'t open the file.');
        }

        $maxBytes = (int) config('files.read_max_bytes');
        $text = (string) stream_get_contents($stream, $maxBytes);
        fclose($stream);

        if (str_contains($text, "\0")) {
            return ProjectFileReading::unreadable('This file isn\'t text, though its name says it is.');
        }

        $text = (string) preg_replace('/^\xEF\xBB\xBF/', '', $text);

        if (! mb_check_encoding($text, 'UTF-8')) {
            $cut = strlen($text) >= $maxBytes ? mb_strcut($text, 0, strlen($text), 'UTF-8') : $text;
            $text = mb_check_encoding($cut, 'UTF-8') ? $cut : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        return new ProjectFileReading(mb_scrub($text, 'UTF-8'));
    }
}
