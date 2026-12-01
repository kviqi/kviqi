//! Removes secrets before anything leaves this machine.

use std::borrow::Cow;
use std::ffi::{OsStr, OsString};
use std::sync::LazyLock;

use regex::Regex;
use serde_json::{Value, json};

const REPLACEMENT: &str = "[redacted]";

/// API keys, tokens and private keys. Word boundaries and word characters are
/// ASCII-only, so a secret right after a non-ASCII letter is still found.
const SECRET_PATTERNS: [&str; 7] = [
    r"(?-u:\b)sk-[A-Za-z0-9_-]{20,}",
    r"gh[pousr]_[A-Za-z0-9]{20,}",
    r"github_pat_[A-Za-z0-9_]{20,}",
    r"xox[abprs]-[A-Za-z0-9-]{10,}",
    r"AKIA[0-9A-Z]{16}",
    r"Bearer\s+[A-Za-z0-9._~+/-]{20,}=*",
    r#"-----BEGIN [A-Z ]*PRIVATE KEY-----[^"]*?-----END [A-Z ]*PRIVATE KEY-----"#,
];

static PATTERNS: LazyLock<Vec<Regex>> = LazyLock::new(|| {
    SECRET_PATTERNS
        .iter()
        .filter_map(|pattern| Regex::new(pattern).ok())
        .collect()
});

/// Removes each of `known` wherever it appears, such as the token a run was
/// given, then anything that looks like a secret. Empty values are ignored.
/// Borrows `text` when there is nothing to remove.
pub fn redact_with<'a>(text: &'a str, known: &[String]) -> Cow<'a, str> {
    let mut redacted = Cow::Borrowed(text);

    for secret in known.iter().filter(|secret| !secret.is_empty()) {
        if redacted.contains(secret.as_str()) {
            redacted = Cow::Owned(redacted.replace(secret.as_str(), REPLACEMENT));
        }
    }

    for pattern in PATTERNS.iter() {
        let replaced = match pattern.replace_all(&redacted, REPLACEMENT) {
            Cow::Owned(replaced) => Some(replaced),
            Cow::Borrowed(_) => None,
        };
        if let Some(replaced) = replaced {
            redacted = Cow::Owned(replaced);
        }
    }

    redacted
}

/// Each secret as it is written inside a JSON string, for [`redact_payload`].
pub fn as_in_json(secrets: &[String]) -> Vec<String> {
    secrets
        .iter()
        .filter_map(|secret| serde_json::to_string(secret).ok())
        .map(|quoted| quoted[1..quoted.len() - 1].to_string())
        .collect()
}

/// Removes secrets, and each of `known_in_json` (from [`as_in_json`]), from a
/// JSON payload, in keys and values alike. The payload is redacted as JSON
/// text, so a secret is found wherever it sits.
pub fn redact_payload(payload: Value, known_in_json: &[String]) -> Value {
    redact_payload_within(payload, usize::MAX, known_in_json)
}

/// [`redact_payload`], replacing a payload whose JSON is longer than
/// `max_bytes` with `{"truncated": true}`.
pub fn redact_payload_within(payload: Value, max_bytes: usize, known_in_json: &[String]) -> Value {
    let Ok(text) = serde_json::to_string(&payload) else {
        return json!({});
    };

    match redact_with(&text, known_in_json) {
        redacted if redacted.len() > max_bytes => json!({ "truncated": true }),
        Cow::Borrowed(_) => payload,
        Cow::Owned(redacted) => serde_json::from_str(&redacted).unwrap_or_else(|_| json!({})),
    }
}

/// The first `max_chars` characters of `text`. Never cuts inside a character.
pub fn truncate_chars(text: &str, max_chars: usize) -> &str {
    match text.char_indices().nth(max_chars) {
        Some((index, _)) => &text[..index],
        None => text,
    }
}

/// The end of `text`, at most `max_bytes` long. Never cuts inside a character.
pub fn last_bytes(text: &str, max_bytes: usize) -> &str {
    &text[text.ceil_char_boundary(text.len().saturating_sub(max_bytes))..]
}

/// Whether `text` holds one of `known`, or anything that looks like a secret.
pub fn contains_secret(text: &str, known: &[String]) -> bool {
    known
        .iter()
        .any(|secret| !secret.is_empty() && text.contains(secret.as_str()))
        || PATTERNS.iter().any(|pattern| pattern.is_match(text))
}

/// Words in an environment variable's name that say it holds a secret.
const SECRET_NAME_WORDS: &[&str] = &[
    "TOKEN",
    "SECRET",
    "PASSWORD",
    "PASSWD",
    "CREDENTIALS",
    "API_KEY",
    "PRIVATE_KEY",
    "ACCESS_KEY",
];
/// Shorter values are left alone, so ordinary words are never redacted.
const MIN_SECRET_LENGTH: usize = 12;

/// Whether an environment variable's name says it holds a secret, such as
/// `GH_TOKEN` or `ANTHROPIC_API_KEY`.
fn is_secret_name(name: &OsStr) -> bool {
    let name = name.to_string_lossy().to_ascii_uppercase();
    name.ends_with("_KEY") || SECRET_NAME_WORDS.iter().any(|word| name.contains(word))
}

/// The values of the secret variables in `env`, which never leave this
/// machine in what a run reports or pushes.
pub fn secret_values(env: &[(OsString, OsString)]) -> Vec<String> {
    env.iter()
        .filter(|(name, _)| is_secret_name(name))
        .filter_map(|(_, value)| value.to_str())
        .filter(|value| value.len() >= MIN_SECRET_LENGTH)
        .map(String::from)
        .collect()
}

