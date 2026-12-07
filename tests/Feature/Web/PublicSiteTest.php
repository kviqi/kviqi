<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends the front page search and link-preview tags in the server HTML', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('<script type="application/ld+json">', false)
        ->assertSee('<title>Tasks, chat and AI agents - '.config('app.name').'</title>', false);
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
        ->assertInertia(fn ($page) => $page
            ->component('changelog')
            ->where('entries.0.version', $newest[1])
            ->where('entries.0.date', $newest[2]));
});

it('lists the front page in the sitemap', function (): void {
    $this->get(route('site.sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('home').'</loc>', false);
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

it('keeps the signed-in app off the SSR server', function (): void {
    config(['inertia.ssr.ensure_bundle_exists' => false]);

    Http::fake();

    $this->get(route('login'))->assertOk();

    Http::assertNothingSent();
});
