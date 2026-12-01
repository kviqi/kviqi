//! Non-secret settings in `$XDG_CONFIG_HOME/kviqi/desktop.json`.
//!
//! Never put a token here: tokens live in the keychain.

use std::fs;
use std::path::{Path, PathBuf};

use anyhow::{Context as _, Result};
use serde::{Deserialize, Serialize};

#[derive(Clone, Debug, Default, Deserialize, Serialize, PartialEq, Eq)]
pub struct Settings {
    #[serde(default)]
    pub server_url: Option<String>,
}

/// `$XDG_CONFIG_HOME/kviqi/desktop.json`, or `~/.config/kviqi/desktop.json`.
///
/// These are the Linux locations; macOS and Windows (D4) need their own.
pub fn settings_path() -> Option<PathBuf> {
    Some(kviqi_api::config_home()?.join("kviqi").join("desktop.json"))
}

/// Reads the settings. A missing file gives the defaults.
pub fn load() -> Result<Settings> {
    match settings_path() {
        Some(path) => load_from(&path),
        None => Ok(Settings::default()),
    }
}

/// Writes the settings, creating the folder when needed.
pub fn save(settings: &Settings) -> Result<()> {
    let path = settings_path().context("Could not find your config folder: HOME is not set")?;
    save_to(&path, settings)
}

fn load_from(path: &Path) -> Result<Settings> {
    match fs::read_to_string(path) {
        Ok(contents) => serde_json::from_str(&contents)
            .with_context(|| format!("Could not read the settings in {}", path.display())),
        Err(error) if error.kind() == std::io::ErrorKind::NotFound => Ok(Settings::default()),
        Err(error) => {
            Err(error).with_context(|| format!("Could not open the settings in {}", path.display()))
        }
    }
}

fn save_to(path: &Path, settings: &Settings) -> Result<()> {
    if let Some(folder) = path.parent() {
        fs::create_dir_all(folder)
            .with_context(|| format!("Could not create {}", folder.display()))?;
    }

    let contents = serde_json::to_string_pretty(settings)?;
    fs::write(path, contents).with_context(|| format!("Could not write {}", path.display()))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn saves_and_loads_the_server_url() {
        let folder = std::env::temp_dir().join(format!(
            "kviqi-desktop-settings-test-{}",
            std::process::id()
        ));
        let path = folder.join("kviqi").join("desktop.json");

        assert_eq!(load_from(&path).unwrap(), Settings::default());

        let settings = Settings {
            server_url: Some("https://kviqi.example.com".into()),
        };
        save_to(&path, &settings).unwrap();

        assert_eq!(load_from(&path).unwrap(), settings);

        fs::remove_dir_all(&folder).unwrap();
    }
}
