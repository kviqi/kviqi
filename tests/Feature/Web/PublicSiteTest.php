<?php

use App\Actions\Docs\ListDocs;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends the front page search and link-preview tags in the server HTML', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('home').'" data-inertia="canonical">', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('<script type="application/ld+json" data-inertia="structured-data">', false)
        ->assertSee('<title>Open-source task manager for AI coding agents - '.config('app.name').'</title>', false)
        ->assertInertia(fn ($page) => $page
            ->component('welcome')
            ->where('seo.canonical', route('home'))
            ->where('seo.ogType', 'website'));
});

it('keeps the front page tags off other pages', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('og:title', false)
        ->assertSee('<title>'.config('app.name').'</title>', false);
});

it('points robots.txt at the sitemap, without a session cookie', function (): void {
    $response = $this->get(route('site.robots'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.route('site.sitemap'), false);

    expect($response->headers->getCookies())->toBeEmpty();
});

it('shows the changelog to anyone, newest release first', function (): void {
    preg_match('/^## (\S+) - (\d{4}-\d{2}-\d{2})$/m', (string) file_get_contents(base_path('CHANGELOG.md')), $newest);

    $this->get(route('changelog'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('changelog').'" data-inertia="canonical">', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<script type="application/ld+json" data-inertia="structured-data">', false)
        ->assertInertia(fn ($page) => $page
            ->component('changelog')
            ->where('seo.canonical', route('changelog'))
            ->where('entries.0.version', $newest[1])
            ->where('entries.0.date', $newest[2]));
});

it('serves the public docs index and each feature guide with SEO tags', function (): void {
    $this->get(route('docs.index'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('docs.index').'" data-inertia="canonical">', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<script type="application/ld+json" data-inertia="structured-data">', false)
        ->assertInertia(fn ($page) => $page
            ->component('docs/index')
            ->where('seo.canonical', route('docs.index'))
            ->has('docs', count(ListDocs::slugs())));

    $this->get(route('docs.show', 'agents'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('docs.show', 'agents').'" data-inertia="canonical">', false)
        ->assertSee('<meta property="og:type" content="article" data-inertia="og:type">', false)
        ->assertSee('"@type":"TechArticle"', false)
        ->assertInertia(fn ($page) => $page
            ->component('docs/show')
            ->where('seo.canonical', route('docs.show', 'agents'))
            ->where('seo.ogType', 'article')
            ->where('doc.slug', 'agents')
            ->where('doc.title', 'AI Coding & Review Agents'));

    $this->get('/docs/does-not-exist')->assertNotFound();
});

it('lists the front page, docs and changelog in the sitemap', function (): void {
    $response = $this->get(route('site.sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('home').'</loc>', false)
        ->assertSee('<loc>'.route('docs.index').'</loc>', false)
        ->assertSee('<loc>'.route('changelog').'</loc>', false);

    foreach (ListDocs::slugs() as $slug) {
        $response->assertSee('<loc>'.route('docs.show', $slug).'</loc>', false);
    }
});

it('loads Cloudflare Web Analytics only when its token is set', function (): void {
    $this->get(route('login'))->assertDontSee('cloudflareinsights', false);

    config(['services.cloudflare_web_analytics.token' => 'test-token']);

    $this->get(route('login'))
        ->assertSee('<script async src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon=\'{"token":"test-token"}\'></script>', false);
});

it('renders the front page on the SSR server', function (): void {
    config(['inertia.ssr.ensure_bundle_exists' => false]);

    Http::fake([
        '*' => Http::response([
            'head' => [],
            'body' => '<div id="app" data-server-rendered="true"><h1>Hand it to an agent.</h1></div>',
        ]),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<h1>Hand it to an agent.</h1>', false);

    Http::assertSent(fn (Request $request): bool => $request['component'] === 'welcome');
});

it('renders public docs pages on the SSR server', function (): void {
    config(['inertia.ssr.ensure_bundle_exists' => false]);

    Http::fake([
        '*' => Http::response([
            'head' => [],
            'body' => '<div id="app" data-server-rendered="true"><h1>AI Coding &amp; Review Agents</h1></div>',
        ]),
    ]);

    $this->get(route('docs.show', 'agents'))
        ->assertOk()
        ->assertSee('<h1>AI Coding &amp; Review Agents</h1>', false);

    Http::assertSent(fn (Request $request): bool => $request['component'] === 'docs/show');
});

it('keeps the signed-in app off the SSR server', function (): void {
    config(['inertia.ssr.ensure_bundle_exists' => false]);

    Http::fake();

    $this->get(route('login'))->assertOk();

    Http::assertNothingSent();
});
