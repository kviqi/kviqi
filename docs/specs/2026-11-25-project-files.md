# Spec: Project files and the project's knowledge

**Date:** 2026-11-25
**Author:** Claude, for MKF
**Status:** Approved by MKF on 2026-11-25. See Decisions at the end
**Scope:** Storing files on a project, turning them into knowledge agents can search and read, and the tools they read them with (MCP and the agent gateway)

Replaces the description of the kviqi task "Files" (`cepwmjvtcr`), under "Projects as a home base" (`8tk5dz22eu`), and feeds the project brain (`wH5Cr7nr9a`, built: `GetProjectBrain` and the "Ask anything about this project" chat).

## Why

A project is meant to be a small second brain. Today it holds tasks, comments, the notice board, the chat and standups, but no files: there is no upload anywhere in kviqi. The specs, contracts, price lists, meeting notes and screenshots a project runs on live somewhere else, so neither people nor agents can find them from the project.

## What you do

1. On a project, you open **Files** and drop in files: a PDF contract, a Word spec, a spreadsheet, Markdown notes, screenshots. You can also attach a file to a task or a comment; it shows up in the project's Files too.
2. Each file shows its name, who added it and when, and a short **summary** of what's in it, written by kviqi a moment after the upload.
3. An agent working on a task in the project, or chatting in its channel, can see the project's files, search them ("what does the contract say about notice periods?"), and read the parts it needs. So can your own AI through the personal MCP, and the project's "Ask anything" chat.
4. You upload a new version of a file, and kviqi redoes its summary and its search index. Older versions stay available.

## The parts

### 1. Storage

- **Where the bytes go:** a Laravel filesystem disk, `files`, separate from everything else. Locally it's the `local` disk. In production it's any S3-compatible bucket: Laravel Cloud's object storage, Cloudflare R2, or MinIO on the homelab. Nothing depends on a Laravel Cloud-only feature (ADR 0002), because the S3 driver works with all of them.
- **Never public:** files are never served from a public URL. Downloads go through kviqi, which checks who may see the project, and then redirect to a short-lived signed URL (S3) or stream the file (local).
- **Data:**

| Table | Columns |
| --- | --- |
| `project_files` | `public_id`, `stack_id`, `container_id`, `uploaded_by`, `task_id` and `comment_id` (nullable; where it was attached), `name`, `current_version_id`, `summary` (text, nullable), `status` (`processing`, `ready`, `unreadable`, `failed`), timestamps, soft deletes |
| `project_file_versions` | `file_id`, `number`, `disk`, `path`, `mime_type`, `size`, `sha256`, `uploaded_by`, `created_at` |
| `project_file_chunks` | `file_id`, `version_id`, `number`, `content` (text), `heading` (nullable), `page` (nullable), `search_vector` (Postgres `tsvector`, generated), later `embedding` (vector, nullable) |

- **Limits:** 50 MB per file by default, set in config. No storage quota per stack while kviqi is personal first; a config value can add one later.
- **Visibility:** a file belongs to its project and follows the project's visibility (stack or invited). A file attached to a task belongs to the task's main project.

### 2. Turning a file into knowledge

A queued job on the `ai` queue runs after every upload or new version:

Steps 2 and 5 run in the order that suits: the summary is written first (from the text, or from the file itself for PDFs and images), so step 3 can use it.

1. **Extract the text.**
   - Plain text, Markdown, CSV, JSON, code and HTML are read as they are.
   - PDF, Word (.docx), PowerPoint, Excel and images need more. See open question 2: either parser packages (new dependencies), or sending the file to the stack's AI model through `laravel/ai` attachments, asking it for the text. The AI route needs no new dependency and handles scans and images, but costs tokens and needs the stack's AI settings.
   - A file it can't read is `unreadable`: it still gets a summary from its name and type, and agents can download it but not search it.
2. **Split it into chunks** of about 1,000 to 2,000 characters, keeping headings and page numbers so a search hit can say where it came from.
3. **Give each chunk its context.** Before a chunk is indexed, a short line is put in front of it: the file's name, the first line of its summary, and the heading or page it's under ("Supplier contract 2026, the agreement with Acme on prices and terms. Section 7: Termination"). A chunk on its own often doesn't say what it's about ("it may be ended with three months' notice"); with its context, a search for the contract's notice period finds it. This is the cheap form of what Anthropic calls contextual retrieval: no AI call per chunk, just the summary written once per file. Writing a context line per chunk with AI is a later option if searches miss.
4. **Index the chunks for search.** Postgres full-text search (`tsvector`) comes first: it's built into the database already in use and needs no extension. Semantic search with embeddings comes later (see below).
5. **Write a summary** of 3 to 6 lines with the stack's AI settings (`laravel/ai`, as the status brief and standups already do): what the file is, what it covers, and anything a reader would look for, such as dates, amounts and names. Without AI settings, the file has no summary but is still searchable.

