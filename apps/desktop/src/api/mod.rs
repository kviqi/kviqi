//! The `/api/v1` client and the types it sends and receives.
//!
//! The client, its endpoints, its errors and the generated types live in the
//! shared `kviqi-api` crate. This module adds the app's client settings and
//! its wording for errors.

#[cfg(test)]
mod fixtures;
#[cfg(test)]
mod tests;

use std::time::Duration;

pub use kviqi_api::generated::container::SidebarContainerData;
pub use kviqi_api::generated::device_sign_in::DeviceSignInStartedData;
pub use kviqi_api::generated::enums::ContainerType;
pub use kviqi_api::generated::instance::InstanceData;
pub use kviqi_api::generated::task::ContainerTaskData;
pub use kviqi_api::generated::task_comment::TaskCommentData;
pub use kviqi_api::{
    ApiError, Client, PollOutcome, is_insecure_remote, is_web_url, normalize_server_url,
};

use crate::messages::SESSION_ENDED;
use crate::version::APP_VERSION;

const REQUEST_TIMEOUT: Duration = Duration::from_secs(20);

/// A client for the server at `base_url`, which should come from [`normalize_server_url`].
pub fn new_client(base_url: &str) -> Client {
    Client::new(
        base_url,
        &format!("kviqi-desktop/{APP_VERSION}"),
        REQUEST_TIMEOUT,
    )
}

/// An error in the app's words: a rejected token means the session ended.
pub fn describe(error: &ApiError) -> String {
    match error {
        ApiError::Unauthorized => SESSION_ENDED.into(),
        ApiError::Decode(detail) => {
            format!("The server sent something this app does not understand: {detail}")
        }
        other => other.to_string(),
    }
}
