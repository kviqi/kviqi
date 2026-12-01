//! A run in a read-only checkout, which review and planning runs share: the
//! tool reads the checkout and answers, with the repository's skills from the
//! branch it is compared with.

use kviqi_api::generated::agent_runtime::RunManifestData;

use super::{Invocation, RunFolder, Tool, ToolAdapter, step_failed};
use crate::adapters::workspace::{Commands, Purpose, Root, Workspace};
use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, Emitter};
use crate::working_copy::ReadOnlyCopy;

impl<T: Tool> ToolAdapter<T> {
    /// Runs the tool in `copy` for `purpose`, and returns its answer. What
    /// to do with the answer is the caller's business.
    pub(super) fn ask_read_only(
        &self,
        manifest: &RunManifestData,
        copy: &ReadOnlyCopy<'_>,
        purpose: Purpose<'_>,
        run_folder: RunFolder<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let root = match Root::of(&copy.path) {
            Ok(root) => root,
            Err(error) => return step_failed(error, emit),
        };

        // A tool that matches commands by their start gets no `git diff`,
        // so kviqi gives it the checkout's changes.
        let changes = match T::COMMANDS {
            Commands::Prefix => match copy.changes(cancel) {
                Ok(changes) => changes,
                Err(error) => return step_failed(error, emit),
            },
            Commands::Exact | Commands::Sandboxed => None,
        };
        let skills = self.run_skills(run_folder, emit, |into| copy.skills(into, cancel))?;
        let env = copy.env();
        self.ask(
            manifest,
            &Invocation {
                cwd: root.as_path(),
                private_dir: run_folder.dir,
                workspace: Workspace::ReadOnly {
                    purpose,
                    base: &copy.base,
                    root: &root,
                    changes: changes.as_deref(),
                },
                env: &env,
                time_limit: self.options.coding_time_limit,
                skills: &skills,
            },
            emit,
            cancel,
        )
    }
}
