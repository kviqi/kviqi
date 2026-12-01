<?php

namespace App\Actions\ProjectFile\Readers;

use App\Actions\AiSettings\Helpers\PromptWithStackAi;
use App\Ai\Agents\ProjectFileReaderAgent;
use App\Models\ProjectFileVersion;
use App\Models\StackAiSetting;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Responses\StructuredAgentResponse;

/**
 * Reads a PDF or an image with the stack's AI model, which writes its text (a PDF's page by page,
 * or what an image shows and the text in it) and its summary in one go. Every provider in the AI
 * settings (Gemini, OpenAI, Anthropic and OpenRouter) takes both through `laravel/ai`; a model
 * that can't, or any other failure, leaves the file unreadable with the reason.
 */
class ReadFileWithAi
{
    /**
     * How long the model may take to read one file, in seconds.
     */
    public const int TIMEOUT_SECONDS = 180;

    public function __construct(
        private readonly PromptWithStackAi $promptWithStackAi,
    ) {}

    public function handle(ProjectFileVersion $version, ?StackAiSetting $settings): ProjectFileReading
    {
        if ($settings === null) {
            return ProjectFileReading::unreadable('Add AI settings to this workspace (Settings → AI) to read PDFs and images, then read it again.');
        }

        $maxMegabytes = (int) config('files.ai_read_max_mb');

        if ($version->size > $maxMegabytes * 1024 * 1024) {
            return ProjectFileReading::unreadable("It is bigger than the {$maxMegabytes} MB the AI reads.");
        }

        $isPdf = str_starts_with($version->mime_type, 'application/pdf');
        $response = $this->promptWithStackAi->handle(
            $settings,
            new ProjectFileReaderAgent,
            $isPdf ? 'Read the attached PDF.' : 'Read the attached image.',
            [$isPdf ? Document::fromStorage($version->path, $version->disk) : Image::fromStorage($version->path, $version->disk)],
            self::TIMEOUT_SECONDS,
        );

        if (! $response instanceof StructuredAgentResponse) {
            return ProjectFileReading::unreadable('The workspace\'s AI model couldn\'t read this file. Try reading it again, or a model that reads '.($isPdf ? 'PDFs.' : 'images.'));
        }

        $text = trim((string) ($response->structured['text'] ?? ''));
        $summary = trim((string) ($response->structured['summary'] ?? ''));

        return $text === ''
            ? ProjectFileReading::unreadable('The AI model found no text in this file.')
            : new ProjectFileReading(mb_strcut($text, 0, (int) config('files.read_max_bytes'), 'UTF-8'), summary: $summary === '' ? null : $summary);
    }
}
