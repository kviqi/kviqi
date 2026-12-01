//! The saved server and runtime token, readable only by you, and the optional
//! `env` file. Configs saved by earlier versions of the runtime keep working.

use std::ffi::OsString;
use std::fmt;
use std::fmt::Write as _;
use std::fs;
use std::io;
use std::path::{Path, PathBuf};

use serde::{Deserialize, Serialize};

use crate::private_fs::{create_private_dir, write_private_file};

/// What `login` saves in `config.json`.
#[derive(Clone, PartialEq, Eq, Serialize, Deserialize)]
pub struct RuntimeConfig {
    pub server: String,
    pub token: String,
    #[serde(rename = "runtimeId")]
    pub runtime_id: String,
}

impl fmt::Debug for RuntimeConfig {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("RuntimeConfig")
            .field("server", &self.server)
            .field("token", &"<redacted>")
            .field("runtime_id", &self.runtime_id)
            .finish()
    }
}

/// `$KVIQI_CONFIG_DIR`, when it is set.
pub fn configured_dir() -> Option<PathBuf> {
    std::env::var_os("KVIQI_CONFIG_DIR")
        .filter(|dir| !dir.is_empty())
        .map(PathBuf::from)
}

/// `$KVIQI_CONFIG_DIR`, or `kviqi` in your config folder (`$XDG_CONFIG_HOME`
/// or `~/.config`). `None` when no config folder can be found.
pub fn config_dir() -> Option<PathBuf> {
    configured_dir().or_else(|| Some(kviqi_api::config_home()?.join("kviqi")))
}

/// The saved config, or an error saying how to pair this machine.
pub fn require(dir: &Path) -> anyhow::Result<RuntimeConfig> {
    load(dir).ok_or_else(|| {
        anyhow::anyhow!("This machine is not paired yet. Run: kviqi login --server <url>")
    })
}

fn config_path(dir: &Path) -> PathBuf {
    dir.join("config.json")
}

/// The saved config, or `None` when there is none or it cannot be read.
pub fn load(dir: &Path) -> Option<RuntimeConfig> {
    let contents = fs::read_to_string(config_path(dir)).ok()?;
    serde_json::from_str(&contents).ok()
}

/// Saves the config, readable and writable only by you. The folder is made
/// private, and the file is made private before the token is written to it.
pub fn save(dir: &Path, config: &RuntimeConfig) -> io::Result<()> {
    create_private_dir(dir, true)?;

    let mut contents = Vec::new();
    let formatter = serde_json::ser::PrettyFormatter::with_indent(b"    ");
    config.serialize(&mut serde_json::Serializer::with_formatter(
        &mut contents,
        formatter,
    ))?;

    write_private_file(&config_path(dir), &contents)
}

/// The variables in the optional `env` file, such as `ANTHROPIC_API_KEY`,
/// that are not already set. Anything already set wins. A missing file gives none.
pub fn load_environment_file(dir: &Path) -> io::Result<Vec<(OsString, OsString)>> {
    let contents = match fs::read_to_string(dir.join("env")) {
        Ok(contents) => contents,
        Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(Vec::new()),
        Err(error) => return Err(error),
    };

    Ok(parse_environment(&contents)
        .into_iter()
        .filter(|(key, _)| std::env::var_os(key).is_none())
        .map(|(key, value)| (key.into(), value.into()))
        .collect())
}

/// Sets the variables in `set` and removes those in `remove` in the `env`
/// file, keeping every other line as it is. The file stays readable only by you.
pub fn update_environment_file(
    dir: &Path,
    set: &[(&str, &str)],
    remove: &[&str],
) -> io::Result<()> {
    create_private_dir(dir, true)?;

    let path = dir.join("env");
    let existing = match fs::read_to_string(&path) {
        Ok(contents) => contents,
        Err(error) if error.kind() == io::ErrorKind::NotFound => String::new(),
        Err(error) => return Err(error),
    };
    let replaced: Vec<&str> = set
        .iter()
        .map(|(key, _)| *key)
        .chain(remove.iter().copied())
        .collect();

    let mut contents = String::new();
    for line in existing.lines() {
        if !line_key(line).is_some_and(|key| replaced.contains(&key)) {
            let _ = writeln!(contents, "{line}");
        }
    }
    for (key, value) in set {
        let _ = writeln!(contents, "{key}=\"{}\"", value.replace('"', ""));
    }

    write_private_file(&path, contents.as_bytes())
}

/// The variable a `KEY=value` line sets, allowing `export `. `None` for blank
/// lines, comments and anything else.
fn line_key(line: &str) -> Option<&str> {
    let line = line.trim();
    if line.starts_with('#') {
        return None;
    }
    let (key, _) = line
        .strip_prefix("export ")
        .unwrap_or(line)
        .split_once('=')?;
    Some(key.trim()).filter(|key| !key.is_empty())
}

/// Reads `KEY=value` lines: blank lines and
/// `#` comments are skipped, `export ` is allowed, values may be quoted, and an
/// unquoted value ends at ` #`.
fn parse_environment(contents: &str) -> Vec<(String, String)> {
    contents
        .lines()
        .filter_map(|line| {
            let line = line.trim();
            if line.is_empty() || line.starts_with('#') {
                return None;
            }

            let key = line_key(line)?;
            let (_, value) = line.split_once('=')?;

            Some((key.to_string(), parse_value(value.trim())))
        })
        .collect()
}

