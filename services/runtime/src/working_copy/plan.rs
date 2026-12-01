//! A planning run's working copy: a fresh read-only checkout (see
//! [`ReadOnlyCopy`]) of the task's branch, or of the default branch while
//! GitHub has no task branch. Nothing runs the repository's code there, and
//! kviqi commits, pushes and posts nothing after the run.

use serde_json::json;

use super::git::StepError;
use super::read_only::ReadOnlyCopy;
use super::{PlanSpec, WorkingCopies};
use crate::cancel::CancelToken;
use crate::types::Emitter;

/// A planning run's checkout, and the branch it has checked out.
#[derive(Debug)]
pub struct PlanCopy<'a> {
    pub copy: ReadOnlyCopy<'a>,
    /// The task's branch, or the default branch when GitHub has no task branch.
    pub branch: String,
}

impl WorkingCopies {
    /// Fetches the default branch and the task's branch, if GitHub has it, and
    /// makes a fresh detached worktree at the task's branch, or else at the
    /// default branch. Fails fast when another run is planning the task.
    pub fn prepare_plan(
        &self,
        spec: &PlanSpec,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<PlanCopy<'_>, StepError> {
        let slot = self.read_only_slot(
            "plans",
            &spec.repository,
            &spec.repository.task_id,
            "Another run is planning this task.",
        )?;

        let base = format!("refs/remotes/origin/{}", spec.default_branch);
        let task_branch = format!("refs/remotes/origin/{}", spec.branch);
        // The task's branch may not exist yet, and a pattern that matches no
        // branch is no error. A trailing `*` asks GitHub only for branches
        // that start with the task's. A longer one, such as `kviqi/abcd` for
        // `kviqi/abc`, lands in its own ref, and only `task_branch` is read.
        let refspecs = vec![
            format!("+refs/heads/{0}:{base}", spec.default_branch),
            format!("+refs/heads/{0}*:refs/remotes/origin/{0}*", spec.branch),
        ];
        let mut branch = &spec.branch;
        let copy = slot.check_out(
            &spec.repository,
            refspecs,
            base.clone(),
            emit,
            cancel,
            |bare| {
                if let Some(commit) = self.commit_id(bare, &task_branch, cancel)? {
                    return Ok(commit);
                }
                branch = &spec.default_branch;
                self.commit_id(bare, &base, cancel)?.ok_or_else(|| {
                    StepError::failed(
                        format!(
                            "{} has no branch {} on GitHub.",
                            spec.repository.name, spec.default_branch
                        ),
                        "repository_invalid",
                    )
                })
            },
        )?;
        emit.emit(
            "working_copy.created",
            json!({
                "branch": branch,
                "commit": copy.commit,
                "base": spec.default_branch,
            }),
        );

        Ok(PlanCopy {
            copy,
            branch: branch.clone(),
        })
    }
}
