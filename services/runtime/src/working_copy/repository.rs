//! What a coding run's manifest says about its repository, checked before any
//! of it reaches `git`, `gh` or a file path.

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::Value;

use crate::types::as_text;

/// The prefix of every branch kviqi works on.
const BRANCH_PREFIX: &str = "kviqi/";
const MAX_TITLE_CHARS: usize = 200;

/// A run's repository and task, checked. Coding and review runs share it.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct RepositoryRef {
    /// `owner/repo`, checked by [`is_plain_name`].
    pub name: String,
    pub clone_url: String,
    pub task_id: String,
}

impl RepositoryRef {
    /// The repository in a run's `context`, and its JSON for the rest.
    /// `Ok(None)` when the run has none. An error says what is wrong with it.
    pub(super) fn from_context(context: Option<&Value>) -> Result<Option<(Self, &Value)>, String> {
        let Some(repository) = context
            .and_then(|context| context.get("repository"))
            .filter(|repository| !repository.is_null())
        else {
            return Ok(None);
        };

        let task = context.and_then(|context| context.get("task"));
        let task_id = as_text(task.and_then(|task| task.get("public_id")));
        if !is_plain_id(task_id) {
            return Err("The task's id is not one kviqi can use.".into());
        }

        let name = as_text(repository.get("name"));
        if !is_plain_name(name) {
            return Err(format!(
                "The repository name \"{name}\" is not an owner/repo name kviqi can use."
            ));
        }

        let clone_url = as_text(repository.get("clone_url"));
        if !is_plain_clone_url(clone_url) {
            return Err(format!(
                "The clone URL of {name} must start with https:// and have no spaces."
            ));
        }

        let checked = Self {
            name: name.into(),
            clone_url: clone_url.into(),
            task_id: task_id.into(),
        };
        Ok(Some((checked, repository)))
    }

    /// The name of this repository's folders, as [`RepositorySpec::folder_name`].
    pub fn folder_name(&self) -> String {
        folder_name(&self.name)
    }
}

/// A coding run's repository, branch and commands.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct RepositorySpec {
    /// `owner/repo`, checked by [`is_plain_name`].
    pub name: String,
    pub clone_url: String,
    pub default_branch: String,
    /// `kviqi/<task public id>`.
    pub branch: String,
    pub task_id: String,
    pub task_title: String,
    pub setup_commands: Vec<String>,
    /// The test commands `claude` may run, exactly as written.
    pub test_commands: Vec<String>,
    /// Test commands left out, because they would change the meaning of `--allowedTools`.
    pub skipped_test_commands: Vec<String>,
}

impl RepositorySpec {
    /// The repository of a coding agent's run. `Ok(None)` when the run has
    /// no repository. An error says what is wrong with it.
    pub fn from_manifest(manifest: &RunManifestData) -> Result<Option<Self>, String> {
        let context = manifest.context.as_ref();
        let Some((
            RepositoryRef {
                name,
                clone_url,
                task_id,
            },
            repository,
        )) = RepositoryRef::from_context(context)?
        else {
            return Ok(None);
        };

        let default_branch = default_branch_of(repository, &name)?;
        let branch = task_branch(context.and_then(|context| context.get("branch")))?;

        let task = context.and_then(|context| context.get("task"));
        let title: String = as_text(task.and_then(|task| task.get("title")))
            .split_whitespace()
            .collect::<Vec<_>>()
            .join(" ")
            .chars()
            .take(MAX_TITLE_CHARS)
            .collect();
        let (test_commands, skipped_test_commands) = commands(repository.get("test_commands"))
            .into_iter()
            .partition(|command| is_allowable_command(command));

        Ok(Some(Self {
            task_title: if title.is_empty() {
                format!("Work on {task_id}")
            } else {
                title
            },
            name,
            clone_url,
            default_branch,
            branch,
            task_id,
            setup_commands: commands(repository.get("setup_commands")),
            test_commands,
            skipped_test_commands,
        }))
    }

    /// The name of this repository's folders: `owner__repo`, in lowercase,
    /// as GitHub's names ignore case. Owners have no underscores, so two
    /// repositories never share one.
    pub fn folder_name(&self) -> String {
        folder_name(&self.name)
    }
}

