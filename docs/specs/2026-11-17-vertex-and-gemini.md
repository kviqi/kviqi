# Spec: Vertex AI, Gemini, and later Cursor

**Date:** 2026-11-17
**Author:** MKF
**Status:** Accepted. Slice 1 done (runtime 0.5.0). Slice 2, Codex and Cursor on a machine built (runtime 0.7.0), not yet tried on the real programs
**Scope:** The `kviqi` runtime's tools and model providers, and how the server shows them.

## Why

Many companies run models through Google Cloud's Vertex AI Model Garden, next to the rest of their Google Cloud data, and have pull requests reviewed by Claude and Gemini together. kviqi agents should be able to use the same models, paid for and governed by the same Google Cloud project, without anyone's personal subscription or a key on a laptop.

## Words

- A **runtime** is where an agent runs: a machine with `kviqi` on it. Nothing here changes that.
- A **tool** is the program an agent runs on that machine: Claude Code today, Gemini CLI next, Cursor later.
- A **provider** is where the tool gets its model: your subscription login, an API key, or Vertex AI.

So "Claude through Vertex" is the Claude Code tool with the Vertex provider, on whichever runtime has Google credentials. The best fit for work is a small VM in the Google Cloud project, installed with the one command from the Runtimes page. Its service account has the Vertex AI User role, so no key is stored anywhere.

## What you do

1. On the machine, pair kviqi with Vertex turned on. On the Runtimes page, open **Use Google Cloud Vertex AI**, fill in the project and region, and copy the install command. It ends with:

   ```bash
   … | sh -s -- --token <token> --vertex <project> --vertex-region <region>
   ```

   On a machine that is already paired, run `kviqi setup --vertex <project> --vertex-region <region>`.
2. The machine needs Google credentials: a VM's service account, `gcloud auth application-default login`, or `GOOGLE_APPLICATION_CREDENTIALS`.
3. Create an agent on that machine and pick Claude Code or Gemini. The machine picker says "via Vertex AI", so you know where the model runs.

## Decisions

- **Vertex is a setting of the machine, not of the agent.** The credentials live on the machine, and so does the choice. `kviqi setup --vertex` writes the variables both tools read to kviqi's `env` file:
  - Claude Code: `CLAUDE_CODE_USE_VERTEX=1`, `ANTHROPIC_VERTEX_PROJECT_ID` and `CLOUD_ML_REGION`.
  - Gemini CLI: `GOOGLE_GENAI_USE_VERTEXAI=true`, `GOOGLE_CLOUD_PROJECT` and `GOOGLE_CLOUD_LOCATION`.
  - `kviqi setup --no-vertex` removes them again.
