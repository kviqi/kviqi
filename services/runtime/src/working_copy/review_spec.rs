//! What a code review run's manifest says about its pull request, checked
//! before any of it reaches `git`, `gh` or a file path.

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::Value;

use super::repository::RepositoryRef;
use crate::types::as_text;

/// The pull request a code review run reviews, and its repository.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct ReviewSpec {
    pub repository: RepositoryRef,
    /// The pull request's number, above 0.
    pub number: u64,
}

impl ReviewSpec {
    /// The pull request of a code review agent's run. `Ok(None)` when the
    /// run has no repository or pull request. An error says what is wrong
    /// with it.
    pub fn from_manifest(manifest: &RunManifestData) -> Result<Option<Self>, String> {
        let context = manifest.context.as_ref();
        let Some(pull_request) = context
            .and_then(|context| context.get("pull_request"))
            .filter(|pull_request| !pull_request.is_null())
        else {
            return Ok(None);
        };
        let Some((repository, _)) = RepositoryRef::from_context(context)? else {
            return Ok(None);
        };
        let name = &repository.name;

        let Some(number) = pull_request
            .get("number")
            .and_then(Value::as_u64)
            .filter(|number| *number > 0)
        else {
            return Err(format!(
                "The pull request of {name} has no number kviqi can use."
            ));
        };

        let spec = Self { repository, number };
        if !as_text(pull_request.get("url")).eq_ignore_ascii_case(&spec.url()) {
            return Err(format!(
                "The link of pull request #{number} is not a pull request of {}.",
                spec.repository.name
            ));
        }

        Ok(Some(spec))
    }

    /// `https://github.com/<owner>/<repo>/pull/<number>`.
    pub fn url(&self) -> String {
        format!(
            "https://github.com/{}/pull/{}",
            self.repository.name, self.number
        )
    }
}

#[cfg(test)]
mod tests {
    use serde_json::json;

    use super::*;

    fn manifest(kind: &str, repository: Value, pull_request: Value) -> RunManifestData {
        RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Review it".into(),
            agent: json!({ "tool": "claude", "kind": kind }),
            context: Some(json!({
                "task": { "public_id": "tsk0000001", "title": "Fix the login" },
                "repository": repository,
                "pull_request": pull_request,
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

    fn pull_request() -> Value {
        json!({
            "number": 7,
            "url": "https://github.com/acme/web-app/pull/7",
            "title": "Fix the login",
        })
    }

    fn spec_of(repository: Value, pull_request: Value) -> Result<Option<ReviewSpec>, String> {
        ReviewSpec::from_manifest(&manifest("code_review", repository, pull_request))
    }

    #[test]
    fn reads_a_review_runs_pull_request() {
        let spec = spec_of(repository(), pull_request()).unwrap().unwrap();

        assert_eq!(
            spec,
            ReviewSpec {
                repository: RepositoryRef {
                    name: "acme/web-app".into(),
                    clone_url: "https://github.com/acme/web-app.git".into(),
                    task_id: "tsk0000001".into(),
                },
                number: 7,
            }
        );
        assert_eq!(spec.url(), "https://github.com/acme/web-app/pull/7");
        assert_eq!(spec.repository.folder_name(), "acme__web-app");
    }

    #[test]
    fn runs_without_a_pull_request_have_none() {
        assert_eq!(spec_of(repository(), Value::Null), Ok(None));
        assert_eq!(spec_of(Value::Null, pull_request()), Ok(None));

        let mut without = manifest("code_review", repository(), pull_request());
        let context = without.context.as_mut().unwrap().as_object_mut().unwrap();
        context.remove("pull_request");
        assert_eq!(ReviewSpec::from_manifest(&without), Ok(None));
    }

    #[test]
    fn rejects_numbers_links_and_names_that_are_not_plain() {
        for number in [json!(0), json!(-7), json!(7.5), json!("7"), Value::Null] {
            let mut pull_request = pull_request();
            pull_request["number"] = number.clone();
            assert!(spec_of(repository(), pull_request).is_err(), "{number}");
        }

        for url in [
            "",
            "https://github.com/acme/web-app/pull/8",
            "https://github.com/acme/other/pull/7",
            "https://evil.example.com/acme/web-app/pull/7",
            "http://github.com/acme/web-app/pull/7",
            "https://github.com/acme/web-app/pull/7/files",
        ] {
            let mut pull_request = pull_request();
            pull_request["url"] = json!(url);
            assert!(spec_of(repository(), pull_request).is_err(), "{url}");
        }

        for name in ["acme", "-acme/web", "acme/../x", "acme/web app"] {
            let mut repository = repository();
            repository["name"] = json!(name);
            assert!(spec_of(repository, pull_request()).is_err(), "{name}");
        }

        let mut bad_clone_url = repository();
        bad_clone_url["clone_url"] = json!("ext::sh -c touch% /tmp/x");
        assert!(spec_of(bad_clone_url, pull_request()).is_err());

        let mut bad_task = manifest("code_review", repository(), pull_request());
        bad_task.context.as_mut().unwrap()["task"]["public_id"] = json!("../x");
        assert!(ReviewSpec::from_manifest(&bad_task).is_err());
    }

    #[test]
    fn a_link_that_differs_only_in_case_is_the_same_pull_request() {
        let mut pull_request = pull_request();
        pull_request["url"] = json!("https://github.com/Acme/Web-App/pull/7");

        assert!(spec_of(repository(), pull_request).unwrap().is_some());
    }
}
