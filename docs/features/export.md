# Export

Take your data out of kviqi as one zip.

- **Everything in the stack:** a stack admin starts it in Stack settings → Export, or with the personal MCP tool `start_stack_export`.
- **Your own data:** anyone starts it in Settings → Profile → Export my data, or with `start_my_export`.

The zip is built in the background. When it's ready, the person who started it gets an email with a download link. The export also shows on its settings page with its status and the link, so a stack without a mailer still gets it. Only one export of each kind runs at a time.

## The download link

The link is signed and works for 7 days. It also needs you signed in as the person who started the export, still in the same stack, so a forwarded email doesn't leak anything. A stack export also needs you to still be a stack admin: someone who was demoted can't download one they started earlier. After 7 days the zip is deleted: daily by `kviqi:purge-exports` when the scheduler runs, and whenever someone in the stack starts a new export. A failed export's record goes after 7 days too. When someone's account is deleted, their exports go at the next purge.

If building fails, the export page and the email say so in plain words; the details go to the server's log. An export that waits in the queue for over an hour (no queue worker running, say), or whose build stopped, is marked failed when the export page next looks, so a new one can start.

## What's in the zip

One JSON file per kind, each an array of records with their `id` and `public_id` kept, so references between them (a task's `container_id`, a comment's `task_id`) still work:

| File | Stack export | Personal export |
| --- | --- | --- |
| `projects.json`, `sprints.json`, `lists.json` | All of them | — |
| `tasks.json`, `subtasks.json` | All of them | The ones assigned to you that you can still open |
| `task_assignees.json` | Who is assigned to which task | Your own assignments |
| `task_placements.json` | Where tasks also show in other sprints and lists, with their status and order there | — |
| `sprint_series.json` | The series sprints belong to | — |
| `tags.json`, `task_tags.json` | All tags and which tasks have them | — |
| `users.json` | The stack's members: name, email, role | — (see `profile.json`) |
| `teams.json`, `status_sets.json`, `statuses.json` | All of them, so tasks' `team_id` and `status_id` and projects' `status_set_id` resolve | — |
| `comments.json` | All of them | The ones you wrote |
| `todos.json` | — | Yours |
| `chats.json`, `chat_messages.json` | Group chats and channels, with all their messages | Every chat you're in, direct ones too, with the messages you wrote |
| `notes.json` | All of them | The ones you wrote |
| `agents.json`, `routines.json` | All of them | The ones you own |
| `files.json` and `files/` | All files, chat uploads included | The files you uploaded |
| `profile.json` | — | Your name, email, role and notification settings |
| `manifest.json` | Format version, scope, export time, counts per kind and any skipped files | The same |

Each file comes out as its current version, byte for byte, at `files/<file id>/<name>`; its record in `files.json` says where (`export_path`) and has its size and SHA-256. A file whose stored bytes are missing or don't read back whole keeps its record with no `export_path`, and is listed under `skipped_files` in `manifest.json` with the reason. Older versions of a file are not included.

**A stack export has everything in the stack**, private projects, private channels and every note included, even ones the admin who starts it can't open in the app. Starting a stack export is a stack admin's right for that reason, and the export page says so.

Left out on purpose:

- **Secrets:** AI keys, API and run tokens, connection credentials, mail passwords and passwords never leave kviqi. Every exported table has an allowlist of columns (`app/Actions/Export/Helpers/ExportColumns.php`), so a new column stays out until someone allows it. The JSON columns that do go in (a routine's delivery and permissions, an agent's tools) hold channels, tasks, email addresses, levels and tool names, never credentials.
- **Direct messages and personal todos** are not in the stack export: each person takes theirs in their own export.
- Anything deleted, the activity log, bookmarks, notifications, agent runs, standups and briefs. These are kviqi's record of what happened rather than something a person wrote, or they are rebuilt from the exported data.

### Your own data (GDPR)

The personal export covers the stack you're in now: your profile and notification settings, the tasks assigned to you, and what you wrote, own or uploaded there. It doesn't cover the activity log, bookmarks, notifications or agent runs. Someone without a stack can't start one; ask whoever runs your kviqi instead.

Importing a zip into another kviqi isn't possible yet; `manifest.json`'s `format_version` is there for it.

## Self-hosting

A big stack can take a while to export. The job runs on the `ai` queue like every other background job, so the existing worker picks it up with no new setup. It may run for up to 15 minutes, so the `ai` queue's `retry_after` defaults to 960 seconds. The trade-off: any `ai` job whose worker crashes now waits up to 16 minutes before it is tried again, and a long export keeps one `ai` worker busy while it runs. Run a second `ai` worker if that matters to you. If you set `DB_QUEUE_RETRY_AFTER` or `REDIS_QUEUE_RETRY_AFTER` yourself, keep it above 900.

The zip is built in the system's temporary folder, then stored on the default disk under `exports/`, or on the private `local` disk when the default disk serves its files publicly (the `public` disk), so only the signed link hands out a zip. Files on a local disk are zipped from where they are; files on any other disk are copied to the temporary folder first, so it needs free space of about the stack's files plus the zip. `kviqi:purge-exports` also removes work folders a killed build left behind.
