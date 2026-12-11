//! What a run signed in as kviqi's GitHub App checks before `git` reaches
//! GitHub with its token: that the repository's own config runs no program
//! and sends `git` nowhere else. The agent's commands, such as the
//! repository's tests, can write to that config, and the bare clone is shared
//! between runs. Runs with your `gh` login are not checked.

use std::ffi::OsString;
use std::path::Path;

use super::LOCAL_TIME_LIMIT;
use super::git::{StepError, Tools};
use crate::cancel::CancelToken;

/// Config keys, in lowercase, that can run a program, sign in, or send `git`
/// elsewhere. Under `remote.`, only kviqi's own `origin` is allowed: see
/// [`is_unsafe`]. Every `git` command of a signed-in run also turns
/// `core.fsmonitor` and `commit.gpgSign` off, in case one changes between
/// this check and the command.
const UNSAFE_KEY_PREFIXES: [&str; 22] = [
    "credential.",
    "core.fsmonitor",
    "core.sshcommand",
    "core.askpass",
    "core.gitproxy",
    "core.editor",
    "core.pager",
    "url.",
    "filter.",
    "diff.",
    "merge.",
    "gpg.",
    "commit.gpgsign",
    "push.gpgsign",
    "include.",
    "includeif.",
    "http.",
    "protocol.",
    "remote.",
    "submodule.",
    "lfs.",
    "alias.",
];

/// The repository a network `git` command works with.
#[derive(Clone, Copy, Debug)]
pub struct Remote<'a> {
    /// Where `git` works: the bare clone, or a worktree's admin folder in it.
    pub git_dir: &'a Path,
    /// The URL `origin` must have: the one kviqi set.
    pub clone_url: &'a str,
}

impl Tools {
    /// Fails, on a run signed in as kviqi's GitHub App, when the repository's
    /// own config (the bare clone's, and the worktree's when `git` reads one)
    /// has a key that could run a program or send the token elsewhere, or
    /// `origin` has another URL. Include files are not followed.
    pub fn refuse_unsafe_config(
        &self,
        remote: &Remote<'_>,
        cancel: &CancelToken,
    ) -> Result<(), StepError> {
        if !self.is_signed_in() {
            return Ok(());
        }

        let mut git_dir_arg = OsString::from("--git-dir=");
        git_dir_arg.push(remote.git_dir);
        let listed = self.git(
            remote.git_dir,
            [
                git_dir_arg.as_os_str(),
                "config".as_ref(),
                "--list".as_ref(),
                "--null".as_ref(),
                "--no-includes".as_ref(),
                "--show-scope".as_ref(),
                "--show-origin".as_ref(),
            ],
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        if !listed.success() {
            return Err(unsafe_config(&format!(
                "kviqi could not read it: {}",
                listed.tail()
            )));
        }

        // Each entry is its scope, its origin and `key\nvalue`, each ended by NUL.
        let fields: Vec<&str> = listed.stdout.split('\0').collect();
        let unsafe_entry = fields
            .as_chunks::<3>()
            .0
            .iter()
            .filter(|[scope, _, _]| matches!(*scope, "local" | "worktree"))
            .map(|[_, origin, entry]| (*origin, entry.split_once('\n').unwrap_or((entry, ""))))
            .find(|(_, (key, value))| is_unsafe(&key.to_lowercase(), value, remote.clone_url));
        if let Some((origin, (key, _))) = unsafe_entry {
            return Err(unsafe_config(&format!("{key} was set in {origin}")));
        }

        Ok(())
    }
}

/// Whether a config key, in lowercase, with `value`, is unsafe for a run that
/// reaches GitHub with the app's token. kviqi's own `remote.origin.url` and
/// `remote.origin.fetch` are safe, as long as the URL is `clone_url`.
fn is_unsafe(key: &str, value: &str, clone_url: &str) -> bool {
    match key {
        "remote.origin.url" => value != clone_url,
        "remote.origin.fetch" => false,
        _ => UNSAFE_KEY_PREFIXES
            .iter()
            .any(|prefix| key.starts_with(prefix)),
    }
}

fn unsafe_config(why: &str) -> StepError {
    StepError::failed(
        format!(
            "The repository's git config was changed ({why}), so kviqi did not reach GitHub with the GitHub App's token. Remove the change, or the clone, and run again."
        ),
        "repository_config_unsafe",
    )
}

#[cfg(test)]
mod tests {
    use super::*;

    const URL: &str = "https://github.com/acme/web.git";

    #[test]
    fn allows_only_kviqis_own_remote_and_harmless_keys() {
        for key in [
            "core.bare",
            "core.repositoryformatversion",
            "core.logallrefupdates",
            "extensions.worktreeconfig",
            "remote.origin.fetch",
        ] {
            assert!(!is_unsafe(key, "x", URL), "{key}");
        }
        assert!(!is_unsafe("remote.origin.url", URL, URL));
        assert!(is_unsafe(
            "remote.origin.url",
            "https://evil.example.com/x",
            URL
        ));
    }

    #[test]
    fn refuses_keys_that_run_a_program_or_send_git_elsewhere() {
        for key in [
            "credential.helper",
            "credential.https://github.com/acme/web.helper",
            "core.fsmonitor",
            "core.sshcommand",
            "core.askpass",
            "url.https://evil.example.com/.insteadof",
            "url.https://evil.example.com/.pushinsteadof",
            "filter.lfs.process",
            "diff.external",
            "gpg.program",
            "commit.gpgsign",
            "include.path",
            "includeif.gitdir:/x.path",
            "http.proxy",
            "protocol.ext.allow",
            "remote.origin.pushurl",
            "remote.origin.receivepack",
            "remote.origin.vcs",
            "remote.evil.url",
        ] {
            assert!(is_unsafe(key, "x", URL), "{key}");
        }
    }
}
