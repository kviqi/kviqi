//! The kviqi tool gateway: an MCP server on the kviqi server that lets a run's
//! tool read the task and post comments while the run lasts. Each tool reaches
//! it through settings in the run's private folder, which hold the run's
//! token and are removed with the folder. `claude`'s MCP config is written here.

use std::io;
use std::path::Path;

use kviqi_api::generated::agent_runtime::RunGatewayData;
use serde_json::{Value, json};

use super::prompt::PromptTools;
use crate::private_fs::{create_private_dir, write_private_file};

/// The MCP server's name, which `claude` puts in each tool's name.
pub const SERVER_NAME: &str = "kviqi";
/// The MCP config file's name in the run's folder.
pub const CONFIG_FILE: &str = "kviqi-mcp.json";
/// The tool that posts a comment on the task.
pub const ADD_COMMENT_TOOL: &str = "add_task_comment";

/// What `claude` needs to use the gateway.
#[derive(Debug, PartialEq, Eq)]
pub struct GatewayAccess {
    /// The MCP config file. It holds the token, so it is never shown.
    pub config_path: String,
    /// The granted tools, as `claude` names them: `mcp__kviqi__<tool>`.
    pub allowed_tools: Vec<String>,
    pub can_comment: bool,
    pub prompt_tools: PromptTools,
}

/// Where the run's gateway is and what it may use: the server this runtime is
/// paired with, the run's token and its granted tools.
#[derive(Debug, PartialEq, Eq)]
pub struct GatewayEndpoint {
    pub url: String,
    pub token: String,
    pub tools: Vec<String>,
}

impl GatewayEndpoint {
    /// The `Authorization` header's value, with the run's token.
    pub fn authorization(&self) -> String {
        format!("Bearer {}", self.token)
    }

    /// The granted tools as `claude` and Qwen Code name them: `mcp__kviqi__<tool>`.
    pub fn qualified_tools(&self) -> impl Iterator<Item = String> + '_ {
        self.tools
            .iter()
            .map(|tool| format!("mcp__{SERVER_NAME}__{tool}"))
    }

    pub fn can_comment(&self) -> bool {
        self.tools.iter().any(|tool| tool == ADD_COMMENT_TOOL)
    }
}

/// The gateway on `server`, the server this runtime is paired with: the
/// manifest never decides the host. `None` when there is no gateway, no
/// server, no token, no tool with a plain name, or a path that is not plain.
pub fn endpoint(server: Option<&str>, gateway: Option<&RunGatewayData>) -> Option<GatewayEndpoint> {
    let (Some(server), Some(gateway)) = (server, gateway) else {
        return None;
    };
    let tools: Vec<String> = gateway
        .tools
        .iter()
        .filter(|tool| is_plain_name(tool))
        .cloned()
        .collect();
    if tools.is_empty() || gateway.token.is_empty() || !is_plain_path(&gateway.path) {
        return None;
    }

    Some(GatewayEndpoint {
        url: format!("{}{}", server.trim_end_matches('/'), gateway.path),
        token: gateway.token.clone(),
        tools,
    })
}

/// Writes `claude`'s MCP config into `dir`, readable only by you, when the run
/// has a gateway (see [`endpoint`]).
pub fn prepare(
    server: Option<&str>,
    gateway: Option<&RunGatewayData>,
    dir: &Path,
) -> io::Result<Option<GatewayAccess>> {
    let config_path = dir.join(CONFIG_FILE);
    let (Some(endpoint), Some(config_path)) = (endpoint(server, gateway), config_path.to_str())
    else {
        return Ok(None);
    };

    let config = json!({
        "mcpServers": {
            SERVER_NAME: {
                "type": "http",
                "url": endpoint.url,
                "headers": { "Authorization": endpoint.authorization() },
            },
        },
    });
    write_private_file(Path::new(config_path), config.to_string().as_bytes())?;

    Ok(Some(GatewayAccess {
        config_path: config_path.to_string(),
        allowed_tools: endpoint.qualified_tools().collect(),
        can_comment: endpoint.can_comment(),
        prompt_tools: PromptTools::from(&endpoint),
    }))
}

/// A tool name that cannot change the meaning of `--allowedTools`.
fn is_plain_name(tool: &str) -> bool {
    !tool.is_empty()
        && tool
            .bytes()
            .all(|byte| byte.is_ascii_lowercase() || byte.is_ascii_digit() || byte == b'_')
}

/// A path on the server, such as `/mcp/agents`, that cannot change the host.
fn is_plain_path(path: &str) -> bool {
    path.starts_with('/')
        && !path.starts_with("//")
        && path
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || b"/_-.".contains(&byte))
}

/// Writes `server` as the kviqi entry of an `mcpServers` file at `path`, for a
/// tool that reads its MCP servers from a file in its folder. The file holds
/// the run's token, so its folder and the file are private.
pub fn write_mcp_servers(path: &Path, server: Value) -> io::Result<()> {
    if let Some(folder) = path.parent() {
        create_private_dir(folder, true)?;
    }
    let servers = json!({ "mcpServers": { SERVER_NAME: server } });
    write_private_file(path, servers.to_string().as_bytes())
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::temp_dir::TempDir;

    fn gateway(path: &str, tools: &[&str]) -> RunGatewayData {
        RunGatewayData {
            path: path.into(),
            token: "t".repeat(64),
            tools: tools.iter().map(|tool| tool.to_string()).collect(),
        }
    }

    #[test]
    fn grants_only_plain_tool_names_on_a_plain_path() {
        let dir = TempDir::new("kviqi-gateway-test-").unwrap();
        let prepare = |server, gateway| prepare(server, Some(&gateway), dir.path()).unwrap();

        let access = prepare(
            Some("https://kviqi.example.com/"),
            gateway(
                "/mcp/agents",
                &["get_task", "Bash,Edit", "add_task_comment"],
            ),
        )
        .unwrap();
        assert_eq!(
            access.allowed_tools,
            ["mcp__kviqi__get_task", "mcp__kviqi__add_task_comment"]
        );
        assert!(access.can_comment);

        assert_eq!(prepare(None, gateway("/mcp/agents", &["get_task"])), None);
        assert_eq!(
            prepare(
                Some("https://kviqi.example.com"),
                gateway("/mcp/agents", &[])
            ),
            None
        );
        for path in [
            "@evil.example.com/mcp",
            "//evil.example.com/mcp",
            "/mcp?x=1",
            "",
        ] {
            assert_eq!(
                prepare(
                    Some("https://kviqi.example.com"),
                    gateway(path, &["get_task"])
                ),
                None,
                "{path}"
            );
        }
    }
}
