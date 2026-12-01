//! The arguments for `claude`.

use kviqi_api::generated::agent_runtime::RunManifestData;

use super::permissions::Profile;
use crate::adapters::gateway::GatewayAccess;
use crate::adapters::prompt::{PromptTools, build_system_prompt};
use crate::adapters::tool::SkillPlugin;
use crate::adapters::workspace::{Commands, Workspace};
use crate::types::as_text;

/// Restricted mode ignores your settings files. An API key takes over from your
/// subscription login when one is set, and bare mode then also skips your CLAUDE.md.
/// With `gateway`, the kviqi MCP server is the only one, and only its granted
/// tools are allowed. In a coding run's worktree, `claude` may edit files,
/// look at its changes and run the repository's test commands. In a review
/// run's checkout, it may only read files and the pull request's changes.
/// With `skills`, it may use those skills, by the skill tool, and read
/// them: only those, never Claude Code's own skills.
pub fn build_arguments(
    manifest: &RunManifestData,
    has_api_key: bool,
    gateway: Option<&GatewayAccess>,
    workspace: Workspace<'_>,
    skills: &[SkillPlugin],
) -> Vec<String> {
    let model = as_text(manifest.agent.get("model"));
    let Profile {
        tools,
        mut allowed_tools,
        max_budget_usd,
    } = Profile::new(workspace, skills);
    allowed_tools.extend(
        gateway
            .iter()
            .flat_map(|gateway| gateway.allowed_tools.iter().cloned()),
    );

    let mut arguments = vec![
        "--print".to_string(),
        "--output-format=json".into(),
        format!("--tools={}", tools.join(",")),
    ];
    if !allowed_tools.is_empty() {
        arguments.push(format!("--allowedTools={}", allowed_tools.join(",")));
    }
    arguments.push("--restricted".into());
    for plugin in skills {
        arguments.push(format!("--plugin-dir={}", plugin.root.as_str()));
        arguments.push(format!("--add-dir={}", plugin.root.as_str()));
    }
    if let Some(gateway) = gateway {
        arguments.push(format!("--mcp-config={}", gateway.config_path));
    }
    arguments.extend([
        "--strict-mcp-config".into(),
        "--no-session-persistence".into(),
        "--permission-prompts=none".into(),
        format!("--max-budget-usd={max_budget_usd}"),
        format!(
            "--append-system-prompt={}",
            build_system_prompt(
                manifest,
                gateway.map(|gateway| PromptTools {
                    can_comment: gateway.can_comment
                }),
                workspace,
                Commands::Exact,
            )
        ),
    ]);
    if has_api_key {
        arguments.push("--bare".into());
    }
    if !model.is_empty() {
        arguments.push(format!("--model={model}"));
    }

    arguments
}
