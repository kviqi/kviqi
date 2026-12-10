//! Runs your own installed Gemini CLI (`gemini`), through Google Cloud Vertex
//! AI when the machine is set up for it (see [`crate::vertex`]). In an empty
//! folder it reads the task and answers, and can use the kviqi tools the run
//! was granted. A general agent can also search and read the web. In a
//! coding run's worktree it may read and edit files and run the commands
//! kviqi lists, and in a review or planning run's read-only checkout it may
//! read files and run read-only `git` commands. See [`super::tool`] for where it runs.
//!
//! Each run gets its own settings file through `GEMINI_CLI_SYSTEM_SETTINGS_PATH`,
//! which outranks your own and the repository's settings. It allows only the
//! built-in tools the run may use, makes the kviqi gateway the only MCP
//! server, and reads no `GEMINI.md`. Gemini CLI matches a shell command
//! against the start of each allowed one, so `git diff` also allows `git diff
//! --stat`. Built from the Gemini CLI docs: the first real run is the check.

#[cfg(test)]
mod tests;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::{Value, json};

use super::gateway::{self, GatewayEndpoint};
use super::prompt::build_full_prompt;
use super::run::{Exited, ToolName, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::{Commands, Workspace, allowed_read_only_commands, coding_commands};
use crate::cancel::CancelToken;
use crate::private_fs::write_private_file;
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter, as_text};
use crate::vertex::GOOGLE_CREDENTIALS;

/// The run's settings file's name, in its private folder.
pub const SETTINGS_FILE: &str = "gemini-settings.json";
/// The built-in tools a general run may use.
const WEB_TOOLS: &[&str] = &["google_web_search", "web_fetch"];
/// The built-in tools that read files, for coding, review and planning runs. Gemini
/// CLI keeps them inside the working folder. Newer versions call
/// `search_file_content` `grep_search`.
const READ_TOOLS: &[&str] = &[
    "read_file",
    "read_many_files",
    "list_directory",
    "glob",
    "grep_search",
    "search_file_content",
];
/// The built-in tools that edit files, for coding runs only.
const EDIT_TOOLS: &[&str] = &["write_file", "replace"];
/// The shell tool, which takes the commands it may run in brackets.
const SHELL_TOOL: &str = "run_shell_command";
/// A context file name nobody has, so no `GEMINI.md` is read.
const NO_CONTEXT_FILE: &str = "KVIQI-RUN-NO-CONTEXT.md";
const GEMINI: ToolName = ToolName {
    name: "Gemini CLI",
    code: "gemini",
};

/// Runs `gemini`.
pub type GeminiAdapter = ToolAdapter<Gemini>;

/// Gemini CLI, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Gemini;

impl Tool for Gemini {
    const ID: &'static str = "gemini";
    const COMMANDS: Commands = Commands::Prefix;
    const LOGINS: &'static [&'static str] =
        &["GEMINI_API_KEY", "GOOGLE_API_KEY", GOOGLE_CREDENTIALS];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        // The settings file holds the gateway token, and is removed with the folder.
        let endpoint = gateway::endpoint(options.server.as_deref(), manifest.gateway.as_ref());
        let settings_path = invocation.private_dir.join(SETTINGS_FILE);
        let settings = build_settings(invocation.workspace, endpoint.as_ref());
        if write_private_file(&settings_path, settings.to_string().as_bytes()).is_err() {
            return Ok(GEMINI.fail(emit, "Could not give Gemini the kviqi tools."));
        }

        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );

        let mut command = process::command(&options.command, invocation.env);
        command
            .args(build_arguments(manifest, invocation.workspace))
            .current_dir(invocation.cwd)
            .env("GEMINI_CLI_SYSTEM_SETTINGS_PATH", &settings_path);

        run_tool(
            GEMINI,
            command,
            prompt.as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_answer(&exited, emit),
        )
    }
}

/// Headless mode with JSON output, and only the kviqi MCP server and no
/// extensions. A coding run may edit files without asking. The prompt goes
/// in on stdin.
fn build_arguments(manifest: &RunManifestData, workspace: Workspace<'_>) -> Vec<String> {
    let model = as_text(manifest.agent.get("model"));
    let mut arguments = vec![
        "--output-format=json".to_string(),
        "--extensions=none".into(),
        format!("--allowed-mcp-server-names={}", gateway::SERVER_NAME),
    ];
    if matches!(workspace, Workspace::Coding { .. }) {
        arguments.push("--approval-mode=auto_edit".into());
    }
    if !model.is_empty() {
        arguments.push(format!("--model={model}"));
    }
    arguments
}

