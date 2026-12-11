//! An adapter for a tool installed on this machine, such as Claude Code. The
//! tool reads the task and answers in an empty folder, and can use the kviqi
//! tools the run was granted, which can read the workspace and post comments.
//!
//! A coding agent whose run has a repository works in the task's worktree
//! instead (see [`crate::working_copy`]), where it can edit files, look at its
//! changes and run the repository's test commands. kviqi then commits, pushes
//! and opens the pull request.
//!
//! A code review agent whose run has a pull request works in a fresh, detached
//! checkout of its head commit under `<data>/reviews` instead. It can read
//! files and look at the pull request's commits, but can't edit files or run
//! the code. kviqi then posts its answer on the pull request as one comment
//! review.
//!
//! A coding agent whose run has a repository and a `plan` in place of a branch
//! plans the task instead: it reads a fresh, detached checkout of the task's
//! branch, or of the default branch while GitHub has none, under
//! `<data>/plans`, with the same limits as a review. kviqi commits, pushes and
//! posts nothing after it: its answer is the plan.
//!
//! A shared agent's run can come with a login for kviqi's GitHub App: then
//! `git` and `gh` use its token for that run, never the tool (see
//! [`WorkingCopies::for_run`]).
//!
//! What a tool may use in each place is its own [`Tool::ask`]'s business.

mod coding;
mod plan;
mod read_only;
mod review;

use std::ffi::OsString;
use std::fmt;
use std::path::{Path, PathBuf};
use std::sync::Arc;
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunManifestData;
use kviqi_api::generated::enums::{AgentKind, AgentRunStatus};
use serde_json::json;

pub use self::coding::NO_CHANGES;
use super::kviqi_skills::write_kviqi_skills;
use super::run::{RUN_DIR_PREFIX, TIME_LIMIT, fail};
use super::workspace::{Commands, Root, Workspace};
use crate::cancel::CancelToken;
use crate::redact::without_secrets;
use crate::temp_dir::TempDir;
use crate::types::{AdapterError, AdapterResult, AgentAdapter, Emitter, agent_kind};
use crate::working_copy::{
    GitHubLoginSource, PlanSpec, RepositorySpec, ReviewSpec, RunLogin, StepError, WorkingCopies,
};

/// The longest a coding, review or planning run in a working copy may take.
pub const CODING_TIME_LIMIT: Duration = Duration::from_secs(30 * 60);

/// How to run a tool.
#[derive(Clone)]
pub struct ToolOptions {
    /// The detected version, reported when a run starts.
    pub version: Option<String>,
    pub command: OsString,
    /// The whole environment the tool gets.
    pub env: Vec<(OsString, OsString)>,
    pub time_limit: Duration,
    /// The server this runtime is paired with, which hosts the kviqi tool
    /// gateway. `None` runs the tool without the kviqi tools.
    pub server: Option<String>,
    pub coding_time_limit: Duration,
    /// The `git` and `gh` coding and review runs use, with the same environment.
    pub git: OsString,
    pub gh: OsString,
    /// Where coding and review runs keep clones and worktrees. `None` fails
    /// those runs when they have a repository.
    pub data_dir: Option<PathBuf>,
}

impl ToolOptions {
    /// Runs `command` with this process's environment and the usual limits.
    pub fn new(command: impl Into<OsString>) -> Self {
        Self {
            version: None,
            command: command.into(),
            env: std::env::vars_os().collect(),
            time_limit: TIME_LIMIT,
            server: None,
            coding_time_limit: CODING_TIME_LIMIT,
            git: "git".into(),
            gh: "gh".into(),
            data_dir: None,
        }
    }
}

/// Shows only the names of the environment variables: their values can be keys.
impl fmt::Debug for ToolOptions {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("ToolOptions")
            .field("version", &self.version)
            .field("command", &self.command)
            .field(
                "env_names",
                &self.env.iter().map(|(name, _)| name).collect::<Vec<_>>(),
            )
            .field("time_limit", &self.time_limit)
            .field("server", &self.server)
            .field("coding_time_limit", &self.coding_time_limit)
            .field("git", &self.git)
            .field("gh", &self.gh)
            .field("data_dir", &self.data_dir)
            .finish()
    }
}

/// Where and how a tool runs.
#[derive(Clone, Copy)]
pub struct Invocation<'a> {
    /// Its working folder: an empty private folder, or the workspace's worktree.
    pub cwd: &'a Path,
    /// A private folder for the tool's settings and the kviqi tools' config,
    /// never inside a repository. It is removed when the run ends.
    pub private_dir: &'a Path,
    pub workspace: Workspace<'a>,
    pub env: &'a [(OsString, OsString)],
    pub time_limit: Duration,
    /// Skills the tool may use, as plugins in `private_dir`. Only a tool with
    /// [`Tool::SKILLS`] gets any.
    pub skills: &'a [SkillPlugin],
}

