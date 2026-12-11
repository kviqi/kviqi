//! A coding run with a repository: the tool works in the task's worktree, then
//! kviqi commits, pushes and opens or reuses the pull request.

use kviqi_api::generated::agent_runtime::RunManifestData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::json;

use super::{Invocation, RunFolder, Tool, ToolAdapter, step_failed};
use crate::adapters::workspace::{Root, Workspace};
use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, Emitter};
use crate::working_copy::{Published, RepositorySpec, WorkingCopies};

/// Added to the summary when the branch has nothing beyond the default branch.
pub const NO_CHANGES: &str = "No changes were made.";

impl<T: Tool> ToolAdapter<T> {
    pub(super) fn code(
        &self,
        manifest: &RunManifestData,
        spec: &RepositorySpec,
        working_copies: &WorkingCopies,
        run_folder: RunFolder<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        for command in &spec.skipped_test_commands {
            emit.emit(
                "tests.command_skipped",
                json!({
                    "command": command,
                    "reason": "A test command can't contain commas, brackets, * or line breaks.",
                }),
            );
        }

        let working_copy = match working_copies.prepare(spec, emit, cancel) {
            Ok(working_copy) => working_copy,
            Err(error) => return step_failed(error, emit),
        };

        let root = match Root::of(&working_copy.path) {
            Ok(root) => root,
            Err(error) => return step_failed(error, emit),
        };

        let skills = self.run_skills(run_folder, emit, |into| {
            working_copy.skills(spec, into, cancel)
        })?;

        let result = self.ask(
            manifest,
            &Invocation {
                cwd: root.as_path(),
                private_dir: run_folder.dir,
                workspace: Workspace::Coding { spec, root: &root },
                env: working_copy.env(),
                time_limit: self.options.coding_time_limit,
                skills: &skills,
            },
            emit,
            cancel,
        )?;
        if result.state != AgentRunStatus::Succeeded {
            return Ok(result);
        }

        let summary = result.summary.clone().unwrap_or_default();
        let published = match working_copy.publish(spec, &summary, &emit.secrets(), emit, cancel) {
            Ok(published) => published,
            Err(error) => {
                // A failed run still reports what the tool used.
                return Ok(AdapterResult {
                    usage: result.usage,
                    ..step_failed(error, emit)?
                });
            }
        };

        emit.emit_empty("run.completed");
        Ok(match published {
            Published::NoChanges => {
                let summary = [summary.trim(), NO_CHANGES]
                    .into_iter()
                    .filter(|part| !part.is_empty())
                    .collect::<Vec<_>>()
                    .join("\n\n");
                AdapterResult {
                    summary: Some(summary),
                    ..result
                }
            }
            Published::PullRequest { url } => result.with_pull_request_url(url),
        })
    }
}
