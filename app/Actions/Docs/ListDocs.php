<?php

namespace App\Actions\Docs;

use App\Actions\Docs\Data\DocPageData;
use App\Actions\Docs\Data\DocPageSummaryData;
use Illuminate\Support\Facades\File;

/**
 * The public feature guides read from `docs/features/*.md`. Each entry maps a URL slug to its
 * Markdown file, page title and search description, and is listed in `/docs` and `sitemap.xml`.
 */
class ListDocs
{
    /**
     * @var array<string, array{title: string, description: string, summary: string, path: string}>
     */
    private const array PAGES = [
        'agents' => [
            'title' => 'AI Coding & Review Agents',
            'description' => 'Run Claude Code, Antigravity, Codex, Cursor, Gemini CLI, Qwen Code, or opencode agents on tasks, comments, and pull requests from your own machine or shared server.',
            'summary' => 'Connect your machine or a shared server to run Claude Code, Antigravity, Codex, Cursor, Gemini CLI, Qwen Code, or opencode on tasks and PRs.',
            'path' => 'docs/features/agents.md',
        ],
        'mcp' => [
            'title' => 'MCP Server — Use kviqi from Your Own AI',
            'description' => 'Connect Claude Desktop, Claude Code, or any MCP client to kviqi to read and manage tasks, comments, projects, files, and AI agents with your permissions.',
            'summary' => 'Connect Claude or any MCP-compatible AI directly to kviqi to manage tasks, projects, files, and agents.',
            'path' => 'docs/features/mcp.md',
        ],
        'desktop-app' => [
            'title' => 'Desktop App for Linux',
            'description' => 'Install the Tauri desktop app for kviqi on Linux to open your workspace in its own window and run local AI agents with automatic updates.',
            'summary' => 'Open kviqi in its own Linux desktop window and run your local agents with nothing else to install.',
            'path' => 'docs/features/desktop-app.md',
        ],
        'files' => [
            'title' => 'Project Files & AI Document Search',
            'description' => 'Attach specs, PDFs, Office documents, Markdown, and screenshots to projects and tasks. kviqi reads, summarizes, and indexes them for search and AI agents.',
            'summary' => 'Store specs, Office docs, PDFs, and screenshots on projects and tasks so people and AI agents can search and read them.',
            'path' => 'docs/features/files.md',
        ],
        'routines' => [
            'title' => 'Scheduled AI Routines',
            'description' => 'Schedule AI agents to run hourly, daily, weekly, or monthly and deliver project status reports, stale-task checks, and PR summaries to chat or email.',
            'summary' => 'Run AI agents on a schedule to post status reports, review queues, or stale-task summaries to chat, tasks, or email.',
            'path' => 'docs/features/routines.md',
        ],
        'export' => [
            'title' => 'Stack & Personal Data Export',
            'description' => 'Export your entire kviqi stack or your personal data (GDPR) as a downloadable zip of JSON records and project files, with secrets excluded.',
            'summary' => 'Download everything in a stack or your own personal data as a zip of JSON records and project files.',
            'path' => 'docs/features/export.md',
        ],
        'standup-ai' => [
            'title' => 'Standup AI Summaries',
            'description' => 'Enable Standup AI in kviqi with your own API key (BYOK) to automatically summarize each team member\'s recent task activity.',
            'summary' => 'Summarize each team member\'s recent task activity automatically using your own AI provider key.',
            'path' => 'docs/features/standup-ai.md',
        ],
    ];

    /**
     * All valid public doc slugs, for route constraints.
     *
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    /**
     * All public guides, in sidebar order.
     *
     * @return list<DocPageSummaryData>
     */
    public function all(): array
    {
        $pages = [];

        foreach (self::PAGES as $slug => $meta) {
            $pages[] = new DocPageSummaryData(
                slug: $slug,
                title: $meta['title'],
                summary: $meta['summary'],
            );
        }

        return $pages;
    }

    /**
     * Load one guide by its slug, or null when unknown or missing on disk.
     */
    public function find(string $slug): ?DocPageData
    {
        $meta = self::PAGES[$slug] ?? null;

        if ($meta === null) {
            return null;
        }

        $path = base_path($meta['path']);

        if (! File::exists($path)) {
            return null;
        }

        $raw = File::get($path);
        // Strip the leading `# Heading` line so the page renders a single H1 in its hero.
        $body = trim((string) preg_replace('/\A#\s+[^\r\n]+\R*/', '', $raw, 1));

        return new DocPageData(
            slug: $slug,
            title: $meta['title'],
            description: $meta['description'],
            summary: $meta['summary'],
            body: $body,
        );
    }
}