/// A folder of skills, in its `skills` folder, that a tool may load as a
/// plugin: Claude Code names each of its skills `<name>:<skill>`.
#[derive(Clone)]
pub struct SkillPlugin {
    pub name: &'static str,
    pub root: Root,
}

/// A run's private folder (see [`Invocation::private_dir`]), and the skills
/// kviqi sent with the run, written there.
#[derive(Clone, Copy)]
struct RunFolder<'a> {
    dir: &'a Path,
    kviqi: Option<&'a SkillPlugin>,
}

/// The plugin the repository's skills are handed over as.
pub const REPOSITORY_SKILLS: &str = "repo";

/// The plugin the skills kviqi sends with the run are handed over as.
pub const KVIQI_SKILLS: &str = "kviqi";

/// A tool kviqi can run.
pub trait Tool: Send + Sync {
    /// The tool's id, as the runtime reports it to the server.
    const ID: &'static str;
    /// How it may run commands in a working copy.
    const COMMANDS: Commands;
    /// The environment variables it signs in with. It gets no other secret
    /// variables, such as `GH_TOKEN`: its commands, or the tests it runs,
    /// could read them.
    const LOGINS: &'static [&'static str];
    /// Whether it loads skills kviqi hands it. Only then are they gathered.
    const SKILLS: bool = false;

    /// Runs the tool once and reads its answer. A failure is reported with
    /// a `run.failed` event. Success is left to the caller to announce.
    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError>;
}

/// Runs a [`Tool`] in the right place for the run. Its `Debug` shows only
/// the names of environment variables, through [`ToolOptions`].
pub struct ToolAdapter<T> {
    pub(crate) options: ToolOptions,
    tool: T,
    working_copies: Arc<WorkingCopies>,
    /// Where runs signed in as kviqi's GitHub App renew their login. `None`
    /// fails their push or review post.
    github_logins: Option<Arc<dyn GitHubLoginSource>>,
}

impl<T: Tool + Default> ToolAdapter<T> {
    /// An adapter with working copies of its own, in `options.data_dir`.
    pub fn new(options: ToolOptions) -> Self {
        let working_copies = Arc::new(WorkingCopies::new(
            options.data_dir.clone(),
            options.git.clone(),
            options.gh.clone(),
            &options.env,
        ));
        Self::sharing(options, working_copies)
    }

    /// An adapter sharing `working_copies` with the other tools, so two runs
    /// never work in the same task's working copy at once.
    pub fn sharing(options: ToolOptions, working_copies: Arc<WorkingCopies>) -> Self {
        Self {
            options,
            tool: T::default(),
            working_copies,
            github_logins: None,
        }
    }

    /// This adapter, renewing GitHub App logins from `github_logins`.
    pub fn with_github_logins(self, github_logins: Arc<dyn GitHubLoginSource>) -> Self {
        Self {
            github_logins: Some(github_logins),
            ..self
        }
    }
}

impl<T> fmt::Debug for ToolAdapter<T> {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("ToolAdapter")
            .field("options", &self.options)
            .finish_non_exhaustive()
    }
}

impl<T: Tool> ToolAdapter<T> {
    /// Runs the tool, with no secret variables but its own logins.
    fn ask(
        &self,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let env = without_secrets(invocation.env, T::LOGINS);
        let invocation = Invocation {
            env: &env,
            ..*invocation
        };
        self.tool
            .ask(&self.options, manifest, &invocation, emit, cancel)
    }
}