- **The runtime reports the provider with each tool**, as a new `provider` on `RuntimeToolData` (`vertex`, or nothing for the tool's own login). The server stores it with the machine's tools and shows it. `kviqi doctor` says which provider each tool uses.
- **An agent's model on Vertex** must be a model that the project has enabled, such as `claude-sonnet-4-5@20250929`. Leaving the model empty uses the tool's default. The form hint says so.
- **Gemini CLI is a new tool, `gemini`.** kviqi finds it on the machine like the others, and the agent form can pick it. The first slice runs answer and research agents. Coding and code review with Gemini come in slice 2, on the same working copies Claude uses.
- **Gemini runs isolated, like Claude.**
  - **Settings:** each run gets its own settings file through `GEMINI_CLI_SYSTEM_SETTINGS_PATH`, which outranks the person's own settings.
  - **Tools:** that file allows only the built-in tools the agent may use (`tools.core`): none for an answer agent, and `google_web_search` and `web_fetch` for a research agent.
  - **MCP:** the kviqi tool gateway is the only MCP server allowed, as a trusted streamable HTTP server whose `includeTools` lists the run's granted tools.
  - **Context:** it reads no `GEMINI.md`.
  - **Run:** the prompt goes in on stdin with `--output-format json`. kviqi reads `response` as the answer and keeps `stats` as the run's usage. Gemini CLI reports no cost, so a Vertex run's cost is on the Google Cloud bill.
- **Nothing is verified against a live Gemini CLI yet.** It is built from the docs for version 0.68 and tested with a stand-in program, like the Claude adapter's tests. The first real run on a machine with Gemini CLI and Vertex credentials is the check.

## Slices

1. **Now.**
   - Vertex for Claude Code and Gemini CLI: `kviqi setup --vertex`, the install command option, and the provider shown on runtimes and in the agent form.
   - The Gemini adapter for answer and research agents.
2. **Done (runtime 0.7.0).** Gemini for coding and code review agents, so Claude and Gemini can review the same pull request. Codex runs too. See the decisions below.
3. **Cursor.**
   - **On a machine (done, runtime 0.7.0):** Cursor runs on a machine as `cursor-agent`, in its sandbox.
   - **In Cursor's cloud, if the API allows it:** a Cursor agent runs on [Cursor Cloud Agents](https://cursor.com/docs/cloud-agent/api/overview) with no machine of your own. The Cloud Agents API launches an agent on a GitHub repository, with a prompt, and reports its status and pull request. kviqi would call it with the person's Cursor API key, the way it calls GitHub. That is a provider with no runtime, like API agents through OpenRouter. If the API cannot do what kviqi needs, Cursor stays on machines.

## Slice 2 decisions: every tool codes and reviews

- **One adapter for every tool.** Where a run happens (an empty folder, a coding worktree or a review checkout), preparing the working copy, and committing, pushing and posting afterwards are shared. Each tool only says how it runs once in that place. Claude Code, Gemini CLI, Codex and Cursor all use it.
- **Two ways to limit commands.**
  - **Listed:** Claude Code and Gemini CLI may run only `git status`, `git diff` and the repository's test commands, or a review's read-only `git` commands. Claude Code matches them exactly. Gemini CLI matches by their start, so its review runs only get `git status`, and kviqi puts the pull request's diff in the prompt: `git diff … --output=<file>` would write anywhere. (A coding run's tests already run code it edits.) Gemini's file tools stay in the working folder, and folder trust is off, so the repository's `.gemini` settings can't change the run's limits.
  - **Sandboxed:** Codex and Cursor can't take a list. They run any command in their own OS sandbox, which writes only in the working copy (read-only for answers and reviews) and has no network. Codex also can't write to the temp folder, and on Linux refuses to run without bubblewrap.
- **Guards for the sandboxed tools.** A sandboxed command can still read files elsewhere on the machine. So:
  - Every tool gets no secret variables but its own login, since a coding run's tests run code the agent edited.
  - Every run's reports are cleaned of the machine's secret variables, such as `GH_TOKEN`, as well as the run's token.
  - kviqi refuses to commit changes that add a known secret or anything that looks like a token or a private key.
  - The docs say to run them on a machine kept for agents. Chosen on 2026-11-18 over editing files only, or answers only.
- **Cursor gets the kviqi tools only in an empty folder.** In a working copy it would also load MCP servers the repository's `.cursor/mcp.json` names, and approving the kviqi server approves them all.
- **Nothing is verified against the live programs yet.** Each tool is built from its docs and tested with a stand-in program.

## Chinese models

- **Qwen Code is a tool, `qwen`.** It is a fork of Gemini CLI, so it runs like Gemini: its own settings file through `QWEN_CODE_SYSTEM_SETTINGS_PATH`, with the allowed tools in both the older `tools` settings and the newer `permissions` rules. Its docs don't say whether a command rule matches exactly, so it is treated like Gemini: a review only runs `git status` and gets the diff from kviqi. Its JSON answer is a list of messages ending in a `result` like Claude Code's.
- **DeepSeek has no coding tool of its own to run.** Its harness is a developer preview. It and Alibaba tell you to use Claude Code with their Anthropic-compatible API instead.
- **So DeepSeek and Qwen models in Claude Code are a provider of the machine,** like Vertex AI. kviqi reads `ANTHROPIC_BASE_URL` from the `env` file and reports `deepseek` or `qwen` with Claude Code. Any other address is reported as `custom`. The server accepts any provider name made of lowercase letters, digits, `-` and `_`, so a newer runtime never stops syncing with an older server, and the picker shows a name it has no label for as it is. Deploy the server before releasing the runtime: a server from before this change only accepts `vertex`.

- **Which ones kviqi runs.** DeepSeek's API, and Alibaba's pay-as-you-go Model Studio keys. Not Z.ai's GLM API or Alibaba's Coding Plan: Claude Code refuses their addresses, and Qwen Code refuses `sk-sp-` keys and runs without an API key. Following each company's terms is the person's own business, as for every tool.

## Out of scope

- API agents that call a model from the server, such as through OpenRouter. They are already planned under Shared agents on the roadmap.
- Choosing the provider per agent, rather than per machine.
