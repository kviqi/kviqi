//! Running another program with a time limit, an output limit and cancelling.

use std::cmp::min;
use std::ffi::{OsStr, OsString};
use std::io::{self, Read, Write};
use std::process::{Child, Command, ExitStatus, Stdio};
use std::sync::Arc;
use std::sync::atomic::{AtomicBool, Ordering};
use std::sync::mpsc::{self, RecvTimeoutError, Sender};
use std::thread;
use std::time::{Duration, Instant};

use crate::cancel::CancelToken;

/// The longest the loop waits without news, to check the time limit.
const LONGEST_WAIT: Duration = Duration::from_millis(250);
/// The first wait for a program that closed its output but has not exited yet.
const FIRST_EXIT_CHECK: Duration = Duration::from_millis(1);

/// How long a program may run and how much it may print.
#[derive(Clone, Copy, Debug)]
pub struct Limits<'a> {
    pub time_limit: Duration,
    /// For stdout and stderr each. More than this stops the program.
    pub max_output_bytes: usize,
    pub cancel: Option<&'a CancelToken>,
}

/// How a program ended.
#[derive(Debug)]
pub enum Finished {
    /// It exited by itself, and closed its output.
    Exited {
        status: ExitStatus,
        stdout: Vec<u8>,
        stderr: Vec<u8>,
    },
    /// It ran out of time or printed too much, and was killed.
    Killed,
    /// It was cancelled, and was killed.
    Cancelled,
}

/// What wakes the waiting loop.
enum Wake {
    /// All of stdout (0) or stderr (1), or as much as was allowed.
    Output(usize, Vec<u8>),
    Cancelled,
}

/// A command for `program` that gets exactly `env` as its environment. On
/// Windows, tools installed with npm are `.cmd` files, which `Command` does
/// not look for, so a bare name such as `gemini` is looked up as an `.exe`,
/// `.cmd` or `.bat` file on the `PATH` in `env`, the one the program gets.
pub fn command(program: &OsStr, env: &[(OsString, OsString)]) -> Command {
    let found = program
        .to_str()
        .filter(|_| cfg!(windows))
        .zip(env_path(env))
        .and_then(|(name, path)| find_on_path(name, path));
    let mut command = Command::new(found.as_deref().unwrap_or(program));
    command
        .env_clear()
        .envs(env.iter().map(|(key, value)| (key, value)));
    command
}

/// Whether Windows runs this command through `cmd.exe`, as it does a `.cmd`
/// or `.bat` file. `cmd.exe` can't pass an argument with a new line in it.
pub fn runs_through_cmd(command: &Command) -> bool {
    std::path::Path::new(command.get_program())
        .extension()
        .is_some_and(|extension| {
            extension.eq_ignore_ascii_case("cmd") || extension.eq_ignore_ascii_case("bat")
        })
}

/// `PATH` in `env`. Windows spells it `Path`, and its names ignore case.
fn env_path(env: &[(OsString, OsString)]) -> Option<&OsStr> {
    env.iter()
        .find(|(key, _)| key.eq_ignore_ascii_case("PATH"))
        .map(|(_, value)| value.as_os_str())
}

/// Whether a program called `name` is in one of `env`'s `PATH` folders.
pub fn is_on_path(name: &str, env: &[(OsString, OsString)]) -> bool {
    env_path(env)
        .is_some_and(|path| std::env::split_paths(path).any(|dir| dir.join(name).is_file()))
}

/// The first `.exe`, `.cmd` or `.bat` file for `name` in these `PATH`
/// folders. A name with a folder or an extension of its own is left alone.
fn find_on_path(name: &str, path: &OsStr) -> Option<OsString> {
    if name.contains(['/', '\\', '.']) {
        return None;
    }
    std::env::split_paths(path).find_map(|dir| {
        ["exe", "cmd", "bat"]
            .iter()
            .map(|extension| dir.join(format!("{name}.{extension}")))
            .find(|candidate| candidate.is_file())
            .map(std::path::PathBuf::into_os_string)
    })
}

