//! The built-in runtime: runs your kviqi agents on this computer while the
//! app is open, with the tools installed here.
//!
//! It runs on its own thread. Turning it on pairs this computer first when
//! needed; turning it off, or quitting, stops it and its agents.

pub mod commands;
pub mod pairing;
pub mod service;
pub mod token;

use std::path::PathBuf;
use std::sync::{Arc, Mutex, MutexGuard, PoisonError};
use std::thread::{self, JoinHandle};
use std::time::{Duration, Instant};

use kviqi_runtime::api::{NO_LONGER_PAIRED, runtime_client};
use kviqi_runtime::cancel::CancelToken;
use kviqi_runtime::daemon::{Activity, Connection, connect};
use serde::Serialize;

use self::pairing::{Approval, pair};
use self::token::{Pairing, TokenStore};

/// How many agents run at once.
const CAPACITY: i64 = 1;
/// How long to wait before trying again after the server could not be reached.
const RETRY: Duration = Duration::from_secs(30);

/// Shown when the server no longer knows this computer, such as after it was
/// removed on the Runtimes page.
const REMOVED: &str = "This computer was removed from kviqi, so agents stopped running here. Turn it on again to pair it again.";

/// What the runtime is doing.
#[derive(Clone, Debug, Default, PartialEq, Eq, Serialize)]
#[serde(tag = "phase", rename_all = "snake_case")]
pub enum Phase {
    #[default]
    Off,
    /// Waiting for you to approve this computer.
    Pairing {
        user_code: String,
        verification_url: String,
    },
    Starting,
    Running,
    /// Something went wrong; it tries again by itself.
    Retrying,
}

#[derive(Clone, Debug, PartialEq, Eq, Serialize)]
pub struct Tool {
    pub id: String,
    pub version: Option<String>,
}

/// What the "Agents on this computer" page shows.
#[derive(Clone, Debug, Default, PartialEq, Eq, Serialize)]
pub struct Status {
    #[serde(flatten)]
    pub phase: Phase,
    /// The latest line worth showing, or what went wrong.
    pub message: Option<String>,
    /// The AI tools found on this computer.
    pub tools: Vec<Tool>,
    /// How many agents are running now.
    pub running: usize,
}

#[derive(Default)]
struct State {
    status: Status,
    activity: Option<Activity>,
}

/// The state the runtime's thread and the app share.
#[derive(Clone, Default)]
struct Shared(Arc<Mutex<State>>);

impl Shared {
    fn lock(&self) -> MutexGuard<'_, State> {
        self.0.lock().unwrap_or_else(PoisonError::into_inner)
    }

    fn set(&self, phase: Phase, message: Option<String>) {
        let mut state = self.lock();
        state.status.phase = phase;
        state.status.message = message;
        if !matches!(state.status.phase, Phase::Running) {
            state.activity = None;
            state.status.running = 0;
        }
    }

    fn message(&self, line: &str) {
        self.lock().status.message = Some(line.to_string());
    }

    fn status(&self) -> Status {
        let state = self.lock();
        let mut status = state.status.clone();
        status.running = state.activity.as_ref().map_or(0, Activity::running);
        status
    }
}

/// Whether turning on may pair this computer when it isn't paired yet.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Pair {
    /// You asked for it, so pair.
    IfNeeded,
    /// Starting by itself, as after connecting: never pair without you.
    Never,
}

struct Worker {
    server: String,
    stop: CancelToken,
    thread: JoinHandle<()>,
}

/// Called when the server no longer knows this computer.
type OnRemoved = Arc<dyn Fn() + Send + Sync>;

pub struct Runtime {
    shared: Shared,
    on_removed: OnRemoved,
    store: Arc<TokenStore>,
    /// Where agents clone repositories and make worktrees.
    data_dir: PathBuf,
    worker: Mutex<Option<Worker>>,
}

impl Runtime {
    /// `on_removed` runs when the server no longer knows this computer, after
    /// its pairing is forgotten.
    pub fn new(
        store: TokenStore,
        data_dir: PathBuf,
        on_removed: impl Fn() + Send + Sync + 'static,
    ) -> Self {
        Self {
            shared: Shared::default(),
            on_removed: Arc::new(on_removed),
            store: Arc::new(store),
            data_dir,
            worker: Mutex::new(None),
        }
    }

    pub fn store(&self) -> &TokenStore {
        &self.store
    }

    pub fn status(&self) -> Status {
        self.shared.status()
    }

