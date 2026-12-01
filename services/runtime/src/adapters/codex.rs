//! Runs your own installed Codex CLI (`codex exec`) inside its own OS
//! sandbox, with no network and none of your Codex settings or rules:
//!
//! - In an empty folder or a review or planning run's read-only checkout,
//!   the sandbox is read-only.
//! - In a coding run's worktree, Codex may write only inside the worktree,
//!   not even in the temp folder, where other runs keep their settings.
//!
//! Its commands can still read files elsewhere on the machine, so kviqi
//! gives it no tokens but its own login, and never pushes changes or posts
//! answers that hold a secret (see [`crate::redact`]). Use a machine kept
//! for agents, such as a Coder workspace. On Linux the sandbox needs
//! bubblewrap, and a run without it fails instead of running unsandboxed.
//!
//! It reads no `AGENTS.md`, and uses the kviqi gateway as its only MCP
//! server, with the run's granted tools. Built from the Codex CLI docs: the
//! first real run is the check.

#[cfg(test)]
mod tests;

use std::ffi::OsString;
use std::fs;
use std::path::Path;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::{Map, Value, json};

use super::gateway::{self, GatewayEndpoint};
use super::prompt::build_full_prompt;
use super::run::{Exited, ToolName, fail, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::{Commands, Workspace};
use crate::cancel::CancelToken;
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter, as_text};

/// Where Codex writes its last message, in the run's private folder.
pub const ANSWER_FILE: &str = "codex-answer.txt";
/// The variable that holds the gateway token, which Codex sends as a bearer token.
const GATEWAY_TOKEN_VARIABLE: &str = "KVIQI_GATEWAY_TOKEN";
const CODEX: ToolName = ToolName {
    name: "Codex",
    code: "codex",
};

/// Runs `codex`.
pub type CodexAdapter = ToolAdapter<Codex>;

/// Codex CLI, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Codex;

impl Tool for Codex {
    const ID: &'static str = "codex";
    const COMMANDS: Commands = Commands::Sandboxed;
    const LOGINS: &'static [&'static str] =
        &["CODEX_API_KEY", "OPENAI_API_KEY", "CODEX_ACCESS_TOKEN"];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        if cfg!(target_os = "linux") && !process::is_on_path("bwrap", invocation.env) {
            return Ok(fail(
                emit,
                "Codex needs bubblewrap for its sandbox on Linux. Install it, such as with `sudo apt install bubblewrap`, and try again.",
                "tool_unsupported",
            ));
        }

        let endpoint = gateway::endpoint(options.server.as_deref(), manifest.gateway.as_ref());
        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );

        let answer_path = invocation.private_dir.join(ANSWER_FILE);
        let mut env = invocation.env.to_vec();
        if let Some(endpoint) = &endpoint {
            env.push((GATEWAY_TOKEN_VARIABLE.into(), endpoint.token.clone().into()));
        }
        let mut command = process::command(&options.command, &env);
        command
            .args(build_arguments(
                manifest,
                invocation,
                &answer_path,
                endpoint.as_ref(),
            ))
            .current_dir(invocation.cwd);

        run_tool(
            CODEX,
            command,
            prompt.as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| {
                let answer = fs::read_to_string(&answer_path).unwrap_or_default();
                read_answer(&exited, &answer, emit)
            },
        )
    }
}

