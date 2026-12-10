<?php

namespace App\Actions\ProjectFile\Readers;

use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Models\ProjectFileVersion;
use Illuminate\Support\Facades\Storage;
use XMLReader;
use ZipArchive;

/**
 * Reads the text of Word, PowerPoint and Excel files, and their OpenDocument cousins, from the
 * XML inside them, as Markdown: Word headings as `#` lines and tables as `a | b` rows, each slide
 * under `## Slide N`, and each sheet under `## <name>` with its rows as CSV lines.
 *
 * They are zips, so a part is checked before it is read: not too many parts, no part that unpacks
 * to more than `MAX_PART_BYTES` or far more than it takes, and not too much XML in all. A part is
 * read from its stream, so only the bytes really there take memory, and nothing is unpacked to
 * disk. XML with a document type declaration is refused, and the parser neither loads external
 * entities nor anything from the network. The text stays within `files.read_max_bytes`
 * (`OfficeText`), and so does every cell, however often a sheet repeats it.
 */
class ReadOfficeFile
{
    /** The most parts a file may have. */
    public const int MAX_PARTS = 5000;

    /** The most one part may unpack to. */
    public const int MAX_PART_BYTES = 16 * 1024 * 1024;

    /** The most all the parts read may unpack to, together. */
    public const int MAX_TOTAL_BYTES = 64 * 1024 * 1024;

    /** How much bigger than its packed size a part over 1 MB may unpack to. */
    public const int MAX_COMPRESSION_RATIO = 200;

    /** The most rows read from one sheet, and cells from one row. */
    public const int MAX_SHEET_ROWS = 5000;

    public const int MAX_ROW_CELLS = 100;

    /** The most characters one cell keeps, as in Excel itself. */
    public const int MAX_CELL_CHARACTERS = 32767;

    /** How many times the text budget a workbook's shared strings may take, together. */
    private const int SHARED_STRINGS_BUDGETS = 4;

    public function __construct(
        private readonly ProjectFileFormats $formats,
    ) {}

    public function handle(ProjectFileVersion $version, string $name): ProjectFileReading
    {
        $local = tmpfile();
        $stream = Storage::disk($version->disk)->readStream($version->path);

        if ($local === false || $stream === null) {
            return ProjectFileReading::unreadable('kviqi couldn\'t open the file.');
        }

        stream_copy_to_stream($stream, $local);
        fclose($stream);

        $zip = new ZipArchive;
        $isOpen = false;
        $extension = $this->formats->extension($name);
        $text = new OfficeText((int) config('files.read_max_bytes'));

        try {
            $isOpen = $zip->open(stream_get_meta_data($local)['uri'] ?? '', ZipArchive::RDONLY) === true;

            if (! $isOpen) {
                throw new UnreadableOfficeFile("This file is damaged, or isn't really a .{$extension} file.");
            }

            if ($zip->numFiles > self::MAX_PARTS) {
                throw new UnreadableOfficeFile('This file has too many parts to read.');
            }

            match ($extension) {
                'docx' => $this->word($zip, $text),
                'pptx' => $this->slides($zip, $text),
                'xlsx' => $this->workbook($zip, $text),
                default => $this->openDocument($zip, $text),
            };
        } catch (UnreadableOfficeFile $exception) {
            return ProjectFileReading::unreadable($exception->getMessage());
        } finally {
            if ($isOpen) {
                $zip->close();
            }

            fclose($local);
        }

        $markdown = $text->text();

        return $markdown === '' ? ProjectFileReading::unreadable('There is no text in this file.') : new ProjectFileReading($markdown);
    }

    /**
     * A Word document: its paragraphs, with headings as Markdown, and its tables as rows. A table
     * inside a table cell stays in that cell, its rows separated by slashes.
     */
    private function word(ZipArchive $zip, OfficeText $text): void
    {
        $reader = $this->xml($zip, 'word/document.xml', $text) ?? throw new UnreadableOfficeFile('This Word file has no document in it.');
        $paragraph = '';
        $level = 0;
        $depth = 0;

        /** @var array<int, list<string>> $tableRows by table depth */
        $tableRows = [];

        /** @var array<int, list<string>> $rowCells */
        $rowCells = [];

        /** @var array<int, list<string>> $cellParagraphs */
        $cellParagraphs = [];

        while (! $text->isFull() && $this->read($reader)) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                match ($reader->name) {
                    'w:p' => [$paragraph, $level] = ['', 0],
                    'w:pStyle' => $level = $this->headingLevel((string) $reader->getAttribute('w:val')),
                    'w:t' => $paragraph .= $reader->readString(),
                    'w:tab' => $paragraph .= "\t",
                    'w:br', 'w:cr' => $paragraph .= "\n",
                    'w:tbl' => $tableRows[++$depth] = [],
                    'w:tr' => $rowCells[$depth] = [],
                    'w:tc' => $cellParagraphs[$depth] = [],
                    default => null,
                };

                continue;
            }

