<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Enums\ProjectFilePreview;
use App\Enums\ProjectFileReader;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

/**
 * What kviqi makes of a file by its type and name: whether it reads it as text (text, Markdown,
 * CSV, JSON, YAML, HTML and code), how it previews it, the name and type it keeps, and which types
 * a download may say it is.
 */
class ProjectFileFormats
{
    /**
     * File name extensions read as text.
     *
     * @var list<string>
     */
    private const array TEXT_EXTENSIONS = [
        'txt', 'text', 'md', 'markdown', 'mdx', 'csv', 'tsv', 'json', 'jsonl', 'yaml', 'yml', 'toml', 'ini', 'env', 'xml',
        'html', 'htm', 'css', 'scss', 'sass', 'less', 'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'vue', 'svelte', 'php',
        'py', 'rb', 'go', 'rs', 'java', 'kt', 'swift', 'c', 'h', 'cpp', 'hpp', 'cs', 'sql', 'sh', 'bash', 'zsh', 'ps1',
        'log', 'rst', 'adoc', 'tex', 'srt', 'vtt', 'ics', 'graphql', 'proto', 'dockerfile', 'gitignore',
    ];

    /**
     * Media types read as text besides `text/*`.
     *
     * @var list<string>
     */
    private const array TEXT_MEDIA_TYPES = [
        'application/json', 'application/ld+json', 'application/xml', 'application/yaml', 'application/x-yaml',
        'application/javascript', 'application/x-javascript', 'application/typescript', 'application/sql',
        'application/x-sh', 'application/toml', 'application/x-httpd-php', 'image/svg+xml',
    ];

    /**
     * Types a browser may show inline from kviqi: none of them can run script.
     *
     * @var list<string>
     */
    public const array INLINE_MEDIA_TYPES = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    /**
     * Types a download may say it is. Anything else, above all HTML and SVG, is sent as
     * `application/octet-stream`.
     *
     * @var list<string>
     */
    private const array SAFE_MEDIA_TYPES = [
        ...self::INLINE_MEDIA_TYPES, 'text/plain', 'text/csv', 'text/markdown', 'application/json', 'application/zip',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    /**
     * Extensions read from the XML inside them: Word, PowerPoint and Excel, and OpenDocument.
     *
     * @var list<string>
     */
    private const array OFFICE_EXTENSIONS = ['docx', 'pptx', 'xlsx', 'odt', 'odp', 'ods'];

    /**
     * Old Office formats, which aren't zips of XML.
     *
     * @var list<string>
     */
    private const array LEGACY_OFFICE_EXTENSIONS = ['doc', 'ppt', 'xls'];

    /**
     * Whether kviqi reads a file of this type and name as text.
     */
    public function isText(string $mimeType, string $name): bool
    {
        $mimeType = $this->bareType($mimeType);

        return str_starts_with($mimeType, 'text/')
            || in_array($mimeType, self::TEXT_MEDIA_TYPES, true)
            || in_array($this->extension($name), self::TEXT_EXTENSIONS, true);
    }

    /**
     * How kviqi reads a file of this type and name, or null when it can't (`unreadableReason()`).
     */
    public function readerFor(string $mimeType, string $name): ?ProjectFileReader
    {
        return match (true) {
            in_array($this->extension($name), self::OFFICE_EXTENSIONS, true) => ProjectFileReader::Office,
            $this->isInline($mimeType) => ProjectFileReader::Ai,
            $this->isText($mimeType, $name) => ProjectFileReader::Text,
            default => null,
        };
    }

    /**
     * Why kviqi can't read a file of this type and name, for a file with no reader.
     */
    public function unreadableReason(string $name): string
    {
        return in_array($this->extension($name), self::LEGACY_OFFICE_EXTENSIONS, true)
            ? 'Old Word, PowerPoint and Excel files (.doc, .ppt, .xls) can\'t be read. Save it as .docx, .pptx or .xlsx and upload it again.'
            : 'kviqi can\'t read this type of file. You can still download it.';
    }

    /**
     * How kviqi previews a file of this type and name, if it can.
     */
    public function preview(?string $mimeType, string $name): ?ProjectFilePreview
    {
        $mimeType = $this->bareType((string) $mimeType);

        return match (true) {
            $mimeType === 'application/pdf' => ProjectFilePreview::Pdf,
            in_array($mimeType, self::INLINE_MEDIA_TYPES, true) => ProjectFilePreview::Image,
            in_array($this->extension($name), ['md', 'markdown', 'mdx'], true) || $mimeType === 'text/markdown' => ProjectFilePreview::Markdown,
            $this->isText($mimeType, $name) => ProjectFilePreview::Text,
            default => null,
        };
    }

    /**
     * Whether a browser may show this type inline from kviqi.
     */
    public function isInline(string $mimeType): bool
    {
        return in_array($this->bareType($mimeType), self::INLINE_MEDIA_TYPES, true);
    }

    /**
     * The type a download says it is: its own when it is on the safe list, else a plain download.
     */
    public function downloadType(string $mimeType): string
    {
        $mimeType = $this->bareType($mimeType);

        return in_array($mimeType, self::SAFE_MEDIA_TYPES, true) ? $mimeType : 'application/octet-stream';
    }

    /**
     * The type kept for a file: the one it came with, or one its name suggests.
     */
    public function mimeTypeFor(?string $given, string $name): string
    {
        $given = trim((string) $given);

        if ($given !== '' && $given !== 'application/octet-stream') {
            return Str::limit($given, 255, '');
        }

        $extension = $this->extension($name);

        if (in_array($extension, ['md', 'markdown', 'mdx'], true)) {
            return 'text/markdown';
        }

        return MimeTypes::getDefault()->getMimeTypes($extension)[0]
            ?? (in_array($extension, self::TEXT_EXTENSIONS, true) ? 'text/plain' : 'application/octet-stream');
    }

    /**
     * A file's name without any folders, at most 255 characters.
     */
    public function cleanName(string $name): string
    {
        $name = trim(basename(str_replace('\\', '/', $name)));

        return mb_substr($name === '' ? 'file' : $name, -255);
    }

    private function bareType(string $mimeType): string
    {
        return Str::lower(trim(Str::before($mimeType, ';')));
    }

    /**
     * The file's extension, lower case.
     */
    public function extension(string $name): string
    {
        return Str::lower(pathinfo($name, PATHINFO_EXTENSION) ?: ltrim(Str::lower($name), '.'));
    }
}
