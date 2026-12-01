//! Running in the background on Windows, without admin rights. A value under
//! your Run key starts `kviqi start --background` at login. That starts kviqi
//! again with no window and exits, so nothing stays open on screen. Setup
//! starts it the same way straight away, from its own process, so the
//! background kviqi never holds on to a pipe setup is reading.

use std::fs;
use std::path::{Path, PathBuf};

use anyhow::{Context as _, Result};

use crate::service::{BackgroundService, CommandRunner, ServiceOptions};

/// Programs listed here start when you log in to Windows.
const RUN_KEY: &str = r"HKCU\Software\Microsoft\Windows\CurrentVersion\Run";
const VALUE_NAME: &str = "kviqi";

/// The file, in kviqi's folder in `%LOCALAPPDATA%`, that holds the id of the
/// kviqi running in the background, so it can be stopped.
const PID_FILE: &str = "kviqi.pid";
/// Where the background kviqi writes what it is doing.
const LOG_FILE: &str = "kviqi.log";

/// The command the Run key holds. The config folder goes along only when
/// setup was given one, as the other systems' services do.
fn run_command(options: &ServiceOptions) -> String {
    let mut command = format!(
        "{} start --background",
        quote(&options.program.to_string_lossy())
    );
    if let Some(dir) = &options.config_dir {
        command.push_str(&format!(" --config-dir {}", quote(&dir.to_string_lossy())));
    }
    command
}

/// A value in double quotes, as Windows splits a command line. Backslashes
/// before the closing quote are doubled, so a folder such as `D:\` keeps its
/// last backslash instead of escaping the quote.
fn quote(value: &str) -> String {
    let trailing = value.len() - value.trim_end_matches('\\').len();
    format!("\"{value}{}\"", "\\".repeat(trailing))
}

/// Starts kviqi in the background: [`start_hidden`] for real, a recording in tests.
type Starter<'a> = Box<dyn Fn(&Path, &Path, Option<&Path>) -> Result<()> + 'a>;

/// Installs, starts and stops kviqi's Run key value.
pub struct RunAtLogin<'a> {
    /// kviqi's folder in `%LOCALAPPDATA%`, for its log and id file.
    data_dir: PathBuf,
    runner: &'a dyn CommandRunner,
    start: Starter<'a>,
}

impl<'a> RunAtLogin<'a> {
    fn new(data_dir: PathBuf, runner: &'a dyn CommandRunner, start: Starter<'a>) -> Self {
        Self {
            data_dir,
            runner,
            start,
        }
    }

    /// For the signed-in user, with its files in `%LOCALAPPDATA%\kviqi`.
    pub fn for_current_user(runner: &'a dyn CommandRunner) -> Result<Self> {
        let data_dir = kviqi_api::data_home()
            .context("Could not find your app data folder: LOCALAPPDATA is not set")?
            .join("kviqi");
        Ok(Self::new(data_dir, runner, Box::new(start_hidden)))
    }

    /// Starts kviqi now, in the background with no window, as the Run key
    /// does at login.
    pub fn start_now(&self, program: &Path, config_dir: Option<&Path>) -> Result<()> {
        (self.start)(&self.data_dir, program, config_dir)
    }

    fn log_path(&self) -> PathBuf {
        self.data_dir.join(LOG_FILE)
    }

    fn pid_path(&self) -> PathBuf {
        self.data_dir.join(PID_FILE)
    }

    /// Stops the kviqi running in the background, if any. Only a `kviqi.exe`
    /// with the saved id is stopped, so a reused id can't stop another program.
    /// The runs it started go with it.
    fn stop_running(&self) {
        let Some(pid) = fs::read_to_string(self.pid_path())
            .ok()
            .and_then(|pid| pid.trim().parse::<u32>().ok())
        else {
            return;
        };

        let _ = self.runner.run(
            "taskkill",
            &[
                "/F",
                "/T",
                "/FI",
                &format!("PID eq {pid}"),
                "/FI",
                "IMAGENAME eq kviqi.exe",
            ],
        );
        let _ = fs::remove_file(self.pid_path());
    }
}

impl BackgroundService for RunAtLogin<'_> {
    /// A running copy is stopped first, so a new version or newly installed
    /// tools are picked up.
    fn install(&self, options: &ServiceOptions) -> Result<()> {
        self.runner.run(
            "reg",
            &[
                "add",
                RUN_KEY,
                "/v",
                VALUE_NAME,
                "/t",
                "REG_SZ",
                "/d",
                &run_command(options),
                "/f",
            ],
        )?;

        self.stop_running();
        self.start_now(&options.program, options.config_dir.as_deref())
    }

    fn stop(&self) -> Result<()> {
        // Not there when kviqi was never set up, so a failure here is expected.
        let _ = self
            .runner
            .run("reg", &["delete", RUN_KEY, "/v", VALUE_NAME, "/f"]);
        self.stop_running();
        Ok(())
    }

    fn log_hint(&self) -> String {
        format!("Get-Content -Wait \"{}\"", self.log_path().display())
    }
}

