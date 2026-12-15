<?php

namespace App\Http\Controllers\Web;

use App\Actions\Changelog\ListChangelog;
use App\Actions\Docs\ListDocs;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The public front page, docs, and changelog, and the files search engines read:
 * robots.txt and the sitemap. They use this server's own address, so a self-hosted kviqi
 * lists itself.
 */
class SiteController extends Controller
{
    /** The front page, with its search and link-preview tags in the HTML the server sends. */
    public function home(): InertiaResponse
    {
        $appName = (string) config('app.name');
        $homeUrl = route('home');
        $organizationId = $homeUrl.'#organization';
        $logo = asset('images/app-logo.png');
        $headTitle = 'Open-source task manager for AI coding agents';
        $description = 'Turn Claude Code, Codex, Cursor, Antigravity, Gemini CLI, Qwen Code, or opencode into an agent workforce. Free, self-hosted tasks, team chat, project files, and MCP.';

        $seo = $this->seo(
            headTitle: $headTitle,
            title: $headTitle.' - '.$appName,
            description: $description,
            canonical: $homeUrl,
            structuredData: [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id' => $organizationId,
                        'name' => $appName,
                        'url' => $homeUrl,
                        'logo' => $logo,
                        'sameAs' => ['https://github.com/kviqi/kviqi'],
                    ],
                    [
                        '@type' => 'SoftwareApplication',
                        'name' => $appName,
                        'url' => $homeUrl,
                        'description' => $description,
                        'applicationCategory' => 'DeveloperApplication',
                        'operatingSystem' => 'Web, Linux, macOS, Windows',
                        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
                        'publisher' => ['@id' => $organizationId],
                    ],
                ],
            ],
        );

        return $this->renderPublic('welcome', [], $seo);
    }

    /** Public guides index, from `docs/features/*.md`. */
    public function docs(ListDocs $listDocs): InertiaResponse
    {
        $appName = (string) config('app.name');
        $headTitle = 'Documentation & Guides';
        $title = $headTitle.' - '.$appName;
        $description = 'Guides for running AI coding agents (Claude Code, Codex, Cursor, Antigravity, Gemini CLI, Qwen Code, opencode), MCP server setup, project files, routines, and self-hosting in '.$appName.'.';
        $canonical = route('docs.index');

        $seo = $this->seo(
            headTitle: $headTitle,
            title: $title,
            description: $description,
            canonical: $canonical,
            structuredData: [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        'name' => $title,
                        'description' => $description,
                        'url' => $canonical,
                    ],
                    $this->breadcrumbs([
                        ['name' => $appName, 'url' => route('home')],
                        ['name' => 'Docs', 'url' => $canonical],
                    ]),
                ],
            ],
        );

        return $this->renderPublic('docs/index', [
            'docs' => $listDocs->all(),
        ], $seo);
    }

    /** One public feature guide, rendered from `docs/features/<slug>.md`. */
    public function doc(string $slug, ListDocs $listDocs): InertiaResponse
    {
        $doc = $listDocs->find($slug);

        abort_if($doc === null, 404);

        $appName = (string) config('app.name');
        $headTitle = $doc->title.' - Docs';
        $title = $headTitle.' - '.$appName;
        $canonical = route('docs.show', $doc->slug);

        $seo = $this->seo(
            headTitle: $headTitle,
            title: $title,
            description: $doc->description,
            canonical: $canonical,
            ogType: 'article',
            structuredData: [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'TechArticle',
                        'headline' => $doc->title,
                        'description' => $doc->description,
                        'url' => $canonical,
                        'publisher' => [
                            '@type' => 'Organization',
                            'name' => $appName,
                            'url' => route('home'),
                        ],
                    ],
                    $this->breadcrumbs([
                        ['name' => $appName, 'url' => route('home')],
                        ['name' => 'Docs', 'url' => route('docs.index')],
                        ['name' => $doc->title, 'url' => $canonical],
                    ]),
                ],
            ],
        );

        return $this->renderPublic('docs/show', [
            'doc' => $doc,
            'docs' => $listDocs->all(),
        ], $seo);
    }

    /** What changed in each release, from `CHANGELOG.md`, for anyone: signed in or not. */
    public function changelog(ListChangelog $listChangelog): InertiaResponse
    {
        $appName = (string) config('app.name');
        $headTitle = 'Changelog';
        $title = $headTitle.' - '.$appName;
        $description = 'Release notes and new features in '.$appName.': AI coding agents, MCP server, project files, routines, and desktop app updates.';
        $canonical = route('changelog');

        $seo = $this->seo(
            headTitle: $headTitle,
            title: $title,
            description: $description,
            canonical: $canonical,
            structuredData: [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        'name' => $title,
                        'description' => $description,
                        'url' => $canonical,
                    ],
                    $this->breadcrumbs([
                        ['name' => $appName, 'url' => route('home')],
                        ['name' => 'Changelog', 'url' => $canonical],
                    ]),
                ],
            ],
        );

        return $this->renderPublic('changelog', [
            'entries' => $listChangelog->handle(),
        ], $seo);
    }

    public function robots(): Response
    {
        return response()
            ->view('site.robots')
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        return response()
            ->view('site.sitemap', [
                'docSlugs' => ListDocs::slugs(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Render a public page with its SEO tags shared to both React (`PublicHead`)
     * and the non-SSR Blade fallback (`site.page-head`).
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $seo
     */
    private function renderPublic(string $component, array $props, array $seo): InertiaResponse
    {
        return Inertia::render($component, [
            ...$props,
            'seo' => $seo,
        ])->withViewData([
            'headView' => 'site.page-head',
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $structuredData
     * @return array<string, mixed>
     */
    private function seo(
        string $headTitle,
        string $title,
        string $description,
        string $canonical,
        string $ogType = 'website',
        ?array $structuredData = null,
    ): array {
        $appName = (string) config('app.name');

        return [
            'title' => $title,
            'headTitle' => $headTitle,
            'description' => $description,
            'canonical' => $canonical,
            'ogType' => $ogType,
            'siteName' => $appName,
            'image' => asset('images/app-logo.png'),
            'imageAlt' => 'The '.$appName.' logo',
            'structuredData' => $structuredData,
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ],
                $items,
                array_keys($items),
            ),
        ];
    }
}
