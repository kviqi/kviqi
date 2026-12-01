<?php

use App\Actions\Container\GetProjectBrain;
use App\Actions\ProjectFile\ReReadProjectFile;
use App\Actions\ProjectFile\UploadProjectFile;
use App\Ai\Agents\ProjectFileReaderAgent;
use App\Ai\Agents\ProjectFileSummaryAgent;
use App\Enums\ProjectFileReader;
use App\Enums\ProjectFileStatus;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\ReReadProjectFile as ReReadProjectFileTool;
use App\Models\ProjectFile;
use App\Models\ProjectFileChunk;
use App\Models\StackAiSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A project, and the files disk faked.
 *
 * @return array<string, mixed>
 */
function formatsFixture(): array
{
    Storage::fake();

    return taskFixture();
}

/**
 * A zip with these parts, as an Office file is.
 *
 * @param  array<string, string>  $parts
 */
function zippedParts(array $parts): string
{
    $path = tempnam(sys_get_temp_dir(), 'office');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);

    foreach ($parts as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();
    $bytes = (string) file_get_contents($path);
    unlink($path);

    return $bytes;
}

/**
 * All the text kviqi read from a file, in order.
 */
function readText(ProjectFile $file): string
{
    return ProjectFileChunk::query()->where('file_id', $file->id)->orderBy('number')->pluck('content')->implode("\n\n");
}

/**
 * Upload a binary file with its own type.
 *
 * @param  array<string, mixed>  $fixture
 */
function uploadBinaryFile(array $fixture, string $name, string $mimeType, int $kilobytes = 5): ProjectFile
{
    return app(UploadProjectFile::class)
        ->handle($fixture['user'], $fixture['container'], UploadedFile::fake()->create($name, $kilobytes, $mimeType))
        ->refresh();
}

const WORD_NAMESPACE = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';