/// Runs `command` with `stdin` as its input. A program that cannot be started
/// gives the error from starting it, such as `NotFound`.
///
/// A program counts as finished once it has exited and closed its output.
/// It runs in its own process group on Unix, or job object on Windows, which
/// is killed however it ends, so nothing it started outlives it, such as a
/// coding agent's test commands or a server a setup command left running.
pub fn run(mut command: Command, stdin: &[u8], limits: Limits<'_>) -> io::Result<Finished> {
    command
        .stdin(Stdio::piped())
        .stdout(Stdio::piped())
        .stderr(Stdio::piped());
    let (mut child, group) = ProcessGroup::spawn(&mut command)?;
    let deadline = Instant::now() + limits.time_limit;

    if let Some(mut pipe) = child.stdin.take() {
        let input = stdin.to_vec();
        // A program that exits without reading its input breaks the pipe. That is fine.
        thread::spawn(move || {
            let _ = pipe.write_all(&input);
        });
    }

    let too_much_output = Arc::new(AtomicBool::new(false));
    let (sender, wakes) = mpsc::channel();
    let max = limits.max_output_bytes;
    spawn_reader(0, child.stdout.take(), max, &too_much_output, &sender);
    spawn_reader(1, child.stderr.take(), max, &too_much_output, &sender);
    if let Some(cancel) = limits.cancel {
        let sender = sender.clone();
        cancel.on_cancel(move || {
            let _ = sender.send(Wake::Cancelled);
        });
    }
    drop(sender);

    let mut collected: [Option<Vec<u8>>; 2] = [None, None];
    let mut exit_check = FIRST_EXIT_CHECK;

    loop {
        if limits.cancel.is_some_and(CancelToken::is_cancelled) {
            kill(&mut child, &group);
            return Ok(Finished::Cancelled);
        }
        let now = Instant::now();
        if too_much_output.load(Ordering::Relaxed) || now >= deadline {
            kill(&mut child, &group);
            return Ok(Finished::Killed);
        }

        let mut wait = min(deadline - now, LONGEST_WAIT);
        if collected.iter().all(Option::is_some) {
            let status = match child.try_wait() {
                Ok(status) => status,
                Err(error) => {
                    kill(&mut child, &group);
                    return Err(error);
                }
            };
            if let Some(status) = status {
                // It has been reaped, so its id is free again, but only once
                // nothing is left in its process group: Linux never hands out
                // an id that a live process group still has. So this kills
                // what it left running, or finds an empty group, unless the
                // ids wrapped around in the instant since. A Windows job is
                // its own object, so it has no such gap.
                group.kill();
                let [stdout, stderr] = collected.map(Option::unwrap_or_default);
                return Ok(Finished::Exited {
                    status,
                    stdout,
                    stderr,
                });
            }
            // Its output is closed, so it is about to exit: check again soon, then less often.
            wait = min(wait, exit_check);
            exit_check = min(exit_check * 2, LONGEST_WAIT);
        }

        match wakes.recv_timeout(wait) {
            Ok(Wake::Output(index, output)) => collected[index] = Some(output),
            Ok(Wake::Cancelled) | Err(RecvTimeoutError::Timeout) => {}
            Err(RecvTimeoutError::Disconnected) => thread::sleep(wait),
        }
    }
}

/// Reads a pipe to its end on another thread, then sends what it read.
fn spawn_reader(
    index: usize,
    pipe: Option<impl Read + Send + 'static>,
    max: usize,
    too_much_output: &Arc<AtomicBool>,
    sender: &Sender<Wake>,
) {
    let (too_much_output, sender) = (too_much_output.clone(), sender.clone());

    thread::spawn(move || {
        let output = pipe
            .map(|pipe| read_limited(pipe, max, &too_much_output))
            .unwrap_or_default();
        let _ = sender.send(Wake::Output(index, output));
    });
}

fn read_limited(mut pipe: impl Read, max: usize, too_much_output: &AtomicBool) -> Vec<u8> {
    let mut output = Vec::new();
    let mut buffer = [0u8; 8192];

    loop {
        match pipe.read(&mut buffer) {
            Ok(0) => return output,
            Ok(read) => {
                if output.len() + read > max {
                    too_much_output.store(true, Ordering::Relaxed);
                    return output;
                }
                output.extend_from_slice(&buffer[..read]);
            }
            Err(error) if error.kind() == io::ErrorKind::Interrupted => {}
            Err(_) => return output,
        }
    }
}

/// Kills the program's process group, then the program. The group is killed
/// before the program is reaped, so its id cannot have been reused yet.
fn kill(child: &mut Child, group: &ProcessGroup) {
    group.kill();
    let _ = child.kill();
    let _ = child.wait();
}

/// Everything a program started, so it can all be killed: its process group
/// on Unix, a job object on Windows.
struct ProcessGroup {
    #[cfg(unix)]
    leader: u32,
    #[cfg(windows)]
    job: kviqi_windows::JobObject,
}

impl ProcessGroup {
    /// Starts the program as the leader of its own process group on Unix, or
    /// in a new job on Windows, which everything it starts joins.
    fn spawn(command: &mut Command) -> io::Result<(Child, Self)> {
        #[cfg(unix)]
        {
            std::os::unix::process::CommandExt::process_group(command, 0);
            let child = command.spawn()?;
            let leader = child.id();
            Ok((child, Self { leader }))
        }
        #[cfg(windows)]
        {
            let (child, job) = kviqi_windows::JobObject::spawn(command)?;
            Ok((child, Self { job }))
        }
    }

