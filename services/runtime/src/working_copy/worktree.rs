//! A task's worktree: reused when it is ready and can catch up with the
//! remote branch, else made again.

use std::fs;
use std::path::{Path, PathBuf};

use serde_json::json;

use super::git::{StepError, pinned};
use super::{LOCAL_TIME_LIMIT, RepositorySpec, WorkingCopies};
use crate::cancel::CancelToken;
use crate::types::Emitter;

/// A worktree that is ready for `claude`, apart from its setup commands.
pub(super) struct PreparedWorktree {
    /// Made in this run, so its setup commands have not run yet.
    pub is_new: bool,
    /// Its admin folder in the bare clone.
    pub git_dir: PathBuf,
    /// Whether GitHub had the task's branch when this run fetched.
    pub had_remote_branch: bool,
}

impl WorkingCopies {
    /// Reuses the task's worktree when it is ready and on its branch, brought
    /// up to date with the remote branch. Else makes it again on
    /// `kviqi/<task>`: from the remote branch if there is one, else from the
    /// default branch.
    pub(super) fn ensure_worktree(
        &self,
        spec: &RepositorySpec,
        bare: &Path,
        path: &Path,
        ready: &Path,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<PreparedWorktree, StepError> {
        let remote_branch = format!("refs/remotes/origin/{}", spec.branch);
        let has_remote_branch = self.commit_id(bare, &remote_branch, cancel)?.is_some();

        if ready.is_file()
            && path.is_dir()
            && let Some(git_dir) = admin_dir(bare, path, &spec.task_id)
            && self.is_on_branch(spec, &git_dir, path, cancel)?
        {
            if !has_remote_branch || self.catch_up(spec, &git_dir, path, &remote_branch, cancel)? {
                emit.emit("working_copy.reused", json!({ "branch": spec.branch }));
                return Ok(PreparedWorktree {
                    is_new: false,
                    git_dir,
                    had_remote_branch: has_remote_branch,
                });
            }
            emit.emit("working_copy.outdated", json!({ "branch": spec.branch }));
        }

        self.remove_worktree(bare, path, Some(ready));

        let default_branch = format!("refs/remotes/origin/{}", spec.default_branch);
        let base = if has_remote_branch {
            remote_branch
        } else if self.commit_id(bare, &default_branch, cancel)?.is_some() {
            default_branch
        } else {
            return Err(StepError::failed(
                format!(
                    "The branch {} was not found in {}.",
                    spec.default_branch, spec.name
                ),
                "git_failed",
            ));
        };

        self.tools.git_ok(
            bare,
            [
                "worktree".as_ref(),
                "add".as_ref(),
                "--quiet".as_ref(),
                "--no-track".as_ref(),
                "-B".as_ref(),
                spec.branch.as_ref(),
                path.as_os_str(),
                base.as_ref(),
            ],
            "Making the working copy",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        let Some(git_dir) = admin_dir(bare, path, &spec.task_id) else {
            self.remove_worktree(bare, path, Some(ready));
            return Err(StepError::failed(
                "git made the working copy, but kviqi could not find its folder in the clone.",
                "working_copy_failed",
            ));
        };
        emit.emit(
            "working_copy.created",
            json!({
                "branch": spec.branch,
                "based_on": base.trim_start_matches("refs/remotes/"),
            }),
        );

        Ok(PreparedWorktree {
            is_new: true,
            git_dir,
            had_remote_branch: has_remote_branch,
        })
    }

    /// The id of the commit `name` names in the bare clone, if it is one.
    pub(super) fn commit_id(
        &self,
        bare: &Path,
        name: &str,
        cancel: &CancelToken,
    ) -> Result<Option<String>, StepError> {
        let commit = format!("{name}^{{commit}}");
        let output = self.tools.git(
            bare,
            ["rev-parse", "--verify", "--quiet", &commit],
            LOCAL_TIME_LIMIT,
            cancel,
        )?;

        Ok(output.success().then(|| output.stdout.trim().to_string()))
    }

    /// Whether the worktree has the task's branch checked out.
    fn is_on_branch(
        &self,
        spec: &RepositorySpec,
        git_dir: &Path,
        path: &Path,
        cancel: &CancelToken,
    ) -> Result<bool, StepError> {
        let head = self.tools.git(
            path,
            pinned(git_dir, path, ["symbolic-ref", "--quiet", "HEAD"]),
            LOCAL_TIME_LIMIT,
            cancel,
        )?;

        Ok(head.success() && head.stdout.trim() == format!("refs/heads/{}", spec.branch))
    }

    /// Fast-forwards the worktree to the remote branch, which someone may have
    /// pushed to since the last run. `Ok(false)` when it can't, and nothing
    /// would be lost by making it again. Fails when it has changes.
    fn catch_up(
        &self,
        spec: &RepositorySpec,
        git_dir: &Path,
        path: &Path,
        remote_branch: &str,
        cancel: &CancelToken,
    ) -> Result<bool, StepError> {
        let tools = &self.tools;
        let merged = tools.git(
            path,
            pinned(
                git_dir,
                path,
                ["merge", "--quiet", "--ff-only", remote_branch],
            ),
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        if merged.success() {
            return Ok(true);
        }

        let status = tools.git_ok(
            path,
            pinned(git_dir, path, ["status", "--porcelain"]),
            "Checking for changes",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        if status.stdout.trim().is_empty() {
            return Ok(false);
        }

        Err(StepError::failed(
            format!(
                "The working copy in {} has changes that were not pushed, and {} on GitHub has commits it can't take in. Commit and push the changes, or discard them, then run again.",
                path.display(),
                spec.branch
            ),
            "working_copy_diverged",
        ))
    }

    /// Removes a worktree and its ready mark, so the next run makes it again.
    pub(super) fn remove_worktree(&self, bare: &Path, path: &Path, ready: Option<&Path>) {
        if let Some(ready) = ready {
            let _ = fs::remove_file(ready);
        }
        let never = CancelToken::new();
        let removed = path.exists()
            && self
                .tools
                .git(
                    bare,
                    [
                        "worktree".as_ref(),
                        "remove".as_ref(),
                        "--force".as_ref(),
                        path.as_os_str(),
                    ],
                    LOCAL_TIME_LIMIT,
                    &never,
                )
                .is_ok_and(|output| output.success());
        if removed {
            return;
        }

        // The worktree was gone already, or `git` could not remove it: remove
        // what is left, and then its admin folder in the clone.
        let _ = fs::remove_dir_all(path);
        if bare.is_dir() {
            let _ = self
                .tools
                .git(bare, ["worktree", "prune"], LOCAL_TIME_LIMIT, &never);
        }
    }
}

/// The worktree's admin folder in the bare clone: the one whose `gitdir`
/// file points at `path`. Found from the clone, never from the worktree's
/// `.git` file. `git` names it after the worktree's folder, `task_id`,
/// unless that name was taken, so that one is checked first.
fn admin_dir(bare: &Path, path: &Path, task_id: &str) -> Option<PathBuf> {
    let path = fs::canonicalize(path).ok()?;
    let admins = bare.join("worktrees");
    let points_at_path = |admin: &Path| {
        let Ok(gitdir) = fs::read_to_string(admin.join("gitdir")) else {
            return false;
        };
        // A relative path is relative to the admin folder.
        let gitdir = admin.join(gitdir.trim_end_matches(['\n', '\r']));
        gitdir.file_name() == Some(".git".as_ref())
            && gitdir
                .parent()
                .and_then(|worktree| fs::canonicalize(worktree).ok())
                .is_some_and(|worktree| worktree == path)
    };

    let named = admins.join(task_id);
    if points_at_path(&named) {
        return Some(named);
    }

    fs::read_dir(admins)
        .ok()?
        .flatten()
        .map(|entry| entry.path())
        .find(|admin| points_at_path(admin))
}
