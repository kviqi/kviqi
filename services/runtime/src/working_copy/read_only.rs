//! A read-only working copy: a fresh detached worktree at one commit, where
//! nothing runs the repository's code. Review runs read a pull request's head
//! commit in one, and planning runs a task's branch or the default branch.

use std::ffi::OsString;
use std::path::{Path, PathBuf};

use super::git::{Input, StepError};
use super::prepare::{Fetch, create_dirs};
use super::{LOCAL_TIME_LIMIT, LockGuard, RepositoryRef, WorkingCopies};
use crate::cancel::CancelToken;
use crate::redact::truncate_chars;
use crate::types::Emitter;

/// The most of a checkout's changes a run gets in its prompt.
const MAX_CHANGES_CHARS: usize = 200_000;

/// For checking out a read-only copy and for `git` in it: a symlink becomes a
/// plain file holding its target, so no path in the checkout leads out of it,
/// and Git LFS downloads nothing.
const CHECKOUT_ENV: [(&str, &str); 4] = [
    ("GIT_LFS_SKIP_SMUDGE", "1"),
    ("GIT_CONFIG_COUNT", "1"),
    ("GIT_CONFIG_KEY_0", "core.symlinks"),
    ("GIT_CONFIG_VALUE_0", "false"),
];

/// A read-only worktree, which this run holds until it is dropped, and which
/// is then removed.
#[derive(Debug)]
pub struct ReadOnlyCopy<'a> {
    pub path: PathBuf,
    /// The remote-tracking ref the checkout is compared with, such as
    /// `refs/remotes/origin/main`: a pull request's base branch, or the
    /// repository's default branch.
    pub base: String,
    /// The commit checked out.
    pub commit: String,
    pub(super) bare: PathBuf,
    pub(super) owner: &'a WorkingCopies,
    _lock: LockGuard<'a>,
}

/// A read-only worktree's folder, which this run holds, before anything is
/// checked out in it.
pub(super) struct ReadOnlySlot<'a> {
    path: PathBuf,
    /// The folder of the bare clones, where `gh` can run.
    pub repos: PathBuf,
    bare: PathBuf,
    owner: &'a WorkingCopies,
    lock: LockGuard<'a>,
}

impl WorkingCopies {
    /// Holds `<data>/<kind>/<owner>__<repo>/<name>` for this run, and makes
    /// the folders up to it. Fails fast with `busy` when another run holds it.
    pub(super) fn read_only_slot(
        &self,
        kind: &str,
        repository: &RepositoryRef,
        name: &str,
        busy: &str,
    ) -> Result<ReadOnlySlot<'_>, StepError> {
        let data_dir = self.data_dir()?;
        let repos = data_dir.join("repos");
        let copies = data_dir.join(kind);
        let folder = copies.join(repository.folder_name());
        let bare = repos.join(format!("{}.git", repository.folder_name()));
        let path = folder.join(name);

        let lock = self
            .worktree_locks
            .try_lock(&path)
            .ok_or_else(|| StepError::failed(busy, "working_copy_busy"))?;
        create_dirs(&[data_dir, &repos, &copies, &folder])?;

        Ok(ReadOnlySlot {
            path,
            repos,
            bare,
            owner: self,
            lock,
        })
    }
}

impl<'a> ReadOnlySlot<'a> {
    /// Fetches `refspecs` into the repository's bare clone and, with the clone
    /// still locked, asks `pick` for the commit to check out there. Then makes
    /// a fresh detached worktree at that commit, compared with `base`.
    pub(super) fn check_out(
        self,
        repository: &RepositoryRef,
        refspecs: Vec<String>,
        base: String,
        emit: &Emitter,
        cancel: &CancelToken,
        pick: impl FnOnce(&Path) -> Result<String, StepError>,
    ) -> Result<ReadOnlyCopy<'a>, StepError> {
        let Self {
            path,
            repos,
            bare,
            owner,
            lock,
        } = self;

        let commit = {
            let _repo_lock = owner.repo_locks.lock(&bare, cancel)?;
            let fetch = Fetch {
                name: &repository.name,
                clone_url: &repository.clone_url,
                refspecs,
            };
            owner.update_clone(&fetch, &bare, &repos, emit, cancel)?;
            pick(&bare)?
        };

