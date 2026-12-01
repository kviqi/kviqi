//! What `claude` has, may use without asking, and may spend in each
//! [`Workspace`].
//!
//! In a worktree, its file tools are allowed only under the worktree's real
//! path: `Read(//<path>/**)` and, for coding, `Edit(//<path>/**)`. Claude
//! Code checks Glob and Grep against `Read` rules and Write against `Edit`
//! rules, and allows a path through a symlink only when the link's target
//! matches too. Anything else would need a prompt, which nobody answers.

use crate::adapters::tool::SkillPlugin;
use crate::adapters::workspace::{Root, Workspace, coding_commands, read_only_commands};

const MAX_BUDGET_USD: &str = "2";
const CODING_MAX_BUDGET_USD: &str = "5";
const READ_ONLY_MAX_BUDGET_USD: &str = "3";
/// The built-in tools a general run has, and may use without asking.
const WEB_TOOLS: &[&str] = &["WebSearch", "WebFetch"];
/// The built-in tools a coding run has. `Agent` gives it subagents, which
/// have only its tools and permissions and spend from its budget.
const CODING_TOOLS: &[&str] = &["Read", "Edit", "Write", "Glob", "Grep", "Bash", "Agent"];
/// The built-in tools a run in a read-only checkout has. It has no Edit or Write.
const READ_ONLY_TOOLS: &[&str] = &["Read", "Glob", "Grep", "Bash"];

/// What a run's `claude` has and may use without asking, and what it may spend.
pub struct Profile {
    pub tools: Vec<&'static str>,
    pub allowed_tools: Vec<String>,
    pub max_budget_usd: &'static str,
}

impl Profile {
    /// With `skills`, the run may also use those skills and read their files,
    /// but none of Claude Code's own. A run without file tools gets `Read`,
    /// which its rules allow only in the skills' folders.
    pub fn new(workspace: Workspace<'_>, skills: &[SkillPlugin]) -> Self {
        let mut profile = Self::for_workspace(workspace);
        for plugin in skills {
            profile.allow("Skill", format!("Skill({}:*)", plugin.name));
            profile.allow("Read", rule(&plugin.root, "Read"));
        }
        profile
    }

    /// Allows `rule`, and gives the run `tool` so the rule can apply.
    fn allow(&mut self, tool: &'static str, rule: String) {
        if !self.tools.contains(&tool) {
            self.tools.push(tool);
        }
        self.allowed_tools.push(rule);
    }

    fn for_workspace(workspace: Workspace<'_>) -> Self {
        match workspace {
            Workspace::Coding { spec, root } => Self {
                tools: CODING_TOOLS.to_vec(),
                allowed_tools: [rule(root, "Read"), rule(root, "Edit")]
                    .into_iter()
                    .chain(bash(coding_commands(spec)))
                    .collect(),
                max_budget_usd: CODING_MAX_BUDGET_USD,
            },
            Workspace::ReadOnly { base, root, .. } => Self {
                tools: READ_ONLY_TOOLS.to_vec(),
                allowed_tools: std::iter::once(rule(root, "Read"))
                    .chain(bash(read_only_commands(base).iter().map(String::as_str)))
                    .collect(),
                max_budget_usd: READ_ONLY_MAX_BUDGET_USD,
            },
            Workspace::Empty { web: true } => Self {
                tools: WEB_TOOLS.to_vec(),
                allowed_tools: WEB_TOOLS.iter().map(ToString::to_string).collect(),
                max_budget_usd: MAX_BUDGET_USD,
            },
            Workspace::Empty { web: false } => Self {
                tools: Vec::new(),
                allowed_tools: Vec::new(),
                max_budget_usd: MAX_BUDGET_USD,
            },
        }
    }
}

/// The permission rule for `tool` on everything under `root`. `//` starts an
/// absolute path.
fn rule(root: &Root, tool: &str) -> String {
    format!("{tool}(/{}/**)", root.as_str())
}

/// `Bash(<command>)` for each command, allowing exactly that command.
fn bash<'a>(commands: impl Iterator<Item = &'a str>) -> impl Iterator<Item = String> {
    commands.map(|command| format!("Bash({command})"))
}

#[cfg(all(test, unix))]
mod tests {
    use std::fs;

    use super::*;
    use crate::temp_dir::TempDir;

    #[test]
    fn a_rule_covers_everything_under_the_real_path() {
        let folder = TempDir::new("kviqi-root-").unwrap();
        let root = Root::of(folder.path()).unwrap();

        assert_eq!(
            rule(&root, "Read"),
            format!(
                "Read(/{}/**)",
                fs::canonicalize(folder.path()).unwrap().display()
            )
        );
    }
}
