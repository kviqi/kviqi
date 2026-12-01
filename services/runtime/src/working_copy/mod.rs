//! Working copies for coding and code review agents: a cached bare clone per
//! repository, a `git` worktree per task on its `kviqi/<task>` branch, and a
//! read-only, detached worktree per pull request under review or task being
//! planned. After a coding run, kviqi commits what changed, pushes it, and
//! puts it in a draft pull request with `gh`. After a review run, it posts the
//! review on the pull request with `gh`. After a planning run, it does nothing:
//! the server posts the plan on the task.
//!
//! ```text
//! <data>/repos/<owner>__<repo>.git            the bare clone; each run fetches only the branches it needs
//! <data>/worktrees/<owner>__<repo>/<task>     the task's worktree
//! <data>/worktrees/<owner>__<repo>/<task>.ready  set once its setup commands ran
//! <data>/reviews/<owner>__<repo>/<number>     a pull request's worktree while a review run uses it
//! <data>/plans/<owner>__<repo>/<task>         a task's read-only worktree while a planning run uses it
//! ```
//!
//! A review worktree is detached at the pull request's head commit, which is
//! fetched to `refs/remotes/origin/pull/<number>/head`. A planning worktree is
//! detached at the task's branch, or at the default branch while GitHub has
//! no task branch. No setup or test commands run in either: their code is
//! never run.
//!
//! `<owner>__<repo>` is in lowercase, as GitHub's names ignore case and so do
//! some filesystems. `git` on a worktree always names its admin folder in the
//! bare clone, and never follows the worktree's own `.git` file.

mod git;
mod plan;
mod plan_spec;
mod prepare;
mod publish;
mod read_only;
mod repository;
mod review;
mod review_spec;
mod skills;
#[cfg(test)]
mod tests;
mod worktree;

use std::collections::HashSet;
use std::ffi::OsString;
use std::path::{Path, PathBuf};
use std::sync::{Mutex, MutexGuard, PoisonError};
use std::time::Duration;

pub use self::git::StepError;
use self::git::Tools;
pub use self::plan::PlanCopy;
pub use self::plan_spec::PlanSpec;
pub use self::publish::Published;
pub use self::read_only::ReadOnlyCopy;
pub use self::repository::{RepositoryRef, RepositorySpec};
pub use self::review_spec::ReviewSpec;
use crate::cancel::CancelToken;
use crate::config;

/// For commands that only read or write this machine's files.
const LOCAL_TIME_LIMIT: Duration = Duration::from_secs(2 * 60);
/// For fetching and pushing.
const NETWORK_TIME_LIMIT: Duration = Duration::from_secs(10 * 60);
/// How often a run waiting for another run's fetch checks again.
const LOCK_RETRY: Duration = Duration::from_millis(50);

/// The folder for clones and worktrees: `$KVIQI_DATA_DIR`; `work` in the
/// config folder when `$KVIQI_CONFIG_DIR` is set, so two runtimes on one
/// machine keep apart; else `kviqi` in your data folder (`$XDG_DATA_HOME` or
/// `~/.local/share`); else `work` in the config folder.
pub fn data_dir(config_dir: &Path) -> PathBuf {
    if let Some(dir) = std::env::var_os("KVIQI_DATA_DIR").filter(|dir| !dir.is_empty()) {
        return PathBuf::from(dir);
    }
    if config::configured_dir().is_some() {
        return config_dir.join("work");
    }

    kviqi_api::data_home().map_or_else(|| config_dir.join("work"), |dir| dir.join("kviqi"))
}

/// The working copies of this runtime, and which are in use.
#[derive(Debug)]
pub struct WorkingCopies {
    /// `None` runs no coding or review agents with a repository.
    data_dir: Option<PathBuf>,
    tools: Tools,
    /// Worktrees a run is working in or reviewing. A second run fails fast.
    worktree_locks: Locks,
    /// Bare clones being made or fetched. A second run waits.
    repo_locks: Locks,
}

impl WorkingCopies {
    pub fn new(
        data_dir: Option<PathBuf>,
        git: OsString,
        gh: OsString,
        env: &[(OsString, OsString)],
    ) -> Self {
        Self {
            data_dir,
            tools: Tools::new(git, gh, env),
            worktree_locks: Locks::default(),
            repo_locks: Locks::default(),
        }
    }
}

/// A task's worktree, which this run holds until it is dropped.
#[derive(Debug)]
pub struct WorkingCopy<'a> {
    pub path: PathBuf,
    bare: PathBuf,
    /// The worktree's admin folder in the bare clone.
    git_dir: PathBuf,
    /// Removed when a push is rejected, so the next run makes the worktree again.
    ready: PathBuf,
    /// GitHub had no task branch when this run fetched, so it has no open pull request.
    had_remote_branch: bool,
    /// `git` has no name or email set, so kviqi's own is used.
    needs_identity: bool,
    owner: &'a WorkingCopies,
    _lock: LockGuard<'a>,
}

impl WorkingCopy<'_> {
    /// The environment for `claude` in this worktree: the one `git` gets,
    /// without variables that would point it at another repository.
    pub fn env(&self) -> &[(OsString, OsString)] {
        &self.owner.tools.env
    }
}

/// Paths in use, held by a [`LockGuard`].
#[derive(Debug, Default)]
struct Locks {
    held: Mutex<HashSet<PathBuf>>,
}

#[derive(Debug)]
struct LockGuard<'a> {
    locks: &'a Locks,
    path: PathBuf,
}

impl Locks {
    fn held(&self) -> MutexGuard<'_, HashSet<PathBuf>> {
        self.held.lock().unwrap_or_else(PoisonError::into_inner)
    }

    /// `None` when another run holds `path`. Paths that differ only in case
    /// are one path, as they are on some filesystems.
    fn try_lock(&self, path: &Path) -> Option<LockGuard<'_>> {
        let path = PathBuf::from(path.to_string_lossy().to_lowercase());
        self.held()
            .insert(path.clone())
            .then(|| LockGuard { locks: self, path })
    }

    /// Waits for `path`, until the run is cancelled.
    fn lock(&self, path: &Path, cancel: &CancelToken) -> Result<LockGuard<'_>, StepError> {
        loop {
            if let Some(guard) = self.try_lock(path) {
                return Ok(guard);
            }
            if cancel.sleep(LOCK_RETRY) {
                return Err(StepError::Cancelled);
            }
        }
    }
}

impl Drop for LockGuard<'_> {
    fn drop(&mut self) {
        self.locks.held().remove(&self.path);
    }
}