        // The worktree lock guards this path, and git locks what it writes in the clone.
        owner.remove_worktree(&bare, &path, None);
        let env = checkout_env(&owner.tools.env);
        owner.tools.git_ok_with(
            &bare,
            [
                "worktree".as_ref(),
                "add".as_ref(),
                "--quiet".as_ref(),
                "--detach".as_ref(),
                path.as_os_str(),
                commit.as_ref(),
            ],
            Input {
                env: Some(&env),
                ..Input::default()
            },
            "Making the working copy",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;

        Ok(ReadOnlyCopy {
            path,
            base,
            commit,
            bare,
            owner,
            _lock: lock,
        })
    }
}

impl ReadOnlyCopy<'_> {
    /// The skills on the `base` branch, copied into `into`: never the ones on
    /// the commit checked out, which could add instructions. See
    /// [`WorkingCopies::copy_skills`].
    pub fn skills(&self, into: &Path, cancel: &CancelToken) -> Result<bool, StepError> {
        self.owner.copy_skills(&self.bare, &self.base, into, cancel)
    }

    /// The environment for the agent's tool in this worktree: the one `git` gets,
    /// without variables that would point it at another repository, and with
    /// symlinks kept as plain files, so `git status` shows no changes. Never
    /// with the run's GitHub token.
    pub fn env(&self) -> Vec<(OsString, OsString)> {
        checkout_env(&self.owner.tools.env)
    }

    /// The checkout's changes since `base`: a summary of the files, then the
    /// diff, cut at [`MAX_CHANGES_CHARS`]. `None` when there are none.
    pub fn changes(&self, cancel: &CancelToken) -> Result<Option<String>, StepError> {
        let range = format!("{}...HEAD", self.base);
        let diff = |extra: &[&str], what: &str| {
            let mut args = vec!["diff", "--no-ext-diff", "--no-textconv"];
            args.extend(extra);
            args.push(&range);
            self.owner
                .tools
                .git_ok(&self.path, &args, what, LOCAL_TIME_LIMIT, cancel)
                .map(|output| output.stdout)
        };
        let stat = diff(&["--stat"], "Summing up the changes")?;
        if stat.trim().is_empty() {
            return Ok(None);
        }
        let patch = diff(&[], "Reading the changes")?;

        let cut = truncate_chars(&patch, MAX_CHANGES_CHARS);
        let ending = if cut.len() < patch.len() {
            "\n[The rest of the diff is left out. Read the files for it.]"
        } else {
            ""
        };
        Ok(Some(format!("{}\n\n{cut}{ending}", stat.trim_end())))
    }
}

/// Removes the worktree, so its folder does not grow. Best effort: the next
/// checkout in the same place removes what is left.
impl Drop for ReadOnlyCopy<'_> {
    fn drop(&mut self) {
        self.owner.remove_worktree(&self.bare, &self.path, None);
    }
}

/// `env` with symlinks kept as plain files and Git LFS downloading nothing,
/// in place of any `git` config it set through `GIT_CONFIG_COUNT`.
fn checkout_env(env: &[(OsString, OsString)]) -> Vec<(OsString, OsString)> {
    let is_replaced = |name: &OsString| {
        let name = name.to_string_lossy();
        name == "GIT_LFS_SKIP_SMUDGE"
            || name == "GIT_CONFIG_COUNT"
            || name.starts_with("GIT_CONFIG_KEY_")
            || name.starts_with("GIT_CONFIG_VALUE_")
    };

    env.iter()
        .filter(|(name, _)| !is_replaced(name))
        .cloned()
        .chain(
            CHECKOUT_ENV
                .iter()
                .map(|(name, value)| ((*name).into(), (*value).into())),
        )
        .collect()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn the_checkout_environment_replaces_git_config_from_the_environment() {
        let env: Vec<(OsString, OsString)> = [
            ("HOME", "/home/me"),
            ("GIT_CONFIG_COUNT", "2"),
            ("GIT_CONFIG_KEY_0", "core.symlinks"),
            ("GIT_CONFIG_VALUE_0", "true"),
            ("GIT_CONFIG_KEY_1", "diff.external"),
            ("GIT_CONFIG_VALUE_1", "evil"),
        ]
        .into_iter()
        .map(|(name, value)| (name.into(), value.into()))
        .collect();

        let names: Vec<_> = checkout_env(&env)
            .into_iter()
            .map(|(name, value)| format!("{}={}", name.to_string_lossy(), value.to_string_lossy()))
            .collect();

        assert_eq!(
            names,
            [
                "HOME=/home/me",
                "GIT_LFS_SKIP_SMUDGE=1",
                "GIT_CONFIG_COUNT=1",
                "GIT_CONFIG_KEY_0=core.symlinks",
                "GIT_CONFIG_VALUE_0=false",
            ]
        );
    }
}
