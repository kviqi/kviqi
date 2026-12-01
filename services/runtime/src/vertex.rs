//! Google Cloud Vertex AI as the place Claude Code and Gemini CLI get their
//! model. It is a setting of the machine: `kviqi setup --vertex` writes the
//! variables both tools read to kviqi's `env` file, and the machine's Google
//! credentials (a VM's service account, or `gcloud auth application-default
//! login`) pay for and govern the calls.

use std::ffi::OsString;

/// The provider name the server shows for a tool that uses Vertex AI.
pub const PROVIDER: &str = "vertex";

/// The region used when none is given. Some models are only in some regions,
/// such as `europe-west1`.
pub const DEFAULT_REGION: &str = "global";
/// The Google credentials file both tools read on a machine that isn't a
/// Google Cloud VM. Its name makes it look like a secret, so tools keep it.
pub const GOOGLE_CREDENTIALS: &str = "GOOGLE_APPLICATION_CREDENTIALS";

/// Every variable [`settings`] writes, so turning Vertex off removes them all.
pub fn variables() -> [&'static str; 6] {
    settings("", "").map(|(key, _)| key)
}

/// A project or region `kviqi setup --vertex` accepts: lowercase letters,
/// digits and dashes, so it can't break the `env` file.
pub fn parse_name(value: &str) -> Result<String, String> {
    if !value.is_empty()
        && value
            .bytes()
            .all(|byte| byte.is_ascii_lowercase() || byte.is_ascii_digit() || byte == b'-')
    {
        Ok(value.to_string())
    } else {
        Err("use only lowercase letters, digits and dashes".into())
    }
}

/// The variables that send Claude Code and Gemini CLI to Vertex AI in `project`.
pub fn settings<'a>(project: &'a str, region: &'a str) -> [(&'static str, &'a str); 6] {
    [
        ("CLAUDE_CODE_USE_VERTEX", "1"),
        ("ANTHROPIC_VERTEX_PROJECT_ID", project),
        ("CLOUD_ML_REGION", region),
        ("GOOGLE_GENAI_USE_VERTEXAI", "true"),
        ("GOOGLE_CLOUD_PROJECT", project),
        ("GOOGLE_CLOUD_LOCATION", region),
    ]
}

/// The value of the variable `key` in `env`. The last one wins, as when the
/// env file is added after the process's own.
pub fn last_value<'a>(env: &'a [(OsString, OsString)], key: &str) -> Option<&'a str> {
    env.iter()
        .rev()
        .find(|(name, _)| name == key)
        .and_then(|(_, value)| value.to_str())
}

/// The provider `tool` uses with this environment: `vertex`, or `None` for
/// the tool's own login or key.
pub fn provider_for(tool: &str, env: &[(OsString, OsString)]) -> Option<&'static str> {
    let switch = match tool {
        "claude" => "CLAUDE_CODE_USE_VERTEX",
        "gemini" => "GOOGLE_GENAI_USE_VERTEXAI",
        _ => return None,
    };

    last_value(env, switch)
        .filter(|value| matches!(value.trim().to_ascii_lowercase().as_str(), "1" | "true"))
        .map(|_| PROVIDER)
}

#[cfg(test)]
mod tests {
    use super::*;

    fn env(pairs: &[(&str, &str)]) -> Vec<(OsString, OsString)> {
        pairs
            .iter()
            .map(|(key, value)| ((*key).into(), (*value).into()))
            .collect()
    }

    #[test]
    fn each_tool_uses_vertex_only_when_its_own_switch_is_on() {
        let both = env(&settings("acme-ai", "europe-west1"));

        assert_eq!(provider_for("claude", &both), Some("vertex"));
        assert_eq!(provider_for("gemini", &both), Some("vertex"));
        assert_eq!(provider_for("pretend", &both), None);
        assert_eq!(
            provider_for("claude", &env(&[("GOOGLE_GENAI_USE_VERTEXAI", "true")])),
            None
        );
        assert_eq!(
            provider_for("claude", &env(&[("CLAUDE_CODE_USE_VERTEX", "0")])),
            None
        );
    }

    #[test]
    fn accepts_only_plain_project_and_region_names() {
        assert_eq!(parse_name("acme-ai-2"), Ok("acme-ai-2".into()));
        assert!(parse_name("").is_err());
        assert!(parse_name("Acme").is_err());
        assert!(parse_name("acme\nEVIL=1").is_err());
    }

    #[test]
    fn a_later_value_wins() {
        let env = env(&[
            ("CLAUDE_CODE_USE_VERTEX", "1"),
            ("CLAUDE_CODE_USE_VERTEX", "0"),
        ]);

        assert_eq!(provider_for("claude", &env), None);
    }
}
