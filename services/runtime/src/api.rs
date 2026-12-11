//! Calls to the server, through the shared `kviqi-api` client.

use std::time::Duration;

use kviqi_api::generated::agent_runtime::{RunGitHubData, RuntimeSyncData, RuntimeSyncResultData};
use kviqi_api::{ApiError, Client, path_segment};
use serde::Deserialize;
use serde_json::json;

use crate::types::{DAEMON_VERSION, PROTOCOL_VERSION};
use crate::working_copy::GitHubLoginSource;

const REQUEST_TIMEOUT: Duration = Duration::from_secs(30);

/// Shown when the server no longer accepts the runtime token.
pub const NO_LONGER_PAIRED: &str =
    "This machine is no longer paired. Run: kviqi login --server <url>";

/// The one call the daemon makes. Tests use a fake.
pub trait SyncApi: Send + Sync {
    fn sync(&self, request: &RuntimeSyncData) -> Result<RuntimeSyncResultData, ApiError>;
}

impl SyncApi for Client {
    fn sync(&self, request: &RuntimeSyncData) -> Result<RuntimeSyncResultData, ApiError> {
        Client::sync(self, request)
    }
}

/// The one field of `GET /api/v1/instance` the runtime needs. Reading only
/// this keeps it working with servers that send other fields, or fewer.
#[derive(Debug, Deserialize)]
struct ServerProtocol {
    protocol_version: i64,
}

/// `POST /api/v1/agent-runtime/attempts/{attempt}/github-login`: a fresh
/// login for kviqi's GitHub App, for a run of this runtime signed in as it.
impl GitHubLoginSource for Client {
    fn fresh_login(&self, attempt: &str) -> Result<RunGitHubData, String> {
        let path = format!(
            "/agent-runtime/attempts/{}/github-login",
            path_segment(attempt)
        );
        self.post(&path, &json!({}))
            .map_err(|error| describe(&error))
    }
}

/// The sync protocol version the server speaks.
pub fn server_protocol(client: &Client) -> Result<i64, ApiError> {
    client
        .get::<ServerProtocol>("/instance")
        .map(|instance| instance.protocol_version)
}

/// A client for `server`, with the runtime token when there is one.
pub fn runtime_client(server: &str, token: Option<&str>) -> Client {
    let client = Client::new(server, &format!("kviqi/{DAEMON_VERSION}"), REQUEST_TIMEOUT);

    match token {
        Some(token) => client.with_token(token),
        None => client,
    }
}

/// An error in plain words. A rejected token means this machine must pair again.
pub fn describe(error: &ApiError) -> String {
    match error {
        ApiError::Unauthorized => NO_LONGER_PAIRED.into(),
        other => other.to_string(),
    }
}

/// [`describe`], as an error to return.
pub fn api_error(error: ApiError) -> anyhow::Error {
    anyhow::anyhow!(describe(&error))
}

/// Refuses a server that speaks another sync protocol.
pub fn ensure_same_protocol(client: &Client) -> anyhow::Result<()> {
    let protocol_version = server_protocol(client).map_err(api_error)?;

    if protocol_version != PROTOCOL_VERSION {
        anyhow::bail!(
            "This program uses protocol {PROTOCOL_VERSION}, but the server uses {protocol_version}. Upgrade whichever is older."
        );
    }

    Ok(())
}

/// What the daemon logs before trying a failed sync again.
pub fn retry_message(error: &ApiError, retry_seconds: u64) -> String {
    match error {
        ApiError::Network(detail) => {
            format!("Could not reach the server ({detail}), retrying in {retry_seconds}s.")
        }
        other => {
            let description = describe(other);
            let separator = if description.ends_with('.') {
                " "
            } else {
                ". "
            };
            format!("{description}{separator}Retrying in {retry_seconds}s.")
        }
    }
}

#[cfg(test)]
mod tests {
    use std::collections::BTreeMap;

    use kviqi_api::test_support::fake_server;

    use super::*;

    #[test]
    fn describes_errors_with_the_server_message() {
        assert_eq!(describe(&ApiError::Unauthorized), NO_LONGER_PAIRED);
        assert_eq!(
            describe(&ApiError::Validation {
                message: "The protocol is not supported. Upgrade kviqi.".into(),
                errors: BTreeMap::new(),
            }),
            "The protocol is not supported. Upgrade kviqi."
        );
        assert_eq!(
            describe(&ApiError::Status {
                status: 500,
                message: Some("Server Error".into())
            }),
            "Server Error (HTTP 500)"
        );
    }

    #[test]
    fn says_why_a_sync_will_be_retried() {
        assert_eq!(
            retry_message(&ApiError::Network("the connection failed".into()), 5),
            "Could not reach the server (the connection failed), retrying in 5s."
        );
        assert_eq!(
            retry_message(
                &ApiError::Status {
                    status: 413,
                    message: Some("Content Too Large".into())
                },
                5
            ),
            "Content Too Large (HTTP 413). Retrying in 5s."
        );
        assert_eq!(
            retry_message(&ApiError::Decode("expected value".into()), 5),
            "The server sent something kviqi does not understand: expected value. Retrying in 5s."
        );
        assert_eq!(
            retry_message(&ApiError::Redirected { location: None }, 5),
            "The server answered with a redirect. Check the address, for example https:// instead of http://. Retrying in 5s."
        );
    }

    #[test]
    fn renews_a_runs_github_login_or_says_why_not() {
        let (client, requests) = fake_server(vec![
            (
                200,
                r#"{"token":"ghs_fresh","name":"kviqi-agent[bot]","email":"bot@example.com","requested_by":null}"#,
            ),
            (422, r#"{"message":"The run has ended.","errors":{}}"#),
        ]);

        let login = client.fresh_login("att0000001").unwrap();
        assert_eq!(login.token, "ghs_fresh");
        assert_eq!(login.name, "kviqi-agent[bot]");
        let request = requests.recv().unwrap();
        assert_eq!(request.method, "POST");
        assert_eq!(
            request.path,
            "/api/v1/agent-runtime/attempts/att0000001/github-login"
        );

        assert_eq!(
            client.fresh_login("att0000001"),
            Err("The run has ended.".to_string())
        );
    }

    #[test]
    fn reads_only_the_protocol_from_the_instance() {
        let (client, _requests) = fake_server(vec![(200, r#"{"protocol_version":1}"#)]);

        assert_eq!(server_protocol(&client), Ok(1));
    }
}