/// `codex exec`, reading the prompt on stdin and printing its events as
/// JSON lines: in the sandbox the workspace needs, asking for nothing, with
/// none of your settings, rules or `AGENTS.md`, keeping no session, and with
/// the kviqi gateway as its only MCP server.
fn build_arguments(
    manifest: &RunManifestData,
    invocation: &Invocation<'_>,
    answer_path: &Path,
    endpoint: Option<&GatewayEndpoint>,
) -> Vec<OsString> {
    let sandbox = match invocation.workspace {
        Workspace::Coding { .. } => "workspace-write",
        Workspace::ReadOnly { .. } | Workspace::Empty { .. } => "read-only",
    };
    let web_search = if matches!(invocation.workspace, Workspace::Empty { web: true }) {
        "live"
    } else {
        "disabled"
    };
    let mut settings = vec![
        "approval_policy=\"never\"".to_string(),
        "project_doc_max_bytes=0".into(),
        format!("web_search=\"{web_search}\""),
        "sandbox_workspace_write.network_access=false".into(),
        "sandbox_workspace_write.exclude_slash_tmp=true".into(),
        "sandbox_workspace_write.exclude_tmpdir_env_var=true".into(),
    ];
    if let Some(endpoint) = endpoint {
        let server = format!("mcp_servers.{}", gateway::SERVER_NAME);
        settings.extend([
            format!("{server}.url={}", toml_string(&endpoint.url)),
            format!("{server}.bearer_token_env_var=\"{GATEWAY_TOKEN_VARIABLE}\""),
            format!(
                "{server}.enabled_tools=[{}]",
                endpoint
                    .tools
                    .iter()
                    .map(|tool| toml_string(tool))
                    .collect::<Vec<_>>()
                    .join(",")
            ),
            format!("{server}.default_tools_approval_mode=\"approve\""),
        ]);
    }

    let mut arguments: Vec<OsString> = [
        "exec",
        "--json",
        "--ephemeral",
        "--skip-git-repo-check",
        "--ignore-user-config",
        "--ignore-rules",
        "--sandbox",
        sandbox,
    ]
    .into_iter()
    .map(OsString::from)
    .collect();
    arguments.push("--cd".into());
    arguments.push(invocation.cwd.as_os_str().to_owned());
    arguments.push("--output-last-message".into());
    arguments.push(answer_path.into());
    for setting in settings {
        arguments.push("--config".into());
        arguments.push(setting.into());
    }
    let model = as_text(manifest.agent.get("model"));
    if !model.is_empty() {
        arguments.push("--model".into());
        arguments.push(model.into());
    }
    arguments.push("-".into());
    arguments
}

/// A TOML string, for a `--config` value.
fn toml_string(text: &str) -> String {
    Value::String(text.into()).to_string()
}

/// Reads what `codex exec` printed: its last message from `answer`, or from
/// its last `agent_message`, its token use from `turn.completed`, and why it
/// failed from `turn.failed` or `error`. A failure with neither reports the
/// end of what it printed to stderr.
fn read_answer(exited: &Exited, answer: &str, emit: &Emitter) -> AdapterResult {
    let mut last_message = None;
    let mut failure = None;
    let mut usage = Map::new();

    for event in exited
        .stdout
        .lines()
        .filter_map(|line| serde_json::from_str::<Value>(line).ok())
    {
        match event["type"].as_str() {
            Some("item.completed") if event["item"]["type"] == "agent_message" => {
                last_message = event["item"]["text"].as_str().map(String::from);
            }
            Some("turn.completed") => add_usage(&mut usage, &event["usage"]),
            Some("turn.failed") => {
                failure = event["error"]["message"].as_str().map(String::from);
            }
            Some("error") => {
                failure = event["message"].as_str().map(String::from).or(failure);
            }
            _ => {}
        }
    }

    let answer = Some(answer.trim())
        .filter(|answer| !answer.is_empty())
        .map(String::from)
        .or(last_message);
    let failure = failure.filter(|message| !message.is_empty());
    let result = if !exited.succeeded {
        match failure {
            Some(message) => CODEX.fail(emit, &message),
            None => CODEX.stopped(emit, exited),
        }
    } else if let Some(answer) = answer {
        AdapterResult::succeeded(answer)
    } else if let Some(message) = failure {
        CODEX.fail(emit, &message)
    } else {
        CODEX.bad_output(emit)
    };

    if usage.is_empty() {
        result
    } else {
        result.with_usage(json!({ "tokens": usage }))
    }
}

/// Adds each count in `turn` to `total`, for a run of several turns.
fn add_usage(total: &mut Map<String, Value>, turn: &Value) {
    let Some(turn) = turn.as_object() else {
        return;
    };
    for (key, count) in turn {
        if let Some(count) = count.as_u64() {
            let sum = total.get(key).and_then(Value::as_u64).unwrap_or(0) + count;
            total.insert(key.clone(), json!(sum));
        }
    }
}
