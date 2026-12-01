<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Actions\AiSettings\Helpers\PromptWithStackAi;
use App\Actions\ProjectFile\Readers\ProjectFileReading;
use App\Actions\ProjectFile\Readers\ReadFileWithAi;
use App\Actions\ProjectFile\Readers\ReadOfficeFile;
use App\Actions\ProjectFile\Readers\ReadTextFile;
use App\Ai\Agents\ProjectFileSummaryAgent;
use App\Enums\ProjectFileReader;
use App\Enums\ProjectFileStatus;
use App\Models\ProjectFile;
use App\Models\ProjectFileChunk;
use App\Models\ProjectFileVersion;
use App\Models\StackAiSetting;
use Illuminate\Support\Facades\DB;

/**
 * Turns a file's current version into knowledge, in one pipeline for every format. A reader for
 * its kind gets its text (`ProjectFileFormats::readerFor()`): text formats as they are, Office and
 * OpenDocument files from their XML, and PDFs and images with the stack's AI model. Then it writes
 * a summary with the stack's AI settings, when it has them, and splits the text into chunks, each
 * with a context line, for search. A file with no text is `unreadable`, with the reason, and a
 * summary from its name and type when AI is set up. A summary that fails is only left out.
 */
class ReadProjectFileVersion
{
    /**
     * How much of the text the summary is written from.
     */
    public const int SUMMARY_INPUT_CHARACTERS = 24000;

    /**
     * How many chunks one insert writes.
     */
    private const int INSERT_BATCH = 200;

    public function __construct(
        private readonly ProjectFileFormats $formats,
        private readonly ReadTextFile $readTextFile,
        private readonly ReadOfficeFile $readOfficeFile,
        private readonly ReadFileWithAi $readFileWithAi,
        private readonly ChunkProjectFileText $chunkProjectFileText,
        private readonly PromptWithStackAi $promptWithStackAi,
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    public function handle(ProjectFileVersion $version): void
    {
        $file = ProjectFile::query()->withoutGlobalScope('stack')->find($version->file_id);

        if ($file === null || $file->current_version_id !== $version->id) {
            return;
        }

        $settings = $this->promptWithStackAi->settings($file->stack_id);
        $reader = $this->formats->readerFor($version->mime_type, $file->name);
        $reading = $this->read($reader, $file, $version, $settings);
        $text = $reading?->text;
        $file->summary = $reading->summary ?? ($settings === null ? null : $this->summary($settings, $file, $version, $text));
        $chunks = $text === null ? [] : $this->chunkProjectFileText->handle($text, (int) config('files.chunk_characters'));
        $firstLine = $file->summaryFirstLine();

        $rows = array_map(fn (array $chunk, int $index): array => [
            'file_id' => $file->id,
            'version_id' => $version->id,
            'number' => $index + 1,
            'heading' => $chunk['heading'],
            'page' => null,
            'context' => $this->context($file->name, $firstLine, $chunk['heading']),
            'content' => $chunk['content'],
        ], $chunks, array_keys($chunks));

        DB::transaction(function () use ($file, $reader, $reading, $text, $rows): void {
            ProjectFileChunk::query()->where('file_id', $file->id)->delete();

            foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
                ProjectFileChunk::query()->insert($batch);
            }

            $file->update([
                'summary' => $file->summary,
                'status' => $text === null ? ProjectFileStatus::Unreadable : ProjectFileStatus::Ready,
                'reader' => $reader,
                'unreadable_reason' => $text === null ? ($reading->unreadableReason ?? $this->formats->unreadableReason($file->name)) : null,
                'chunk_count' => count($rows),
                'text_characters' => array_sum(array_map(fn (array $row): int => mb_strlen($row['content']), $rows)),
            ]);
        });

        $this->broadcast->handle($file);
    }

    /**
     * The line searched with each chunk: "<file name> — <first summary line>. <heading>".
     */
    private function context(string $name, ?string $firstSummaryLine, ?string $heading): string
    {
        $context = $name.($firstSummaryLine ? ' — '.rtrim($firstSummaryLine, '. ').'.' : '');

        return $heading === null ? $context : "{$context} {$heading}";
    }

    /**
     * The version's text from the reader for its kind, or null when no reader takes it.
     */
    private function read(?ProjectFileReader $reader, ProjectFile $file, ProjectFileVersion $version, ?StackAiSetting $settings): ?ProjectFileReading
    {
        return match ($reader) {
            ProjectFileReader::Text => $this->readTextFile->handle($version),
            ProjectFileReader::Office => $this->readOfficeFile->handle($version, $file->name),
            ProjectFileReader::Ai => $this->readFileWithAi->handle($version, $settings),
            null => null,
        };
    }

    /**
     * A short summary with the stack's AI settings, or null when the AI fails.
     */
    private function summary(StackAiSetting $settings, ProjectFile $file, ProjectFileVersion $version, ?string $text): ?string
    {
        $about = "File name: {$file->name}\nType: {$version->mime_type}\n\n";
        $prompt = $text === null
            ? $about.'kviqi could not read this file\'s contents. Say what it probably is from its name and type.'
            : $about."The file's text:\n\n".mb_substr($text, 0, self::SUMMARY_INPUT_CHARACTERS);
        $summary = trim((string) $this->promptWithStackAi->handle($settings, new ProjectFileSummaryAgent, $prompt)?->text);

        return $summary === '' ? null : $summary;
    }
}
