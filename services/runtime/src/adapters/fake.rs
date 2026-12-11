//! A pretend agent that plays a scripted run, so the whole path can be tested
//! with no AI cost.

use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::json;

use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, AgentAdapter, Emitter};

const STEP_DELAY: Duration = Duration::from_millis(1500);

#[derive(Debug)]
pub struct FakeAdapter {
    step_delay: Duration,
}

impl Default for FakeAdapter {
    fn default() -> Self {
        Self::new(STEP_DELAY)
    }
}

impl FakeAdapter {
    pub fn new(step_delay: Duration) -> Self {
        Self { step_delay }
    }
}

impl AgentAdapter for FakeAdapter {
    fn run(
        &self,
        manifest: &RunManifestData,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        emit.emit_empty("run.started");

        for percent in [25, 50, 75, 100] {
            if cancel.sleep(self.step_delay) {
                return Err(AdapterError::Cancelled);
            }
            emit.emit("progress.updated", json!({ "percent": percent }));
        }

        emit.emit(
            "agent.message.completed",
            json!({ "text": format!("Pretend agent finished: {}", manifest.prompt) }),
        );
        emit.emit_empty("run.completed");

        Ok(AdapterResult::succeeded("The pretend agent finished."))
    }
}

#[cfg(test)]
mod tests {
    use std::sync::{Arc, Mutex};

    use super::*;

    fn manifest() -> RunManifestData {
        RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Do the work".into(),
            agent: json!({ "tool": "pretend" }),
            context: None,
            gateway: None,
            skills: None,
            github: None,
        }
    }

    #[test]
    fn plays_its_script_and_finishes() {
        let events = Arc::new(Mutex::new(Vec::new()));
        let sink = events.clone();
        let emit = Emitter::new(move |event_type, payload| {
            sink.lock().unwrap().push((event_type.to_string(), payload));
        });

        let result = FakeAdapter::new(Duration::ZERO)
            .run(&manifest(), &emit, &CancelToken::new())
            .unwrap();

        assert_eq!(
            result,
            AdapterResult::succeeded("The pretend agent finished.")
        );
        let events = events.lock().unwrap();
        let types: Vec<&str> = events.iter().map(|(kind, _)| kind.as_str()).collect();
        assert_eq!(
            types,
            [
                "run.started",
                "progress.updated",
                "progress.updated",
                "progress.updated",
                "progress.updated",
                "agent.message.completed",
                "run.completed",
            ]
        );
        assert_eq!(
            events[5].1,
            json!({ "text": "Pretend agent finished: Do the work" })
        );
    }

    #[test]
    fn stops_when_cancelled() {
        let cancel = CancelToken::new();
        cancel.cancel();

        let result = FakeAdapter::new(Duration::from_secs(10)).run(
            &manifest(),
            &Emitter::new(|_, _| {}),
            &cancel,
        );

        assert_eq!(result, Err(AdapterError::Cancelled));
    }
}
