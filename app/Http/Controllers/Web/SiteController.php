<?php

namespace App\Http\Controllers\Web;

use App\Actions\Changelog\ListChangelog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The public front page and changelog, and the files search engines read:
 * robots.txt and the sitemap. They use this server's own address, so a self-hosted kviqi
 * lists itself.
 */
class SiteController extends Controller
{
    /** The front page, with its search and link-preview tags in the HTML the server sends. */
    public function home(): InertiaResponse
    {
        return Inertia::render('welcome')->withViewData([
            'headView' => 'site.home-head',
            'title' => 'Tasks, chat and AI agents - '.config('app.name'),
        ]);
    }

    /** What changed in each release, from `CHANGELOG.md`, for anyone: signed in or not. */
    public function changelog(ListChangelog $listChangelog): InertiaResponse
    {
        return Inertia::render('changelog', [
            'entries' => $listChangelog->handle(),
        ])->withViewData([
            'title' => 'Changelog - '.config('app.name'),
        ]);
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
            ->view('site.sitemap')
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
