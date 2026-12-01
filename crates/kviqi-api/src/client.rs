use std::fmt;
use std::sync::Arc;
use std::time::Duration;

use serde::Serialize;
use serde::de::DeserializeOwned;
use ureq::http::Response;

use crate::error::ApiError;

/// A blocking client for one server's `/api/v1`.
///
/// Every call blocks, so run them off any UI thread. Cloning is cheap and
/// shares the connection pool.
#[derive(Clone)]
pub struct Client {
    base_url: Arc<str>,
    token: Option<Arc<str>>,
    agent: ureq::Agent,
}

impl fmt::Debug for Client {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("Client")
            .field("base_url", &self.base_url)
            .field("signed_in", &self.token.is_some())
            .finish()
    }
}

impl Client {
    /// A client without a token, for the public routes. `base_url` should come
    /// from [`crate::normalize_server_url`]. Every request gives up after `timeout`.
    ///
    /// Redirects are never followed: ureq would turn a POST into a GET, and a
    /// moved server should be entered at its new address instead.
    pub fn new(base_url: &str, user_agent: &str, timeout: Duration) -> Self {
        let config = ureq::Agent::config_builder()
            .timeout_global(Some(timeout))
            .http_status_as_error(false)
            .max_redirects(0)
            .user_agent(user_agent)
            .build();

        Self {
            base_url: base_url.trim_end_matches('/').into(),
            token: None,
            agent: config.into(),
        }
    }

    /// The same server, with `token` sent as a bearer token.
    pub fn with_token(&self, token: &str) -> Self {
        Self {
            token: Some(token.into()),
            ..self.clone()
        }
    }

    /// The same server, without a token.
    pub fn without_token(&self) -> Self {
        Self {
            token: None,
            ..self.clone()
        }
    }

    pub fn base_url(&self) -> &str {
        &self.base_url
    }

    /// `GET /api/v1{path}`, read as JSON.
    pub fn get<T: DeserializeOwned>(&self, path: &str) -> Result<T, ApiError> {
        let response = self.authorize(self.agent.get(self.url(path))).call()?;
        Self::read_json(response)
    }

    /// `POST /api/v1{path}` with a JSON body, read as JSON.
    pub fn post<B: Serialize, T: DeserializeOwned>(
        &self,
        path: &str,
        body: &B,
    ) -> Result<T, ApiError> {
        let response = self
            .authorize(self.agent.post(self.url(path)))
            .send_json(body)?;
        Self::read_json(response)
    }

    /// `DELETE /api/v1{path}`, ignoring the response body.
    pub fn delete(&self, path: &str) -> Result<(), ApiError> {
        let response = self.authorize(self.agent.delete(self.url(path))).call()?;
        Self::read_body(response).map(|_| ())
    }

    fn url(&self, path: &str) -> String {
        format!("{}/api/v1{}", self.base_url, path)
    }

    fn authorize<B>(&self, request: ureq::RequestBuilder<B>) -> ureq::RequestBuilder<B> {
        let request = request.header("Accept", "application/json");
        match &self.token {
            Some(token) => request.header("Authorization", format!("Bearer {token}")),
            None => request,
        }
    }

    fn read_json<T: DeserializeOwned>(response: Response<ureq::Body>) -> Result<T, ApiError> {
        let body = Self::read_body(response)?;
        serde_json::from_str(&body).map_err(|error| ApiError::Decode(error.to_string()))
    }

    /// The body of a 2xx response, or the error the status stands for.
    fn read_body(mut response: Response<ureq::Body>) -> Result<String, ApiError> {
        let status = response.status().as_u16();

        if (300..400).contains(&status) {
            let location = response
                .headers()
                .get("location")
                .and_then(|value| value.to_str().ok())
                .map(str::to_string);
            return Err(ApiError::Redirected { location });
        }

        let body = response.body_mut().read_to_string()?;

        if (200..300).contains(&status) {
            Ok(body)
        } else {
            Err(ApiError::from_status(status, &body))
        }
    }
}
