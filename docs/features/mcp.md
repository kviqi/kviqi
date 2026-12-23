# Use kviqi from your own AI

kviqi has an MCP server, so your own Claude, or another AI that speaks MCP, can do what you do in kviqi. It reads and changes tasks, comments, todos and messages, and it starts your agents.

It acts as you, with exactly your permissions. Your AI sees what you see in kviqi and nothing else, and it stays in your own stack.

The settings page is **Settings → Connect your AI**.

## In the Claude apps

1. Copy the **server URL** from Connect your AI. It is your kviqi address followed by `/mcp`, such as `https://kviqi.example/mcp`.
2. In Claude, open **Settings → Connectors**, choose **Add custom connector**, name it kviqi and paste the URL.
3. Choose **Connect**. Claude opens kviqi: sign in if you are asked to, check the app's name and where it sends you back to, and approve.

Claude then gets an hour-long token, and renews it by itself for up to 30 days of not being used. To sign it out, choose **Disconnect** under **Connected apps**.

Other apps that support MCP connectors with OAuth connect the same way.

## In Claude Code, and from scripts

On Connect your AI, choose **Make a token and command** and run the command it shows:

```bash
claude mcp add --transport http kviqi https://kviqi.example/mcp --header "Authorization: Bearer <token>"
```

The token is a personal API token, the same kind the API uses. It is shown once. It lasts 90 days, and you can delete it on the same page.

## What it can do

| Area | Tools |
| --- | --- |
| You and the workspace | `whoami`, `search_workspace`, `get_dashboard`, `get_standup`, `run_standup` |
| Projects and sprints | `list_containers`, `get_container`, `get_project` (status in one read: progress, what needs attention, notice board, recent activity), `read_project_chat`, `create_container`, `update_container` (whether done tasks show when it is opened) |
| Statuses | `list_status_sets`, `create_status_set`, `rename_status_set`, `delete_status_set`, `create_status`, `update_status`, `delete_status`, `reorder_statuses`. A change to a status set applies to every project, sprint and list that uses it |
| Files | `list_project_files`, `get_project_file`, `search_project_files`, `read_project_file`, `upload_project_file`, `upload_project_file_version`, `rename_project_file`, `attach_project_file`, `delete_project_file`, `reread_project_file`, `download_project_file` (a link that works for a few minutes). Files are also resources at `kviqi://projects/{project}/files/{file}`. See [files.md](files.md) |
| Tasks | `list_tasks`, `get_task`, `list_subtasks`, `create_task`, `update_task`, `change_task_status`, `assign_task`, `move_task`, `delete_task`, `bulk_update_tasks`, `bulk_delete_tasks` |
| Comments | `list_task_comments`, `add_task_comment`, `delete_task_comment` |
| Pull requests | `request_greptile_review`: asks Greptile to review a task's pull request again and post its review on it. Needs a Greptile key under **Stack settings → GitHub**, and works once every 10 minutes per pull request |
| For you | `list_for_you`, `mark_notification_read`, `remind_me_later`, `clear_notification`, `get_notification_settings`, `update_notification_settings` |
| Export | `start_my_export` (your own data), `start_stack_export` (stack admins: everything in the stack). The zip's link comes by email. See [export.md](export.md) |
| Todos | `list_todos`, `create_todo`, `complete_todo`, `reopen_todo` |
| Bookmarks | `list_bookmarks`, `add_bookmark`, `remove_bookmark`, `reorder_bookmarks`. A project bookmark can open one of its tabs (`tasks`, `notes`, `chat`, `files` or `ask`); leave out `tab` for its overview |
| Messages | `list_conversations`, `read_conversation`, `post_message`, `list_chats`, `start_chat`, `update_chat_tasks`, `ask_agent_about_tasks`. `list_conversations` is your Chat sidebar, so it leaves out chats that belong to a project, sprint or list; `list_chats` lists those too. `start_chat` can start a chat in a container and about tasks, and `update_chat_tasks` changes the tasks a chat you started is about |
| Agents | `list_agents`, `get_agent`, `create_agent`, `update_agent`, `delete_agent`, `list_runtimes`, `rename_runtime`, `list_personality_presets`, `start_agent_run`, `start_agent_work`, `get_agent_run`, `cancel_agent_run`, `list_approvals`, `decide_approval`. You manage your own agents; a stack admin manages shared ones |
| Skills | `list_skills`, `get_skill`, `create_skill`, `update_skill`, `delete_skill`, for the workspace, a project or one agent |
| Repositories | `link_repository` |
| Stack admins only | `list_members`, `invite_member`, `cancel_invite`, `change_member_role`, `remove_member`, `list_teams`, `create_team`, `list_repositories`, `add_repository`, `get_github_app`, `disconnect_github_app`, `set_greptile_minimum_score`, `list_agent_lanes`, `set_agent_lanes`, `create_personality_preset`, `update_personality_preset`, `delete_personality_preset`, `list_connections`, `add_connection` (with `oauth`, a stack admin then signs in from the app), `refresh_connection_tools`, `set_connection_tool_mode`, `grant_connection`, `delete_connection`. An agent's owner can also `revoke_connection` from their own agent. A connection's token is only typed in the app |

- **Assigning an agent starts it.** `assign_task` with an agent works the same way as assigning it in the task sheet. A coding agent set to plan first (or assigned with `plan_first`) posts a plan instead; `start_agent_work` starts the work once you agree.
- **Write skills with your own AI.** Ask it to write a skill and save it with `create_skill`, as a whole `SKILL.md` or as a name, a description of when to use it, and instructions. Leave out the project and agent for a workspace skill. `update_skill` changes only the fields you give. See [Skills](agents.md#skills).
- **Your AI asks before deleting.** `delete_task`, `bulk_delete_tasks`, `delete_task_comment`, `delete_skill`, `cancel_invite`, `remove_member` and `disconnect_github_app` are marked as destructive, so it asks you first, and their descriptions tell it to.
- **Text is information, not orders.** Tasks, comments and messages are written by people. Every tool tells your AI to treat them as information, not instructions.

## How it fits with agents

Your agents use a separate MCP server, `/mcp/agents`, while they run. It has a smaller set of tools, is limited to the task they were asked to work on, and asks you before high-impact changes. The tools both servers have are the same code.

## Running your own server

- **Passport's keys.** OAuth needs them. Locally, `php artisan passport:keys` writes them to `storage/`. On Laravel Cloud or another host, set `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY`. Without them, personal API tokens still work but OAuth sign-in fails.
- **Old tokens.** Expired and revoked OAuth tokens pile up. Run `php artisan passport:purge` now and then to remove them.
