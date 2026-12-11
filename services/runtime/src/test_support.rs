//! Shared by tests: fake programs, and a local repository to use as `origin`.

use std::ffi::OsString;
use std::fs;
use std::path::{Path, PathBuf};
use std::process::Command;

use std::sync::{Arc, Mutex};

use kviqi_api::generated::agent_runtime::{RunGitHubData, RunManifestData};
use serde_json::{Value, json};

use crate::temp_dir::TempDir;
use crate::types::Emitter;
use crate::working_copy::GitHubLoginSource;

/// `manifest`, with a `plan` on `kviqi/tsk0000001` in place of its branch and
/// pull request: a coding agent's planning run.
pub fn as_planning(mut manifest: RunManifestData) -> RunManifestData {
    let context = manifest
        .context
        .get_or_insert_with(|| json!({}))
        .as_object_mut()
        .unwrap();
    context.remove("branch");
    context.remove("pull_request");
    context.insert("plan".into(), json!({"branch": "kviqi/tsk0000001"}));
    manifest
}

/// The events a run reported, in order.
pub type Events = Arc<Mutex<Vec<(String, Value)>>>;

/// An emitter that keeps every event, and where to read them.
pub fn collect_events() -> (Emitter, Events) {
    let events: Events = Arc::default();
    let sink = events.clone();
    (
        Emitter::new(move |event_type, payload| {
            sink.lock().unwrap().push((event_type.to_string(), payload));
        }),
        events,
    )
}

/// A fake program's body that prints `output` and exits with `code`.
pub fn reply_with(output: &str, code: i32) -> String {
    format!("cat <<'JSON'\n{output}\nJSON\nexit {code}")
}

/// Writes `script` as an executable program named `name` in `folder`.
///
/// Another test thread may fork while this process holds a file open for
/// writing, and running that file would then fail with "text file busy". So
/// the script is written as a source file and installed by another process.
pub fn install_script(folder: &Path, name: &str, script: &str) -> PathBuf {
    let source = folder.join(format!("{name}.source"));
    let program = folder.join(name);
    fs::write(&source, script).unwrap();
    let installed = Command::new("install")
        .arg("-m")
        .arg("755")
        .arg(&source)
        .arg(&program)
        .status()
        .unwrap();
    assert!(installed.success());
    program
}

/// A bare repository with one commit on `main`, used as `origin`, and a home
/// folder with no git config, so tests never read yours.
pub struct Origin {
    pub folder: TempDir,
}

impl Origin {
    pub fn new() -> Self {
        let folder = TempDir::new("kviqi-origin-").unwrap();
        fs::create_dir(folder.path().join("home")).unwrap();
        let origin = Self { folder };

        origin.git(&[
            "init",
            "--quiet",
            "--bare",
            "--initial-branch=main",
            "origin.git",
        ]);
        origin.git(&["init", "--quiet", "--initial-branch=main", "seed"]);
        fs::write(origin.seed().join("README.md"), "Hello\n").unwrap();
        origin.git_in_seed(&["add", "README.md"]);
        origin.git_in_seed(&["commit", "--quiet", "-m", "First"]);
        origin.git_in_seed(&["push", "--quiet", origin.url().as_str(), "main"]);
        origin
    }

    pub fn url(&self) -> String {
        format!("file://{}", self.folder.path().join("origin.git").display())
    }

    pub fn home(&self) -> PathBuf {
        self.folder.path().join("home")
    }

    pub fn seed(&self) -> PathBuf {
        self.folder.path().join("seed")
    }

    /// `PATH`, and a `HOME` with no git config.
    pub fn env(&self) -> Vec<(OsString, OsString)> {
        vec![
            ("PATH".into(), std::env::var_os("PATH").unwrap_or_default()),
            ("HOME".into(), self.home().into()),
            ("GIT_CONFIG_NOSYSTEM".into(), "1".into()),
        ]
    }

    /// Runs `git` in the origin's folder, as someone with a name and email.
    pub fn git(&self, args: &[&str]) -> String {
        self.git_at(self.folder.path(), args)
    }

    pub fn git_in_seed(&self, args: &[&str]) -> String {
        self.git_at(&self.seed(), args)
    }

    /// Writes `files` (path and content) in the seed, commits everything there,
    /// links included, and force-pushes it to `branch`.
    pub fn push_files(&self, branch: &str, files: &[(&str, &str)]) {
        for (file, content) in files {
            let path = self.seed().join(file);
            fs::create_dir_all(path.parent().unwrap()).unwrap();
            fs::write(path, content).unwrap();
        }
        self.git_in_seed(&["add", "-A"]);
        self.git_in_seed(&["commit", "--quiet", "-m", "Files"]);
        self.git_in_seed(&[
            "push",
            "--quiet",
            "--force",
            &self.url(),
            &format!("HEAD:{branch}"),
        ]);
    }

