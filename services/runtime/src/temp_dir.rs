//! A private, empty folder that is removed when it is dropped.

use std::collections::hash_map::RandomState;
use std::hash::{BuildHasher, Hasher};
use std::io;
use std::path::{Path, PathBuf};
use std::sync::atomic::{AtomicU64, Ordering};
use std::time::Duration;
use std::{env, fs, process};

use crate::private_fs::{create_private_dir, owner_of};

static COUNTER: AtomicU64 = AtomicU64::new(0);

/// A new folder in the system's temp folder, readable only by you, like `mkdtemp`.
#[derive(Debug)]
pub struct TempDir {
    path: PathBuf,
}

impl TempDir {
    /// Creates `<temp>/<prefix><random>`.
    pub fn new(prefix: &str) -> io::Result<Self> {
        let base = env::temp_dir();

        for _ in 0..100 {
            let path = base.join(format!("{prefix}{}", random_suffix()));

            match create_private_dir(&path, false) {
                Ok(()) => return Ok(Self { path }),
                Err(error) if error.kind() == io::ErrorKind::AlreadyExists => continue,
                Err(error) => return Err(error),
            }
        }

        Err(io::Error::new(
            io::ErrorKind::AlreadyExists,
            "could not find a free name for a temporary folder",
        ))
    }

    pub fn path(&self) -> &Path {
        &self.path
    }
}

impl Drop for TempDir {
    fn drop(&mut self) {
        let _ = fs::remove_dir_all(&self.path);
    }
}

/// Removes leftover folders from runs that were stopped: folders in the temp
/// folder whose name starts with `prefix`, that belong to you, were last
/// changed more than `older_than` ago, and hold nothing but files named in
/// `leftovers`. Returns how many were removed.
pub fn remove_stale(prefix: &str, older_than: Duration, leftovers: &[&str]) -> usize {
    remove_stale_in(&env::temp_dir(), prefix, older_than, leftovers)
}

/// [`remove_stale`] in another folder than the temp folder.
pub fn remove_stale_in(
    base: &Path,
    prefix: &str,
    older_than: Duration,
    leftovers: &[&str],
) -> usize {
    let Ok(entries) = fs::read_dir(base) else {
        return 0;
    };
    let Some(owner) = current_owner(base) else {
        return 0;
    };

    entries
        .flatten()
        .filter(|entry| entry.file_name().to_string_lossy().starts_with(prefix))
        .filter(|entry| {
            // `symlink_metadata` so a link to a folder is never followed.
            fs::symlink_metadata(entry.path()).is_ok_and(|metadata| {
                metadata.is_dir()
                    && owner_of(&metadata) == owner
                    && metadata
                        .modified()
                        .ok()
                        .and_then(|modified| modified.elapsed().ok())
                        .is_some_and(|age| age > older_than)
            })
        })
        .filter(|entry| remove_leftovers(&entry.path(), leftovers))
        // `remove_dir` only removes an empty folder, even if something was just added.
        .filter(|entry| fs::remove_dir(entry.path()).is_ok())
        .count()
}

/// Removes the files in `folder` when they are all plain files named in
/// `leftovers`, which may name a file in a subfolder, such as
/// `.cursor/mcp.json`. Returns whether the folder is now empty.
fn remove_leftovers(folder: &Path, leftovers: &[&str]) -> bool {
    if !only_leftovers(folder, leftovers, "") {
        return false;
    }
    let Ok(contents) = fs::read_dir(folder) else {
        return false;
    };
    contents.flatten().all(|entry| {
        let path = entry.path();
        match fs::symlink_metadata(&path) {
            Ok(metadata) if metadata.is_dir() => fs::remove_dir_all(&path).is_ok(),
            _ => fs::remove_file(&path).is_ok(),
        }
    })
}

/// Whether everything in `folder`, at `prefix` inside the run's folder, is
/// a plain file or a folder of plain files named in `leftovers`.
fn only_leftovers(folder: &Path, leftovers: &[&str], prefix: &str) -> bool {
    let Ok(contents) = fs::read_dir(folder) else {
        return false;
    };
    contents.into_iter().all(|entry| {
        let Ok(entry) = entry else {
            return false;
        };
        let Some(name) = entry
            .file_name()
            .to_str()
            .map(|name| format!("{prefix}{name}"))
        else {
            return false;
        };
        // `symlink_metadata` so a link is never followed.
        match fs::symlink_metadata(entry.path()) {
            Ok(metadata) if metadata.is_file() => leftovers.contains(&name.as_str()),
            Ok(metadata) if metadata.is_dir() => {
                let inside = format!("{name}/");
                leftovers
                    .iter()
                    .any(|leftover| leftover.starts_with(&inside))
                    && only_leftovers(&entry.path(), leftovers, &inside)
            }
            _ => false,
        }
    })
}

