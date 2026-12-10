//! Where the built-in runtime's pairing is kept: which server and runtime it
//! is, in `desktop-runtime.json`, and its token in the system keychain.
//!
//! A computer without a keychain, such as WSL, keeps the token in that same
//! file instead, readable only by you, as the `kviqi` command does. A keychain
//! that is there but refuses, such as one left locked, is an error instead.

use std::fmt;
use std::fs;
use std::io;
use std::path::{Path, PathBuf};

use kviqi_runtime::private_fs::{create_private_dir, write_private_file};
use serde::{Deserialize, Serialize};

/// The keychain's name for the entries this app keeps.
const KEYCHAIN_SERVICE: &str = "kviqi desktop runtime";

/// A runtime paired with a server.
#[derive(Clone, PartialEq, Eq)]
pub struct Pairing {
    pub server: String,
    pub runtime_id: String,
    pub token: String,
}

/// Never shows the token.
impl fmt::Debug for Pairing {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("Pairing")
            .field("server", &self.server)
            .field("runtime_id", &self.runtime_id)
            .field("token", &"<redacted>")
            .finish()
    }
}

/// Where a token is kept.
#[derive(Clone, Copy, Debug, PartialEq, Eq, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum Kept {
    Keychain,
    File,
}

/// Why the keychain could not be used.
#[derive(Debug, PartialEq, Eq)]
pub enum KeychainError {
    /// This computer has none, such as WSL without the Secret Service.
    Missing,
    /// It is there, but refused or failed, such as when it stays locked.
    Failed(String),
}

/// A password store, keyed by server. Tests use a fake.
pub trait Keychain: Send + Sync {
    fn get(&self, server: &str) -> Result<Option<String>, KeychainError>;
    fn set(&self, server: &str, token: &str) -> Result<(), KeychainError>;
    fn delete(&self, server: &str);
}

/// The system keychain: the Secret Service on Linux, Keychain on macOS and
/// Credential Manager on Windows.
pub struct SystemKeychain;

impl SystemKeychain {
    fn entry(server: &str) -> Result<keyring::Entry, KeychainError> {
        keyring::Entry::new(KEYCHAIN_SERVICE, server).map_err(keychain_error)
    }
}

/// A platform failure means the keychain couldn't be reached at all, as when
/// no Secret Service runs on D-Bus. Anything else came from a keychain that is there.
fn keychain_error(error: keyring::Error) -> KeychainError {
    match error {
        keyring::Error::PlatformFailure(_) => KeychainError::Missing,
        error => KeychainError::Failed(error.to_string()),
    }
}

impl Keychain for SystemKeychain {
    fn get(&self, server: &str) -> Result<Option<String>, KeychainError> {
        match Self::entry(server)?.get_password() {
            Ok(token) => Ok(Some(token)),
            Err(keyring::Error::NoEntry) => Ok(None),
            Err(error) => Err(keychain_error(error)),
        }
    }

    fn set(&self, server: &str, token: &str) -> Result<(), KeychainError> {
        Self::entry(server)?
            .set_password(token)
            .map_err(keychain_error)
    }

    fn delete(&self, server: &str) {
        if let Ok(entry) = Self::entry(server) {
            let _ = entry.delete_credential();
        }
    }
}

/// What `desktop-runtime.json` holds. `token` is only there without a keychain.
#[derive(Deserialize, Serialize)]
struct Saved {
    server: String,
    runtime_id: String,
    #[serde(default, skip_serializing_if = "Option::is_none")]
    token: Option<String>,
}

pub struct TokenStore {
    keychain: Box<dyn Keychain>,
    file: PathBuf,
}

impl TokenStore {
    /// The store in `config_dir`, normally `~/.config/kviqi`.
    pub fn new(keychain: Box<dyn Keychain>, config_dir: &Path) -> Self {
        Self {
            keychain,
            file: config_dir.join("desktop-runtime.json"),
        }
    }

