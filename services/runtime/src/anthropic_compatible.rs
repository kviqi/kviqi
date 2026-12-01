//! Claude Code pointed at another company's Anthropic-compatible API, such
//! as DeepSeek's or Alibaba's Qwen, through `ANTHROPIC_BASE_URL` in kviqi's
//! `env` file. The runtime reports which one, so the machine picker can say
//! "Claude Code via DeepSeek", or "via another API".
//!
//! kviqi doesn't run agents on some APIs. A run on one of them fails, and
//! says so (see [`refusal`]).

use std::ffi::OsString;

use crate::vertex::last_value;

/// Each provider's id, and the domains its Anthropic-compatible API is on,
/// with their subdomains.
const PROVIDERS: &[(&str, &[&str])] = &[
    ("deepseek", &["api.deepseek.com"]),
    ("qwen", &["aliyuncs.com", "qwencloudapi.com"]),
];
/// Claude Code on an API kviqi doesn't know, such as a proxy.
const CUSTOM: &str = "custom";
/// APIs kviqi doesn't run agents on, and what a run on one says.
const REFUSED: &[(&[&str], &str)] = &[
    (
        &["api.z.ai", "open.bigmodel.cn"],
        "kviqi doesn't run agents on Z.ai's GLM API.",
    ),
    (
        &[
            "coding.dashscope.aliyuncs.com",
            "coding-intl.dashscope.aliyuncs.com",
        ],
        "kviqi doesn't run agents on Alibaba's Coding Plan. Use a pay-as-you-go Model Studio key and its address instead.",
    ),
];

/// The provider Claude Code's `ANTHROPIC_BASE_URL` points at: one kviqi
/// knows, or `custom` for any other.
pub fn provider_for(tool: &str, env: &[(OsString, OsString)]) -> Option<&'static str> {
    if tool != "claude" {
        return None;
    }
    let url = last_value(env, "ANTHROPIC_BASE_URL").filter(|url| !url.trim().is_empty())?;
    let Some(host) = host_of(url) else {
        return Some(CUSTOM);
    };

    Some(
        PROVIDERS
            .iter()
            .find(|(_, domains)| domains.iter().any(|domain| is_on(&host, domain)))
            .map_or(CUSTOM, |(id, _)| *id),
    )
}

/// Why a run may not use the API that one of `variables` in `env` points
/// at, such as `ANTHROPIC_BASE_URL`: one kviqi doesn't run agents on.
pub fn refusal(env: &[(OsString, OsString)], variables: &[&str]) -> Option<&'static str> {
    variables
        .iter()
        .filter_map(|variable| host_of(last_value(env, variable)?))
        .find_map(|host| {
            REFUSED
                .iter()
                .find(|(domains, _)| domains.iter().any(|domain| is_on(&host, domain)))
                .map(|(_, reason)| *reason)
        })
}

/// Whether `host` is `domain` or one of its subdomains.
fn is_on(host: &str, domain: &str) -> bool {
    host.strip_suffix(domain)
        .is_some_and(|rest| rest.is_empty() || rest.ends_with('.'))
}

/// The host of an `https://` URL, in lower case.
fn host_of(url: &str) -> Option<String> {
    let rest = url.trim().strip_prefix("https://")?;
    let authority = rest.split(['/', '?', '#']).next()?;
    let host = authority.rsplit('@').next()?.split(':').next()?;
    Some(host.to_ascii_lowercase()).filter(|host| !host.is_empty())
}

#[cfg(test)]
mod tests {
    use super::*;

    fn base_url(url: &str) -> Vec<(OsString, OsString)> {
        vec![("ANTHROPIC_BASE_URL".into(), url.into())]
    }

    #[test]
    fn names_the_provider_claude_code_is_pointed_at() {
        for (url, provider) in [
            ("https://api.deepseek.com/anthropic", Some("deepseek")),
            ("https://api.z.ai/api/anthropic", Some("custom")),
            (
                "https://coding.dashscope.aliyuncs.com/apps/anthropic",
                Some("qwen"),
            ),
            (
                "https://dashscope.aliyuncs.com/apps/anthropic",
                Some("qwen"),
            ),
            ("https://API.DeepSeek.com:443/anthropic", Some("deepseek")),
            (
                "https://api.deepseek.com.evil.example/anthropic",
                Some("custom"),
            ),
            ("https://evilaliyuncs.com/anthropic", Some("custom")),
            ("http://api.deepseek.com/anthropic", Some("custom")),
            ("https://proxy.example.com", Some("custom")),
        ] {
            assert_eq!(provider_for("claude", &base_url(url)), provider, "{url}");
        }
        assert_eq!(
            provider_for("gemini", &base_url("https://api.deepseek.com/anthropic")),
            None
        );
        assert_eq!(provider_for("claude", &[]), None);
        assert_eq!(provider_for("claude", &base_url("")), None);
    }

    #[test]
    fn refuses_the_apis_kviqi_does_not_run_agents_on() {
        let refused = |url: &str| refusal(&base_url(url), &["ANTHROPIC_BASE_URL"]);

        assert!(
            refused("https://api.z.ai/api/anthropic")
                .unwrap()
                .contains("Z.ai")
        );
        assert!(refused("https://open.bigmodel.cn/api/anthropic").is_some());
        assert!(
            refused("https://coding-intl.dashscope.aliyuncs.com/apps/anthropic")
                .unwrap()
                .contains("Coding Plan")
        );
        assert_eq!(
            refused("https://dashscope.aliyuncs.com/apps/anthropic"),
            None
        );
        assert_eq!(refused("https://api.deepseek.com/anthropic"), None);
        assert_eq!(
            refusal(
                &base_url("https://api.z.ai/api/anthropic"),
                &["OPENAI_BASE_URL"]
            ),
            None
        );
    }
}
