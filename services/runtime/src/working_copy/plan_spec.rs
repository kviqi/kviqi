//! What a coding agent's planning run's manifest says about its repository and
//! task branch, checked before any of it reaches `git` or a file path.

use kviqi_api::generated::agent_runtime::RunManifestData;

use super::repository::{RepositoryRef, default_branch_of, task_branch};

/// The repository a planning run reads, and the branch it reads it on.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct PlanSpec {
    pub repository: RepositoryRef,
    pub default_branch: String,
    /// `kviqi/<task public id>`: the task's branch, which GitHub may not have yet.
    pub branch: String,
}

impl PlanSpec {
    /// The repository of a coding agent's planning run: one whose context has
    /// `plan` in place of `branch`. `Ok(None)` when the run has no plan or no
    /// repository. An error says what is wrong with it.
    pub fn from_manifest(manifest: &RunManifestData) -> Result<Option<Self>, String> {
        let context = manifest.context.as_ref();
        let present = |key: &str| {
            context
                .and_then(|context| context.get(key))
                .filter(|value| !value.is_null())
        };
        let Some(plan) = present("plan") else {
            return Ok(None);
        };
        let Some((repository, json)) = RepositoryRef::from_context(context)? else {
            return Ok(None);
        };
        if present("branch").is_some() || present("pull_request").is_some() {
            return Err(
                "A planning run can't also have a branch or pull request to work on.".into(),
            );
        }

        Ok(Some(Self {
            default_branch: default_branch_of(json, &repository.name)?,
            branch: task_branch(plan.get("branch"))?,
            repository,
        }))
    }
}

#[cfg(test)]
mod tests {
    use serde_json::{Value, json};

    use super::*;

    fn manifest(repository: Value, plan: Value) -> RunManifestData {
        RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Plan it".into(),
            agent: json!({ "tool": "claude", "kind": "coding" }),
            context: Some(json!({
                "task": { "public_id": "tsk0000001", "title": "Fix the login" },
                "repository": repository,
                "plan": plan,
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
            "setup_commands": ["npm ci"],
            "test_commands": ["npm test"],
        })
    }

    fn plan() -> Value {
        json!({ "branch": "kviqi/tsk0000001" })
    }

    #[test]
    fn reads_a_planning_runs_repository_and_branch() {
        let spec = PlanSpec::from_manifest(&manifest(repository(), plan()))
            .unwrap()
            .unwrap();

        assert_eq!(
            spec,
            PlanSpec {
                repository: RepositoryRef {
                    name: "acme/web-app".into(),
                    clone_url: "https://github.com/acme/web-app.git".into(),
                    task_id: "tsk0000001".into(),
                },
                default_branch: "main".into(),
                branch: "kviqi/tsk0000001".into(),
            }
        );
    }

    #[test]
    fn runs_without_a_plan_or_a_repository_have_none() {
        assert_eq!(
            PlanSpec::from_manifest(&manifest(repository(), Value::Null)),
            Ok(None)
        );
        assert_eq!(
            PlanSpec::from_manifest(&manifest(Value::Null, plan())),
            Ok(None)
        );

        let mut without = manifest(repository(), plan());
        let context = without.context.as_mut().unwrap().as_object_mut().unwrap();
        context.remove("plan");
        assert_eq!(PlanSpec::from_manifest(&without), Ok(None));
    }

    #[test]
    fn rejects_branches_and_repositories_that_are_not_plain() {
        for branch in [
            json!("main"),
            json!("kviqi/"),
            json!("kviqi/../main"),
            json!("kviqi/a b"),
            json!("kviqi/x.lock"),
            json!(7),
            Value::Null,
        ] {
            let result =
                PlanSpec::from_manifest(&manifest(repository(), json!({ "branch": branch })));
            assert!(result.is_err(), "{branch}");
        }

        for default_branch in ["", "-main", "main..dev"] {
            let mut repository = repository();
            repository["default_branch"] = json!(default_branch);
            assert!(
                PlanSpec::from_manifest(&manifest(repository, plan())).is_err(),
                "{default_branch}"
            );
        }

        let mut bad_clone_url = repository();
        bad_clone_url["clone_url"] = json!("ext::sh -c touch% /tmp/x");
        assert!(PlanSpec::from_manifest(&manifest(bad_clone_url, plan())).is_err());
    }

    #[test]
    fn rejects_a_plan_that_also_has_a_branch_or_pull_request() {
        for (key, value) in [
            ("branch", json!("kviqi/tsk0000001")),
            (
                "pull_request",
                json!({ "number": 7, "url": "https://github.com/acme/web-app/pull/7" }),
            ),
        ] {
            let mut both = manifest(repository(), plan());
            both.context.as_mut().unwrap()[key] = value;

            assert!(PlanSpec::from_manifest(&both).is_err(), "{key}");
        }
    }
}
