//! The kviqi `/api/v1` client, shared by the desktop app and the runtime.
//!
//! `generated` holds the request and response types, generated from the PHP
//! `Data` classes by `php artisan kviqi:rust-types`. Never edit it by hand.

#![cfg_attr(test, allow(clippy::unwrap_used, clippy::expect_used))]

mod client;
mod endpoints;
mod error;
pub mod generated;
mod machine;
mod poll;
mod url;

#[cfg(any(test, feature = "test-support"))]
pub mod test_support;
#[cfg(test)]
mod tests;

pub use client::Client;
pub use error::ApiError;
pub use machine::{config_home, data_home, device_name, home_dir};
pub use poll::{CODE_EXPIRED, PairedRuntime, PollOutcome};
pub use url::{is_insecure_remote, is_web_url, normalize_server_url, path_segment};
