<?php

namespace App\Mcp\Tools\Personal;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * The file contents an upload tool takes: `content` as text, or `content_base64` for any file,
 * and its `mime_type`. They may be at most `files.mcp_max_size_mb`.
 */
trait ProjectFileContents
{
    /**
     * @return array<string, mixed>
     */
    protected function contentsSchema(JsonSchema $schema): array
    {
        $maxMegabytes = (int) config('files.mcp_max_size_mb');

        return [
            'content' => $schema->string()->description("The file's text, for a text file such as Markdown, CSV or code. Up to {$maxMegabytes} MB."),
            'content_base64' => $schema->string()->description("The file's bytes in base64, for any file, such as a PDF or an image. Up to {$maxMegabytes} MB decoded. Give this or content."),
            'mime_type' => $schema->string()->description('Its media type, such as application/pdf. Left out, it is guessed from the name.'),
        ];
    }

    /**
     * The contents and media type the request gives.
     *
     * @return array{0: string, 1: string|null}
     *
     * @throws ValidationException when there are none, they are too big, or the base64 is broken
     */
    protected function contents(Request $request): array
    {
        $arguments = $request->validate([
            'content' => ['nullable', 'string', 'required_without:content_base64', 'prohibits:content_base64'],
            'content_base64' => ['nullable', 'string'],
            'mime_type' => ['nullable', 'string', 'max:255'],
        ]);

        $bytes = ($arguments['content'] ?? null) ?? base64_decode((string) $arguments['content_base64'], true);

        if ($bytes === false) {
            throw ValidationException::withMessages(['content_base64' => ['That is not valid base64.']]);
        }

        $maxMegabytes = (int) config('files.mcp_max_size_mb');

        if ($bytes === '' || strlen($bytes) > $maxMegabytes * 1024 * 1024) {
            throw ValidationException::withMessages(['content' => ["The file must have contents, and be at most {$maxMegabytes} MB here."]]);
        }

        return [$bytes, $arguments['mime_type'] ?? null];
    }
}