describe('Office and OpenDocument files', function (): void {
    it('reads a Word document into Markdown, with headings and tables', function (): void {
        $fixture = formatsFixture();
        $document = '<?xml version="1.0"?><w:document '.WORD_NAMESPACE.'><w:body>'
            .'<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>Supplier contract</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t xml:space="preserve">Notice period is </w:t></w:r><w:r><w:t>three months.</w:t></w:r></w:p>'
            .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Item</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Price</w:t></w:r></w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:p><w:r><w:t>Widget</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>10 kr</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            .'<w:p><w:pPr><w:pStyle w:val="Overskrift2"/></w:pPr><w:r><w:t>Opsigelse</w:t></w:r></w:p>'
            .'</w:body></w:document>';

        $file = uploadTextFile($fixture, 'contract.docx', zippedParts(['word/document.xml' => $document]))->refresh();

        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect($file->reader)->toBe(ProjectFileReader::Office);
        expect(readText($file))->toBe("# Supplier contract\n\nNotice period is three months.\n\nItem | Price\nWidget | 10 kr\n\n## Opsigelse");
    });

    it('reads each slide of a presentation under its own heading', function (): void {
        $fixture = formatsFixture();
        $slide = fn (string $text): string => '<?xml version="1.0"?><p:sld xmlns:p="p" xmlns:a="a"><p:cSld><p:spTree><p:sp><p:txBody><a:p><a:r><a:t>'.$text.'</a:t></a:r></a:p></p:txBody></p:sp></p:spTree></p:cSld></p:sld>';

        $file = uploadTextFile($fixture, 'pitch.pptx', zippedParts([
            'ppt/slides/slide2.xml' => $slide('Our prices'),
            'ppt/slides/slide1.xml' => $slide('Welcome to Acme'),
        ]))->refresh();

        expect(readText($file))->toBe("## Slide 1\n\nWelcome to Acme\n\n## Slide 2\n\nOur prices");
    });

    it('reads each sheet of a workbook as CSV rows, keeping empty columns', function (): void {
        $fixture = formatsFixture();

        $file = uploadTextFile($fixture, 'prices.xlsx', zippedParts([
            'xl/workbook.xml' => '<?xml version="1.0"?><workbook xmlns:r="r"><sheets><sheet name="Prices" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0"?><Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/sharedStrings.xml' => '<?xml version="1.0"?><sst><si><t>Item</t></si><si><t>Price</t></si><si><t>Blue, large widget</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0"?><worksheet><sheetData>'
                .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1" t="s"><v>1</v></c></row>'
                .'<row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"/><c r="C2"><v>10</v></c></row>'
                .'</sheetData></worksheet>',
        ]))->refresh();

        expect(readText($file))->toBe("## Prices\n\nItem,,Price\n\"Blue, large widget\",,10");
    });

    it('reads an OpenDocument text', function (): void {
        $fixture = formatsFixture();

        $file = uploadTextFile($fixture, 'notes.odt', zippedParts([
            'content.xml' => '<?xml version="1.0"?><office:document-content xmlns:office="o" xmlns:text="t"><office:body><office:text>'
                .'<text:h text:outline-level="1">Meeting</text:h><text:p>We agreed on <text:span>Friday</text:span>.</text:p>'
                .'</office:text></office:body></office:document-content>',
        ]))->refresh();

        expect(readText($file))->toBe("# Meeting\n\nWe agreed on Friday.");
    });

    it('refuses a part that unpacks to far more than its size', function (): void {
        $fixture = formatsFixture();

        $file = uploadTextFile($fixture, 'bomb.docx', zippedParts(['word/document.xml' => str_repeat(' ', 4 * 1024 * 1024)]))->refresh();

        expect($file->status)->toBe(ProjectFileStatus::Unreadable);
        expect($file->unreadable_reason)->toContain('unpacks to far more');
    });

    it('refuses XML with a DTD, so no entity reaches outside the file, in UTF-16 too', function (): void {
        $fixture = formatsFixture();
        $document = '<?xml version="1.0"?><!DOCTYPE d [<!ENTITY x SYSTEM "file:///etc/passwd">]><w:document '.WORD_NAMESPACE.'><w:body><w:p><w:r><w:t>&x;</w:t></w:r></w:p></w:body></w:document>';
        $utf16 = "\xFF\xFE".mb_convert_encoding(str_replace('version="1.0"', 'version="1.0" encoding="UTF-16"', $document), 'UTF-16LE', 'UTF-8');

        $file = uploadTextFile($fixture, 'evil.docx', zippedParts(['word/document.xml' => $document]))->refresh();
        $wide = uploadTextFile($fixture, 'wide.docx', zippedParts(['word/document.xml' => $utf16]))->refresh();

        foreach ([$file, $wide] as $refused) {
            expect($refused->status)->toBe(ProjectFileStatus::Unreadable);
            expect($refused->unreadable_reason)->toContain('XML kviqi doesn\'t read');
            expect(ProjectFileChunk::query()->where('file_id', $refused->id)->exists())->toBeFalse();
        }
    });

    it('keeps a huge shared string, or a cell repeated across a row, within the text budget', function (): void {
        $fixture = formatsFixture();
        $cells = implode('', array_map(fn (int $column): string => '<c r="'.chr(65 + $column).'1" t="s"><v>0</v></c>', range(0, 25)));
        $rows = implode('', array_map(fn (int $row): string => '<row r="'.$row.'">'.str_replace('1"', $row.'"', $cells).'</row>', range(1, 3)));

        $workbook = uploadTextFile($fixture, 'blowup.xlsx', zippedParts([
            'xl/workbook.xml' => '<?xml version="1.0"?><workbook xmlns:r="r"><sheets><sheet name="S" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0"?><Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/sharedStrings.xml' => '<?xml version="1.0"?><sst><si><t>'.str_repeat('x', 1000000).'</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0"?><worksheet><sheetData>'.$rows.'</sheetData></worksheet>',
        ]))->refresh();
        $spreadsheet = uploadTextFile($fixture, 'blowup.ods', zippedParts([
            'content.xml' => '<?xml version="1.0"?><office:document-content xmlns:office="o" xmlns:table="t" xmlns:text="x"><office:body><office:spreadsheet><table:table table:name="S">'
                .str_repeat('<table:table-row><table:table-cell table:number-columns-repeated="16384"><text:p>'.str_repeat('y', 300000).'</text:p></table:table-cell></table:table-row>', 3)
                .'</table:table></office:spreadsheet></office:body></office:document-content>',
        ]))->refresh();

        foreach ([$workbook, $spreadsheet] as $file) {
            expect($file->status)->toBe(ProjectFileStatus::Ready);
            expect($file->text_characters)->toBeLessThanOrEqual(2 * 1024 * 1024);
        }

        expect(memory_get_peak_usage())->toBeLessThan(512 * 1024 * 1024);
    });

    it('keeps a table inside a Word table in its cell', function (): void {
        $fixture = formatsFixture();
        $cell = fn (string $content): string => '<w:tc>'.$content.'</w:tc>';
        $paragraph = fn (string $text): string => '<w:p><w:r><w:t>'.$text.'</w:t></w:r></w:p>';
        $inner = '<w:tbl><w:tr>'.$cell($paragraph('a')).$cell($paragraph('b')).'</w:tr></w:tbl>';
        $document = '<?xml version="1.0"?><w:document '.WORD_NAMESPACE.'><w:body><w:tbl><w:tr>'
            .$cell($paragraph('Outer').$inner).$cell($paragraph('Right'))
            .'</w:tr></w:tbl></w:body></w:document>';

        $file = uploadTextFile($fixture, 'nested.docx', zippedParts(['word/document.xml' => $document]))->refresh();

        expect(readText($file))->toBe('Outer a | b | Right');
    });

    it('says an old Word file can\'t be read, and a damaged one', function (): void {
        $fixture = formatsFixture();

        $legacy = uploadBinaryFile($fixture, 'old.doc', 'application/msword');
        $damaged = uploadTextFile($fixture, 'broken.docx', 'not a zip')->refresh();

        expect($legacy->status)->toBe(ProjectFileStatus::Unreadable);
        expect($legacy->unreadable_reason)->toContain('.docx');
        expect($damaged->unreadable_reason)->toContain('damaged');
    });
});

