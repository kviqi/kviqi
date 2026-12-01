//! Running in the background: the [`BackgroundService`] each system uses, and
//! the systemd user service for Linux. macOS uses `launch_agent`.

use std::fs;
use std::path::{Path, PathBuf};
use std::process::Command;

use anyhow::{Context as _, Result, bail};

const SERVICE_NAME: &str = "kviqi";

/// What the unit needs to start kviqi again later.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct ServiceOptions {
    /// The `kviqi` program itself.
    pub program: PathBuf,
    /// The PATH from setup.
    pub path: String,
    pub config_dir: Option<PathBuf>,
}

/// A login session does not have your shell's PATH, so the unit records the one
/// from setup. Without it, tools such as claude would not be found.
pub fn render_systemd_unit(options: &ServiceOptions) -> String {
    let mut lines = vec![
        "[Unit]".to_string(),
        "Description=kviqi runtime".into(),
        "After=network-online.target".into(),
        String::new(),
        "[Service]".into(),
        format!(
            "ExecStart={} start",
            quote_argument(&options.program.to_string_lossy())
        ),
        environment_line("PATH", &unique_path_entries(&options.path)),
    ];

    if let Some(dir) = &options.config_dir {
        lines.push(environment_line("KVIQI_CONFIG_DIR", &dir.to_string_lossy()));
    }

    lines.extend(
        [
            "Restart=on-failure",
            "RestartSec=10",
            "",
            "[Install]",
            "WantedBy=default.target",
            "",
        ]
        .map(String::from),
    );

    lines.join("\n")
}

/// `Environment="NAME=value"`, with the value escaped for systemd's double quotes.
fn environment_line(name: &str, value: &str) -> String {
    format!("Environment=\"{name}={}\"", escape_quoted(value))
}

/// Inside double quotes systemd reads C-style escapes, so `\` and `"` are
/// backslash-escaped. It expands `%` specifiers everywhere, so `%` is written `%%`.
fn escape_quoted(value: &str) -> String {
    value
        .replace('\\', "\\\\")
        .replace('"', "\\\"")
        .replace('%', "%%")
}

/// A program path for `ExecStart`, where systemd also expands `$VARIABLES`, so
/// `$` is written `$$`. A path with spaces, quotes or backslashes is quoted, so
/// systemd keeps it whole.
fn quote_argument(value: &str) -> String {
    let needs_quotes =
        value.contains(|c: char| c.is_whitespace() || c == '"' || c == '\'' || c == '\\');
    let escaped = value.replace('$', "$$");

    if needs_quotes {
        format!("\"{}\"", escape_quoted(&escaped))
    } else {
        escaped.replace('%', "%%")
    }
}

/// The PATH with each folder kept once, in its first place, and empty entries dropped.
fn unique_path_entries(path: &str) -> String {
    let mut seen = std::collections::HashSet::new();

    path.split(':')
        .filter(|entry| !entry.is_empty() && seen.insert(*entry))
        .collect::<Vec<_>>()
        .join(":")
}

/// Keeps kviqi running in the background on this system: a systemd user
/// service on Linux ([`Service`]), a launchd agent on macOS.
pub trait BackgroundService {
    /// Starts kviqi now and whenever you log in.
    fn install(&self, options: &ServiceOptions) -> Result<()>;
    /// Stops kviqi, and keeps it from starting at login.
    fn stop(&self) -> Result<()>;
    /// How to see what it is doing.
    fn log_hint(&self) -> String;
}

/// Runs a program and fails when it does. Tests use a fake.
pub trait CommandRunner {
    fn run(&self, program: &str, args: &[&str]) -> Result<()> {
        self.output(program, args).map(|_| ())
    }

    /// Runs a program and returns what it printed.
    fn output(&self, program: &str, args: &[&str]) -> Result<String>;
}

/// Runs real programs.
#[derive(Debug, Default)]
pub struct SystemRunner;

