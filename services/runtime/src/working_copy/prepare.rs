//! Making a task's worktree ready: fetching the bare clone, making or reusing
//! the worktree, and running the setup commands once.

use std::fs;
use std::path::Path;
use std::time::Duration;

use serde_json::json;

use super::git::{StepError, pinned};
use super::safe_config::Remote;
use super::{LOCAL_TIME_LIMIT, RepositorySpec, WorkingCopies, WorkingCopy};
use crate::cancel::CancelToken;
use crate::private_fs::create_private_dir;
use crate::types::Emitter;

/// For each setup command.
const SETUP_TIME_LIMIT: Duration = Duration::from_secs(15 * 60);

/// What to fetch into a repository's bare clone.
pub(super) struct Fetch<'a> {
    /// `owner/repo`, for messages.
    pub name: &'a str,
    pub clone_url: &'a str,
    /// Each `+<remote ref>:<local ref>` to fetch.
    pub refspecs: Vec<String>,
}

impl WorkingCopies {
    /// Fetches the repository and makes the task's worktree ready, running the
    /// setup commands when the worktree is new. Fails fast when another run
    /// is working in it.
    pub fn prepare(
        &self,
        spec: &RepositorySpec,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<WorkingCopy<'_>, StepError> {
        let data_dir = self.data_dir()?;
        let repos = data_dir.join("repos");
        let worktrees = data_dir.join("worktrees").join(spec.folder_name());
        let bare = repos.join(format!("{}.git", spec.folder_name()));
        let path = worktrees.join(&spec.task_id);
        let ready = worktrees.join(format!("{}.ready", spec.task_id));

        let lock = self.worktree_locks.try_lock(&path).ok_or_else(|| {
            StepError::failed(
                "Another run is working on this task's working copy.",
                "working_copy_busy",
            )
        })?;
        create_dirs(&[data_dir, &repos, &worktrees])?;

        let prepared = {
            let _repo_lock = self.repo_locks.lock(&bare, cancel)?;
            // Only the default branch and the task's branch. `*` matches
            // nothing in front of the task's branch, which may not exist yet:
            // a pattern that matches no branch is no error, and `--prune`
            // removes the task's branch here when it was deleted on GitHub.
            let fetch = Fetch {
                name: &spec.name,
                clone_url: &spec.clone_url,
                refspecs: vec![
                    format!(
                        "+refs/heads/{0}:refs/remotes/origin/{0}",
                        spec.default_branch
                    ),
                    format!("+refs/heads/*{0}:refs/remotes/origin/*{0}", spec.branch),
                ],
            };
            self.update_clone(&fetch, &bare, &repos, emit, cancel)?;
            self.ensure_worktree(spec, &bare, &path, &ready, emit, cancel)?
        };
        let git_dir = prepared.git_dir;

        if prepared.is_new {
            if let Err(error) = self.run_setup(spec, &path, emit, cancel) {
                // Only this task's worktree is touched, so another run's fetch is no reason to wait.
                self.remove_worktree(&bare, &path, Some(&ready));
                return Err(error);
            }
            fs::write(&ready, "").map_err(|error| {
                StepError::failed(
                    format!(
                        "Could not mark the working copy as ready ({}).",
                        error.kind()
                    ),
                    "working_copy_failed",
                )
            })?;
        }

        let needs_identity = !self.has_identity(&git_dir, &path, cancel)?;

        Ok(WorkingCopy {
            path,
            bare,
            git_dir,
            ready,
            had_remote_branch: prepared.had_remote_branch,
            needs_identity,
            owner: self,
            _lock: lock,
        })
    }

    /// The folder for clones and worktrees, or a failure when there is none.
    pub(super) fn data_dir(&self) -> Result<&Path, StepError> {
        self.data_dir.as_deref().ok_or_else(|| {
            StepError::failed(
                "kviqi has no folder for working copies on this machine. Set KVIQI_DATA_DIR.",
                "working_copy_failed",
            )
        })
    }