    /// Starts running agents for `server`, unless they already run for it.
    /// Without a pairing, `pairing` says whether to pair first; then
    /// `on_approval` gets the code and page to approve it on.
    pub fn turn_on(
        &self,
        server: &str,
        pairing: Pair,
        on_approval: impl FnOnce(Approval) + Send + 'static,
    ) {
        // Held throughout, so two calls never start two workers. The worker
        // thread never takes this lock, so joining while holding it is safe.
        let mut worker = self.lock_worker();

        if worker
            .as_ref()
            .is_some_and(|running| running.server == server && !running.thread.is_finished())
        {
            return;
        }
        if let Some(old) = worker.take() {
            old.stop.cancel();
            let _ = old.thread.join();
        }

        let stop = CancelToken::new();
        let task = Task {
            shared: self.shared.clone(),
            on_removed: self.on_removed.clone(),
            store: self.store.clone(),
            data_dir: self.data_dir.clone(),
            server: server.to_string(),
            stop: stop.clone(),
        };
        self.shared.set(Phase::Starting, None);

        let spawned = thread::Builder::new()
            .name("kviqi-runtime".into())
            .spawn(move || task.run(pairing, on_approval));

        match spawned {
            Ok(thread) => {
                *worker = Some(Worker {
                    server: server.to_string(),
                    stop,
                    thread,
                });
            }
            Err(error) => self.shared.set(
                Phase::Off,
                Some(format!("Could not start the runtime: {error}")),
            ),
        }
    }

    /// Stops running agents, and waits until they have stopped.
    pub fn turn_off(&self) {
        let mut worker = self.lock_worker();

        if let Some(old) = worker.take() {
            old.stop.cancel();
            let _ = old.thread.join();
        }
        self.shared.set(Phase::Off, None);
    }

    /// Stops running agents when they run for another server than `server`.
    pub fn turn_off_unless_for(&self, server: &str) {
        let is_other = self
            .lock_worker()
            .as_ref()
            .is_some_and(|running| running.server != server);

        if is_other {
            self.turn_off();
        }
    }

    /// Stops running agents when the app quits, waiting at most `timeout`.
    pub fn shut_down(&self, timeout: Duration) {
        let worker = self.lock_worker().take();
        let Some(worker) = worker else {
            return;
        };

        worker.stop.cancel();
        let deadline = Instant::now() + timeout;
        while !worker.thread.is_finished() && Instant::now() < deadline {
            thread::sleep(Duration::from_millis(20));
        }
    }

    fn lock_worker(&self) -> MutexGuard<'_, Option<Worker>> {
        self.worker.lock().unwrap_or_else(PoisonError::into_inner)
    }
}

/// What the runtime's thread does.
struct Task {
    shared: Shared,
    on_removed: OnRemoved,
    store: Arc<TokenStore>,
    data_dir: PathBuf,
    server: String,
    stop: CancelToken,
}

impl Task {
    fn run(self, may_pair: Pair, on_approval: impl FnOnce(Approval)) {
        let pairing = match self.store.load(&self.server) {
            Ok(Some((pairing, _))) => pairing,
            Ok(None) if may_pair == Pair::IfNeeded => match self.pair(on_approval) {
                Some(pairing) => pairing,
                None => return,
            },
            Ok(None) => {
                self.shared.set(Phase::Off, None);
                return;
            }
            Err(message) => {
                self.shared.set(Phase::Off, Some(message));
                return;
            }
        };

        self.run_agents(&pairing);
    }

    /// Pairs this computer, and saves the pairing. `None` when stopped or refused.
    fn pair(&self, on_approval: impl FnOnce(Approval)) -> Option<Pairing> {
        let client = runtime_client(&self.server, None);
        let name = format!("{} (desktop app)", kviqi_api::device_name());

        let paired = pair(&client, &name, &self.stop, |approval| {
            self.shared.set(
                Phase::Pairing {
                    user_code: approval.user_code.clone(),
                    verification_url: approval.verification_url.clone(),
                },
                None,
            );
            on_approval(approval);
        });

        let paired = match paired {
            Ok(Some(paired)) => paired,
            Ok(None) => return None,
            Err(message) => {
                self.shared.set(Phase::Off, Some(message));
                return None;
            }
        };

        let pairing = Pairing {
            server: self.server.clone(),
            runtime_id: paired.runtime_public_id,
            token: paired.token,
        };
        if let Err(message) = self.store.save(&pairing) {
            self.shared.set(Phase::Off, Some(message));
            return None;
        }

        Some(pairing)
    }

    /// Runs agents until stopped. Tries again after anything that may get
    /// better, and forgets the pairing when the server no longer accepts it.
    fn run_agents(&self, pairing: &Pairing) {
        let connection = Connection {
            server: pairing.server.clone(),
            token: pairing.token.clone(),
        };

        while !self.stop.is_cancelled() {
            self.shared.set(Phase::Starting, None);

            let mut daemon = match connect(&connection, self.data_dir.clone(), Vec::new(), CAPACITY)
            {
                Ok(daemon) => daemon,
                Err(error) => {
                    self.shared.set(Phase::Retrying, Some(format!("{error:#}")));
                    if self.stop.sleep(RETRY) {
                        return;
                    }
                    continue;
                }
            };

            {
                let mut state = self.shared.lock();
                state.status.phase = Phase::Running;
                state.status.tools = daemon
                    .tools()
                    .iter()
                    .map(|tool| Tool {
                        id: tool.id.clone(),
                        version: tool.version.clone(),
                    })
                    .collect();
                state.activity = Some(daemon.activity());
            }

            match daemon.run(&self.stop, |line| self.shared.message(line)) {
                Ok(()) => return,
                Err(error) if error.to_string() == NO_LONGER_PAIRED => {
                    self.store.forget();
                    (self.on_removed)();
                    self.shared.set(Phase::Off, Some(REMOVED.into()));
                    return;
                }
                Err(error) => {
                    self.shared.set(Phase::Retrying, Some(format!("{error:#}")));
                    if self.stop.sleep(RETRY) {
                        return;
                    }
                }
            }
        }
    }
}

