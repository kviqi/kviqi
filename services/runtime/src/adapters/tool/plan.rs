//! A coding agent's planning run with a repository: the tool reads a fresh,
//! read-only checkout of the task's branch, or of the default branch while
//! GitHub has none, and answers with its plan. kviqi commits, pushes and posts
//! nothing: the server posts the answer on the task.

use kviqi_api::generated::agent_runtime::RunManifestData;
use kviqi_api::generated::enums::AgentRunStatus;

use super::{RunFolder, Tool, ToolAdapter, step_failed};
use crate::adapters::workspace::Purpose;
use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, Emitter};
use crate::working_copy::{PlanSpec, WorkingCopies};

impl<T: Tool> ToolAdapter<T> {
    pub(super) fn plan(
        &self,
        manifest: &RunManifestData,
        spec: &PlanSpec,
        working_copies: &WorkingCopies,
        run_folder: RunFolder<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let plan_copy = match working_copies.prepare_plan(spec, emit, cancel) {
            Ok(plan_copy) => plan_copy,
            Err(error) => return step_failed(error, emit),
        };

        let result = self.ask_read_only(
            manifest,
            &plan_copy.copy,
            Purpose::Plan {
                spec,
                branch: &plan_copy.branch,
            },
            run_folder,
            emit,
            cancel,
        )?;
        if result.state == AgentRunStatus::Succeeded {
            emit.emit_empty("run.completed");
        }
        Ok(result)
    }
}