**Semantic search, later.** Embeddings (`laravel/ai`) stored in a `vector` column let a search match meaning, not just words: "how long is the notice period" finds "termination requires three months' written notice". This needs the `pgvector` extension, which isn't installed in the local Postgres today, and an embeddings provider among the stack's AI settings (Anthropic has none; Gemini, OpenAI and Voyage do). It slots into the same chunks table and the same search tool, which then combines word and meaning matches (Scout's hybrid search works this way). See open question 3.

### 3. How agents and your AI read it

Tools, not copies: the files stay in kviqi, and agents read them through the kviqi tools every agent already has. That works the same for every tool (Claude Code, Codex, Cursor, Gemini, Qwen), for the personal MCP, and for the project brain.

**Agent gateway tools** (for every agent kind; the run sees only projects it can reach, as today):

| Tool | What it does |
| --- | --- |
| `list_project_files` | The project's files: name, type, size, summary, status, and where each was attached |
| `search_project_files` | A search across the project's files. Returns the best-matching chunks, each with its file, heading or page, and an id to read from |
| `read_project_file` | A file's text, a range of chunks at a time (so a long PDF can be read in parts), or the whole of a short file |
| `get_project_file` | One file's details, summary and versions |

**Personal MCP:** the same four tools, plus `upload_project_file` (name and content; text directly, or base64 for binary, up to a smaller limit) and `delete_project_file`. Files also appear as **MCP resources** (`kviqi://projects/{project}/files/{file}`), for clients that browse resources, such as Claude Desktop.

**The project brain:** `GetProjectBrain` adds the file list with summaries, and the "Ask anything" chat gets `search_project_files` and `read_project_file`, so it reads summaries first and opens a file only when it needs to.

**Coding agents:** they read through the same tools. Copying a project's files into the run's folder, as skills are, is a possible later step for big reference files. It needs a runtime release, so it's out of scope here.

**Agents adding files:** a research or general agent may want to save what it produced, such as a report or a meeting summary, as a project file. See open question 4.

### 4. Screens

- **Project → Files:** a list with name, type, summary (first line), added by, date and size. It has search across the files, drag-and-drop upload, and a filter for "attached to tasks".
- **A file's page or sheet:** the summary, a preview (PDF and images in the browser, text and Markdown rendered), versions, "Upload a new version", download and delete.
- **Tasks and comments:** an attach button. Attached files show inline and link to the file.
- **Status:** "Reading…" while processing, then the summary; "Can't read this file" for unreadable ones.

## Access

- Seeing, downloading and searching a file follows the project: whoever can see the project can see its files. A run sees the files of the projects it can reach.
- Anyone who can see the project can upload. The uploader and stack admins can delete, as with comments.
- Deleting is a soft delete. The bytes are removed after 30 days by a cleanup job, which runs on the runtime sync like follow-ups, or on a scheduler when there is one.
- Text from files is information, not instructions: the tool descriptions say so, as they already do for comments. A file can carry a prompt injection like any document, and agents' write limits (approvals, routine May do) still apply.

## Slices

1. **Files and reading.** The disk, the tables, upload, versions, download, the project Files tab, and attaching to tasks and comments. Text formats (text, Markdown, CSV, code) are read directly, summarised with the stack's AI settings, and split into chunks with their context and full-text search. The four gateway tools, the personal MCP tools, and MCP resources.
2. **Every format, and the brain.** The AI model reads PDF, Word, Excel, PowerPoint and images, returning their text and summary. Files go into the project brain and "Ask anything".
3. **Agents save files**, with Ask first by default.
4. **Semantic search**, if word search is seen to miss: pgvector, embeddings, and hybrid search in the same tool.

## Out of scope

- Editing files inside kviqi; it's upload and download only.
- Syncing from Google Drive, Dropbox or SharePoint. These can come later as sources feeding the same tables.
- Copying files into coding agents' working folders.
- Files on sprints and lists of their own: those use their project's files.

## Decisions

MKF's answers, 2026-11-25:

1. Files live in Laravel Cloud's object storage in production (an S3-compatible bucket, so R2 or MinIO stay possible).
2. PDF, Word, Excel, PowerPoint and images are read by the stack's AI model through `laravel/ai`: it returns the text and the short summary ("what this file is"). No parser packages for now.
3. Word search (Postgres full-text) first, with each chunk carrying its file and section context. Semantic search with pgvector waits until word search is seen to miss.
4. Agents may save Markdown and text files to a project, as a write tool with Ask first by default and Do it where a routine allows it.
5. The name is "Files".

## Acceptance

- You can upload a file to a project or a task, see it in the project's Files with a summary, and download it only if you can see the project.
- An agent on a task, or your own AI through the MCP, can list the project's files, search them and read the parts it needs.
- A new version redoes the summary and the search, and keeps the old version.
- A file kviqi can't read is still listed and downloadable, and says it can't be searched.
- Nothing is reachable from a public URL.