/// Who this process runs as, read from a folder it creates and removes.
fn current_owner(base: &Path) -> Option<u32> {
    let probe = base.join(format!("kviqi-owner-{}", random_suffix()));
    create_private_dir(&probe, false).ok()?;
    let owner = fs::metadata(&probe)
        .ok()
        .map(|metadata| owner_of(&metadata));
    let _ = fs::remove_dir(&probe);
    owner
}

fn random_suffix() -> String {
    let mut hasher = RandomState::new().build_hasher();
    hasher.write_u32(process::id());
    hasher.write_u64(COUNTER.fetch_add(1, Ordering::Relaxed));
    format!("{:012x}", hasher.finish() & 0xffff_ffff_ffff)
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn creates_a_fresh_folder_and_removes_it_when_dropped() {
        let first = TempDir::new("kviqi-test-").unwrap();
        let second = TempDir::new("kviqi-test-").unwrap();
        let path = first.path().to_path_buf();

        assert!(path.is_dir());
        assert_ne!(path, second.path());
        assert!(
            path.file_name()
                .unwrap()
                .to_string_lossy()
                .starts_with("kviqi-test-")
        );

        fs::write(path.join("file"), "x").unwrap();
        drop(first);

        assert!(!path.exists());
    }

    #[test]
    fn removes_only_old_run_folders_with_nothing_but_leftovers() {
        let base = TempDir::new("kviqi-stale-").unwrap();
        let folder = |name: &str| base.path().join(name);
        fs::create_dir(folder("kviqi-run-empty")).unwrap();
        fs::create_dir(folder("kviqi-run-leftover")).unwrap();
        fs::write(folder("kviqi-run-leftover").join("config.json"), "x").unwrap();
        fs::create_dir_all(folder("kviqi-run-nested/.cursor")).unwrap();
        fs::write(folder("kviqi-run-nested/.cursor/mcp.json"), "x").unwrap();
        fs::create_dir(folder("kviqi-run-busy")).unwrap();
        fs::write(folder("kviqi-run-busy").join("answer"), "x").unwrap();
        fs::create_dir_all(folder("kviqi-run-busy-nested/.cursor")).unwrap();
        fs::write(folder("kviqi-run-busy-nested/.cursor/other.json"), "x").unwrap();
        fs::create_dir(folder("something-else")).unwrap();
        fs::write(folder("kviqi-run-file"), "x").unwrap();

        assert_eq!(
            remove_stale_in(
                base.path(),
                "kviqi-run-",
                Duration::from_secs(3600),
                &["config.json", ".cursor/mcp.json"]
            ),
            0
        );
        assert!(
            folder("kviqi-run-empty").exists(),
            "a recent folder was removed"
        );
        assert!(folder("kviqi-run-leftover").join("config.json").exists());

        std::thread::sleep(Duration::from_millis(20));
        assert_eq!(
            remove_stale_in(
                base.path(),
                "kviqi-run-",
                Duration::from_millis(10),
                &["config.json", ".cursor/mcp.json"]
            ),
            3
        );
        assert!(!folder("kviqi-run-empty").exists());
        assert!(!folder("kviqi-run-leftover").exists());
        assert!(!folder("kviqi-run-nested").exists());
        assert!(folder("kviqi-run-busy").join("answer").exists());
        assert!(folder("kviqi-run-busy-nested/.cursor/other.json").exists());
        assert!(folder("something-else").exists());
        assert!(folder("kviqi-run-file").exists());
        let names: Vec<_> = fs::read_dir(base.path())
            .unwrap()
            .map(|entry| entry.unwrap().file_name())
            .collect();
        assert_eq!(names.len(), 4, "the owner probe was left behind: {names:?}");
    }

    #[cfg(unix)]
    #[test]
    fn never_follows_a_link_to_a_folder() {
        let base = TempDir::new("kviqi-stale-").unwrap();
        let target = TempDir::new("kviqi-target-").unwrap();
        std::os::unix::fs::symlink(target.path(), base.path().join("kviqi-run-link")).unwrap();

        std::thread::sleep(Duration::from_millis(20));
        remove_stale_in(base.path(), "kviqi-run-", Duration::from_millis(10), &[]);

        assert!(target.path().exists());
        assert!(base.path().join("kviqi-run-link").exists());
    }
}