    /// Makes the bare clone if there is none, points it at the fetch's
    /// `clone_url`, and fetches its refspecs. The caller holds the clone's lock.
    pub(super) fn update_clone(
        &self,
        fetch: &Fetch<'_>,
        bare: &Path,
        repos: &Path,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<(), StepError> {
        let tools = &self.tools;
        let Fetch {
            name,
            clone_url,
            refspecs,
        } = fetch;

        if !bare.join("HEAD").is_file() {
            // A clone stopped before `git init` finished.
            let _ = fs::remove_dir_all(bare);
            tools.git_ok(
                repos,
                [
                    "init".as_ref(),
                    "--quiet".as_ref(),
                    "--bare".as_ref(),
                    "--".as_ref(),
                    bare.as_os_str(),
                ],
                "Making the clone",
                LOCAL_TIME_LIMIT,
                cancel,
            )?;
            tools.git_ok(
                bare,
                ["remote", "add", "--", "origin", clone_url],
                "Making the clone",
                LOCAL_TIME_LIMIT,
                cancel,
            )?;
        } else {
            tools.git_ok(
                bare,
                ["remote", "set-url", "--", "origin", clone_url],
                "Setting the clone's URL",
                LOCAL_TIME_LIMIT,
                cancel,
            )?;
        }

        emit.emit("git.fetching", json!({ "repository": name }));
        tools.git_network_ok(
            bare,
            ["fetch", "--quiet", "--no-tags", "--prune", "origin"]
                .into_iter()
                .chain(refspecs.iter().map(String::as_str)),
            &Remote {
                git_dir: bare,
                clone_url,
            },
            &format!("Fetching {name}"),
            cancel,
        )?;

        Ok(())
    }

    /// Whether `git` has a name and email for commits in the worktree.
    fn has_identity(
        &self,
        git_dir: &Path,
        path: &Path,
        cancel: &CancelToken,
    ) -> Result<bool, StepError> {
        let identity = self.tools.git(
            path,
            pinned(
                git_dir,
                path,
                ["config", "--get-regexp", r"^user\.(name|email)$"],
            ),
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        let is_set = |key: &str| {
            identity.stdout.lines().any(|line| {
                line.split_once(' ')
                    .is_some_and(|(name, value)| name == key && !value.trim().is_empty())
            })
        };

        Ok(identity.success() && is_set("user.name") && is_set("user.email"))
    }

    /// Runs each setup command in the new worktree, and stops at the first that fails.
    fn run_setup(
        &self,
        spec: &RepositorySpec,
        path: &Path,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<(), StepError> {
        for command in &spec.setup_commands {
            let output = match self.tools.shell(path, command, SETUP_TIME_LIMIT, cancel) {
                Ok(output) => output,
                Err(error) => {
                    if let StepError::Failed { message, .. } = &error {
                        emit.emit(
                            "setup.command",
                            json!({ "command": command, "exit_code": null, "output": message }),
                        );
                    }
                    return Err(error);
                }
            };

            emit.emit(
                "setup.command",
                json!({ "command": command, "exit_code": output.code, "output": output.tail() }),
            );
            if !output.success() {
                return Err(StepError::failed(
                    format!(
                        "The setup command `{command}` failed with exit code {}. kviqi will make the working copy again next run.",
                        output
                            .code
                            .map_or_else(|| "none".to_string(), |code| code.to_string())
                    ),
                    "setup_failed",
                ));
            }
        }

        Ok(())
    }
}

/// Makes each of `dirs`, private to you, unless it is there.
pub(super) fn create_dirs(dirs: &[&Path]) -> Result<(), StepError> {
    for dir in dirs {
        create_private_dir(dir, true).map_err(|error| {
            StepError::failed(
                format!("Could not make the working copy folder ({}).", error.kind()),
                "working_copy_failed",
            )
        })?;
    }

    Ok(())
}