/// Starts `kviqi start` with no window, writing to the log, and saves its id
/// so it can be stopped. It leaves the terminal's job if it may, so closing
/// the terminal does not stop it.
#[cfg(windows)]
fn start_hidden(data_dir: &Path, program: &Path, config_dir: Option<&Path>) -> Result<()> {
    use std::os::windows::process::CommandExt as _;
    use std::process::{Command, Stdio};

    const CREATE_NEW_PROCESS_GROUP: u32 = 0x0000_0200;
    const CREATE_BREAKAWAY_FROM_JOB: u32 = 0x0100_0000;
    const CREATE_NO_WINDOW: u32 = 0x0800_0000;

    fs::create_dir_all(data_dir)
        .with_context(|| format!("Could not create {}", data_dir.display()))?;
    let log_path = data_dir.join(LOG_FILE);
    let pid_path = data_dir.join(PID_FILE);
    let log = fs::OpenOptions::new()
        .create(true)
        .append(true)
        .open(&log_path)
        .with_context(|| format!("Could not open {}", log_path.display()))?;

    let spawn = |flags: u32| -> std::io::Result<std::process::Child> {
        let mut command = Command::new(program);
        command.arg("start");
        if let Some(dir) = config_dir {
            command.env("KVIQI_CONFIG_DIR", dir);
        }
        command
            .stdin(Stdio::null())
            .stdout(log.try_clone()?)
            .stderr(log.try_clone()?)
            .creation_flags(flags)
            .spawn()
    };
    kviqi_windows::stop_inheriting_std_handles();
    let hidden = CREATE_NO_WINDOW | CREATE_NEW_PROCESS_GROUP;
    let child = spawn(hidden | CREATE_BREAKAWAY_FROM_JOB)
        .or_else(|_| spawn(hidden))
        .context("Could not start kviqi in the background")?;

    fs::write(&pid_path, child.id().to_string())
        .with_context(|| format!("Could not write {}", pid_path.display()))
}

/// Only Windows starts kviqi this way.
#[cfg(not(windows))]
fn start_hidden(_data_dir: &Path, _program: &Path, _config_dir: Option<&Path>) -> Result<()> {
    anyhow::bail!("Starting in the background this way only works on Windows.")
}

#[cfg(test)]
mod tests {
    use std::cell::RefCell;

    use super::*;
    use crate::service::RecordingRunner;
    use crate::temp_dir::TempDir;

    /// A `RunAtLogin` that records what it would start instead of starting it.
    fn service<'a>(
        folder: &TempDir,
        runner: &'a RecordingRunner,
        started: &'a RefCell<Vec<(PathBuf, Option<PathBuf>)>>,
    ) -> RunAtLogin<'a> {
        RunAtLogin::new(
            folder.path().to_path_buf(),
            runner,
            Box::new(move |_, program, config_dir| {
                started
                    .borrow_mut()
                    .push((program.to_path_buf(), config_dir.map(Path::to_path_buf)));
                Ok(())
            }),
        )
    }

    fn options(config_dir: Option<&str>) -> ServiceOptions {
        ServiceOptions {
            program: PathBuf::from(r"C:\Users\Ada Lovelace\AppData\Local\kviqi\bin\kviqi.exe"),
            path: String::new(),
            config_dir: config_dir.map(PathBuf::from),
        }
    }

    #[test]
    fn starts_kviqi_at_login_without_a_window() {
        assert_eq!(
            run_command(&options(None)),
            r#""C:\Users\Ada Lovelace\AppData\Local\kviqi\bin\kviqi.exe" start --background"#
        );
        assert_eq!(
            run_command(&options(Some(r"D:\kviqi config"))),
            r#""C:\Users\Ada Lovelace\AppData\Local\kviqi\bin\kviqi.exe" start --background --config-dir "D:\kviqi config""#
        );
        assert!(run_command(&options(Some("D:\\"))).ends_with(r#"--config-dir "D:\\""#));
    }

    #[test]
    fn installing_adds_the_run_key_stops_the_old_copy_and_starts_a_new_one() {
        let folder = TempDir::new("kviqi-run-at-login-test-").unwrap();
        let runner = RecordingRunner::default();
        let started = RefCell::default();
        let service = service(&folder, &runner, &started);
        fs::write(service.pid_path(), "4242\n").unwrap();

        service.install(&options(Some(r"D:\kviqi"))).unwrap();

        let calls = runner.calls.borrow();
        assert!(calls[0].starts_with(&format!("reg add {RUN_KEY} /v kviqi /t REG_SZ /d ")));
        assert_eq!(
            calls[1],
            "taskkill /F /T /FI PID eq 4242 /FI IMAGENAME eq kviqi.exe"
        );
        assert!(!service.pid_path().exists());
        assert_eq!(
            *started.borrow(),
            [(options(None).program, Some(PathBuf::from(r"D:\kviqi")))]
        );
    }

    #[test]
    fn installing_without_a_running_copy_stops_nothing() {
        let folder = TempDir::new("kviqi-run-at-login-test-").unwrap();
        let runner = RecordingRunner::default();
        let started = RefCell::default();

        service(&folder, &runner, &started)
            .install(&options(None))
            .unwrap();

        assert!(
            !runner
                .calls
                .borrow()
                .iter()
                .any(|call| call.starts_with("taskkill"))
        );
    }

    #[test]
    fn stopping_removes_the_run_key_and_stops_the_running_copy() {
        let folder = TempDir::new("kviqi-run-at-login-test-").unwrap();
        let runner = RecordingRunner::default();
        let started = RefCell::default();
        let service = service(&folder, &runner, &started);
        fs::write(service.pid_path(), "77").unwrap();

        service.stop().unwrap();

        let calls = runner.calls.borrow();
        assert_eq!(calls[0], format!("reg delete {RUN_KEY} /v kviqi /f"));
        assert!(calls[1].starts_with("taskkill /F /T /FI PID eq 77 "));
    }
}