    /// The pairing with `server`, if this computer has one. An error says the
    /// keychain holds the token but couldn't be read, such as when locked.
    pub fn load(&self, server: &str) -> Result<Option<(Pairing, Kept)>, String> {
        let Some(saved) = self.read().filter(|saved| saved.server == server) else {
            return Ok(None);
        };

        let (token, kept) = match saved.token {
            Some(token) => (token, Kept::File),
            None => match self.keychain.get(server) {
                Ok(Some(token)) => (token, Kept::Keychain),
                // The keychain lost it, or went away: pair again.
                Ok(None) | Err(KeychainError::Missing) => return Ok(None),
                Err(KeychainError::Failed(error)) => {
                    return Err(format!(
                        "Couldn't read this computer's key from your keychain ({error}). Unlock the keychain and try again."
                    ));
                }
            },
        };

        Ok(Some((
            Pairing {
                server: saved.server,
                runtime_id: saved.runtime_id,
                token,
            },
            kept,
        )))
    }

    /// Saves `pairing`, replacing any earlier one. The token goes in the
    /// keychain, or in the file only when this computer has no keychain.
    pub fn save(&self, pairing: &Pairing) -> Result<Kept, String> {
        self.forget();

        let in_keychain = match self.keychain.set(&pairing.server, &pairing.token) {
            Ok(()) => true,
            Err(KeychainError::Missing) => false,
            Err(KeychainError::Failed(error)) => {
                return Err(format!(
                    "Couldn't save this computer's key in your keychain ({error}). Unlock the keychain and try again."
                ));
            }
        };

        self.write(&Saved {
            server: pairing.server.clone(),
            runtime_id: pairing.runtime_id.clone(),
            token: (!in_keychain).then(|| pairing.token.clone()),
        })
        .map_err(|error| format!("Couldn't save this computer's pairing: {error}"))?;

        Ok(if in_keychain {
            Kept::Keychain
        } else {
            Kept::File
        })
    }

    /// Removes the pairing and its token.
    pub fn forget(&self) {
        if let Some(saved) = self.read() {
            self.keychain.delete(&saved.server);
        }
        let _ = fs::remove_file(&self.file);
    }

    fn read(&self) -> Option<Saved> {
        serde_json::from_str(&fs::read_to_string(&self.file).ok()?).ok()
    }

    fn write(&self, saved: &Saved) -> io::Result<()> {
        if let Some(folder) = self.file.parent() {
            create_private_dir(folder, true)?;
        }
        write_private_file(&self.file, &serde_json::to_vec_pretty(saved)?)
    }
}

#[cfg(test)]
pub mod tests {
    use std::collections::HashMap;
    use std::sync::Mutex;

    use super::*;

    /// A keychain in memory, a missing one, or a locked one.
    #[derive(Default)]
    pub struct FakeKeychain {
        pub entries: Mutex<HashMap<String, String>>,
        pub missing: bool,
        pub locked: bool,
    }

    impl FakeKeychain {
        pub fn missing() -> Self {
            Self {
                missing: true,
                ..Self::default()
            }
        }

        pub fn locked() -> Self {
            Self {
                locked: true,
                ..Self::default()
            }
        }

        fn refusal(&self) -> Option<KeychainError> {
            if self.missing {
                Some(KeychainError::Missing)
            } else if self.locked {
                Some(KeychainError::Failed("locked".into()))
            } else {
                None
            }
        }
    }

    impl Keychain for FakeKeychain {
        fn get(&self, server: &str) -> Result<Option<String>, KeychainError> {
            if let Some(error) = self.refusal() {
                return Err(error);
            }
            Ok(self.entries.lock().unwrap().get(server).cloned())
        }

        fn set(&self, server: &str, token: &str) -> Result<(), KeychainError> {
            if let Some(error) = self.refusal() {
                return Err(error);
            }
            self.entries
                .lock()
                .unwrap()
                .insert(server.into(), token.into());
            Ok(())
        }

