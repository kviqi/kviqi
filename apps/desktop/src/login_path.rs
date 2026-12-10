//! An app started from the desktop menu gets the desktop's `PATH`, not your
//! shell's, so AI tools installed with nvm or in your own folders aren't
//! found. At start, the app asks your shell for its `PATH` and, when it adds
//! folders, starts itself again with it, once.

use std::ffi::OsString;

/// Set on the restarted app, so it never restarts twice.
const RESTARTED: &str = "KVIQI_DESKTOP_SHELL_PATH";

/// Set for the shell the app asks, so its startup files can skip slow or
/// noisy work, as with VS Code's `VSCODE_RESOLVING_ENVIRONMENT`.
const RESOLVING: &str = "KVIQI_DESKTOP_RESOLVING_ENVIRONMENT";

/// What the shell prints around its `PATH`, to skip anything its startup and
/// logout files print.
const START: &str = "__KVIQI_PATH__";
const END: &str = "__KVIQI_PATH_END__";

/// How long the shell may take.
#[cfg(unix)]
const SHELL_TIMEOUT: std::time::Duration = std::time::Duration::from_secs(5);

/// Starts the app again with your shell's `PATH` when it differs. Does nothing
/// when started from a terminal, which already has it.
#[cfg(unix)]
pub fn adopt_shell_path() {
    use std::io::IsTerminal as _;
    use std::os::unix::process::CommandExt as _;

    if std::env::var_os(RESTARTED).is_some() || std::io::stdin().is_terminal() {
        return;
    }

    // A PATH that isn't text is left alone, rather than garbled.
    let Some(current) =
        std::env::var_os("PATH").map_or(Some(String::new()), |path| path.into_string().ok())
    else {
        return;
    };
    let Some(shell_path) = shell_path() else {
        return;
    };
    let merged = merge(&shell_path, &current);
    if merged == current {
        return;
    }
    let Ok(program) = std::env::current_exe() else {
        return;
    };

    // Replaces this process; only returns when that fails.
    let error = std::process::Command::new(program)
        .args(std::env::args_os().skip(1))
        .env("PATH", OsString::from(merged))
        .env(RESTARTED, "1")
        .exec();
    eprintln!("kviqi desktop could not start again with your shell's PATH: {error}");
}

#[cfg(not(unix))]
pub fn adopt_shell_path() {}

/// Your login shell's `PATH`, or `None` when it can't be read within a few
/// seconds. Only shells that print `$PATH` as one `:`-separated line: sh,
/// bash, zsh and the like.
#[cfg(unix)]
fn shell_path() -> Option<String> {
    use std::io::Read as _;
    use std::process::{Command, Stdio};
    use std::sync::mpsc;

    let shell = std::env::var("SHELL")
        .ok()
        .filter(|shell| !shell.is_empty())?;
    // fish keeps PATH as a list, and prints it differently.
    if shell.ends_with("fish") {
        return None;
    }

    // Interactive and login, so it reads the files that set up nvm and the like.
    let mut child = Command::new(&shell)
        .args(["-ilc", &format!("printf '{START}%s{END}' \"$PATH\"")])
        .env(RESOLVING, "1")
        .stdin(Stdio::null())
        .stdout(Stdio::piped())
        .stderr(Stdio::null())
        .spawn()
        .ok()?;
    let mut stdout = child.stdout.take()?;

    // Read on another thread, and only until the end marker: something the
    // shell started in the background can keep its output open after it exits.
    let (sent, received) = mpsc::channel();
    std::thread::spawn(move || {
        let mut output = Vec::new();
        let mut chunk = [0_u8; 4096];
        loop {
            match stdout.read(&mut chunk) {
                Ok(0) | Err(_) => break,
                Ok(read) => output.extend_from_slice(&chunk[..read]),
            }
            if String::from_utf8_lossy(&output).contains(END) {
                break;
            }
        }
        let _ = sent.send(String::from_utf8_lossy(&output).into_owned());
    });

    let output = received.recv_timeout(SHELL_TIMEOUT);
    let _ = child.kill();
    let _ = child.wait();
    parse(&output.ok()?)
}

/// The `PATH` between the markers in the shell's output.
fn parse(output: &str) -> Option<String> {
    let (_, rest) = output.rsplit_once(START)?;
    let (path, _) = rest.split_once(END)?;
    let path = path.trim();
    (!path.is_empty()).then(|| path.to_string())
}

/// The shell's folders first, then the app's own, each once. Only absolute
/// folders: anything else isn't a `PATH` this app can use.
fn merge(shell: &str, current: &str) -> String {
    let mut folders: Vec<&str> = Vec::new();
    for folder in shell.split(':').chain(current.split(':')) {
        if folder.starts_with('/') && !folders.contains(&folder) {
            folders.push(folder);
        }
    }
    folders.join(":")
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn reads_the_path_after_whatever_the_shell_printed_first() {
        assert_eq!(
            parse("Welcome!\n__KVIQI_PATH__/home/me/.nvm/bin:/usr/bin__KVIQI_PATH_END__Bye!\n"),
            Some("/home/me/.nvm/bin:/usr/bin".into())
        );
        assert_eq!(parse("no marker here"), None);
        assert_eq!(parse("__KVIQI_PATH__/usr/bin"), None);
        assert_eq!(parse("__KVIQI_PATH____KVIQI_PATH_END__"), None);
    }

    #[test]
    fn puts_the_shell_folders_first_and_keeps_each_once() {
        assert_eq!(
            merge("/home/me/.nvm/bin:/usr/bin", "/usr/bin:/bin"),
            "/home/me/.nvm/bin:/usr/bin:/bin"
        );
        assert_eq!(merge("/usr/bin:/bin", "/usr/bin:/bin"), "/usr/bin:/bin");
    }

    #[test]
    fn keeps_only_absolute_folders() {
        assert_eq!(
            merge("$PATH:bin:/opt/bin:", "/usr/bin"),
            "/opt/bin:/usr/bin"
        );
    }
}