/// `env` without its secret variables, except those named in `keep`.
pub fn without_secrets(env: &[(OsString, OsString)], keep: &[&str]) -> Vec<(OsString, OsString)> {
    env.iter()
        .filter(|(name, _)| !is_secret_name(name) || keep.iter().any(|kept| name == kept))
        .cloned()
        .collect()
}

#[cfg(test)]
mod tests {
    use serde_json::json;

    use super::*;

    #[test]
    fn every_pattern_compiles() {
        assert_eq!(PATTERNS.len(), SECRET_PATTERNS.len());
    }

    #[test]
    fn removes_secrets_but_leaves_ordinary_words_alone() {
        assert_eq!(
            redact_with("key sk-ant-abcdefghijklmnopqrstuvwxyz", &[]),
            "key [redacted]"
        );
        assert_eq!(
            redact_with("risk-assessment-and-mitigation-plan", &[]),
            "risk-assessment-and-mitigation-plan"
        );
        assert_eq!(
            redact_payload(
                json!({
                    "first": "-----BEGIN PRIVATE KEY-----",
                    "second": "-----END PRIVATE KEY-----",
                }),
                &[]
            ),
            json!({
                "first": "-----BEGIN PRIVATE KEY-----",
                "second": "-----END PRIVATE KEY-----",
            })
        );
    }

    #[test]
    fn removes_each_kind_of_secret() {
        for secret in [
            "ghp_abcdefghijklmnopqrstuvwxyz",
            "github_pat_abcdefghijklmnopqrstuvwxyz",
            "xoxb-1234567890-abc",
            "AKIAABCDEFGHIJKLMNOP",
            "Bearer abcdefghijklmnopqrstuvwxyz==",
            "-----BEGIN RSA PRIVATE KEY-----\nabc\n-----END RSA PRIVATE KEY-----",
        ] {
            assert_eq!(redact_with(&format!("x {secret} y"), &[]), "x [redacted] y");
        }
    }

    #[test]
    fn word_boundaries_are_ascii_only() {
        assert_eq!(
            redact_with("ésk-abcdefghijklmnopqrstuvwxyz", &[]),
            "é[redacted]"
        );
        assert_eq!(
            redact_with("ask-abcdefghijklmnopqrstuvwxyz", &[]),
            "ask-abcdefghijklmnopqrstuvwxyz"
        );
    }

    #[test]
    fn redacts_a_private_key_inside_a_json_string() {
        let payload = json!({
            "message": "-----BEGIN PRIVATE KEY-----\nMIIE\n-----END PRIVATE KEY-----",
            "tool": "claude",
        });

        assert_eq!(
            redact_payload(payload, &[]),
            json!({"message": "[redacted]", "tool": "claude"})
        );
    }

    #[test]
    fn removes_known_secrets_wherever_they_appear() {
        let known = [
            "plain0token".to_string(),
            "with\"quote".to_string(),
            String::new(),
        ];

        assert_eq!(
            redact_with("a plain0token b plain0token", &known),
            "a [redacted] b [redacted]"
        );
        assert_eq!(redact_with("nothing here", &known), "nothing here");
        assert_eq!(
            redact_payload(
                json!({ "plain0token": "x with\"quote y", "n": 1 }),
                &as_in_json(&known)
            ),
            json!({ "[redacted]": "x [redacted] y", "n": 1 })
        );
    }

    #[test]
    fn keeps_the_end_without_cutting_a_character() {
        assert_eq!(last_bytes("abc", 10), "abc");
        assert_eq!(last_bytes("abcdef", 3), "def");
        assert_eq!(last_bytes("x😀y", 3), "y");
        assert_eq!(last_bytes("x😀y", 5), "😀y");
    }

    #[test]
    fn borrows_text_without_secrets() {
        assert!(matches!(redact_with("nothing here", &[]), Cow::Borrowed(_)));
    }

    #[test]
    fn replaces_a_payload_too_large_to_send() {
        let text = "x".repeat(100);

        assert_eq!(
            redact_payload_within(json!({ "text": text }), 50, &[]),
            json!({ "truncated": true })
        );
        assert_eq!(
            redact_payload_within(json!({ "text": text }), 200, &[]),
            json!({ "text": text })
        );
    }

    #[test]
    fn truncates_by_characters() {
        assert_eq!(truncate_chars("abc", 5), "abc");
        assert_eq!(truncate_chars("abc", 2), "ab");
        assert_eq!(truncate_chars("x😀y", 2), "x😀");
    }

    #[test]
    fn finds_secret_variables_by_name_and_keeps_only_those_asked_for() {
        let env: Vec<(OsString, OsString)> = [
            ("GH_TOKEN", "gho_0123456789abcdef"),
            ("OPENAI_API_KEY", "sk-0123456789abcdef"),
            ("GOOGLE_CREDENTIALS_JSON", "{\"private_key\":\"...\"}"),
            ("AWS_SECRET_ACCESS_KEY", "short"),
            ("PATH", "/usr/bin:/bin"),
            ("KEYBOARD_LAYOUT", "dk-nodeadkeys"),
        ]
        .iter()
        .map(|(name, value)| ((*name).into(), (*value).into()))
        .collect();

        assert_eq!(
            secret_values(&env),
            [
                "gho_0123456789abcdef",
                "sk-0123456789abcdef",
                "{\"private_key\":\"...\"}"
            ]
        );
        let kept: Vec<_> = without_secrets(&env, &["OPENAI_API_KEY"])
            .into_iter()
            .map(|(name, _)| name)
            .collect();
        assert_eq!(kept, ["OPENAI_API_KEY", "PATH", "KEYBOARD_LAYOUT"]);
        assert!(contains_secret(
            "token: gho_0123456789abcdef",
            &secret_values(&env)
        ));
        assert!(!contains_secret("all good", &secret_values(&env)));
    }
}
