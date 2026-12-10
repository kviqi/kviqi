//! Runs your own installed Antigravity (`agy`), Google's agent for
//! personal Google AI plans, with your own login. Google's terms let another
//! program run the unmodified `agy` headlessly, but not share one person's
//! plan, so the server only puts personal agents on it, never shared ones.
//!
//! The prompt goes in on stdin as one `stream-json` message, and the answer
//! is the stream's `result` event. Each run gets settings of its own through
//! `--settings`, which are never saved: no terminal sandbox, so a command
//! runs only if kviqi allows it, file edits only in a coding run, and no
//! waiting for a review that can't come. Anything else it asks to do is
//! refused, since nobody can answer.
//!
//! - In an empty folder, no edits or commands, the kviqi tools the run was
//!   granted and, for a general agent, reading the web.
//! - In a coding run's worktree, reading and editing files there, and the
//!   commands kviqi lists. Antigravity matches a command against the start
//!   of each allowed one.
//! - In a review or planning run's read-only checkout, reading files and
//!   running `git status`.
//!
//! Only an empty-folder run gets the kviqi tools: they are given in the
//! folder's `.agents/mcp_config.json`, which kviqi won't write into a
//! repository. Your own MCP servers, plugins, hooks and permission rules
//! still load, since `agy` can't leave them out for one run. Built from the
//! Antigravity docs: the first real run is the check.

#[cfg(test)]
mod tests;

use std::path::Path;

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

/// The run's settings file's name, in its private folder.
pub const SETTINGS_FILE: &str = "agy-settings.json";
/// Where an empty-folder run's MCP servers are, in its folder.
pub const MCP_FILE: &str = ".agents/mcp_config.json";
/// What `agy` prints before the JSON of an error that ends a run.
const ERROR_PREFIX: &str = "AGY_ERROR:";
/// Reading, opening and downloading from the web, which only a general
/// agent's run may do. Antigravity has no rule for its web search.
const WEB: &[&str] = &["read_url(*)", "execute_url(*)", "download_url(*)"];
const ANTIGRAVITY: ToolName = ToolName {
    name: "Antigravity",
    code: "antigravity",
};

/// Runs `agy`.
pub type AntigravityAdapter = ToolAdapter<Antigravity>;

/// Antigravity, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Antigravity;

impl Tool for Antigravity {
    const ID: &'static str = "antigravity";
    const COMMANDS: Commands = Commands::Prefix;
    /// It signs in with your Google account, kept in the system keyring or
    /// its own files, never in an environment variable.
    const LOGINS: &'static [&'static str] = &[];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let endpoint = match invocation.workspace {
            Workspace::Empty { .. } => {
                gateway::endpoint(options.server.as_deref(), manifest.gateway.as_ref())
            }
            Workspace::Coding { .. } | Workspace::ReadOnly { .. } => None,
        };

        // Both files are removed with the private folder. The MCP file holds the token.
        let settings_path = invocation.private_dir.join(SETTINGS_FILE);
        let settings = build_settings(invocation.workspace, endpoint.as_ref());
        let written =
            write_private_file(&settings_path, settings.to_string().as_bytes()).and_then(|()| {
                match &endpoint {
                    Some(endpoint) => write_mcp_file(invocation.private_dir, endpoint),
                    None => Ok(()),
                }
            });
        if written.is_err() {
            return Ok(ANTIGRAVITY.fail(emit, "Could not give Antigravity its settings."));
        }

        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );
        let message = json!({ "event": "user", "message": { "content": prompt } });

        let mut command = process::command(&options.command, invocation.env);
        command
            .args(build_arguments(
                manifest,
                invocation.workspace,
                &settings_path,
            ))
            .current_dir(invocation.cwd);

        run_tool(
            ANTIGRAVITY,
            command,
            format!("{message}\n").as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_answer(&exited, emit),
        )
    }
}

/// One turn read from stdin and answered as a stream of JSON events, with
/// the run's settings, no slash commands, and file edits only in a coding run.
fn build_arguments(
    manifest: &RunManifestData,
    workspace: Workspace<'_>,
    settings_path: &Path,
) -> Vec<String> {
    let mut arguments = vec![
        "--input-format".to_string(),
        "stream-json".into(),
        "--output-format".into(),
        "stream-json".into(),
        "--disable-slash-commands".into(),
        "--settings".into(),
        settings_path.to_string_lossy().into_owned(),
    ];
    if matches!(workspace, Workspace::Coding { .. }) {
        arguments.extend(["--mode".into(), "accept-edits".into()]);
    }
    let model = as_text(manifest.agent.get("model"));
    if !model.is_empty() {
        arguments.extend(["--model".into(), model.into()]);
    }
    arguments
}