/// The `default_branch` of the repository `name`'s JSON, checked by [`is_plain_branch`].
pub(super) fn default_branch_of(repository: &Value, name: &str) -> Result<String, String> {
    let default_branch = as_text(repository.get("default_branch"));
    if !is_plain_branch(default_branch) {
        return Err(format!(
            "The default branch \"{default_branch}\" of {name} is not a branch name kviqi can use."
        ));
    }

    Ok(default_branch.into())
}

/// A task's branch: a plain branch name that starts with `kviqi/`.
pub(super) fn task_branch(branch: Option<&Value>) -> Result<String, String> {
    let branch = as_text(branch);
    if !branch.starts_with(BRANCH_PREFIX) || !is_plain_branch(branch) {
        return Err(format!(
            "The branch \"{branch}\" is not a kviqi/ branch kviqi can use."
        ));
    }

    Ok(branch.into())
}

/// The name of the folders of the repository `owner/repo`: `owner__repo`, in lowercase.
fn folder_name(name: &str) -> String {
    name.replacen('/', "__", 1).to_lowercase()
}

/// The non-empty commands in a list, trimmed.
fn commands(value: Option<&Value>) -> Vec<String> {
    let Some(Value::Array(commands)) = value else {
        return Vec::new();
    };

    commands
        .iter()
        .filter_map(Value::as_str)
        .map(str::trim)
        .filter(|command| !command.is_empty())
        .map(String::from)
        .collect()
}

/// `owner/repo`, as GitHub allows them: an owner of letters, digits and
/// hyphens, and a repository of letters, digits, `.`, `_` and `-`.
fn is_plain_name(name: &str) -> bool {
    let Some((owner, repo)) = name.split_once('/') else {
        return false;
    };
    let owner_ok = !owner.is_empty()
        && owner.len() <= 39
        && !owner.starts_with('-')
        && owner
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || byte == b'-');
    let repo_ok = !repo.is_empty()
        && repo.len() <= 100
        && !repo.starts_with(['.', '-'])
        && repo
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || b"._-".contains(&byte));

    owner_ok && repo_ok
}

/// A task's public id: letters, digits, `_` and `-`, safe as a folder and in a branch.
fn is_plain_id(id: &str) -> bool {
    !id.is_empty()
        && id.len() <= 64
        && !id.starts_with('-')
        && id
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || b"_-".contains(&byte))
}

/// A branch name `git` accepts, that cannot pass for an option or a range.
pub(super) fn is_plain_branch(branch: &str) -> bool {
    !branch.is_empty()
        && branch.len() <= 200
        && !branch.starts_with(['-', '/', '.'])
        && !branch.ends_with(['/', '.'])
        && !branch.ends_with(".lock")
        && !branch.contains("..")
        && !branch.contains("//")
        && !branch.contains("/.")
        && branch
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || b"._/-".contains(&byte))
}

/// An `https://` URL with no spaces, quotes or control characters. In tests,
/// a `file://` URL too, for a local repository.
fn is_plain_clone_url(url: &str) -> bool {
    let allowed_scheme = url.starts_with("https://") || (cfg!(test) && url.starts_with("file:///"));
    allowed_scheme
        && url
            .bytes()
            .all(|byte| byte.is_ascii_graphic() && !b"\"'\\`".contains(&byte))
}

/// A test command that can go in `--allowedTools` as `Bash(<command>)`: no
/// commas or brackets, which would end it early, no `*`, which would make it
/// match other commands, and no control characters.
fn is_allowable_command(command: &str) -> bool {
    !command
        .chars()
        .any(|char| char.is_control() || ",()*".contains(char))
}

#[cfg(test)]
mod tests {
    use serde_json::json;

    use super::*;

