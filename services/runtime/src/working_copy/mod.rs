//! Working copies for coding and code review agents: a cached bare clone per
//! repository, a `git` worktree per task on its `kviqi/<task>` branch, and a
//! read-only, detached worktree per pull request under review or task being
//! planned. After a coding run, kviqi commits what changed, pushes it, and
//! puts it in a draft pull request with `gh`. After a review run, it posts the
//! review on the pull request with `gh`. After a planning run, it does nothing:
//! the server posts the plan on the task.
//!
//! `git` and `gh` sign in with your `gh` login, unless a run comes with a
//! login for kviqi's GitHub App (a shared agent's run): then they use its
//! token for that run, and commits are made as the app's bot. Only `gh` and
//! the `git` commands that reach GitHub get the token, and only while the
//! repository's config is safe (see `safe_config`).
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
mod login;
mod plan;
mod plan_spec;
mod prepare;
mod publish;
mod read_only;
mod repository;
mod review;
mod review_spec;
mod safe_config;
mod skills;
#[cfg(test)]
mod tests;
mod worktree;

use std::borrow::Cow;
use std::collections::HashSet;
use std::ffi::OsString;
use std::path::{Path, PathBuf};
use std::sync::{Arc, Mutex, MutexGuard, PoisonError};
use std::time::Duration;

pub use self::git::StepError;
use self::git::Tools;
use self::login::Renewal;
pub use self::login::{GitHubLoginSource, RunLogin};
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

/// The working copies of this runtime, and which are in use. A clone, such
/// as one run's from [`WorkingCopies::for_run`], shares the locks.
#[derive(Clone, Debug)]
pub struct WorkingCopies {
    /// `None` runs no coding or review agents with a repository.
    data_dir: Option<PathBuf>,
    tools: Tools,
    /// Who asked for a run signed in as kviqi's GitHub App, for its pull
    /// request's description, when the server said.
    requested_by: Option<String>,
    /// Where a run signed in as kviqi's GitHub App gets a fresh login.
    renewal: Option<Renewal>,
    /// Worktrees a run is working in or reviewing. A second run fails fast.
    worktree_locks: Arc<Locks>,
    /// Bare clones being made or fetched. A second run waits.
    repo_locks: Arc<Locks>,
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
            requested_by: None,
            renewal: None,
            worktree_locks: Arc::default(),
            repo_locks: Arc::default(),
        }
    }

    /// These working copies for one run: signed in to GitHub as kviqi's
    /// GitHub App, when the run has a login (see [`Tools::signed_in_as`]),
    /// else as they are. The push and `gh` late in the run get a fresh token
    /// from the login's source. Fails when the login is missing its token,
    /// name or email, rather than fall back to your `gh` login.
    pub fn for_run(&self, login: Option<RunLogin<'_>>) -> Result<Cow<'_, Self>, StepError> {
        let Some(RunLogin {
            login,
            attempt,
            source,
        }) = login
        else {
            return Ok(Cow::Borrowed(self));
        };
        if [&login.token, &login.name, &login.email]
            .iter()
            .any(|value| value.trim().is_empty())
        {
            return Err(StepError::failed(
                "The run's GitHub App login has no token, name or email, so kviqi did not run it.",
                "github_login_invalid",
            ));
        }

        Ok(Cow::Owned(Self {
            data_dir: self.data_dir.clone(),
            tools: self.tools.signed_in_as(login),
            requested_by: login
                .requested_by
                .as_deref()
                .map(str::trim)
                .filter(|name| !name.is_empty())
                .map(String::from),
            renewal: Some(Renewal {
                attempt: attempt.into(),
                source,
            }),
            worktree_locks: Arc::clone(&self.worktree_locks),
            repo_locks: Arc::clone(&self.repo_locks),
        }))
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
    /// `git` has no name or email set, so kviqi's own is used. A run signed in
    /// as kviqi's GitHub App commits as its bot anyway: the identity in its
    /// environment wins over config.
    needs_identity: bool,
    owner: &'a WorkingCopies,
    _lock: LockGuard<'a>,
}

impl WorkingCopy<'_> {
    /// The environment for `claude` in this worktree: the one `git` gets,
    /// without variables that would point it at another repository, and
    /// without the run's GitHub token.
    pub fn env(&self) -> &[(OsString, OsString)] {
        &self.owner.tools.env
    }
}

/// Where `gh` runs for the repository whose bare clone is `bare`: the folder
/// of the bare clones, which is no repository, so `gh` reads no repository's
/// config. Every `gh` command names its repository with `--repo`.
fn gh_dir(bare: &Path) -> &Path {
    bare.parent().unwrap_or(bare)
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
