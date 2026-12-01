//! Runs your own installed Cursor agent (`cursor-agent -p`) inside Cursor's
//! sandbox, with no network. Its settings come from a private folder kviqi
//! points `CURSOR_CONFIG_DIR` at, which allows only what the run may use:
//!
//! - In an empty folder, no edits or commands, the kviqi tools the run was
//!   granted and, for a general agent, the web.
//! - In a coding run's worktree, reading and editing files there, and
//!   commands in the sandbox.
//! - In a review or planning run's read-only checkout, reading files, and
//!   commands in the sandbox.
//!
//! Its commands can still read files elsewhere on the machine, so kviqi
//! gives it no tokens but its own login, and never pushes changes or posts
//! answers that hold a secret (see [`crate::redact`]). Use a machine kept
//! for agents, such as a Coder workspace.
//!
//! Only an empty-folder run gets the kviqi tools: in a working copy, Cursor
//! would also load MCP servers the repository names. It may read the
//! repository's own rules, such as `AGENTS.md`. Built from the Cursor CLI
//! docs: the first real run is the check.

#[cfg(test)]
mod tests;

use std::path::Path;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::{Value, json};

use super::gateway::{self, GatewayEndpoint};
use super::prompt::build_full_prompt;
use super::run::{ToolName, fail, read_result, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::{Commands, Workspace};
use crate::cancel::CancelToken;
use crate::private_fs::{create_private_dir, write_private_file};
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter, as_text};

/// The run's settings file's name, in its private folder.
pub const CONFIG_FILE: &str = "cli-config.json";
/// Where an empty-folder run's MCP servers are, in its folder.
pub const MCP_FILE: &str = ".cursor/mcp.json";
/// The prompt goes on the command line, which holds a little more than this
/// in one argument on Linux.
const MAX_PROMPT_BYTES: usize = 100 * 1024;
const CURSOR: ToolName = ToolName {
    name: "Cursor",
    code: "cursor",
};

/// Runs `cursor-agent`.
pub type CursorAdapter = ToolAdapter<Cursor>;

/// Cursor's agent, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Cursor;

impl Tool for Cursor {
    const ID: &'static str = "cursor";
    const COMMANDS: Commands = Commands::Sandboxed;
    const LOGINS: &'static [&'static str] = &["CURSOR_API_KEY"];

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
        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );
        if prompt.len() > MAX_PROMPT_BYTES {
            return Ok(fail(
                emit,
                "The task and its comments are too long to give Cursor.",
                "tool_unsupported",
            ));
        }
        let mut command = process::command(&options.command, invocation.env);
        if process::runs_through_cmd(&command) {
            // cmd.exe can't carry the prompt's new lines.
            return Ok(fail(
                emit,
                "Cursor's agent can't run from kviqi through a .cmd file on Windows.",
                "tool_unsupported",
            ));
        }

        // Both files are removed with the private folder. The MCP file holds the token.
        let config = build_config(invocation.workspace, endpoint.as_ref());
        let written = write_private_file(
            &invocation.private_dir.join(CONFIG_FILE),
            config.to_string().as_bytes(),
        )
        .and_then(|()| match &endpoint {
            Some(endpoint) => write_mcp_file(invocation.private_dir, endpoint),
            None => Ok(()),
        });
        if written.is_err() {
            return Ok(CURSOR.fail(emit, "Could not give Cursor its settings."));
        }

        command
            .args(build_arguments(manifest, invocation, endpoint.is_some()))
            .arg(prompt)
            .current_dir(invocation.cwd)
            .env("CURSOR_CONFIG_DIR", invocation.private_dir);

        run_tool(
            CURSOR,
            command,
            b"",
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_result(CURSOR, &exited, emit),
        )
    }
}

/// Print mode with a JSON result, in the sandbox, trusting the folder
/// without asking, and approving the kviqi MCP server when the run has it.
/// The prompt follows as the last argument.
fn build_arguments(
    manifest: &RunManifestData,
    invocation: &Invocation<'_>,
    has_kviqi_tools: bool,
) -> Vec<String> {
    let mut arguments = vec![
        "--print".to_string(),
        "--output-format".into(),
        "json".into(),
        "--sandbox".into(),
        "enabled".into(),
        "--trust".into(),
        "--workspace".into(),
        invocation.cwd.to_string_lossy().into_owned(),
    ];
    if has_kviqi_tools {
        arguments.push("--approve-mcps".into());
    }
    let model = as_text(manifest.agent.get("model"));
    if !model.is_empty() {
        arguments.extend(["--model".into(), model.into()]);
    }
    arguments
}

/// The run's settings: only the tools it may use are allowed, in the
/// sandbox, with no network.
fn build_config(workspace: Workspace<'_>, endpoint: Option<&GatewayEndpoint>) -> Value {
    let (mut allow, deny): (Vec<String>, &[&str]) = match workspace {
        Workspace::Coding { .. } => (
            vec!["Read(**)".into(), "Write(**)".into()],
            &["Write(.git)", "Write(.git/**)", "Write(.cursor/**)"],
        ),
        Workspace::ReadOnly { .. } => (vec!["Read(**)".into()], &["Write(**)"]),
        Workspace::Empty { web: true } => (vec!["WebFetch(*)".into()], &["Write(**)", "Shell(*)"]),
        Workspace::Empty { web: false } => (Vec::new(), &["Write(**)", "Shell(*)"]),
    };
    allow.extend(endpoint.iter().flat_map(|endpoint| {
        endpoint
            .tools
            .iter()
            .map(|tool| format!("Mcp({}:{tool})", gateway::SERVER_NAME))
    }));

    json!({
        "version": 1,
        "editor": { "vimMode": false },
        "permissions": { "allow": allow, "deny": deny },
        "approvalMode": "allowlist",
        "sandbox": { "mode": "enabled", "networkAccess": false },
    })
}

/// The kviqi gateway as the run's MCP server, in `dir`'s `.cursor` folder.
fn write_mcp_file(dir: &Path, endpoint: &GatewayEndpoint) -> std::io::Result<()> {
    let path = dir.join(MCP_FILE);
    if let Some(folder) = path.parent() {
        create_private_dir(folder, true)?;
    }
    let servers = json!({
        "mcpServers": {
            gateway::SERVER_NAME: {
                "url": endpoint.url,
                "headers": { "Authorization": endpoint.authorization() },
            },
        },
    });
    write_private_file(&path, servers.to_string().as_bytes())
}
