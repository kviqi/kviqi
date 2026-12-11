//! A code review run with a pull request: the tool reads a fresh checkout of
//! its head commit, then kviqi posts its answer as one comment review.

use kviqi_api::generated::agent_runtime::RunManifestData;
use kviqi_api::generated::enums::AgentRunStatus;

use super::{RunFolder, Tool, ToolAdapter, step_failed};
use crate::adapters::workspace::Purpose;
use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, Emitter};
use crate::working_copy::{ReviewSpec, WorkingCopies};

impl<T: Tool> ToolAdapter<T> {
    pub(super) fn review(
        &self,
        manifest: &RunManifestData,
        spec: &ReviewSpec,
        working_copies: &WorkingCopies,
        run_folder: RunFolder<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let review_copy = match working_copies.prepare_review(spec, emit, cancel) {
            Ok(review_copy) => review_copy,
            Err(error) => return step_failed(error, emit),
        };

        let result = self.ask_read_only(
            manifest,
            &review_copy,
            Purpose::Review(spec),
            run_folder,
            emit,
            cancel,
        )?;
        if result.state != AgentRunStatus::Succeeded {
            return Ok(result);
        }

        let review = result.summary.as_deref().unwrap_or_default();
        if let Err(error) = review_copy.post(spec, review, &emit.secrets(), emit, cancel) {
            // A failed run still reports what the tool used.
            return Ok(AdapterResult {
                usage: result.usage,
                ..step_failed(error, emit)?
            });
        }

        emit.emit_empty("run.completed");
        Ok(result)
    }
}