/// The built-in tools a run may use, which it also uses without asking, and
/// those it may never use, even if a newer Gemini CLI ignores the allow-list.
fn built_in_tools(workspace: Workspace<'_>) -> (Vec<String>, &'static [&'static str]) {
    let named = |tools: &[&str]| tools.iter().map(ToString::to_string).collect::<Vec<_>>();
    let shell = |command: &str| format!("{SHELL_TOOL}({command})");

    match workspace {
        Workspace::Coding { spec, .. } => {
            let mut tools = named(READ_TOOLS);
            tools.extend(named(EDIT_TOOLS));
            tools.extend(coding_commands(spec).map(shell));
            (tools, &[])
        }
        Workspace::ReadOnly { base, .. } => {
            let mut tools = named(READ_TOOLS);
            let commands = allowed_read_only_commands(base, Gemini::COMMANDS);
            tools.extend(commands.iter().map(|command| shell(command)));
            (tools, EDIT_TOOLS)
        }
        Workspace::Empty { web: true } => (named(WEB_TOOLS), NEVER_TOOLS),
        Workspace::Empty { web: false } => (Vec::new(), NEVER_TOOLS),
    }
}

/// Built-in tools a run in an empty folder may never use: they write files
/// or run commands.
const NEVER_TOOLS: &[&str] = &[SHELL_TOOL, "write_file", "replace"];

/// The run's settings: the built-in tools it may use, the kviqi gateway as
/// the only, trusted MCP server limited to the granted tools, and no context
/// file. Folder trust is off, so a working copy's own `.gemini` settings
/// can't turn the run's limits off, and edits it may make aren't refused.
fn build_settings(workspace: Workspace<'_>, endpoint: Option<&GatewayEndpoint>) -> Value {
    let (tools, never) = built_in_tools(workspace);
    // Newer Gemini CLI versions deny every tool `tools.core` doesn't list,
    // trusted MCP servers' included, unless `tools.allowed` names them.
    let mut allowed = tools.clone();
    allowed.push(format!("mcp_{}_*", gateway::SERVER_NAME));
    let mut settings = base_settings(endpoint);
    settings["tools"] = json!({ "core": tools, "allowed": allowed, "exclude": never });
    settings
}

/// What every run's settings share, in Gemini CLI's format, which Qwen Code
/// shares too: the kviqi gateway as the only, trusted MCP server limited to
/// the granted tools, no context file, and folder trust off.
pub(super) fn base_settings(endpoint: Option<&GatewayEndpoint>) -> Value {
    let mut settings = json!({
        "mcp": { "allowed": [gateway::SERVER_NAME] },
        "context": { "fileName": NO_CONTEXT_FILE },
        "security": { "folderTrust": { "enabled": false } },
        "mcpServers": {},
    });
    if let Some(endpoint) = endpoint {
        settings["mcpServers"][gateway::SERVER_NAME] = json!({
            "httpUrl": endpoint.url,
            "headers": { "Authorization": endpoint.authorization() },
            "includeTools": endpoint.tools,
            "trust": true,
        });
    }
    settings
}

/// Reads `gemini`'s JSON answer: `response`, `stats` and maybe `error`. A
/// failure prints its JSON `error` to stderr instead, after any warnings. A
/// failure without JSON reports the end of what it printed to stderr.
fn read_answer(exited: &Exited, emit: &Emitter) -> AdapterResult {
    let output = serde_json::from_str(exited.stdout.trim())
        .ok()
        .or_else(|| stderr_json(&exited.stderr))
        .unwrap_or(Value::Null);
    let error_message = output["error"]["message"]
        .as_str()
        .filter(|message| !message.is_empty());
    let response = output["response"].as_str();

    let result = if let Some(message) = error_message {
        GEMINI.fail(emit, message)
    } else if !output["error"].is_null() {
        GEMINI.fail(emit, "Gemini CLI failed.")
    } else if !exited.succeeded {
        GEMINI.stopped(emit, exited)
    } else if let Some(response) = response {
        AdapterResult::succeeded(response)
    } else {
        GEMINI.bad_output(emit)
    };

    match output.get("stats") {
        Some(stats) => result.with_usage(json!({ "tokens": stats })),
        None => result,
    }
}

/// The JSON object at the end of stderr: the first line starting with `{`
/// from which the rest of stderr is one JSON value.
fn stderr_json(stderr: &str) -> Option<Value> {
    let line_starts =
        std::iter::once(0).chain(stderr.match_indices('\n').map(|(index, _)| index + 1));
    line_starts
        .filter(|&start| stderr[start..].starts_with('{'))
        .find_map(|start| serde_json::from_str(stderr[start..].trim()).ok())
}