#[cfg(test)]
mod tests {
    use kviqi_api::test_support::fake_server;

    use super::token::tests::{FakeKeychain, temp_folder};
    use super::*;

    #[test]
    fn forgets_the_pairing_and_turns_off_when_the_server_no_longer_knows_this_computer() {
        let folder = temp_folder("removed");
        let (client, _requests) = fake_server(vec![
            (200, r#"{"name":"kviqi","protocol_version":1}"#),
            (401, r#"{"message":"Unauthenticated."}"#),
        ]);
        let server = client.base_url().to_string();
        let store = TokenStore::new(Box::new(FakeKeychain::default()), &folder);
        store
            .save(&Pairing {
                server: server.clone(),
                runtime_id: "rt00000001".into(),
                token: "runtime-secret".into(),
            })
            .unwrap();
        let removed = Arc::new(std::sync::atomic::AtomicBool::new(false));
        let was_removed = removed.clone();
        let runtime = Runtime::new(store, folder.join("work"), move || {
            was_removed.store(true, std::sync::atomic::Ordering::SeqCst);
        });

        runtime.turn_on(&server, Pair::Never, |_| panic!("already paired"));

        let deadline = Instant::now() + Duration::from_secs(20);
        while runtime.status().message.as_deref() != Some(REMOVED) {
            assert!(Instant::now() < deadline, "{:?}", runtime.status());
            thread::sleep(Duration::from_millis(20));
        }
        assert_eq!(runtime.status().phase, Phase::Off);
        assert!(runtime.store().load(&server).unwrap().is_none());
        assert!(removed.load(std::sync::atomic::Ordering::SeqCst));

        runtime.shut_down(Duration::from_secs(5));
        let _ = std::fs::remove_dir_all(&folder);
    }

    fn wait_for(runtime: &Runtime, done: impl Fn(&Status) -> bool) {
        let deadline = Instant::now() + Duration::from_secs(20);
        while !done(&runtime.status()) {
            assert!(Instant::now() < deadline, "{:?}", runtime.status());
            thread::sleep(Duration::from_millis(20));
        }
    }

    fn paired_runtime(folder: &std::path::Path, server: &str) -> Runtime {
        let store = TokenStore::new(Box::new(FakeKeychain::default()), folder);
        store
            .save(&Pairing {
                server: server.into(),
                runtime_id: "rt00000001".into(),
                token: "runtime-secret".into(),
            })
            .unwrap();
        Runtime::new(store, folder.join("work"), || {})
    }

    #[test]
    fn turning_on_again_for_the_same_server_leaves_running_agents_alone() {
        let folder = temp_folder("same-server");
        let (client, requests) = fake_server(vec![
            (200, r#"{"name":"kviqi","protocol_version":1}"#),
            (
                200,
                r#"{"attempts":[],"claims":[],"poll_after_seconds":60}"#,
            ),
        ]);
        let server = client.base_url().to_string();
        let runtime = paired_runtime(&folder, &server);

        runtime.turn_on(&server, Pair::Never, |_| {});
        assert_eq!(requests.recv().unwrap().path, "/api/v1/instance");
        assert_eq!(requests.recv().unwrap().path, "/api/v1/agent-runtime/sync");
        wait_for(&runtime, |status| status.phase == Phase::Running);

        runtime.turn_on(&server, Pair::Never, |_| {});

        // A restart would ask the server again.
        assert!(requests.recv_timeout(Duration::from_millis(300)).is_err());
        assert_eq!(runtime.status().phase, Phase::Running);

        runtime.turn_off();
        assert_eq!(runtime.status().phase, Phase::Off);
        let _ = std::fs::remove_dir_all(&folder);
    }

    #[test]
    fn starting_by_itself_never_pairs() {
        let folder = temp_folder("never-pairs");
        let (client, requests) = fake_server(vec![]);
        let server = client.base_url().to_string();
        let runtime = Runtime::new(
            TokenStore::new(Box::new(FakeKeychain::default()), &folder),
            folder.join("work"),
            || {},
        );

        runtime.turn_on(&server, Pair::Never, |_| panic!("must not pair"));

        wait_for(&runtime, |status| status.phase == Phase::Off);
        assert!(requests.recv_timeout(Duration::from_millis(100)).is_err());
        runtime.shut_down(Duration::from_secs(5));
    }
}
