//! Runs your own installed `claude`. In an empty folder it can't edit files
//! or run commands. In a coding run's worktree it may edit files, look at its
//! changes and run the repository's test commands, each exactly as written.
//! In a review or planning run's read-only checkout it may read files and run
//! a few exact `git` commands on the checkout's commits. See [`super::tool`] for where it
//! runs, and [`permissions`] for what it may use there.

mod arguments;
mod permissions;
#[cfg(test)]
mod tests;

use std::ffi::OsString;

use kviqi_api::generated::agent_runtime::RunManifestData;

use super::gateway;
use super::prompt::build_prompt;
use super::run::{ToolName, fail, read_result, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::Commands;
use crate::anthropic_compatible::refusal;
use crate::cancel::CancelToken;
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter};
use crate::vertex::GOOGLE_CREDENTIALS;

const CLAUDE: ToolName = ToolName {
    name: "Claude Code",
    code: "claude",
};

/// Runs `claude`.
pub type ClaudeAdapter = ToolAdapter<Claude>;

/// Claude Code, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Claude;

impl Tool for Claude {
    const ID: &'static str = "claude";
    const COMMANDS: Commands = Commands::Exact;
    const SKILLS: bool = true;
    const LOGINS: &'static [&'static str] = &[
        "ANTHROPIC_API_KEY",
        "ANTHROPIC_AUTH_TOKEN",
        "CLAUDE_CODE_OAUTH_TOKEN",
        "AWS_ACCESS_KEY_ID",
        "AWS_SECRET_ACCESS_KEY",
        "AWS_SESSION_TOKEN",
        "AWS_BEARER_TOKEN_BEDROCK",
        GOOGLE_CREDENTIALS,
    ];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        if let Some(reason) = refusal(invocation.env, &["ANTHROPIC_BASE_URL"]) {
            return Ok(fail(emit, reason, "provider_not_allowed"));
        }

        // The error never names the file, and the file holds the token.
        let gateway = gateway::prepare(
            options.server.as_deref(),
            manifest.gateway.as_ref(),
            invocation.private_dir,
        )
        .map_err(|error| {
            AdapterError::Failed(format!(
                "Could not give Claude Code the kviqi tools ({}).",
                error.kind()
            ))
        })?;

        let mut command = process::command(&options.command, invocation.env);
        if process::runs_through_cmd(&command) {
            // cmd.exe can't carry the system prompt's new lines, and cuts long command lines.
            return Ok(fail(
                emit,
                "Claude Code installed with npm can't run from kviqi on Windows. Install it with its Windows installer instead: irm https://claude.ai/install.ps1 | iex",
                "tool_unsupported",
            ));
        }
        command
            .args(arguments::build_arguments(
                manifest,
                has_api_key(invocation.env),
                gateway.as_ref(),
                invocation.workspace,
                invocation.skills,
            ))
            .current_dir(invocation.cwd)
            .env("CLAUDE_CODE_DISABLE_CLAUDE_MDS", "1")
            .env("CLAUDE_CODE_DISABLE_AUTO_MEMORY", "1");

        run_tool(
            CLAUDE,
            command,
            build_prompt(manifest).as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_result(CLAUDE, &exited, emit),
        )
    }
}

/// Whether an API key takes over from the subscription login.
fn has_api_key(env: &[(OsString, OsString)]) -> bool {
    env.iter()
        .any(|(key, value)| key == "ANTHROPIC_API_KEY" && !value.is_empty())
}