/// The run's settings. With no terminal sandbox, every command asks unless
/// an allow rule covers it, and a run can't ask, so only kviqi's commands
/// run. Only a coding run edits files without asking.
fn build_settings(workspace: Workspace<'_>, endpoint: Option<&GatewayEndpoint>) -> Value {
    let rules = |rules: &[&str]| rules.iter().map(ToString::to_string).collect::<Vec<_>>();
    let command = |command: &str| format!("command({command})");

    // Only a general agent reads the web.
    let mut deny = if matches!(workspace, Workspace::Empty { web: true }) {
        Vec::new()
    } else {
        rules(WEB)
    };
    let mut allow = match workspace {
        Workspace::Coding { spec, root } => {
            deny.extend(
                [".git", ".agents"].map(|path| format!("write_file({}/{path})", root.as_str())),
            );
            coding_commands(spec).map(command).collect()
        }
        Workspace::ReadOnly { base, .. } => {
            deny.push("write_file(*)".into());
            allowed_read_only_commands(base, Antigravity::COMMANDS)
                .iter()
                .map(|it| command(it))
                .collect()
        }
        Workspace::Empty { web } => {
            deny.extend(rules(&["write_file(*)", "command(*)"]));
            if web {
                rules(&["read_url(*)"])
            } else {
                Vec::new()
            }
        }
    };
    allow.extend(endpoint.iter().flat_map(|endpoint| {
        endpoint
            .tools
            .iter()
            .map(|tool| format!("mcp({}/{tool})", gateway::SERVER_NAME))
    }));

    json!({
        "toolPermission": "request-review",
        "enableTerminalSandbox": false,
        "allowNonWorkspaceAccess": false,
        "artifactReviewPolicy": "always-proceed",
        "permissions": { "allow": allow, "deny": deny },
    })
}

/// The kviqi gateway as the run's MCP server, limited to the granted tools,
/// in `dir`'s `.agents` folder.
fn write_mcp_file(dir: &Path, endpoint: &GatewayEndpoint) -> std::io::Result<()> {
    gateway::write_mcp_servers(
        &dir.join(MCP_FILE),
        json!({
            "serverUrl": endpoint.url,
            "headers": { "Authorization": endpoint.authorization() },
            "enabledTools": endpoint.tools,
        }),
    )
}

/// Reads the `result` event of `agy`'s stream: `status`, `response`, maybe
/// `error`, and the tokens it used. Without one, a failure reports the
/// error `agy` printed to stderr, or the end of what it printed there.
fn read_answer(exited: &Exited, emit: &Emitter) -> AdapterResult {
    let Some(result) = last_result(&exited.stdout) else {
        return match stderr_error(&exited.stderr) {
            Some(message) => ANTIGRAVITY.fail(emit, &message),
            None if exited.succeeded => ANTIGRAVITY.bad_output(emit),
            None => ANTIGRAVITY.stopped(emit, exited),
        };
    };

    let answer = match (result["status"].as_str(), result["response"].as_str()) {
        (Some("SUCCESS"), Some(response)) => AdapterResult::succeeded(response),
        (status, _) => {
            let message = result["error"]
                .as_str()
                .filter(|error| !error.is_empty())
                .map_or_else(
                    || {
                        format!(
                            "Antigravity stopped with {}.",
                            status.unwrap_or("no status")
                        )
                    },
                    ToString::to_string,
                );
            ANTIGRAVITY.fail(emit, &message)
        }
    };

    match result.get("usage") {
        Some(usage) => answer.with_usage(json!({ "tokens": usage })),
        None => answer,
    }
}

/// The last `result` event in the stream.
fn last_result(stdout: &str) -> Option<Value> {
    stdout.lines().rev().find_map(|line| {
        let mut event = serde_json::from_str::<Value>(line).ok()?;
        (event["event"] == "result").then(|| event["result"].take())
    })
}

/// The message of the `AGY_ERROR: {...}` line `agy` prints to stderr when a
/// run fails, or the whole line when it isn't JSON with a message.
fn stderr_error(stderr: &str) -> Option<String> {
    let error = stderr
        .lines()
        .rev()
        .find_map(|line| line.trim().strip_prefix(ERROR_PREFIX))?
        .trim();
    let message = serde_json::from_str::<Value>(error).ok().and_then(|value| {
        ["message", "error"]
            .iter()
            .find_map(|key| value[key].as_str().map(ToString::to_string))
    });
    Some(message.unwrap_or_else(|| error.to_string()))
}
