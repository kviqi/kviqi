//! The repository's own skills, for the tool: each folder with a `SKILL.md`
//! in `.agents/skills` or `.claude/skills`. They come from a branch the team
//! merged into, never from the branch the run works on or reviews, since a
//! skill is instructions the agent follows and the repository's files are
//! otherwise only information to it.

use std::fs;
use std::io;
use std::path::Path;

use super::git::{StepError, pinned};
use super::{LOCAL_TIME_LIMIT, RepositorySpec, WorkingCopies, WorkingCopy};
use crate::cancel::CancelToken;
use crate::private_fs::create_private_dir;

/// Where repositories keep skills, the one whose skill wins on a name clash
/// first: Claude Code's own folder, then the shared one.
const SKILL_FOLDERS: [&str; 2] = [".claude/skills", ".agents/skills"];

impl WorkingCopy<'_> {
    /// The skills on the repository's default branch, copied into `into`: see
    /// [`WorkingCopies::copy_skills`].
    pub fn skills(
        &self,
        spec: &RepositorySpec,
        into: &Path,
        cancel: &CancelToken,
    ) -> Result<bool, StepError> {
        let default_branch = format!("refs/remotes/origin/{}", spec.default_branch);
        self.owner
            .copy_skills(&self.bare, &default_branch, into, cancel)
    }
}

impl WorkingCopies {
    /// Copies each skill `reference` has into its own folder in `into`, and
    /// says whether there were any. Links are left out, so a skill can't
    /// point at files elsewhere on the machine.
    pub(super) fn copy_skills(
        &self,
        bare: &Path,
        reference: &str,
        into: &Path,
        cancel: &CancelToken,
    ) -> Result<bool, StepError> {
        let listed = self.tools.git_ok(
            bare,
            ["ls-tree", "-d", "--name-only", reference, "--"]
                .into_iter()
                .chain(SKILL_FOLDERS),
            "Could not list the repository's skills",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        let folders: Vec<&str> = SKILL_FOLDERS
            .into_iter()
            .filter(|folder| listed.stdout.lines().any(|line| line == *folder))
            .collect();
        if folders.is_empty() {
            return Ok(false);
        }

        let source = into.with_extension("source");
        create_private_dir(&source, true)
            .and_then(|()| create_private_dir(into, true))
            .map_err(copy_failed)?;
        let source_ref = format!("--source={reference}");
        self.tools.git_ok(
            bare,
            pinned(
                bare,
                &source,
                ["restore", &source_ref, "--worktree", "--"]
                    .into_iter()
                    .chain(folders.iter().copied()),
            ),
            "Could not copy the repository's skills",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;

        let copied = gather(&source, &folders, into).map_err(copy_failed);
        // The copy is only a step on the way; a leftover is no reason to fail.
        let _ = fs::remove_dir_all(&source);

        Ok(copied? > 0)
    }
}

/// Moves each skill in `folders` under `source` into `into`, the first
/// folder's skill winning on a name clash, and returns how many it moved.
fn gather(source: &Path, folders: &[&str], into: &Path) -> io::Result<usize> {
    let mut moved = 0;
    for folder in folders {
        for entry in fs::read_dir(source.join(folder))? {
            let entry = entry?;
            let path = entry.path();
            let target = into.join(entry.file_name());
            let has_skill_file = fs::symlink_metadata(path.join("SKILL.md"))
                .is_ok_and(|metadata| metadata.is_file());
            if !entry.file_type()?.is_dir() || !has_skill_file || target.exists() {
                continue;
            }
            remove_links(&path)?;
            fs::rename(&path, &target)?;
            moved += 1;
        }
    }

    Ok(moved)
}

/// Removes every link under `dir`, at any depth.
fn remove_links(dir: &Path) -> io::Result<()> {
    for entry in fs::read_dir(dir)? {
        let entry = entry?;
        let file_type = entry.file_type()?;
        if file_type.is_symlink() {
            fs::remove_file(entry.path())?;
        } else if file_type.is_dir() {
            remove_links(&entry.path())?;
        }
    }

    Ok(())
}

fn copy_failed(error: io::Error) -> StepError {
    StepError::failed(
        format!("Could not copy the repository's skills ({}).", error.kind()),
        "working_copy_failed",
    )
}