    /// Kills every process in the group. On Unix, `/bin/kill` is tried
    /// first, then `kill` on `PATH`.
    fn kill(&self) {
        #[cfg(unix)]
        {
            let group = format!("-{}", self.leader);
            let _ = ["/bin/kill", "kill"].into_iter().any(|program| {
                Command::new(program)
                    .args(["-s", "KILL", "--", &group])
                    .stdin(Stdio::null())
                    .stdout(Stdio::null())
                    .stderr(Stdio::null())
                    .status()
                    .is_ok()
            });
        }
        #[cfg(windows)]
        self.job.kill();
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn shell(script: &str) -> Command {
        let mut command = Command::new("sh");
        command.args(["-c", script]);
        command
    }

    fn limits(time_limit: Duration) -> Limits<'static> {
        Limits {
            time_limit,
            max_output_bytes: 1024,
            cancel: None,
        }
    }

    #[test]
    fn returns_the_output_and_exit_status() {
        let finished = run(
            shell("cat; echo oops >&2; exit 3"),
            b"hello",
            limits(Duration::from_secs(10)),
        )
        .unwrap();

        let Finished::Exited {
            status,
            stdout,
            stderr,
        } = finished
        else {
            panic!("{finished:?}");
        };
        assert_eq!(status.code(), Some(3));
        assert_eq!(stdout, b"hello");
        assert_eq!(stderr, b"oops\n");
    }

    #[test]
    fn kills_a_program_that_takes_too_long() {
        let started = Instant::now();

        let finished = run(
            shell("exec sleep 30"),
            b"",
            limits(Duration::from_millis(100)),
        )
        .unwrap();

        assert!(matches!(finished, Finished::Killed), "{finished:?}");
        assert!(started.elapsed() < Duration::from_secs(10));
    }

    #[test]
    fn kills_a_program_that_prints_too_much() {
        let finished = run(shell("exec yes"), b"", limits(Duration::from_secs(10))).unwrap();

        assert!(matches!(finished, Finished::Killed), "{finished:?}");
    }

    #[test]
    fn kills_a_cancelled_program() {
        let cancel = CancelToken::new();
        cancel.cancel();

        let finished = run(
            shell("exec sleep 30"),
            b"",
            Limits {
                cancel: Some(&cancel),
                ..limits(Duration::from_secs(10))
            },
        )
        .unwrap();

        assert!(matches!(finished, Finished::Cancelled), "{finished:?}");
    }

    #[test]
    fn wakes_up_as_soon_as_it_is_cancelled() {
        let cancel = CancelToken::new();
        let canceller = cancel.clone();
        thread::spawn(move || {
            thread::sleep(Duration::from_millis(50));
            canceller.cancel();
        });
        let started = Instant::now();

        let finished = run(
            shell("exec sleep 30"),
            b"",
            Limits {
                cancel: Some(&cancel),
                ..limits(Duration::from_secs(10))
            },
        )
        .unwrap();

        assert!(matches!(finished, Finished::Cancelled), "{finished:?}");
        assert!(
            started.elapsed() < LONGEST_WAIT,
            "waited for the next check instead of waking: {:?}",
            started.elapsed()
        );
    }

    #[cfg(unix)]
    #[test]
    fn kills_what_a_cancelled_program_started() {
        let folder = crate::temp_dir::TempDir::new("kviqi-process-test-").unwrap();
        let pid_file = folder.path().join("pid");
        let cancel = CancelToken::new();
        let canceller = cancel.clone();
        let script = format!("sleep 30 & echo $! > '{}'; wait", pid_file.display());
        thread::spawn(move || {
            thread::sleep(Duration::from_millis(200));
            canceller.cancel();
        });

        let finished = run(
            shell(&script),
            b"",
            Limits {
                cancel: Some(&cancel),
                ..limits(Duration::from_secs(10))
            },
        )
        .unwrap();

        assert!(matches!(finished, Finished::Cancelled), "{finished:?}");
        assert_dead(&std::fs::read_to_string(&pid_file).unwrap());
    }

    /// Waits a little for `pid` to be gone, and fails if it is not.
    fn assert_dead(pid: &str) {
        let pid = pid.trim();
        #[cfg(unix)]
        let is_alive = || {
            Command::new("kill")
                .args(["-0", pid])
                .stderr(Stdio::null())
                .status()
                .unwrap()
                .success()
        };
        #[cfg(windows)]
        let is_alive = || {
            let output = Command::new("tasklist")
                .args(["/FI", &format!("PID eq {pid}"), "/NH"])
                .output()
                .unwrap();
            String::from_utf8_lossy(&output.stdout).contains(pid)
        };
        let deadline = Instant::now() + Duration::from_secs(10);
        while is_alive() && Instant::now() < deadline {
            thread::sleep(Duration::from_millis(50));
        }
        assert!(!is_alive(), "the program it started was left running");
    }

