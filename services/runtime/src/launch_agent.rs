//! Running in the background on macOS, through a launchd agent in
//! `~/Library/LaunchAgents`. It starts at login and restarts after a crash.

use std::fs;
use std::path::{Path, PathBuf};

use anyhow::{Context as _, Result, bail};

use crate::service::{BackgroundService, CommandRunner, ServiceOptions, write_file};

const LABEL: &str = "dk.kviqi.runtime";

/// The agent's plist. Like the systemd unit, it records the PATH from setup,
/// so tools such as claude are found.
fn render_plist(options: &ServiceOptions, log_path: &Path) -> String {
    let mut environment = vec![("PATH", options.path.clone())];
    if let Some(dir) = &options.config_dir {
        environment.push(("KVIQI_CONFIG_DIR", dir.to_string_lossy().into_owned()));
    }

    let environment = environment
        .iter()
        .map(|(name, value)| {
            format!(
                "        <key>{name}</key>\n        <string>{}</string>\n",
                escape_xml(value)
            )
        })
        .collect::<String>();
    let program = escape_xml(&options.program.to_string_lossy());
    let log = escape_xml(&log_path.to_string_lossy());

    format!(
        r#"<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>{LABEL}</string>
    <key>ProgramArguments</key>
    <array>
        <string>{program}</string>
        <string>start</string>
    </array>
    <key>EnvironmentVariables</key>
    <dict>
{environment}    </dict>
    <key>RunAtLoad</key>
    <true/>
    <key>KeepAlive</key>
    <dict>
        <key>SuccessfulExit</key>
        <false/>
    </dict>
    <key>ThrottleInterval</key>
    <integer>10</integer>
    <key>StandardOutPath</key>
    <string>{log}</string>
    <key>StandardErrorPath</key>
    <string>{log}</string>
</dict>
</plist>
"#
    )
}

fn escape_xml(value: &str) -> String {
    value
        .replace('&', "&amp;")
        .replace('<', "&lt;")
        .replace('>', "&gt;")
}

/// Installs, starts and stops the `kviqi` launchd agent.
pub struct LaunchAgent<'a> {
    agents_dir: PathBuf,
    log_path: PathBuf,
    /// The launchd domain for your login session, `gui/<uid>`.
    domain: String,
    runner: &'a dyn CommandRunner,
}

impl<'a> LaunchAgent<'a> {
    fn new(library: &Path, domain: String, runner: &'a dyn CommandRunner) -> Self {
        Self {
            agents_dir: library.join("LaunchAgents"),
            log_path: library.join("Logs").join("kviqi.log"),
            domain,
            runner,
        }
    }

    /// The agent for the signed-in user, in `~/Library/LaunchAgents`, logging
    /// to `~/Library/Logs/kviqi.log`.
    pub fn for_current_user(runner: &'a dyn CommandRunner) -> Result<Self> {
        let library = kviqi_api::home_dir()
            .context("Could not find your home folder: HOME is not set")?
            .join("Library");
        let uid = runner.output("id", &["-u"])?;
        let uid = uid.trim();

        if uid.is_empty() || !uid.bytes().all(|byte| byte.is_ascii_digit()) {
            bail!("id -u did not print your user number");
        }

        Ok(Self::new(&library, format!("gui/{uid}"), runner))
    }

    fn plist_path(&self) -> PathBuf {
        self.agents_dir.join(format!("{LABEL}.plist"))
    }

    fn unload(&self) -> Result<()> {
        self.runner.run(
            "launchctl",
            &["bootout", &format!("{}/{LABEL}", self.domain)],
        )
    }
}