impl<T: Tool> AgentAdapter for ToolAdapter<T> {
    fn run(
        &self,
        manifest: &RunManifestData,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        emit.emit(
            "run.started",
            json!({ "tool": T::ID, "version": self.options.version }),
        );

        // The tool's settings and the kviqi tools' config, with the run's
        // token, are written here, and removed with the folder.
        let private_dir = TempDir::new(RUN_DIR_PREFIX)
            .map_err(|error| AdapterError::Failed(format!("Error: {error}")))?;
        let kviqi = self.kviqi_skills(manifest, private_dir.path(), emit)?;
        let run_folder = RunFolder {
            dir: private_dir.path(),
            kviqi: kviqi.as_ref(),
        };
        let invalid = |message: String| Ok(fail(emit, &message, "repository_invalid"));
        let login = manifest.github.as_ref().map(|login| RunLogin {
            login,
            attempt: &manifest.attempt,
            source: self.github_logins.clone(),
        });
        let working_copies = match self.working_copies.for_run(login) {
            Ok(working_copies) => working_copies,
            Err(error) => return step_failed(error, emit),
        };

        match agent_kind(manifest) {
            Some(AgentKind::Coding) => {
                match PlanSpec::from_manifest(manifest) {
                    Ok(Some(spec)) => {
                        return self.plan(
                            manifest,
                            &spec,
                            &working_copies,
                            run_folder,
                            emit,
                            cancel,
                        );
                    }
                    Ok(None) => {}
                    Err(message) => return invalid(message),
                }
                match RepositorySpec::from_manifest(manifest) {
                    Ok(Some(spec)) => {
                        return self.code(
                            manifest,
                            &spec,
                            &working_copies,
                            run_folder,
                            emit,
                            cancel,
                        );
                    }
                    Ok(None) => {}
                    Err(message) => return invalid(message),
                }
            }
            Some(AgentKind::CodeReview) => match ReviewSpec::from_manifest(manifest) {
                Ok(Some(spec)) => {
                    return self.review(manifest, &spec, &working_copies, run_folder, emit, cancel);
                }
                Ok(None) => {}
                Err(message) => return invalid(message),
            },
            _ => {}
        }

        let result = self.ask(
            manifest,
            &Invocation {
                cwd: private_dir.path(),
                private_dir: private_dir.path(),
                workspace: Workspace::Empty {
                    web: agent_kind(manifest) == Some(AgentKind::General),
                },
                env: &self.options.env,
                time_limit: self.options.time_limit,
                skills: kviqi.as_slice(),
            },
            emit,
            cancel,
        )?;
        if result.state == AgentRunStatus::Succeeded {
            emit.emit_empty("run.completed");
        }
        Ok(result)
    }
}

impl<T: Tool> ToolAdapter<T> {
    /// A plugin of skills, which `write` puts in the folder it's given, in the
    /// run's private folder, for a tool that loads skills. `write` says
    /// whether there were any. A problem writing them only leaves them out,
    /// and says so.
    fn skill_plugin(
        &self,
        name: &'static str,
        private_dir: &Path,
        emit: &Emitter,
        write: impl FnOnce(&Path) -> Result<bool, StepError>,
    ) -> Result<Option<SkillPlugin>, AdapterError> {
        if !T::SKILLS {
            return Ok(None);
        }

        let plugin = private_dir.join("plugins").join(name);
        match write(&plugin.join("skills"))
            .and_then(|written| written.then(|| Root::of(&plugin)).transpose())
        {
            Ok(root) => Ok(root.map(|root| SkillPlugin { name, root })),
            Err(StepError::Cancelled) => Err(AdapterError::Cancelled),
            Err(StepError::Failed { message, .. }) => {
                emit.emit("skills.skipped", json!({ "message": message }));
                Ok(None)
            }
        }
    }

    /// The skills kviqi sent with the run: see [`write_kviqi_skills`].
    fn kviqi_skills(
        &self,
        manifest: &RunManifestData,
        private_dir: &Path,
        emit: &Emitter,
    ) -> Result<Option<SkillPlugin>, AdapterError> {
        self.skill_plugin(KVIQI_SKILLS, private_dir, emit, |into| {
            write_kviqi_skills(manifest, into)
                .map(|written| written > 0)
                .map_err(|error| {
                    StepError::failed(
                        format!("Could not write the agent's skills ({}).", error.kind()),
                        "working_copy_failed",
                    )
                })
        })
    }

    /// The repository's skills, which `copy` puts in the folder it's given,
    /// with the skills kviqi sent: everything a run in a working copy gets.
    fn run_skills(
        &self,
        run_folder: RunFolder<'_>,
        emit: &Emitter,
        copy: impl FnOnce(&Path) -> Result<bool, StepError>,
    ) -> Result<Vec<SkillPlugin>, AdapterError> {
        let repository = self.skill_plugin(REPOSITORY_SKILLS, run_folder.dir, emit, copy)?;

        Ok(repository
            .into_iter()
            .chain(run_folder.kviqi.cloned())
            .collect())
    }
}

/// A cancelled step stops the run. A failed one is reported.
fn step_failed(error: StepError, emit: &Emitter) -> Result<AdapterResult, AdapterError> {
    match error {
        StepError::Cancelled => Err(AdapterError::Cancelled),
        StepError::Failed {
            message,
            error_code,
        } => Ok(fail(emit, &message, error_code)),
    }
}
