# Standup AI

Workspace admins can enable a standup assistant that summarizes each member's recent task activity.

## Enable it (stack admins)

1. Open **Stack settings → AI**.
2. Turn on **Enable standup AI**.
3. Choose a provider and model (Gemini is the default).
4. Paste your own API key (BYOK). The key is stored encrypted and is never sent back to the browser.

Platform admins can also manage these settings. Members cannot.

## Run a standup

On the dashboard, the right-hand card under assigned tasks is **Standup**.

- Click **Run standup**.
- The assistant looks at task status changes, moves, and comments since your last run (or the last 24 hours if you have never run it).
- Results appear as a short list of pointers. Notes from the last 7 days stay on the card.

Generation runs in the background on the `ai` queue so the dashboard stays responsive. The card polls until the summary is ready, and live updates refresh your other open sessions.

The same stack AI settings power the status brief on containers.

Queue workers must listen to the `ai` queue, for example `php artisan queue:work --queue=ai`.

New installs need the standup and Laravel AI conversation migrations applied; do not treat a local test-database migrate as a production migrate.

## API

- `GET /api/v1/standup` — current notes and feature state
- `POST /api/v1/standup` — queue a run (`202`)
- `GET /api/v1/ai-settings` — admin settings + provider catalog
- `PUT /api/v1/ai-settings` — update provider, model, enablement, and optional API key
