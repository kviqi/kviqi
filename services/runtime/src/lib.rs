//! The kviqi runtime: pairs this machine with a kviqi server and runs the
//! agents it is given, using the tools installed here.
//!
//! An app can embed it: [`daemon::connect`] builds a daemon from a server and
//! token (or [`daemon::from_config`] from the saved config), and
//! [`daemon::Daemon::run`] runs it until told to stop. The `kviqi` command
//! (`main.rs`, `cli`, `service`, `launch_agent` and `run_at_login`) needs the default `cli` feature.

#![cfg_attr(test, allow(clippy::unwrap_used, clippy::expect_used))]

pub mod adapters;
pub mod anthropic_compatible;
pub mod api;
pub mod cancel;
#[cfg(feature = "cli")]
pub mod cli;
pub mod config;
pub mod daemon;
pub mod detect;
#[cfg(feature = "cli")]
pub mod launch_agent;
pub mod private_fs;
pub mod process;
pub mod redact;
#[cfg(feature = "cli")]
pub mod run_at_login;
#[cfg(feature = "cli")]
pub mod service;
pub mod temp_dir;
#[cfg(test)]
mod test_support;
pub mod types;
pub mod vertex;
pub mod working_copy;