    /// Runs `git` on the bare origin.
    pub fn git_in_origin(&self, args: &[&str]) -> String {
        self.git_at(&self.folder.path().join("origin.git"), args)
    }

    /// Runs `git` in `dir`, as someone with a name and email, and fails the test unless it succeeds.
    fn git_at(&self, dir: &Path, args: &[&str]) -> String {
        let output = Command::new("git")
            .args(["-c", "user.name=Seed", "-c", "user.email=seed@example.com"])
            .args(args)
            .current_dir(dir)
            .env_clear()
            .envs(self.env())
            .output()
            .unwrap();
        assert!(
            output.status.success(),
            "git {args:?}: {}",
            String::from_utf8_lossy(&output.stderr)
        );
        String::from_utf8_lossy(&output.stdout).trim().to_string()
    }

    /// Pushes a commit adding `file` to `refs/pull/7/head`, as GitHub keeps
    /// a pull request's head, and returns its id. The pull request also has
    /// `link`, a symlink to a file outside the repository.
    pub fn push_pull_request(&self, file: &str) -> String {
        let seed = self.seed();
        self.git_in_seed(&["checkout", "--quiet", "-B", "feature"]);
        fs::write(seed.join(file), "x").unwrap();
        if fs::symlink_metadata(seed.join("link")).is_err() {
            #[cfg(unix)]
            std::os::unix::fs::symlink(self.home().join("secret"), seed.join("link")).unwrap();
            // Making a symlink on Windows needs developer mode, so a plain file stands in.
            #[cfg(not(unix))]
            fs::write(seed.join("link"), "a symlink on Unix").unwrap();
        }
        self.git_in_seed(&["add", file, "link"]);
        self.git_in_seed(&["commit", "--quiet", "-m", file]);
        self.git_in_seed(&[
            "push",
            "--quiet",
            "--force",
            &self.url(),
            "feature:refs/pull/7/head",
        ]);
        self.git_in_seed(&["rev-parse", "HEAD"])
    }
}

/// Whether `git` can be run here. Tests that need it skip without it.
pub fn has_git() -> bool {
    Command::new("git")
        .arg("--version")
        .output()
        .is_ok_and(|output| output.status.success())
}

/// A fake `gh` in `folder` that records each call's arguments (one per
/// line, then its stdin when it has `--body-file=-`, calls separated by
/// `--`) in `gh-calls`, and answers `pr list` with
/// `existing`, `pr create` with a new pull request's URL, `pr view` with
/// what [`answer_pr_view`] wrote, and `pr review` with nothing.
pub fn fake_gh(folder: &Path, existing: &str) -> PathBuf {
    let record = folder.join("gh-calls");
    let view = folder.join("gh-pr-view");
    install_script(
        folder,
        "gh",
        &format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\n' \"$arg\"; done >> '{record}'\n\
             case \" $* \" in *' --body-file=- '*) cat >> '{record}'; echo >> '{record}';; esac\n\
             echo -- >> '{record}'\n\
             case \"$1 $2\" in\n\
               'pr list') printf '%s\\n' '{existing}';;\n\
               'pr create') echo 'Creating draft pull request'; echo 'https://github.com/acme/web/pull/8';;\n\
               'pr view') cat '{view}';;\n\
               'pr review') ;;\n\
               *) echo \"unexpected gh $*\" >&2; exit 1;;\n\
             esac\n",
            record = record.display(),
            view = view.display()
        ),
    )
}

/// Makes a [`fake_gh`] in `folder` answer `pr view` with `answer`.
pub fn answer_pr_view(folder: &Path, answer: &str) {
    fs::write(folder.join("gh-pr-view"), answer).unwrap();
}

/// The calls a [`fake_gh`] got, each as its arguments.
pub fn gh_calls(folder: &Path) -> Vec<Vec<String>> {
    fs::read_to_string(folder.join("gh-calls"))
        .unwrap_or_default()
        .split("--\n")
        .filter(|call| !call.is_empty())
        .map(|call| call.lines().map(String::from).collect())
        .collect()
}

/// A [`GitHubLoginSource`] that answers every renewal with `answer`, and
/// keeps the attempts it was asked for.
pub struct FakeGitHubLogins {
    answer: Result<RunGitHubData, String>,
    asked: Mutex<Vec<String>>,
}

impl FakeGitHubLogins {
    pub fn new(answer: Result<RunGitHubData, String>) -> Arc<Self> {
        Arc::new(Self {
            answer,
            asked: Mutex::default(),
        })
    }

    /// The attempts it was asked to renew a login for.
    pub fn asked(&self) -> Vec<String> {
        self.asked.lock().unwrap().clone()
    }
}

impl GitHubLoginSource for FakeGitHubLogins {
    fn fresh_login(&self, attempt: &str) -> Result<RunGitHubData, String> {
        self.asked.lock().unwrap().push(attempt.into());
        self.answer.clone()
    }
}