fn parse_value(value: &str) -> String {
    for quote in ['"', '\'', '`'] {
        if let Some(inner) = value
            .strip_prefix(quote)
            .and_then(|rest| rest.rfind(quote).map(|end| &rest[..end]))
        {
            return if quote == '"' {
                inner.replace("\\n", "\n")
            } else {
                inner.to_string()
            };
        }
    }

    value
        .split_once('#')
        .map_or(value, |(before, _)| before)
        .trim()
        .to_string()
}

#[cfg(test)]
mod tests {
    use crate::temp_dir::TempDir;

    use super::*;

    fn sample() -> RuntimeConfig {
        RuntimeConfig {
            server: "https://kviqi.example.com".into(),
            token: "secret-token".into(),
            runtime_id: "rtm0000001".into(),
        }
    }

    #[test]
    fn updating_the_env_file_keeps_other_lines_and_replaces_its_own() {
        let dir = TempDir::new("kviqi-config-").unwrap();
        fs::write(
            dir.path().join("env"),
            "# my keys\nANTHROPIC_API_KEY=abc\nexport CLOUD_ML_REGION=us-east5\nOLD=1\n",
        )
        .unwrap();

        update_environment_file(dir.path(), &[("CLOUD_ML_REGION", "europe-west1")], &["OLD"])
            .unwrap();

        assert_eq!(
            fs::read_to_string(dir.path().join("env")).unwrap(),
            "# my keys\nANTHROPIC_API_KEY=abc\nCLOUD_ML_REGION=\"europe-west1\"\n"
        );
        assert_eq!(
            parse_environment(&fs::read_to_string(dir.path().join("env")).unwrap()),
            [
                ("ANTHROPIC_API_KEY".to_string(), "abc".to_string()),
                ("CLOUD_ML_REGION".to_string(), "europe-west1".to_string()),
            ]
        );
    }

    #[test]
    fn saves_the_config_readable_only_by_you() {
        let dir = TempDir::new("kviqi-config-").unwrap();
        let folder = dir.path().join("nested");

        save(&folder, &sample()).unwrap();

        assert_eq!(load(&folder), Some(sample()));
        let contents = fs::read_to_string(folder.join("config.json")).unwrap();
        assert_eq!(
            contents,
            "{\n    \"server\": \"https://kviqi.example.com\",\n    \"token\": \"secret-token\",\n    \"runtimeId\": \"rtm0000001\"\n}"
        );

        #[cfg(unix)]
        {
            use std::os::unix::fs::PermissionsExt;

            let mode = fs::metadata(folder.join("config.json"))
                .unwrap()
                .permissions()
                .mode();
            assert_eq!(mode & 0o777, 0o600);
        }
    }

    #[cfg(unix)]
    #[test]
    fn tightens_an_existing_folder_and_config_file() {
        use std::os::unix::fs::PermissionsExt;

        let dir = TempDir::new("kviqi-config-").unwrap();
        let folder = dir.path().join("kviqi");
        fs::create_dir(&folder).unwrap();
        fs::set_permissions(&folder, fs::Permissions::from_mode(0o775)).unwrap();
        fs::write(
            folder.join("config.json"),
            "a much longer old config file than the new one",
        )
        .unwrap();
        fs::set_permissions(
            folder.join("config.json"),
            fs::Permissions::from_mode(0o644),
        )
        .unwrap();

        save(&folder, &sample()).unwrap();

        let mode = |path: &Path| fs::metadata(path).unwrap().permissions().mode() & 0o777;
        assert_eq!(mode(&folder), 0o700);
        assert_eq!(mode(&folder.join("config.json")), 0o600);
        assert_eq!(load(&folder), Some(sample()));
    }

    #[test]
    fn reads_a_config_saved_by_the_first_runtime() {
        let dir = TempDir::new("kviqi-config-").unwrap();
        fs::write(
            dir.path().join("config.json"),
            r#"{"server":"http://kviqi.test","token":"1|abc","runtimeId":"rtm0000002"}"#,
        )
        .unwrap();

        let config = load(dir.path()).unwrap();

        assert_eq!(config.server, "http://kviqi.test");
        assert_eq!(config.token, "1|abc");
        assert_eq!(config.runtime_id, "rtm0000002");
    }

    #[test]
    fn a_missing_or_broken_config_means_not_paired() {
        let dir = TempDir::new("kviqi-config-").unwrap();
        assert_eq!(load(dir.path()), None);

        fs::write(dir.path().join("config.json"), "not json").unwrap();
        assert_eq!(load(dir.path()), None);
    }

    #[test]
    fn never_shows_the_token_in_debug_output() {
        assert!(!format!("{:?}", sample()).contains("secret-token"));
    }

    #[test]
    fn loads_an_api_key_from_the_env_file_and_is_fine_without_one() {
        let dir = TempDir::new("kviqi-env-").unwrap();
        assert_eq!(load_environment_file(dir.path()).unwrap(), Vec::new());

        fs::write(
            dir.path().join("env"),
            "KVIQI_TEST_KEY=from-file\nPATH=/not/used\n",
        )
        .unwrap();

        assert_eq!(
            load_environment_file(dir.path()).unwrap(),
            vec![("KVIQI_TEST_KEY".into(), "from-file".into())]
        );
    }

    #[test]
    fn parses_env_files() {
        assert_eq!(
            parse_environment(
                "# comment\n\nA=1\nexport B = two \nC=\"quoted # not a comment\"\nD='single'\nE=plain # comment\nnot a line\nF=\"a\\nb\"\n"
            ),
            vec![
                ("A".into(), "1".into()),
                ("B".into(), "two".into()),
                ("C".into(), "quoted # not a comment".into()),
                ("D".into(), "single".into()),
                ("E".into(), "plain".into()),
                ("F".into(), "a\nb".into()),
            ]
        );
    }
}
