import { createInertiaApp } from '@inertiajs/react';
import { pageTitle, withApp } from '@/lib/inertia-app';
import Changelog from '@/pages/changelog';
import DocsIndex from '@/pages/docs/index';
import DocShow from '@/pages/docs/show';
import Welcome from '@/pages/welcome';

/**
 * The server entry, built with `npm run build:ssr` and served by `php artisan inertia:start-ssr`.
 *
 * Only the public pages (front page, docs, changelog) are rendered here
 * (`AppServiceProvider::configureSsr`), so crawlers that don't run JavaScript see their content.
 * Listing them explicitly keeps the rest of the app, and browser-only code, out of the server bundle.
 */
const pages = {
    welcome: Welcome,
    changelog: Changelog,
    'docs/index': DocsIndex,
    'docs/show': DocShow,
};

createInertiaApp({
    title: pageTitle,
    resolve: (name) => pages[name as keyof typeof pages],
    withApp,
});
