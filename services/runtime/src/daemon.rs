//! Exchanges reports and work with the server. Events stay in memory until the
//! server acknowledges them, so a network cut only delays them.

mod attempt;
mod startup;
#[cfg(test)]
mod tests;

use std::collections::HashMap;
use std::sync::Arc;
use std::sync::atomic::{AtomicUsize, Ordering};
use std::thread;
use std::time::{Duration, Instant};

use kviqi_api::ApiError;
use kviqi_api::generated::agent_runtime::{
    RunManifestData, RuntimeAttemptReportData, RuntimeSyncData, RuntimeSyncResultData,
    RuntimeToolData,
};
use serde_json::json;

use self::attempt::{ActiveAttempt, lock};
pub use self::startup::{Connection, connect, from_config};
use crate::api::SyncApi;
use crate::cancel::CancelToken;
use crate::types::{AgentAdapter, DAEMON_VERSION, PROTOCOL_VERSION, as_text, run_secrets};

/// The request for one sync.
pub fn sync_request(
    tools: &[RuntimeToolData],
    capacity: i64,
    attempts: Vec<RuntimeAttemptReportData>,
    fresh_start: bool,
) -> RuntimeSyncData {
    RuntimeSyncData {
        protocol: PROTOCOL_VERSION,
        daemon_version: DAEMON_VERSION.into(),
        capacity,
        capabilities: Some(json!({ "tools": tools })),
        attempts: Some(attempts),
        fresh_start: Some(fresh_start),
    }
}

/// What a running daemon is doing, for an app to show. Clones share it.
#[derive(Clone, Debug, Default)]
pub struct Activity {
    running: Arc<AtomicUsize>,
}

impl Activity {
    /// How many agent runs are going on, as of the last exchange with the server.
    pub fn running(&self) -> usize {
        self.running.load(Ordering::Relaxed)
    }
}

pub struct Daemon {
    api: Arc<dyn SyncApi>,
    /// The server's address, for messages.
    server: String,
    adapters: HashMap<String, Arc<dyn AgentAdapter>>,
    tools: Vec<RuntimeToolData>,
    capacity: i64,
    /// In the order they were claimed.
    attempts: Vec<ActiveAttempt>,
    /// This runtime's own secrets, such as its token, removed from every
    /// attempt's reports, as the attempt's own are.
    runtime_secrets: Vec<String>,
    is_fresh_start: bool,
    activity: Activity,
    /// Set when the daemon must stop: cancels every attempt at once, even
    /// while a sync is still waiting on the server.
    stopping: CancelToken,
}

impl Daemon {
    pub fn new(
        api: Arc<dyn SyncApi>,
        server: &str,
        adapters: HashMap<String, Arc<dyn AgentAdapter>>,
        tools: Vec<RuntimeToolData>,
        capacity: i64,
    ) -> Self {
        Self {
            api,
            server: server.into(),
            adapters,
            tools,
            capacity,
            attempts: Vec::new(),
            runtime_secrets: Vec::new(),
            is_fresh_start: true,
            activity: Activity::default(),
            stopping: CancelToken::new(),
        }
    }

    /// This daemon, removing `secrets` from what every attempt reports.
    pub fn with_runtime_secrets(self, secrets: Vec<String>) -> Self {
        Self {
            runtime_secrets: secrets,
            ..self
        }
    }

    /// What this daemon is doing, to read from another thread while it runs.
    pub fn activity(&self) -> Activity {
        self.activity.clone()
    }

    /// The tools found on this machine.
    pub fn tools(&self) -> &[RuntimeToolData] {
        &self.tools
    }

    #[cfg(test)]
    fn active_attempt_count(&self) -> usize {
        self.attempts.len()
    }

    /// One exchange with the server. Returns how many seconds to wait before the next.
    pub fn sync_once(&mut self) -> Result<u64, ApiError> {
        let reports: Vec<RuntimeAttemptReportData> =
            self.attempts.iter().map(ActiveAttempt::report).collect();
        let reported_final: Vec<String> = reports
            .iter()
            .filter(|report| report.state.is_some())
            .map(|report| report.attempt.clone())
            .collect();

        let result = self.api.sync(&sync_request(
            &self.tools,
            self.capacity,
            reports,
            self.is_fresh_start,
        ))?;

        self.is_fresh_start = false;
        self.apply_acknowledgements(&result, &reported_final);

        for manifest in result.claims {
            self.start_attempt(manifest);
        }

        let running = self
            .attempts
            .iter()
            .filter(|attempt| !attempt.is_finished())
            .count();
        self.activity.running.store(running, Ordering::Relaxed);

        Ok(u64::try_from(result.poll_after_seconds).unwrap_or(0))
    }

    /// Stops every running attempt, for shutting down.
    pub fn stop_all(&self) {
        for attempt in &self.attempts {
            attempt.cancel.cancel();
        }
    }

    /// Waits up to `timeout` for every attempt's adapter to return, so a
    /// stopped `claude` is killed and its folder removed. Returns whether they all did.
    pub fn wait_until_stopped(&self, timeout: Duration) -> bool {
        let deadline = Instant::now() + timeout;

        loop {
            if self.attempts.iter().all(ActiveAttempt::is_finished) {
                return true;
            }
            if Instant::now() >= deadline {
                return false;
            }
            thread::sleep(Duration::from_millis(5));
        }
    }

    /// Forgets acknowledged events, stops fenced attempts, and forgets attempts
    /// whose final state the server now has.
    fn apply_acknowledgements(
        &mut self,
        result: &RuntimeSyncResultData,
        reported_final: &[String],
    ) {
        for ack in &result.attempts {
            let Some(index) = self.attempts.iter().position(|item| item.id == ack.attempt) else {
                continue;
            };

            if ack.fenced {
                self.attempts.remove(index).cancel.cancel();
                continue;
            }

            lock(&self.attempts[index].state)
                .unacknowledged
                .retain(|event| event.seq > ack.acknowledged_seq);

            if reported_final.contains(&ack.attempt) {
                self.attempts.remove(index);
            }
        }
    }

    fn start_attempt(&mut self, manifest: RunManifestData) {
        let mut secrets = run_secrets(&manifest);
        secrets.extend(self.runtime_secrets.iter().cloned());
        let attempt = ActiveAttempt::new(manifest.attempt.clone(), secrets);

        match self.attempts.iter_mut().find(|item| item.id == attempt.id) {
            Some(existing) => *existing = attempt.clone(),
            None => self.attempts.push(attempt.clone()),
        }

        let tool = as_text(manifest.agent.get("tool"));
        let Some(adapter) = self.adapters.get(tool).cloned() else {
            let tool = if tool.is_empty() { "this tool" } else { tool };
            attempt.fail(
                &format!("This version of kviqi cannot run {tool} yet."),
                "tool_not_supported",
            );
            return;
        };

        let attempt_cancel = attempt.cancel.clone();
        self.stopping.on_cancel(move || attempt_cancel.cancel());

        let thread_attempt = attempt.clone();
        let spawned = thread::Builder::new()
            .name(format!("kviqi-attempt-{}", attempt.id))
            .spawn(move || thread_attempt.run(adapter.as_ref(), &manifest));

        if let Err(error) = spawned {
            attempt.fail(&format!("Error: {error}"), "adapter_error");
        }
    }

    /// Waits until every attempt's adapter has returned.
    #[cfg(test)]
    fn wait_until_finished(&self) {
        assert!(
            self.wait_until_stopped(Duration::from_secs(10)),
            "an attempt never finished"
        );
    }
}
