//! What the daemon and the adapters share.

use std::fmt;
use std::sync::{Arc, PoisonError, RwLock};

use kviqi_api::generated::agent_runtime::RunManifestData;
use kviqi_api::generated::enums::{AgentKind, AgentRunStatus};
pub use kviqi_api::generated::sync_protocol::PROTOCOL_VERSION;
use serde::Deserialize as _;
use serde_json::{Value, json};

use crate::cancel::CancelToken;

/// This runtime's version, sent with every sync.
pub const DAEMON_VERSION: &str = env!("CARGO_PKG_VERSION");

/// What an adapter reports when a run ends.
#[derive(Clone, Debug, PartialEq)]
pub struct AdapterResult {
    /// `Succeeded` or `Failed`: the constructors allow nothing else.
    pub state: AgentRunStatus,
    pub summary: Option<String>,
    pub error_code: Option<String>,
    pub usage: Option<Value>,
    /// The pull request a coding run opened or updated.
    pub pull_request_url: Option<String>,
}

impl AdapterResult {
    pub fn succeeded(summary: impl Into<String>) -> Self {
        Self {
            state: AgentRunStatus::Succeeded,
            summary: Some(summary.into()),
            error_code: None,
            usage: None,
            pull_request_url: None,
        }
    }

    pub fn failed(error_code: impl Into<String>) -> Self {
        Self {
            state: AgentRunStatus::Failed,
            summary: None,
            error_code: Some(error_code.into()),
            usage: None,
            pull_request_url: None,
        }
    }

    pub fn with_usage(self, usage: Value) -> Self {
        Self {
            usage: Some(usage),
            ..self
        }
    }

    pub fn with_pull_request_url(self, url: impl Into<String>) -> Self {
        Self {
            pull_request_url: Some(url.into()),
            ..self
        }
    }
}

/// Why an adapter stopped without a result.
#[derive(Debug, PartialEq, Eq)]
pub enum AdapterError {
    /// The run was cancelled or fenced. Nothing is reported.
    Cancelled,
    /// Something went wrong. Reported as a failed run with `adapter_error`.
    Failed(String),
}

type EventSink = dyn Fn(&str, Value) + Send + Sync;

/// A run's secrets and this runtime's, which never leave this machine. A run
/// can add one while it runs, such as a renewed GitHub App token. Clones
/// share them.
#[derive(Clone, Default)]
pub struct Secrets(Arc<RwLock<Vec<String>>>);

/// Shows only how many there are.
impl fmt::Debug for Secrets {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(f, "Secrets({})", self.list().len())
    }
}

impl Secrets {
    pub fn new(secrets: Vec<String>) -> Self {
        Self(Arc::new(RwLock::new(secrets)))
    }

    /// Adds `secret`, unless it is empty or known already.
    pub fn add(&self, secret: String) {
        let mut secrets = self.0.write().unwrap_or_else(PoisonError::into_inner);
        if !secret.is_empty() && !secrets.contains(&secret) {
            secrets.push(secret);
        }
    }

    pub fn list(&self) -> Vec<String> {
        self.0
            .read()
            .unwrap_or_else(PoisonError::into_inner)
            .clone()
    }
}

/// Records an event of a run. The daemon numbers it and removes secrets.
#[derive(Clone)]
pub struct Emitter {
    sink: Arc<EventSink>,
    /// The run's secrets and this runtime's, which never leave this machine
    /// in what an adapter posts elsewhere, such as on GitHub.
    secrets: Secrets,
}

impl fmt::Debug for Emitter {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.write_str("Emitter")
    }
}

impl Emitter {
    pub fn new(sink: impl Fn(&str, Value) + Send + Sync + 'static) -> Self {
        Self {
            sink: Arc::new(sink),
            secrets: Secrets::default(),
        }
    }

    /// This emitter, for a run whose `secrets` are these.
    pub fn with_secrets(self, secrets: Secrets) -> Self {
        Self { secrets, ..self }
    }

    /// The secrets to remove from anything the adapter sends elsewhere.
    pub fn secrets(&self) -> Vec<String> {
        self.secrets.list()
    }

    /// Adds a secret the run got while it ran, such as a renewed GitHub App
    /// token, so it is removed from everything the run reports and posts.
    pub fn add_secret(&self, secret: String) {
        self.secrets.add(secret);
    }

    /// An event with a payload, which should be a JSON object.
    pub fn emit(&self, event_type: &str, payload: Value) {
        (self.sink)(event_type, payload);
    }

    /// An event with an empty payload.
    pub fn emit_empty(&self, event_type: &str) {
        self.emit(event_type, json!({}));
    }
}

/// Runs one kind of agent. `run` blocks until the run ends, and returns
/// [`AdapterError::Cancelled`] soon after `cancel` is set.
pub trait AgentAdapter: Send + Sync {
    fn run(
        &self,
        manifest: &RunManifestData,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError>;
}

/// A manifest value if it is text, or an empty string.
pub fn as_text(value: Option<&Value>) -> &str {
    value.and_then(Value::as_str).unwrap_or_default()
}

/// The kind of agent a run is for. `None` when the manifest names none kviqi knows.
pub fn agent_kind(manifest: &RunManifestData) -> Option<AgentKind> {
    manifest
        .agent
        .get("kind")
        .and_then(|kind| AgentKind::deserialize(kind).ok())
}

/// The secrets a run was given, which never appear in what it reports: the
/// kviqi tools' token and the GitHub App's.
pub fn run_secrets(manifest: &RunManifestData) -> Vec<String> {
    let gateway = manifest.gateway.iter().map(|gateway| &gateway.token);
    let github = manifest.github.iter().map(|login| &login.token);

    gateway.chain(github).cloned().collect()
}

#[cfg(test)]
mod tests {
    use kviqi_api::generated::agent_runtime::{RunGatewayData, RunGitHubData};

    use super::*;

    #[test]
    fn a_runs_secrets_are_its_gateway_and_github_tokens() {
        let mut manifest = RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Do it".into(),
            agent: json!({ "tool": "claude", "kind": "coding" }),
            context: None,
            gateway: Some(RunGatewayData {
                path: "/mcp/agents".into(),
                token: "gateway-token".into(),
                tools: vec![],
            }),
            skills: None,
            github: None,
        };
        assert_eq!(run_secrets(&manifest), ["gateway-token"]);

        manifest.github = Some(RunGitHubData {
            token: "ghs_runtoken".into(),
            name: "kviqi-agent[bot]".into(),
            email: "bot@users.noreply.github.com".into(),
            requested_by: Some("Morten".into()),
        });
        assert_eq!(run_secrets(&manifest), ["gateway-token", "ghs_runtoken"]);
    }
}