        fn delete(&self, server: &str) {
            self.entries.lock().unwrap().remove(server);
        }
    }

    pub fn temp_folder(name: &str) -> PathBuf {
        let folder = std::env::temp_dir().join(format!(
            "kviqi-desktop-{name}-{}-{:?}",
            std::process::id(),
            std::thread::current().id()
        ));
        let _ = fs::remove_dir_all(&folder);
        folder
    }

    fn pairing() -> Pairing {
        Pairing {
            server: "https://kviqi.example.com".into(),
            runtime_id: "rt00000001".into(),
            token: "secret-runtime-token".into(),
        }
    }

    #[test]
    fn keeps_the_token_in_the_keychain_and_only_the_rest_in_the_file() {
        let folder = temp_folder("keychain");
        let store = TokenStore::new(Box::new(FakeKeychain::default()), &folder);

        assert_eq!(store.save(&pairing()).unwrap(), Kept::Keychain);

        let file = fs::read_to_string(folder.join("desktop-runtime.json")).unwrap();
        assert!(!file.contains("secret-runtime-token"), "{file}");
        assert_eq!(
            store.load("https://kviqi.example.com").unwrap(),
            Some((pairing(), Kept::Keychain))
        );

        fs::remove_dir_all(&folder).unwrap();
    }

    #[test]
    fn keeps_the_token_in_a_private_file_without_a_keychain() {
        let folder = temp_folder("no-keychain");
        let store = TokenStore::new(Box::new(FakeKeychain::missing()), &folder);

        assert_eq!(store.save(&pairing()).unwrap(), Kept::File);
        assert_eq!(
            store.load("https://kviqi.example.com").unwrap(),
            Some((pairing(), Kept::File))
        );

        #[cfg(unix)]
        {
            use std::os::unix::fs::PermissionsExt;
            let mode = fs::metadata(folder.join("desktop-runtime.json"))
                .unwrap()
                .permissions()
                .mode();
            assert_eq!(mode & 0o777, 0o600);
        }

        fs::remove_dir_all(&folder).unwrap();
    }

    #[test]
    fn a_locked_keychain_is_an_error_not_a_reason_to_use_the_file() {
        let folder = temp_folder("locked");
        let store = TokenStore::new(Box::new(FakeKeychain::locked()), &folder);

        let error = store.save(&pairing()).unwrap_err();

        assert!(error.contains("Unlock the keychain"), "{error}");
        assert!(!folder.join("desktop-runtime.json").exists());
    }

    #[test]
    fn says_when_a_locked_keychain_hides_the_token() {
        let folder = temp_folder("locked-load");
        TokenStore::new(Box::new(FakeKeychain::default()), &folder)
            .save(&pairing())
            .unwrap();
        let locked = TokenStore::new(Box::new(FakeKeychain::locked()), &folder);

        let error = locked.load("https://kviqi.example.com").unwrap_err();

        assert!(error.contains("Unlock the keychain"), "{error}");
        fs::remove_dir_all(&folder).unwrap();
    }

    #[test]
    fn a_pairing_belongs_to_its_server() {
        let folder = temp_folder("other-server");
        let store = TokenStore::new(Box::new(FakeKeychain::default()), &folder);
        store.save(&pairing()).unwrap();

        assert_eq!(store.load("https://other.example.com").unwrap(), None);

        fs::remove_dir_all(&folder).unwrap();
    }

    #[test]
    fn forgetting_removes_the_file_and_the_keychain_entry() {
        let folder = temp_folder("forget");
        let store = TokenStore::new(Box::new(FakeKeychain::default()), &folder);
        store.save(&pairing()).unwrap();

        store.forget();

        assert_eq!(store.load("https://kviqi.example.com").unwrap(), None);
        assert!(!folder.join("desktop-runtime.json").exists());
    }

    #[test]
    fn never_shows_the_token_in_debug_output() {
        assert!(!format!("{:?}", pairing()).contains("secret-runtime-token"));
    }
}