describe('PDFs and images', function (): void {
    it('reads a PDF with the stack\'s AI model, then summarises and indexes it', function (): void {
        $fixture = formatsFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileReaderAgent::fake([['text' => "## Page 1\n\nTermination needs three months' notice.", 'summary' => 'The supplier contract.']]);
        ProjectFileSummaryAgent::fake()->preventStrayPrompts();

        $file = uploadBinaryFile($fixture, 'contract.pdf', 'application/pdf');

        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect($file->reader)->toBe(ProjectFileReader::Ai);
        expect($file->summary)->toBe('The supplier contract.');
        expect(ProjectFileChunk::query()->where('file_id', $file->id)->sole())
            ->heading->toBe('Page 1')
            ->content->toContain('three months');
        ProjectFileReaderAgent::assertPrompted(fn ($prompt): bool => count($prompt->attachments) === 1);
    });

    it('reads an image with the AI model too', function (): void {
        $fixture = formatsFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileReaderAgent::fake([['text' => 'A whiteboard with the release plan. Text: "Ship on Friday".', 'summary' => 'A photo of the release plan.']]);

        $file = uploadBinaryFile($fixture, 'board.png', 'image/png');

        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect(readText($file))->toContain('Ship on Friday');
    });

    it('says to add AI settings to read a PDF without them', function (): void {
        $fixture = formatsFixture();

        $file = uploadBinaryFile($fixture, 'contract.pdf', 'application/pdf');

        expect($file->status)->toBe(ProjectFileStatus::Unreadable);
        expect($file->reader)->toBe(ProjectFileReader::Ai);
        expect($file->unreadable_reason)->toContain('Add AI settings');
    });

    it('says so when the AI model can\'t read the file, or it is too big for it', function (): void {
        $fixture = formatsFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileReaderAgent::fake(fn () => throw new RuntimeException('This model does not support PDF input.'));
        ProjectFileSummaryAgent::fake(['Probably a contract.']);
        config(['files.ai_read_max_mb' => 1]);
        config(['files.ai_read_max_mb' => 1]);

        $refused = uploadBinaryFile($fixture, 'contract.pdf', 'application/pdf');
        $tooBig = uploadBinaryFile($fixture, 'scan.pdf', 'application/pdf', kilobytes: 2048);

        expect($refused->status)->toBe(ProjectFileStatus::Unreadable);
        expect($refused->unreadable_reason)->toContain('couldn\'t read this file');
        expect($tooBig->unreadable_reason)->toContain('bigger than the 1 MB');
    });
});

describe('reading again', function (): void {
    it('reads a file again once the workspace has AI settings', function (): void {
        $fixture = formatsFixture();
        $file = uploadBinaryFile($fixture, 'contract.pdf', 'application/pdf');
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileReaderAgent::fake([['text' => "## Page 1\n\nPrices are fixed until 2027.", 'summary' => 'The price agreement.']]);

        $file = app(ReReadProjectFile::class)->handle($file);

        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect($file->unreadable_reason)->toBeNull();
        expect(readText($file))->toContain('fixed until 2027');
    });

    it('won\'t read a file that is still being read', function (): void {
        $fixture = formatsFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');
        $file->update(['status' => ProjectFileStatus::Processing]);

        expectValidationError(fn () => app(ReReadProjectFile::class)->handle($file), 'file');
    });

    it('reads again through the personal MCP', function (): void {
        $fixture = formatsFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');

        PersonalServer::actingAs($fixture['user'])->tool(ReReadProjectFileTool::class, ['file' => $file->public_id])
            ->assertOk()
            ->assertStructuredContentPath('status', ProjectFileStatus::Ready->value);
    });
});

describe('the project brain', function (): void {
    it('lists the project\'s newest files, with their summaries\' first lines and why one has no text', function (): void {
        $fixture = formatsFixture();
        uploadTextFile($fixture, 'notes.md', 'Notes');
        $pdf = uploadBinaryFile($fixture, 'contract.pdf', 'application/pdf');

        $files = app(GetProjectBrain::class)->handle($fixture['container'], $fixture['user'])['files'];

        expect(array_column($files, 'name'))->toBe(['contract.pdf', 'notes.md']);
        expect($files[0]['id'])->toBe($pdf->public_id);
        expect($files[0]['unreadable_reason'])->toContain('Add AI settings');
    });
});

describe('files read before every format was', function (): void {
    it('reads again the files left unreadable with no reason', function (): void {
        $fixture = formatsFixture();
        $old = uploadTextFile($fixture, 'notes.md', 'Old notes');
        $old->update(['status' => ProjectFileStatus::Unreadable, 'unreadable_reason' => null]);
        $known = uploadBinaryFile($fixture, 'old.doc', 'application/msword');

        $this->artisan('kviqi:reread-unreadable-files')->assertSuccessful();

        expect($old->refresh()->status)->toBe(ProjectFileStatus::Ready);
        expect($known->refresh()->status)->toBe(ProjectFileStatus::Unreadable);
    });
});
