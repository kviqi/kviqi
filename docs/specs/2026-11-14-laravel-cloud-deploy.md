# Spec: Deploy to Laravel Cloud

**Date:** 2026-11-14
**Author:** MKF
**Status:** In use. kviqi.com runs on Laravel Cloud from this checklist
**Scope:** Deployment. No app code changes

A short checklist for running the kviqi server on [Laravel Cloud](https://cloud.laravel.com), as an alternative to the [homelab deploy](2026-11-10-homelab-deploy.md). The code must keep working without Cloud ([ADR-0002](../adr/0002-agent-platform-and-deployment-model.md)), so nothing here may need a Cloud-only feature.

## Why it works

- **Multi-tenancy is in the app.** Stacks are rows in one database, scoped by `stack_id`. There are no per-tenant databases or subdomains.
- **Runtimes only call out.** `kviqi` on a laptop or the homelab polls `/api/v1` and calls the MCP gateway over HTTPS, so it doesn't matter where the server runs.
- **The scheduler is only for API machines.** Follow-ups and routines start when a runtime syncs, and pull request status refreshes when someone looks. API machines never sync, so the scheduler starts theirs.

## Checklist

### The app

- [ ] Create the application from the GitHub repository, deploying `main`.
- [ ] PHP 8.5.
- [ ] Build commands: `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`, then `npm ci --audit false` and `npm run build:ssr`. It builds the browser assets and `bootstrap/ssr/ssr.js`. The build downloads nothing beyond packages: the fonts are in `resources/fonts`.
- [ ] Turn on Inertia SSR in Cloud, so it runs `php artisan inertia:start-ssr` next to the app. The front page is rendered there, so crawlers that don't run JavaScript see its content. Without it the page still works, but its HTML has only the title and meta tags. Check with `curl -s https://<domain>/ | grep '<h1'`.
- [ ] Deploy command: `php artisan migrate --force`.
- [ ] A custom domain, if wanted, with `APP_URL` set to it.

### Data

- [ ] A Postgres database. Postgres is what the app uses in development and CI.
- [ ] A cache. Use the database cache store, or a managed Redis-compatible cache if one is attached.
- [ ] Object storage only if uploads are added later. Nothing writes to local disk that must survive a deploy today.

### Processes

- [ ] A queue worker listening to the **`ai`** queue (`php artisan queue:work --queue=ai`). Every job goes there (see `.ai/rules/appconfig.md`), so a worker on `default` does nothing.
- [ ] The scheduler turned on. It starts due routines and follow-ups of agents on API machines every minute (`kviqi:start-due-api-work`). Machines that sync don't need it.
- [ ] A second worker for runs on API machines: `php artisan queue:work agents --queue=agents --tries=1 --timeout=720`. They run for up to ten minutes, so they have their own connection, with `retry_after` set in code. Without it, runs on API machines stay queued.
- [ ] WebSockets: a managed Reverb cluster, with the `REVERB_*` and `VITE_REVERB_*` values Cloud gives. Without it the app still works, but pages update by polling instead of live.

### Environment

- [ ] `APP_KEY`: generate it once and keep a copy somewhere safe. The stack's AI key and GitHub token are encrypted with it. If it changes, they stop working and must be saved again.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=info`.
- [ ] `QUEUE_CONNECTION=database` (or `redis`), with the queue name `ai`.
- [ ] `BROADCAST_CONNECTION=reverb` when Reverb is attached.
- [ ] Mail settings, for invites and password resets.
- [ ] `SANCTUM_TOKEN_LIFETIME_DAYS`, as in `.env.example`.
- [ ] The AI provider keys for standups and container briefs (`AI_DEFAULT_PROVIDER` and its key), or leave them out and set the key per stack in settings.

### After the first deploy

- [ ] Sign up, create a stack, and check that the dashboard loads.
- [ ] Pair a runtime against the new URL with `kviqi setup`, and run a research agent on a task.
- [ ] Check that a page updates live when something changes in another tab.
- [ ] Turn on database backups in Cloud.

## Things to watch

- **Sleeping.** If the app or database sleeps when idle, the first request after a quiet period is slow, and so is the first runtime poll. Nothing breaks.
- **Cost.** kviqi has no paid plans, so the server's cost is ours. Compare it with the homelab before moving.
- **Keep it portable.** Don't use Cloud-only features in the code. Everything here also works on the homelab or a plain Docker host.
