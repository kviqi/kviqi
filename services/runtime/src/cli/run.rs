//! `kviqi start`: runs agents in this terminal.

use std::path::Path;

use anyhow::Result;

use crate::cancel::CancelToken;
use crate::daemon;

/// Runs until the server stops accepting this machine, printing what happens.
/// Nothing sets the stop token: a signal ends the process.
pub fn start(config_dir: &Path, capacity: i64) -> Result<()> {
    daemon::from_config(config_dir, capacity)?.run(&CancelToken::new(), |line| println!("{line}"))
}
