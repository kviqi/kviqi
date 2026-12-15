# Files

A project keeps its files: specs, contracts, notes, screenshots. Open a project's **Files** to add them, or add one on a task or under a comment; it lands in the task's project either way. Everyone who can see the project sees its files. A file added on a task that is in several projects goes into the one you see the task in, and a task lists only the files in projects you can see.

A moment after an upload, kviqi reads the file:

- **Text formats** (text, Markdown, CSV, JSON, YAML, HTML and code) are read as they are, split into searchable parts, and get a short summary, written with the workspace's AI settings (Settings → AI). Without AI settings there is no summary, but the file is still searchable.
- **Word, PowerPoint and Excel** (.docx, .pptx, .xlsx) and their OpenDocument cousins (.odt, .odp, .ods) are read from the text inside them: Word headings and tables, each slide's text, and each sheet's rows. Old .doc, .ppt and .xls files can't be read.
- **PDFs and images** (PNG, JPEG, GIF, WebP) are read by the workspace's AI model: a PDF's text page by page, and what an image shows plus any text in it. This needs AI settings, and files up to 10 MB (`FILES_AI_READ_MAX_MB`). Gemini, OpenAI and Anthropic models read both; through OpenRouter it depends on the model.
- A file kviqi can't read is still listed and downloadable, and says why. **Read again** (`reread_project_file`) tries once more, for example after adding AI settings.

Upload a new version and kviqi reads it again; older versions stay, to download. You can rename a file, show it on a task, and delete it if you added it (a stack admin can delete any).

## For agents and your own AI

Every agent can list, search and read the files of the projects its run reaches, with `list_project_files`, `get_project_file`, `search_project_files` and `read_project_file`, and `get_project` lists a project's newest files. The personal MCP has the same tools, and everything the Files panel does: `upload_project_file`, `upload_project_file_version`, `rename_project_file`, `attach_project_file`, `delete_project_file`, `download_project_file` and `reread_project_file`. Files are also MCP resources, at `kviqi://projects/{project}/files/{file}`.

Agents can save Markdown and text files they wrote, such as a report or meeting notes, with `save_project_file`: a new file or a new version of one, up to 1 MB of text. It is **Ask first**: you get an approval card with the whole file, and only you see what's in it. A routine saves straight away where its May do has Files on Do it. An agent saves into the project of its task, the project whose chat it answers in, any project you can see from your direct inbox chat, or its routine's scope — never into an unrelated project it can only read from a task or group chat. The file shows as added by the agent, for you, and you can delete it too. Planning runs never save files.

Search matches words, with each part searched together with its file's name, its summary's first line and its heading, so "notice period" finds the part of the contract that's about it.

## Storage

Files are never on a public address. Downloads go through kviqi, which checks who may see the project; links handed to the API and the MCP work for 5 minutes. A download is always an attachment, and HTML, SVG and other types a browser could run come as plain bytes. Only PDFs and images are shown in the browser, from kviqi itself and sandboxed.

| Setting | What it does |
| --- | --- |
| `FILESYSTEM_DISK` | Laravel's default disk, which is where files are kept. `local` (the default) keeps them in `storage/app/private`. On Laravel Cloud, attaching a bucket sets it to the bucket's disk, along with `LARAVEL_CLOUD_DISK_CONFIG`, which Laravel turns into that disk. Elsewhere, point it at an `s3` disk (R2, MinIO) with the `AWS_*` variables |
| `FILES_MAX_SIZE_MB` | The largest file, 50 MB by default |
| `FILES_AI_READ_MAX_MB` | The largest PDF or image the AI model is asked to read, 10 MB by default |
| `DB_QUEUE_RETRY_AFTER`, `REDIS_QUEUE_RETRY_AFTER` | How long the queue waits before it gives an unfinished job to another worker. Reading one file may take 300 seconds, so leave these unset (360 by default) or above 300, or a long read runs twice. `composer dev` runs the queue with no time limit |
| `FILES_MCP_MAX_SIZE_MB` | The largest file uploaded through the MCP, as text or base64, 10 MB by default |

Deleted files leave everything straight away; their bytes are removed 30 days later by `php artisan kviqi:purge-project-files`. Run it now and then, or on a schedule where there is one.

Each version remembers the disk it was stored on, so changing `FILESYSTEM_DISK` later leaves older files where they are. A write that fails is an error, not a file with nothing behind it.

Files added before kviqi read Office files, PDFs and images are marked unreadable with no reason. `php artisan kviqi:reread-unreadable-files` reads them again.
