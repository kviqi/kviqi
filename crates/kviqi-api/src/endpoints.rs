//! Every `/api/v1` endpoint the desktop app and the runtime call.

use crate::client::Client;
use crate::error::ApiError;
use crate::generated::agent_runtime::{
    PairingStartedData, PairingStatusData, PollPairingData, RuntimeSyncData, RuntimeSyncResultData,
    StartPairingData,
};
use crate::generated::device_sign_in::{
    DeviceSignInStartedData, DeviceSignInStatusData, PollDeviceSignInData, StartDeviceSignInData,
};
use crate::generated::instance::InstanceData;
use crate::generated::navigation::NavigationData;
use crate::generated::task::ContainerTaskData;
use crate::generated::task_comment::{CreateTaskCommentData, TaskCommentData};
use crate::poll::{PairedRuntime, PollOutcome, poll_outcome};
use crate::url::path_segment;

impl Client {
    /// `GET /api/v1/instance`
    pub fn instance(&self) -> Result<InstanceData, ApiError> {
        self.get("/instance")
    }

    /// `POST /api/v1/auth/device/start`, public: asks to sign in a device named `device_name`.
    pub fn start_device_sign_in(
        &self,
        device_name: &str,
    ) -> Result<DeviceSignInStartedData, ApiError> {
        self.post(
            "/auth/device/start",
            &StartDeviceSignInData {
                device_name: device_name.into(),
            },
        )
    }

    /// `POST /api/v1/auth/device/poll`, public. Approval delivers a personal token.
    pub fn poll_device_sign_in(&self, device_code: &str) -> Result<PollOutcome<String>, ApiError> {
        let answer = self.post::<_, DeviceSignInStatusData>(
            "/auth/device/poll",
            &PollDeviceSignInData {
                device_code: device_code.into(),
            },
        );

        poll_outcome(answer.map(|status| {
            let token = status.token.filter(|token| !token.is_empty());
            (status.approved, token)
        }))
    }

    /// `POST /api/v1/agent-runtime/pair/start`, public: asks to pair a runtime named `name`.
    pub fn start_pairing(&self, name: &str) -> Result<PairingStartedData, ApiError> {
        self.post(
            "/agent-runtime/pair/start",
            &StartPairingData { name: name.into() },
        )
    }

    /// `POST /api/v1/agent-runtime/pair/poll`, public. Approval delivers the runtime token.
    pub fn poll_pairing(&self, device_code: &str) -> Result<PollOutcome<PairedRuntime>, ApiError> {
        let answer = self.post::<_, PairingStatusData>(
            "/agent-runtime/pair/poll",
            &PollPairingData {
                device_code: device_code.into(),
                name: None,
            },
        );

        poll_outcome(answer.map(|status| {
            let paired = status
                .runtime_token
                .filter(|token| !token.is_empty())
                .zip(status.runtime_public_id)
                .map(|(token, runtime_public_id)| PairedRuntime {
                    token,
                    runtime_public_id,
                });
            (status.approved, paired)
        }))
    }

    /// Redeems a one-time install token from the Runtimes page, which is a
    /// pairing already approved, and names this runtime `name`. An expired or
    /// used token is an [`ApiError::Validation`].
    pub fn pair_with_token(&self, token: &str, name: &str) -> Result<PairedRuntime, ApiError> {
        let status = self.post::<_, PairingStatusData>(
            "/agent-runtime/pair/poll",
            &PollPairingData {
                device_code: token.into(),
                name: Some(name.into()),
            },
        )?;

        status
            .runtime_token
            .filter(|token| status.approved && !token.is_empty())
            .zip(status.runtime_public_id)
            .map(|(token, runtime_public_id)| PairedRuntime {
                token,
                runtime_public_id,
            })
            .ok_or_else(|| ApiError::Decode("The server did not pair this machine.".into()))
    }

    /// `POST /api/v1/agent-runtime/sync`, with the runtime token: one exchange
    /// of reports and work.
    pub fn sync(&self, request: &RuntimeSyncData) -> Result<RuntimeSyncResultData, ApiError> {
        self.post("/agent-runtime/sync", request)
    }

    /// `GET /api/v1/navigation`, the containers in the sidebar.
    pub fn navigation(&self) -> Result<NavigationData, ApiError> {
        self.get("/navigation")
    }

    /// `GET /api/v1/containers/{container}/tasks`, open top-level tasks.
    pub fn container_tasks(
        &self,
        container_public_id: &str,
    ) -> Result<Vec<ContainerTaskData>, ApiError> {
        self.get(&format!(
            "/containers/{}/tasks",
            path_segment(container_public_id)
        ))
    }

    /// `GET /api/v1/tasks/{task}/comments`, root comments with their replies.
    pub fn task_comments(&self, task_public_id: &str) -> Result<Vec<TaskCommentData>, ApiError> {
        self.get(&format!("/tasks/{}/comments", path_segment(task_public_id)))
    }

    /// `POST /api/v1/tasks/{task}/comments`, a comment, or a reply when `parent_public_id` is set.
    pub fn create_comment(
        &self,
        task_public_id: &str,
        body: &str,
        parent_public_id: Option<&str>,
    ) -> Result<TaskCommentData, ApiError> {
        self.post(
            &format!("/tasks/{}/comments", path_segment(task_public_id)),
            &CreateTaskCommentData {
                body: body.into(),
                parent_public_id: parent_public_id.map(str::to_string),
                mentioned_user_emails: None,
            },
        )
    }

    /// `DELETE /api/v1/auth/token`, revokes the token this client uses.
    pub fn sign_out(&self) -> Result<(), ApiError> {
        self.delete("/auth/token")
    }
}