    #[cfg(unix)]
    #[test]
    fn kills_what_a_program_left_running_when_it_exits() {
        let folder = crate::temp_dir::TempDir::new("kviqi-process-test-").unwrap();
        let pid_file = folder.path().join("pid");
        let script = format!(
            "sleep 30 > /dev/null 2>&1 & echo $! > '{}'",
            pid_file.display()
        );

        let finished = run(shell(&script), b"", limits(Duration::from_secs(10))).unwrap();

        assert!(matches!(finished, Finished::Exited { .. }), "{finished:?}");
        assert_dead(&std::fs::read_to_string(&pid_file).unwrap());
    }

    #[test]
    fn a_missing_program_gives_not_found() {
        let error = run(
            Command::new("/nonexistent/kviqi-no-such-program"),
            b"",
            limits(Duration::from_secs(1)),
        )
        .unwrap_err();

        assert_eq!(error.kind(), io::ErrorKind::NotFound);
    }

    #[cfg(windows)]
    #[test]
    fn windows_runs_a_cmd_tool_from_the_path_the_program_gets() {
        let tools = crate::temp_dir::TempDir::new("kviqi-path-test-").unwrap();
        std::fs::write(tools.path().join("gemini.cmd"), "").unwrap();
        let env = [(OsString::from("Path"), tools.path().as_os_str().to_owned())];

        let command = command(OsStr::new("gemini"), &env);

        assert_eq!(command.get_program(), tools.path().join("gemini.cmd"));
    }

    #[test]
    fn finds_a_tool_npm_installed_as_a_cmd_file() {
        let empty = crate::temp_dir::TempDir::new("kviqi-path-test-").unwrap();
        let tools = crate::temp_dir::TempDir::new("kviqi-path-test-").unwrap();
        std::fs::write(tools.path().join("gemini.cmd"), "").unwrap();
        let path = std::env::join_paths([empty.path(), tools.path()]).unwrap();

        assert_eq!(
            find_on_path("gemini", &path),
            Some(tools.path().join("gemini.cmd").into_os_string())
        );
        assert_eq!(find_on_path("claude", &path), None);
        assert!(runs_through_cmd(&Command::new(
            tools.path().join("gemini.cmd")
        )));
        assert!(!runs_through_cmd(&Command::new("claude")));
        assert_eq!(find_on_path("gemini.cmd", &path), None);
    }

    /// Runs a PowerShell script, which starts `ping` hidden for a minute and
    /// writes its id to `pid_file`, then runs `then`.
    #[cfg(windows)]
    fn windows_starts_ping(pid_file: &std::path::Path, then: &str) -> Command {
        let mut command = Command::new("powershell");
        command.args([
            "-NoProfile",
            "-Command",
            &format!(
                "$p = Start-Process ping -ArgumentList '-n','60','127.0.0.1' -WindowStyle Hidden -PassThru; Set-Content '{}' $p.Id; {then}",
                pid_file.display()
            ),
        ]);
        command
    }

    #[cfg(windows)]
    #[test]
    fn windows_kills_what_a_cancelled_program_started() {
        let folder = crate::temp_dir::TempDir::new("kviqi-process-test-").unwrap();
        let pid_file = folder.path().join("pid");
        let cancel = CancelToken::new();
        let canceller = cancel.clone();
        let written = pid_file.clone();
        thread::spawn(move || {
            let deadline = Instant::now() + Duration::from_secs(20);
            while !written.exists() && Instant::now() < deadline {
                thread::sleep(Duration::from_millis(50));
            }
            thread::sleep(Duration::from_millis(200));
            canceller.cancel();
        });

        let finished = run(
            windows_starts_ping(&pid_file, "Start-Sleep 60"),
            b"",
            Limits {
                cancel: Some(&cancel),
                ..limits(Duration::from_secs(30))
            },
        )
        .unwrap();

        assert!(matches!(finished, Finished::Cancelled), "{finished:?}");
        assert_dead(&std::fs::read_to_string(&pid_file).unwrap());
    }

    #[cfg(windows)]
    #[test]
    fn windows_kills_what_a_program_left_running_when_it_exits() {
        let folder = crate::temp_dir::TempDir::new("kviqi-process-test-").unwrap();
        let pid_file = folder.path().join("pid");

        let finished = run(
            windows_starts_ping(&pid_file, "exit 0"),
            b"",
            limits(Duration::from_secs(30)),
        )
        .unwrap();

        assert!(matches!(finished, Finished::Exited { .. }), "{finished:?}");
        assert_dead(&std::fs::read_to_string(&pid_file).unwrap());
    }
}