impl CommandRunner for SystemRunner {
    fn output(&self, program: &str, args: &[&str]) -> Result<String> {
        let output = Command::new(program)
            .args(args)
            .output()
            .with_context(|| format!("Could not run {program}"))?;

        if !output.status.success() {
            bail!(
                "Command failed: {program} {}\n{}",
                args.join(" "),
                String::from_utf8_lossy(&output.stderr).trim()
            );
        }

        Ok(String::from_utf8_lossy(&output.stdout).into_owned())
    }
}

/// Installs, starts and stops the `kviqi` user service.
pub struct Service<'a> {
    unit_dir: PathBuf,
    runner: &'a dyn CommandRunner,
}

impl<'a> Service<'a> {
    pub fn new(unit_dir: PathBuf, runner: &'a dyn CommandRunner) -> Self {
        Self { unit_dir, runner }
    }

    /// `systemd/user` in your config folder (`$XDG_CONFIG_HOME` or `~/.config`),
    /// where systemd looks for user units.
    pub fn default_unit_dir() -> Result<PathBuf> {
        Ok(kviqi_api::config_home()
            .context("Could not find your config folder: HOME is not set")?
            .join("systemd")
            .join("user"))
    }

    pub fn unit_path(&self) -> PathBuf {
        self.unit_dir.join(format!("{SERVICE_NAME}.service"))
    }

    fn systemctl(&self, args: &[&str]) -> Result<()> {
        let args: Vec<&str> = std::iter::once("--user")
            .chain(args.iter().copied())
            .collect();
        self.runner.run("systemctl", &args)
    }
}

impl BackgroundService for Service<'_> {
    /// Restarting also picks up a new version and newly installed tools.
    /// Lingering keeps it running after you log out, which a server needs.
    /// Some systems only let an admin turn that on, so it is not required.
    fn install(&self, options: &ServiceOptions) -> Result<()> {
        if self.runner.run("loginctl", &["enable-linger"]).is_err() {
            println!("kviqi stops when you log out. To keep it running on a server, run:");
            println!("  sudo loginctl enable-linger $USER");
        }
        write_file(&self.unit_path(), &render_systemd_unit(options))?;
        self.systemctl(&["daemon-reload"])?;
        self.systemctl(&["enable", SERVICE_NAME])?;
        self.systemctl(&["restart", SERVICE_NAME])
    }

    fn stop(&self) -> Result<()> {
        self.systemctl(&["disable", "--now", SERVICE_NAME])
    }

    fn log_hint(&self) -> String {
        format!("journalctl --user -u {SERVICE_NAME} -f")
    }
}

/// Writes a service file, creating its folder first.
pub(crate) fn write_file(path: &Path, contents: &str) -> Result<()> {
    if let Some(dir) = path.parent() {
        fs::create_dir_all(dir).with_context(|| format!("Could not create {}", dir.display()))?;
    }
    fs::write(path, contents).with_context(|| format!("Could not write {}", path.display()))
}

/// Records the commands it is asked to run, and fails them all when `fail` is set.
#[cfg(test)]
#[derive(Default)]
pub(crate) struct RecordingRunner {
    pub calls: std::cell::RefCell<Vec<String>>,
    pub fail: bool,
}