            if ($reader->nodeType !== XMLReader::END_ELEMENT) {
                continue;
            }

            switch ($reader->name) {
                case 'w:p':
                    $line = trim($paragraph);

                    if ($line !== '' && $depth > 0) {
                        $cellParagraphs[$depth][] = $line;
                    } elseif ($line !== '') {
                        $text->add(($level > 0 ? str_repeat('#', $level).' ' : '').$line);
                    }

                    $paragraph = '';
                    break;
                case 'w:tc':
                    $rowCells[$depth][] = str_replace("\n", ' ', implode(' ', $cellParagraphs[$depth] ?? []));
                    break;
                case 'w:tr':
                    $rowCells[$depth] ??= [];

                    if (trim(implode('', $rowCells[$depth])) !== '') {
                        $tableRows[$depth][] = implode(' | ', $rowCells[$depth]);
                    }

                    break;
                case 'w:tbl':
                    $rows = $tableRows[$depth] ?? [];
                    $depth = max(0, $depth - 1);

                    if ($depth === 0) {
                        $text->add(implode("\n", $rows));
                    } elseif ($rows !== []) {
                        $cellParagraphs[$depth][] = implode(' / ', $rows);
                    }

                    break;
            }
        }
    }

    /**
     * A presentation: each slide's text under `## Slide N`, in the order of the slides' parts.
     */
    private function slides(ZipArchive $zip, OfficeText $text): void
    {
        $numbers = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', (string) $zip->getNameIndex($index), $match) === 1) {
                $numbers[] = (int) $match[1];
            }
        }

        sort($numbers);

        foreach ($numbers as $position => $number) {
            if ($text->isFull()) {
                return;
            }

            $reader = $this->xml($zip, "ppt/slides/slide{$number}.xml", $text);

            $text->add('## Slide '.($position + 1));
            $text->add(implode("\n", $reader === null ? [] : $this->paragraphs($reader, 'a:t', 'a:p', $text->remaining())));
        }
    }

    /**
     * A workbook: each sheet under `## <name>`, its rows as CSV lines, with empty cells kept in
     * their columns.
     */
    private function workbook(ZipArchive $zip, OfficeText $text): void
    {
        $sharedStringsReader = $this->xml($zip, 'xl/sharedStrings.xml', $text);
        $sharedStrings = $sharedStringsReader === null ? [] : $this->paragraphs($sharedStringsReader, 't', 'si', $text->maxBytes * self::SHARED_STRINGS_BUDGETS, keepEmpty: true);
        $targets = $this->relationshipTargets($zip, 'xl/_rels/workbook.xml.rels', 'xl/', $text);
        $workbook = $this->xml($zip, 'xl/workbook.xml', $text) ?? throw new UnreadableOfficeFile('This Excel file has no workbook in it.');
        $sheets = [];

        while ($this->read($workbook)) {
            if ($workbook->nodeType === XMLReader::ELEMENT && $workbook->name === 'sheet') {
                $sheets[] = [(string) $workbook->getAttribute('name'), $targets[(string) $workbook->getAttribute('r:id')] ?? null];
            }
        }

        foreach ($sheets as [$sheetName, $path]) {
            if ($text->isFull()) {
                return;
            }

            $reader = $path === null ? null : $this->xml($zip, $path, $text);

            if ($reader !== null) {
                $text->add("## {$sheetName}");
                $text->add(implode("\n", $this->sheetRows($reader, $sharedStrings, $text->remaining())));
            }
        }
    }

    /**
     * A sheet's rows as CSV lines, until they take `$budget` bytes.
     *
     * @param  list<string>  $sharedStrings
     * @return list<string>
     */
    private function sheetRows(XMLReader $reader, array $sharedStrings, int $budget): array
    {
        $lines = [];
        $length = 0;
        $row = [];
        $column = 0;
        $type = '';
        $value = '';

        while ($length < $budget && count($lines) < self::MAX_SHEET_ROWS && $this->read($reader)) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                switch ($reader->name) {
                    case 'row':
                        $row = [];
                        break;
                    case 'c':
                        $column = $this->columnIndex((string) $reader->getAttribute('r'), count($row));
                        $type = (string) $reader->getAttribute('t');
                        $value = '';
                        break;
                    case 'v':
                    case 't':
                        $value .= $reader->readString();
                        break;
                }

                continue;
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'c' && $column < self::MAX_ROW_CELLS) {
                $row[$column] = $this->cell(match ($type) {
                    's' => $sharedStrings[(int) $value] ?? '',
                    'b' => $value === '1' ? 'TRUE' : 'FALSE',
                    default => $value,
                });
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'row' && $row !== []) {
                $line = $this->csvLine($row);
                $lines[] = $line;
                $length += strlen($line) + 1;
            }
        }

        return $lines;
    }

    /**
     * An OpenDocument text, spreadsheet or presentation, from its `content.xml`.
     */
    private function openDocument(ZipArchive $zip, OfficeText $text): void
    {
        $reader = $this->xml($zip, 'content.xml', $text) ?? throw new UnreadableOfficeFile('This file has no content in it.');
        $slide = 0;
        $row = null;
        $rowLength = 0;
        $rows = [];
        $rowsLength = 0;
        $atNext = false;

        while (! $text->isFull() && ($atNext || $this->read($reader))) {
            $atNext = false;

            if ($reader->nodeType === XMLReader::END_ELEMENT) {
                if ($reader->name === 'table:table-row' && $row !== null) {
                    while ($row !== [] && end($row) === '') {
                        array_pop($row);
                    }

                    if ($row !== [] && $rowsLength < $text->remaining() && count($rows) < self::MAX_SHEET_ROWS) {
                        $line = $this->csvLine($row);
                        $rows[] = $line;
                        $rowsLength += strlen($line) + 1;
                    }

                    $row = null;
                } elseif ($reader->name === 'table:table') {
                    $text->add(implode("\n", $rows));
                    $rows = [];
                    $rowsLength = 0;
                }

                continue;
            }

            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            switch ($reader->name) {
                case 'draw:page':
                    $text->add('## Slide '.(++$slide));
                    break;
                case 'table:table':
                    if ($slide === 0) {
                        $text->add('## '.$reader->getAttribute('table:name'));
                    }

                    break;
                case 'table:table-row':
                    $row = [];
                    $rowLength = 0;
                    break;
                case 'table:table-cell':
                    if ($row !== null && count($row) < self::MAX_ROW_CELLS && $rowLength < $text->remaining()) {
                        $cell = $reader->isEmptyElement ? '' : $this->cell(trim($reader->readString()));
                        $repeat = min(
                            max(1, (int) $reader->getAttribute('table:number-columns-repeated')),
                            self::MAX_ROW_CELLS - count($row),
                            $cell === '' ? self::MAX_ROW_CELLS : intdiv($text->remaining() - $rowLength, strlen($cell) + 1) + 1,
                        );
                        array_push($row, ...array_fill(0, $repeat, $cell));
                        $rowLength += $repeat * (strlen($cell) + 1);
                    }

                    $atNext = ! $reader->isEmptyElement && $reader->next();
                    break;
                case 'text:h':
                    $level = min(6, max(1, (int) $reader->getAttribute('text:outline-level')));
                    $text->add(str_repeat('#', $level).' '.trim($reader->readString()));
                    $atNext = $reader->next();
                    break;
                case 'text:p':
                    $text->add(trim($reader->readString()));
                    $atNext = $reader->next();
                    break;
            }
        }
    }

    /**
     * The text of each paragraph-like element, joining the text elements in it, until they take
     * `$budget` bytes; later ones are empty. Slides drop empty paragraphs; shared strings keep
     * them, since cells point at them by position.
     *
     * @return list<string>
     */
    private function paragraphs(XMLReader $reader, string $textElement, string $paragraphElement, int $budget, bool $keepEmpty = false): array
    {
        $paragraphs = [];
        $current = '';
        $length = 0;

        while ($this->read($reader)) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === $textElement && $length < $budget) {
                $current .= $reader->readString();
            } elseif ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'a:br') {
                $current .= "\n";
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === $paragraphElement) {
                $current = $keepEmpty ? $current : trim($current);

                if ($keepEmpty || $current !== '') {
                    $paragraphs[] = $current;
                    $length += strlen($current);
                }

                $current = '';
            }
        }

        return $paragraphs;
    }

    /**
     * The relationship ids of a part's relationships file, to the paths of their targets.
     *
     * @return array<string, string>
     */
    private function relationshipTargets(ZipArchive $zip, string $path, string $base, OfficeText $text): array
    {
        $reader = $this->xml($zip, $path, $text);
        $targets = [];

        while ($reader !== null && $this->read($reader)) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'Relationship') {
                $target = (string) $reader->getAttribute('Target');
                $targets[(string) $reader->getAttribute('Id')] = str_starts_with($target, '/') ? ltrim($target, '/') : $base.$target;
            }
        }

        return $targets;
    }

    /**
     * A part's XML, checked before and as it is read: null when the file has no such part.
     *
     * @throws UnreadableOfficeFile when it unpacks to too much
     */
    private function xml(ZipArchive $zip, string $name, OfficeText $text): ?XMLReader
    {
        $stat = $zip->statName($name);
        $stream = $stat === false ? false : $zip->getStream($name);

        if ($stat === false || $stream === false) {
            return null;
        }

        $this->ensureWithinLimits($stat['size'], $stat['comp_size'], $text->xmlBytesRead);
        $xml = (string) stream_get_contents($stream, self::MAX_PART_BYTES + 1);
        fclose($stream);
        $this->ensureWithinLimits(strlen($xml), $stat['comp_size'], $text->xmlBytesRead);
        $text->xmlBytesRead += strlen($xml);

        return XMLReader::fromString($xml, null, LIBXML_NONET | (defined('LIBXML_NO_XXE') ? LIBXML_NO_XXE : 0) | LIBXML_COMPACT | LIBXML_NOWARNING | LIBXML_NOERROR);
    }

    /**
     * @throws UnreadableOfficeFile
     */
    private function ensureWithinLimits(int $size, int $packedSize, int $readSoFar): void
    {
        $isTooCompressed = $size > 1024 * 1024 && $size > max(1, $packedSize) * self::MAX_COMPRESSION_RATIO;

        if ($size > self::MAX_PART_BYTES || $isTooCompressed || $readSoFar + $size > self::MAX_TOTAL_BYTES) {
            throw new UnreadableOfficeFile('This file unpacks to far more than its size, so kviqi didn\'t read it.');
        }
    }

    /**
     * The next node, refusing a document type declaration, which could declare entities.
     *
     * @throws UnreadableOfficeFile
     */
    private function read(XMLReader $reader): bool
    {
        $hasNode = $reader->read();

        if ($hasNode && $reader->nodeType === XMLReader::DOC_TYPE) {
            throw new UnreadableOfficeFile('This file has XML kviqi doesn\'t read, so it didn\'t.');
        }

        return $hasNode;
    }

    /**
     * A cell's text, at most `MAX_CELL_CHARACTERS`.
     */
    private function cell(string $value): string
    {
        return mb_substr($value, 0, self::MAX_CELL_CHARACTERS);
    }

    /**
     * The Markdown heading level of a Word paragraph style: Heading 1 to 6 (Overskrift in Danish
     * Word), and Title as 1; 0 for any other.
     */
    private function headingLevel(string $style): int
    {
        if (preg_match('/^(?:heading|overskrift)\s*([1-6])$/i', $style, $match) === 1) {
            return (int) $match[1];
        }

        return in_array(strtolower($style), ['title', 'titel'], true) ? 1 : 0;
    }

    /**
     * The 0-based column of a cell reference such as "C5", or the next column without one.
     */
    private function columnIndex(string $reference, int $next): int
    {
        if (preg_match('/^([A-Z]{1,3})\d+$/', $reference, $match) !== 1) {
            return $next;
        }

        $column = 0;

        foreach (str_split($match[1]) as $letter) {
            $column = $column * 26 + (ord($letter) - 64);
        }

        return $column - 1;
    }

    /**
     * Cells as one CSV line, with the empty columns before the last filled one kept.
     *
     * @param  array<int, string>  $cells
     */
    private function csvLine(array $cells): string
    {
        if ($cells === []) {
            return '';
        }

        $line = [];

        for ($column = 0, $last = max(array_keys($cells)); $column <= $last; $column++) {
            $cell = $cells[$column] ?? '';
            $line[] = preg_match('/[",\n]/', $cell) === 1 ? '"'.str_replace('"', '""', $cell).'"' : $cell;
        }

        return implode(',', $line);
    }
}
