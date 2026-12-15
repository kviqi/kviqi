//! Building a daemon, from the saved config or from a server and token, and
//! running it until it must stop.

use std::collections::HashMap;
use std::ffi::OsString;
use std::path::{Path, PathBuf};
use std::sync::Arc;
use std::time::Duration;

use anyhow::{Context as _, Result};

use super::Daemon;
use crate::adapters::antigravity::Antigravity;
use crate::adapters::claude::Claude;
use crate::adapters::codex::Codex;
use crate::adapters::cursor::Cursor;
use crate::adapters::gemini::Gemini;
use crate::adapters::opencode::Opencode;
use crate::adapters::qwen::Qwen;
use crate::adapters::run::{RUN_DIR_LEFTOVERS, RUN_DIR_PREFIX};
use crate::adapters::tool::CODING_TIME_LIMIT;
use crate::adapters::tool::{Tool, ToolAdapter};
use crate::adapters::{FakeAdapter, ToolOptions};
use crate::api::{api_error, ensure_same_protocol, retry_message, runtime_client};
use crate::cancel::CancelToken;
use crate::config;
use crate::detect::{command_for, detect_tools};
use crate::redact::secret_values;
use crate::temp_dir;
use crate::types::{AgentAdapter, DAEMON_VERSION};
use crate::working_copy::{self, GitHubLoginSource, WorkingCopies};

#[cfg(not(test))]
const RETRY_SECONDS: u64 = 5;
#[cfg(test)]
const RETRY_SECONDS: u64 = 0;

/// How long to wait for running agents to stop before giving up on them.
const STOP_TIMEOUT: Duration = Duration::from_secs(2);

/// Where a daemon connects, and with which runtime token.
pub struct Connection {
    pub server: String,
    pub token: String,
}

/// Never shows the token.
impl std::fmt::Debug for Connection {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        f.debug_struct("Connection")
            .field("server", &self.server)
            .field("token", &"<redacted>")
            .finish()
    }
}

/// A daemon for the machine paired in `config_dir`: it reads the `env` file
/// and the saved server and token, then builds the daemon as [`connect`] does.
pub fn from_config(config_dir: &Path, capacity: i64) -> Result<Daemon> {
    let extra_env =
        config::load_environment_file(config_dir).context("Could not read the env file")?;
    let config = config::require(config_dir)?;

    connect(
        &Connection {
            server: config.server,
            token: config.token,
        },
        working_copy::data_dir(config_dir),
        extra_env,
        capacity,
    )
}

/// A daemon for `connection`, for an app that keeps the token itself: it
/// checks the server's protocol, removes folders left by stopped runs, and
/// finds the installed tools. Clones and worktrees go in `data_dir`, and
/// `extra_env` adds variables that are not already set.
pub fn connect(
    connection: &Connection,
    data_dir: PathBuf,
    extra_env: Vec<(OsString, OsString)>,
    capacity: i64,
) -> Result<Daemon> {
    let client = Arc::new(runtime_client(&connection.server, Some(&connection.token)));

    ensure_same_protocol(&client)?;

    // A run stopped without warning, as by a signal, can leave its folder
    // behind. No run lasts longer than a coding run.
    temp_dir::remove_stale(RUN_DIR_PREFIX, CODING_TIME_LIMIT, RUN_DIR_LEFTOVERS);

    let env: Vec<_> = std::env::vars_os().chain(extra_env).collect();
    let tools = detect_tools(&env);
    // Every tool shares one set of working copies, so two runs never work
    // in the same task's working copy at once.
    let base = ToolOptions {
        env: env.clone(),
        server: Some(connection.server.clone()),
        data_dir: Some(data_dir),
        ..ToolOptions::new("")
    };
    let working_copies = Arc::new(WorkingCopies::new(
        base.data_dir.clone(),
        base.git.clone(),
        base.gh.clone(),
        &env,
    ));
    let github_logins: Arc<dyn GitHubLoginSource> = client.clone();
    let adapter = |id: &str| ToolOptions {
        command: command_for(id).into(),
        version: tools
            .iter()
            .find(|tool| tool.id == id)
            .and_then(|tool| tool.version.clone()),
        ..base.clone()
    };
    let adapters: HashMap<String, Arc<dyn AgentAdapter>> = [
        (
            "pretend".to_string(),
            Arc::new(FakeAdapter::default()) as Arc<dyn AgentAdapter>,
        ),
        entry::<Claude>(adapter, &working_copies, &github_logins),
        entry::<Gemini>(adapter, &working_copies, &github_logins),
        entry::<Codex>(adapter, &working_copies, &github_logins),
        entry::<Cursor>(adapter, &working_copies, &github_logins),
        entry::<Qwen>(adapter, &working_copies, &github_logins),
        entry::<Antigravity>(adapter, &working_copies, &github_logins),
        entry::<Opencode>(adapter, &working_copies, &github_logins),
    ]
    .into();

    let mut secrets: Vec<String> = std::iter::once(connection.token.clone())
        .chain(secret_values(&env))
        .collect();
    secrets.sort_unstable();
    secrets.dedup();

    Ok(
        Daemon::new(client, &connection.server, adapters, tools, capacity)
            .with_runtime_secrets(secrets),
    )
}

/// `T`'s adapter, under its id, with `options(id)`, the shared working
/// copies, and where its runs renew GitHub App logins.
fn entry<T: Tool + Default + 'static>(
    options: impl Fn(&str) -> ToolOptions,
    working_copies: &Arc<WorkingCopies>,
    github_logins: &Arc<dyn GitHubLoginSource>,
) -> (String, Arc<dyn AgentAdapter>) {
    (
        T::ID.to_string(),
        Arc::new(
            ToolAdapter::<T>::sharing(options(T::ID), working_copies.clone())
                .with_github_logins(github_logins.clone()),
        ),
    )
}

