//! The personal token, kept in the system keychain and keyed by server URL.
//!
//! These calls talk to the Secret Service over D-Bus, so run them on the
//! background executor. Errors never include the token.

use anyhow::{Context as _, Result};
use keyring::Entry;

const SERVICE: &str = "kviqi-desktop";

/// Where tokens are kept. [`Keychain`] in the app; a fake in tests.
pub trait TokenStore {
    /// The saved token for `server_url`, if there is one.
    fn load(&self, server_url: &str) -> Result<Option<String>>;
    /// Saves the token for `server_url`, replacing any earlier one.
    fn save(&self, server_url: &str, token: &str) -> Result<()>;
    /// Removes the token for `server_url`. Removing a missing token is not an error.
    fn delete(&self, server_url: &str) -> Result<()>;
}

/// The system keychain: the Secret Service on Linux.
pub struct Keychain;

fn entry(server_url: &str) -> Result<Entry> {
    Entry::new(SERVICE, server_url).context("Could not open the system keychain")
}

impl TokenStore for Keychain {
    fn load(&self, server_url: &str) -> Result<Option<String>> {
        match entry(server_url)?.get_password() {
            Ok(token) => Ok(Some(token)),
            Err(keyring::Error::NoEntry) => Ok(None),
            Err(error) => Err(anyhow::anyhow!(
                "Could not read your sign-in from the system keychain: {error}"
            )),
        }
    }

    fn save(&self, server_url: &str, token: &str) -> Result<()> {
        entry(server_url)?.set_password(token).map_err(|error| {
            anyhow::anyhow!("Could not save your sign-in in the system keychain: {error}")
        })
    }

    fn delete(&self, server_url: &str) -> Result<()> {
        match entry(server_url)?.delete_credential() {
            Ok(()) | Err(keyring::Error::NoEntry) => Ok(()),
            Err(error) => Err(anyhow::anyhow!(
                "Could not remove your sign-in from the system keychain: {error}"
            )),
        }
    }
}
