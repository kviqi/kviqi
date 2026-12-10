//! Whether the `kviqi` command already runs agents on this computer as a
//! background service, so the app doesn't run a second runtime next to it.

use std::process::{Command, Stdio};

/// Whether the `kviqi` service is set up to run. `systemctl` answers with its
/// exit code; a computer without systemd, such as WSL without it, has none.
pub fn is_installed() -> bool {
    is_installed_with(|args| {
        Command::new("systemctl")
            .args(args)
            .stdin(Stdio::null())
            .stdout(Stdio::null())
            .stderr(Stdio::null())
            .status()
            .is_ok_and(|status| status.success())
    })
}

/// [`is_installed`], asking `succeeds` whether a `systemctl` command succeeds.
fn is_installed_with(succeeds: impl Fn(&[&str]) -> bool) -> bool {
    if !cfg!(target_os = "linux") {
        // macOS and Windows: checked when the app comes to them.
        return false;
    }

    succeeds(&["--user", "--quiet", "is-enabled", "kviqi"])
        || succeeds(&["--user", "--quiet", "is-active", "kviqi"])
}

#[cfg(all(test, target_os = "linux"))]
mod tests {
    use super::*;

    #[test]
    fn an_enabled_or_running_service_counts() {
        assert!(is_installed_with(|args| args.contains(&"is-enabled")));
        assert!(is_installed_with(|args| args.contains(&"is-active")));
    }

    #[test]
    fn no_service_or_no_systemd_does_not() {
        assert!(!is_installed_with(|_| false));
    }
}