impl Daemon {
    /// Syncs until `stop` is set, or until the server rejects this machine or
    /// its reports. Running agents are then stopped and given a moment to clean
    /// up. `on_status` gets each line worth showing.
    pub fn run(&mut self, stop: &CancelToken, on_status: impl Fn(&str)) -> Result<()> {
        // Agents stop as soon as `stop` is set, not only once a sync waiting
        // on a slow server returns: an app may exit before that.
        let stopping = self.stopping.clone();
        stop.on_cancel(move || stopping.cancel());

        on_status(&format!(
            "kviqi {DAEMON_VERSION} connected to {}. Waiting for work...",
            self.server
        ));

        loop {
            if stop.is_cancelled() {
                self.shut_down(&on_status);
                return Ok(());
            }

            let wait_seconds = match self.sync_once() {
                Ok(seconds) => seconds,
                Err(error) if error.is_retryable() => {
                    on_status(&retry_message(&error, RETRY_SECONDS));
                    RETRY_SECONDS
                }
                Err(error) => {
                    self.shut_down(&on_status);
                    return Err(api_error(error));
                }
            };

            if stop.sleep(Duration::from_secs(wait_seconds)) {
                self.shut_down(&on_status);
                return Ok(());
            }
        }
    }

    fn shut_down(&self, on_status: &impl Fn(&str)) {
        self.stop_all();
        if !self.wait_until_stopped(STOP_TIMEOUT) {
            on_status("Some agents did not stop in time.");
        }
    }
}

#[cfg(test)]
mod tests {
    use std::sync::Mutex;
    use std::thread;
    use std::time::Instant;

    use kviqi_api::generated::agent_runtime::RunManifestData;
    use kviqi_api::test_support::fake_server;

    use super::*;
    use crate::api::NO_LONGER_PAIRED;
    use crate::types::{AdapterError, AdapterResult, Emitter};

    const CLAIM: &str = r#"{"attempts":[],"claims":[{"run":"run0000001","attempt":"att0000001","prompt":"Go","agent":{"tool":"slow"},"context":null,"gateway":{"path":"/mcp/agents","token":"gateway-token","tools":[]}}],"poll_after_seconds":0}"#;

    /// Takes a while to clean up after it is cancelled, like `claude` being killed.
    struct SlowToStop;

    impl AgentAdapter for SlowToStop {
        fn run(
            &self,
            _: &RunManifestData,
            _: &Emitter,
            cancel: &CancelToken,
        ) -> Result<AdapterResult, AdapterError> {
            while !cancel.sleep(Duration::from_secs(10)) {}
            std::thread::sleep(Duration::from_millis(300));
            Err(AdapterError::Cancelled)
        }
    }

    fn daemon_for(responses: Vec<(u16, &str)>) -> Daemon {
        let (client, _requests) = fake_server(responses);
        let adapters: HashMap<String, Arc<dyn AgentAdapter>> = [(
            "slow".to_string(),
            Arc::new(SlowToStop) as Arc<dyn AgentAdapter>,
        )]
        .into();

        Daemon::new(
            Arc::new(client.with_token("runtime-token")),
            "https://kviqi.example.com",
            adapters,
            vec![],
            1,
        )
    }

    #[test]
    fn stops_running_agents_before_returning_when_no_longer_paired() {
        let mut daemon = daemon_for(vec![
            (200, CLAIM),
            (401, r#"{"message":"Unauthenticated."}"#),
        ]);
        let started = Instant::now();

        let error = daemon.run(&CancelToken::new(), |_| {}).unwrap_err();

        assert_eq!(error.to_string(), NO_LONGER_PAIRED);
        assert!(
            daemon.wait_until_stopped(Duration::ZERO),
            "returned before the agent stopped"
        );
        assert!(started.elapsed() < Duration::from_secs(5));
    }

    #[test]
    fn retries_what_may_get_better_and_says_why() {
        let mut daemon = daemon_for(vec![
            (503, r#"{"message":"Down for maintenance"}"#),
            (
                422,
                r#"{"message":"Upgrade kviqi.","errors":{"protocol":["Upgrade kviqi."]}}"#,
            ),
        ]);
        let lines = Mutex::new(Vec::new());

        let error = daemon
            .run(&CancelToken::new(), |line| {
                lines.lock().unwrap().push(line.to_string())
            })
            .unwrap_err();

        assert_eq!(error.to_string(), "Upgrade kviqi.");
        assert_eq!(
            lines.into_inner().unwrap(),
            [
                format!(
                    "kviqi {DAEMON_VERSION} connected to https://kviqi.example.com. Waiting for work..."
                ),
                "Down for maintenance (HTTP 503). Retrying in 0s.".to_string(),
            ]
        );
    }

    #[test]
    fn stops_running_agents_and_returns_when_told_to_stop() {
        let mut daemon = daemon_for(vec![
            (200, CLAIM),
            (
                200,
                r#"{"attempts":[],"claims":[],"poll_after_seconds":60}"#,
            ),
        ]);
        let stop = CancelToken::new();
        let stopper = stop.clone();
        thread::spawn(move || {
            thread::sleep(Duration::from_millis(100));
            stopper.cancel();
        });
        let started = Instant::now();

        daemon.run(&stop, |_| {}).unwrap();

        assert!(daemon.wait_until_stopped(Duration::ZERO));
        assert!(started.elapsed() < Duration::from_secs(5));
    }
}