#[cfg(test)]
impl CommandRunner for RecordingRunner {
    /// Prints `501`, like `id -u` for the first user on a Mac.
    fn output(&self, program: &str, args: &[&str]) -> Result<String> {
        self.calls
            .borrow_mut()
            .push(format!("{program} {}", args.join(" ")));
        if self.fail {
            bail!("Command failed: {program}");
        }
        Ok("501\n".into())
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::temp_dir::TempDir;

    fn options() -> ServiceOptions {
        ServiceOptions {
            program: "/home/me/.cargo/bin/kviqi".into(),
            path: "/home/me/.local/bin:/usr/bin".into(),
            config_dir: None,
        }
    }

    #[test]
    fn the_background_service_starts_kviqi_with_the_path_from_setup() {
        let unit = render_systemd_unit(&options());

        assert!(
            unit.contains("\nExecStart=/home/me/.cargo/bin/kviqi start\n"),
            "{unit}"
        );
        assert!(unit.contains("\nEnvironment=\"PATH=/home/me/.local/bin:/usr/bin\"\n"));
        assert!(unit.contains("\nRestart=on-failure\nRestartSec=10\n"));
        assert!(unit.contains("WantedBy=default.target"));
        assert!(!unit.contains("KVIQI_CONFIG_DIR"));
    }

    #[test]
    fn the_unit_keeps_another_config_folder_and_awkward_paths_whole() {
        let unit = render_systemd_unit(&ServiceOptions {
            program: "/opt/my apps/$HOME/kviqi".into(),
            path: "/usr/bin".into(),
            config_dir: Some("/home/me/kviqi 100%".into()),
        });

        assert!(
            unit.contains("ExecStart=\"/opt/my apps/$$HOME/kviqi\" start"),
            "{unit}"
        );
        assert!(unit.contains("Environment=\"KVIQI_CONFIG_DIR=/home/me/kviqi 100%%\""));
    }

    #[test]
    fn escapes_quotes_backslashes_and_specifiers_in_values() {
        let unit = render_systemd_unit(&ServiceOptions {
            program: "/opt/kviqi$1%n".into(),
            path: r#"/odd"dir\bin:/usr/bin"#.into(),
            config_dir: Some(r#"/home/me/"quoted"\dir"#.into()),
        });

        assert!(unit.contains("ExecStart=/opt/kviqi$$1%%n start"), "{unit}");
        assert!(
            unit.contains(r#"Environment="PATH=/odd\"dir\\bin:/usr/bin""#),
            "{unit}"
        );
        assert!(
            unit.contains(r#"Environment="KVIQI_CONFIG_DIR=/home/me/\"quoted\"\\dir""#),
            "{unit}"
        );
    }

    #[test]
    fn keeps_each_path_folder_once() {
        let unit = render_systemd_unit(&ServiceOptions {
            path: "/home/me/.local/bin:/usr/bin:/home/me/.local/bin::/bin:/usr/bin:/home/me/.local/bin"
                .into(),
            ..options()
        });

        assert!(
            unit.contains("Environment=\"PATH=/home/me/.local/bin:/usr/bin:/bin\"\n"),
            "{unit}"
        );
    }

    #[test]
    fn installing_writes_the_unit_then_enables_and_restarts_it() {
        let dir = TempDir::new("kviqi-unit-").unwrap();
        let runner = RecordingRunner::default();
        let service = Service::new(dir.path().join("systemd/user"), &runner);

        service.install(&options()).unwrap();

        assert_eq!(
            fs::read_to_string(service.unit_path()).unwrap(),
            render_systemd_unit(&options())
        );
        assert!(service.unit_path().ends_with("kviqi.service"));
        assert_eq!(
            *runner.calls.borrow(),
            [
                "loginctl enable-linger",
                "systemctl --user daemon-reload",
                "systemctl --user enable kviqi",
                "systemctl --user restart kviqi",
            ]
        );
    }

    #[test]
    fn stopping_disables_the_service() {
        let runner = RecordingRunner::default();

        Service::new("/unused".into(), &runner).stop().unwrap();

        assert_eq!(
            *runner.calls.borrow(),
            ["systemctl --user disable --now kviqi"]
        );
    }

    #[test]
    fn a_failing_systemctl_stops_the_install() {
        let dir = TempDir::new("kviqi-unit-").unwrap();
        let runner = RecordingRunner {
            fail: true,
            ..Default::default()
        };

        assert!(
            Service::new(dir.path().to_path_buf(), &runner)
                .install(&options())
                .is_err()
        );
        // Lingering may fail; the first systemctl failure stops the install.
        assert_eq!(runner.calls.borrow().len(), 2);
    }
}