impl BackgroundService for LaunchAgent<'_> {
    /// A running copy is stopped first, so a new version or newly installed
    /// tools are picked up.
    fn install(&self, options: &ServiceOptions) -> Result<()> {
        let plist = self.plist_path();
        write_file(&plist, &render_plist(options, &self.log_path))?;
        if let Some(logs) = self.log_path.parent() {
            fs::create_dir_all(logs)
                .with_context(|| format!("Could not create {}", logs.display()))?;
        }

        // Not loaded yet the first time, so a failure here is expected.
        let _ = self.unload();
        self.runner.run(
            "launchctl",
            &["bootstrap", &self.domain, &plist.to_string_lossy()],
        )
    }

    fn stop(&self) -> Result<()> {
        self.unload()?;
        let plist = self.plist_path();
        fs::remove_file(&plist).with_context(|| format!("Could not remove {}", plist.display()))
    }

    fn log_hint(&self) -> String {
        format!("tail -f {}", self.log_path.display())
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::service::RecordingRunner;
    use crate::temp_dir::TempDir;

    fn options() -> ServiceOptions {
        ServiceOptions {
            program: "/Users/me/.local/bin/kviqi".into(),
            path: "/Users/me/.local/bin:/usr/bin".into(),
            config_dir: None,
        }
    }

    #[test]
    fn the_agent_starts_kviqi_at_login_with_the_path_from_setup() {
        let plist = render_plist(&options(), Path::new("/Users/me/Library/Logs/kviqi.log"));

        assert!(
            plist.contains(
                "<string>/Users/me/.local/bin/kviqi</string>\n        <string>start</string>"
            ),
            "{plist}"
        );
        assert!(
            plist.contains(
                "<key>PATH</key>\n        <string>/Users/me/.local/bin:/usr/bin</string>"
            )
        );
        assert!(plist.contains("<key>RunAtLoad</key>\n    <true/>"));
        assert!(plist.contains("<string>/Users/me/Library/Logs/kviqi.log</string>"));
        assert!(!plist.contains("KVIQI_CONFIG_DIR"));
    }

    #[test]
    fn the_plist_escapes_odd_characters_and_keeps_another_config_folder() {
        let plist = render_plist(
            &ServiceOptions {
                program: "/Apps/R&D <tools>/kviqi".into(),
                path: "/usr/bin".into(),
                config_dir: Some("/Users/me/kviqi & co".into()),
            },
            Path::new("/tmp/kviqi.log"),
        );

        assert!(
            plist.contains("<string>/Apps/R&amp;D &lt;tools&gt;/kviqi</string>"),
            "{plist}"
        );
        assert!(plist.contains(
            "<key>KVIQI_CONFIG_DIR</key>\n        <string>/Users/me/kviqi &amp; co</string>"
        ));
    }

    #[test]
    fn installing_writes_the_plist_and_loads_it_again() {
        let dir = TempDir::new("kviqi-agent-").unwrap();
        let runner = RecordingRunner::default();
        let agent = LaunchAgent::new(dir.path(), "gui/501".into(), &runner);

        agent.install(&options()).unwrap();

        assert_eq!(
            fs::read_to_string(agent.plist_path()).unwrap(),
            render_plist(&options(), &dir.path().join("Logs/kviqi.log"))
        );
        assert!(dir.path().join("Logs").is_dir());
        assert_eq!(
            *runner.calls.borrow(),
            [
                "launchctl bootout gui/501/dk.kviqi.runtime".to_string(),
                format!(
                    "launchctl bootstrap gui/501 {}",
                    agent.plist_path().display()
                ),
            ]
        );
    }

    #[test]
    fn the_agent_runs_in_the_login_session_of_the_current_user() {
        let runner = RecordingRunner::default();

        let agent = LaunchAgent::for_current_user(&runner).unwrap();

        assert_eq!(agent.domain, "gui/501");
        assert_eq!(*runner.calls.borrow(), ["id -u"]);
    }

    #[test]
    fn stopping_unloads_the_agent_and_removes_it() {
        let dir = TempDir::new("kviqi-agent-").unwrap();
        let runner = RecordingRunner::default();
        let agent = LaunchAgent::new(dir.path(), "gui/501".into(), &runner);
        agent.install(&options()).unwrap();
        runner.calls.borrow_mut().clear();

        agent.stop().unwrap();

        assert_eq!(
            *runner.calls.borrow(),
            ["launchctl bootout gui/501/dk.kviqi.runtime"]
        );
        assert!(!agent.plist_path().exists());
    }
}
