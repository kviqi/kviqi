use std::collections::BTreeMap;
use std::fmt;

use serde::Deserialize;

/// What went wrong talking to the server, in words a person can act on.
///
/// Messages never contain the token: it is only ever sent as a header.
#[derive(Clone, Debug, PartialEq, Eq)]
pub enum ApiError {
    /// The token is missing, expired or revoked (HTTP 401).
    Unauthorized,
    /// The server rejected the input (HTTP 422, Laravel's `{message, errors}`).
    Validation {
        message: String,
        errors: BTreeMap<String, Vec<String>>,
    },
    /// The server answered with a redirect (HTTP 3xx), which is never followed.
    Redirected { location: Option<String> },
    /// Too many requests (HTTP 429).
    TooManyRequests,
    /// Any other unsuccessful status, with the server's message when it sent one.
    Status {
        status: u16,
        message: Option<String>,
    },
    /// The server could not be reached, or the connection failed or timed out.
    Network(String),
    /// The server answered with something this program does not understand.
    Decode(String),
}

impl ApiError {
    /// The first message for a field from a 422 response, or its overall
    /// message. `None` when there is no non-empty message.
    pub fn validation_message(&self) -> Option<&str> {
        let ApiError::Validation { message, errors } = self else {
            return None;
        };

        errors
            .values()
            .filter_map(|messages| messages.first())
            .map(String::as_str)
            .chain([message.as_str()])
            .find(|message| !message.is_empty())
    }

    pub(crate) fn from_status(status: u16, body: &str) -> Self {
        #[derive(Deserialize)]
        struct LaravelError {
            #[serde(default)]
            message: Option<String>,
            #[serde(default)]
            errors: BTreeMap<String, Vec<String>>,
        }

        let parsed = serde_json::from_str::<LaravelError>(body).ok();

        match status {
            401 => ApiError::Unauthorized,
            422 => {
                let (message, errors) = parsed
                    .map(|error| (error.message.unwrap_or_default(), error.errors))
                    .unwrap_or_default();
                ApiError::Validation { message, errors }
            }
            429 => ApiError::TooManyRequests,
            _ => ApiError::Status {
                status,
                message: parsed
                    .and_then(|error| error.message)
                    .filter(|message| !message.is_empty()),
            },
        }
    }
}

impl ApiError {
    /// Whether trying the same request again later may work. A rejected token
    /// (401) or rejected input (422) will not get better by itself; anything
    /// else, such as a network cut, a server error or a redirect, might.
    pub fn is_retryable(&self) -> bool {
        !matches!(self, ApiError::Unauthorized | ApiError::Validation { .. })
    }
}

impl fmt::Display for ApiError {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            ApiError::Unauthorized => write!(f, "The server no longer accepts this token."),
            ApiError::Validation { .. } => write!(
                f,
                "{}",
                self.validation_message()
                    .unwrap_or("The server did not accept that.")
            ),
            ApiError::Redirected {
                location: Some(location),
            } => {
                // Suggest the server address, not the API route it redirected.
                let address = location
                    .split_once("/api/v1")
                    .map_or(location.as_str(), |(address, _)| address);
                write!(
                    f,
                    "The server moved to {address}. Use that address instead."
                )
            }
            ApiError::Redirected { location: None } => write!(
                f,
                "The server answered with a redirect. Check the address, for example https:// instead of http://."
            ),
            ApiError::TooManyRequests => {
                write!(f, "Too many requests. Wait a moment and try again.")
            }
            ApiError::Status {
                status,
                message: Some(message),
            } => write!(f, "{message} (HTTP {status})"),
            ApiError::Status {
                status,
                message: None,
            } => write!(f, "The server answered with HTTP {status}."),
            ApiError::Network(detail) => write!(f, "Could not reach the server: {detail}"),
            ApiError::Decode(detail) => {
                write!(
                    f,
                    "The server sent something kviqi does not understand: {detail}"
                )
            }
        }
    }
}

impl std::error::Error for ApiError {}

impl From<ureq::Error> for ApiError {
    fn from(error: ureq::Error) -> Self {
        match error {
            ureq::Error::StatusCode(status) => ApiError::from_status(status, ""),
            ureq::Error::Json(error) => ApiError::Decode(error.to_string()),
            ureq::Error::Timeout(_) => ApiError::Network("the request timed out".into()),
            ureq::Error::HostNotFound => ApiError::Network("the host name was not found".into()),
            ureq::Error::ConnectionFailed => ApiError::Network("the connection failed".into()),
            other => ApiError::Network(other.to_string()),
        }
    }
}
