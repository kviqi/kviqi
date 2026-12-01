//! What the daemon and the adapters share.

use std::fmt;
use std::sync::Arc;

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

/// Records an event of a run. The daemon numbers it and removes secrets.
#[derive(Clone)]
pub struct Emitter {
    sink: Arc<EventSink>,
    /// The run's secrets and this runtime's, which never leave this machine
    /// in what an adapter posts elsewhere, such as on GitHub.
    secrets: Arc<[String]>,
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
            secrets: Arc::new([]),
        }
    }

    /// This emitter, for a run whose `secrets` are these.
    pub fn with_secrets(self, secrets: Arc<[String]>) -> Self {
        Self { secrets, ..self }
    }

    /// The secrets to remove from anything the adapter sends elsewhere.
    pub fn secrets(&self) -> &[String] {
        &self.secrets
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

/// The secrets a run was given, which never appear in what it reports.
pub fn run_secrets(manifest: &RunManifestData) -> Vec<String> {
    manifest
        .gateway
        .iter()
        .map(|gateway| gateway.token.clone())
        .collect()
}