    fn manifest(kind: &str, repository: Value, branch: &str) -> RunManifestData {
        RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Do it".into(),
            agent: json!({ "tool": "claude", "kind": kind }),
            context: Some(json!({
                "task": { "public_id": "tsk0000001", "title": "  Fix\nthe login " },
                "repository": repository,
                "branch": branch,
            })),
            gateway: None,
            skills: None,
            github: None,
        }
    }

    fn repository() -> Value {
        json!({
            "public_id": "rep0000001",
            "name": "acme/web-app",
            "clone_url": "https://github.com/acme/web-app.git",
            "default_branch": "main",
            "setup_commands": ["npm ci", " ", 3],
            "test_commands": ["npm test", "pytest -k a,b", "make test*"],
        })
    }

    fn spec_of(repository: Value, branch: &str) -> Result<Option<RepositorySpec>, String> {
        RepositorySpec::from_manifest(&manifest("coding", repository, branch))
    }

    #[test]
    fn reads_a_coding_runs_repository() {
        let spec = spec_of(repository(), "kviqi/tsk0000001").unwrap().unwrap();

        assert_eq!(spec.name, "acme/web-app");
        assert_eq!(spec.folder_name(), "acme__web-app");
        assert_eq!(spec.branch, "kviqi/tsk0000001");
        assert_eq!(spec.task_title, "Fix the login");
        assert_eq!(spec.setup_commands, ["npm ci"]);
        assert_eq!(spec.test_commands, ["npm test"]);
        assert_eq!(spec.skipped_test_commands, ["pytest -k a,b", "make test*"]);
    }

    #[test]
    fn its_folders_are_named_in_lowercase() {
        let mut repository = repository();
        repository["name"] = json!("Acme/Web-App");

        let spec = spec_of(repository, "kviqi/tsk0000001").unwrap().unwrap();

        assert_eq!(spec.name, "Acme/Web-App");
        assert_eq!(spec.folder_name(), "acme__web-app");
    }

    #[test]
    fn runs_without_a_repository_have_none() {
        let mut without = manifest("coding", repository(), "kviqi/tsk0000001");
        without
            .context
            .as_mut()
            .unwrap()
            .as_object_mut()
            .unwrap()
            .remove("repository");
        assert_eq!(RepositorySpec::from_manifest(&without), Ok(None));
        assert_eq!(spec_of(Value::Null, "kviqi/tsk0000001"), Ok(None));
    }

    #[test]
    fn rejects_names_urls_and_branches_that_are_not_plain() {
        for name in [
            "acme",
            "acme/",
            "/web",
            "-acme/web",
            "acme/.git",
            "acme/../x",
            "a_b/web",
            "acme/web/more",
            "acme/web app",
        ] {
            let mut repository = repository();
            repository["name"] = json!(name);
            assert!(spec_of(repository, "kviqi/tsk0000001").is_err(), "{name}");
        }

        for url in [
            "ext::sh -c touch% /tmp/x",
            "-uhttps://github.com/a/b",
            "http://github.com/a/b",
            "https://github.com/a/b c",
            "/home/me/repo",
        ] {
            let mut repository = repository();
            repository["clone_url"] = json!(url);
            assert!(spec_of(repository, "kviqi/tsk0000001").is_err(), "{url}");
        }

        for default_branch in ["", "-main", "main..dev", "a b", "main.lock"] {
            let mut repository = repository();
            repository["default_branch"] = json!(default_branch);
            assert!(
                spec_of(repository, "kviqi/tsk0000001").is_err(),
                "{default_branch}"
            );
        }

        for branch in [
            "main",
            "kviqi/",
            "kviqi/../main",
            "kviqi/a b",
            "kviqi/x;rm",
            "kviqi/x.lock",
        ] {
            assert!(spec_of(repository(), branch).is_err(), "{branch}");
        }

        let mut bad_task = manifest("coding", repository(), "kviqi/tsk0000001");
        bad_task.context.as_mut().unwrap()["task"]["public_id"] = json!("../x");
        assert!(RepositorySpec::from_manifest(&bad_task).is_err());
    }

    #[test]
    fn an_untitled_task_gets_a_title_from_its_id() {
        let mut untitled = manifest("coding", repository(), "kviqi/tsk0000001");
        untitled.context.as_mut().unwrap()["task"]["title"] = json!("");

        let spec = RepositorySpec::from_manifest(&untitled).unwrap().unwrap();

        assert_eq!(spec.task_title, "Work on tsk0000001");
    }
}
