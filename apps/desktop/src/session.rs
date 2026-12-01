//! Connecting to a server, and signing in and out. Every function here blocks
//! on the network, the keychain or the disk, so call them on the background
//! executor.

use crate::api::{ApiError, Client, InstanceData, describe, new_client, normalize_server_url};
use crate::auth::keychain::TokenStore;
use crate::auth::settings;
use crate::messages::{SESSION_ENDED, UNTIL_APP_CLOSES};
use crate::version::{APP_VERSION, check_compatibility};

/// A server this app can talk to, and the saved token for it, if any.
pub struct Connection {
    pub client: Client,
    pub instance: InstanceData,
    pub token: Option<String>,
    /// Something the person should know, such as an unreadable keychain.
    pub notice: Option<String>,
}

/// Checks the server at `input`, remembers it, and looks up its saved token.
pub fn connect(input: &str, store: &dyn TokenStore) -> Result<Connection, String> {
    let (client, instance) = check_server(input)?;

    settings::save(&settings::Settings {
        server_url: Some(client.base_url().to_string()),
    })
    .map_err(|error| format!("{error:#}"))?;

    let (token, notice) = saved_token(store, client.base_url());

    Ok(Connection {
        client,
        instance,
        token,
        notice,
    })
}

/// Normalizes `input`, reads `GET /instance` and checks that this app can use the server.
pub fn check_server(input: &str) -> Result<(Client, InstanceData), String> {
    let server_url = normalize_server_url(input)?;
    let client = new_client(&server_url);

    let instance = client.instance().map_err(|error| match error {
        ApiError::Status { status: 404, .. } | ApiError::Decode(_) => {
            format!("{server_url} does not look like a kviqi server.")
        }
        other => describe(&other),
    })?;

    check_compatibility(&instance, APP_VERSION)?;

    Ok((client, instance))
}

/// The saved token for `server_url`. An unreadable keychain counts as no
/// token, with a notice saying why the sign-in will not be remembered.
pub fn saved_token(store: &dyn TokenStore, server_url: &str) -> (Option<String>, Option<String>) {
    match store.load(server_url) {
        Ok(token) => (token, None),
        Err(error) => (None, Some(format!("{error:#}. {UNTIL_APP_CLOSES}"))),
    }
}

/// Saves a newly issued token. Returns the signed-in client, and a notice when
/// the token could not be saved.
pub fn complete_sign_in(
    store: &dyn TokenStore,
    client: &Client,
    token: &str,
) -> (Client, Option<String>) {
    let notice = store
        .save(client.base_url(), token)
        .err()
        .map(|error| format!("{error:#}. {UNTIL_APP_CLOSES}"));

    (client.with_token(token), notice)
}

/// The server URL the app used last time, if any.
pub fn saved_server_url() -> Result<Option<String>, String> {
    settings::load()
        .map(|settings| settings.server_url)
        .map_err(|error| format!("{error:#}"))
}

/// Revokes the token on the server, then removes it from the keychain.
///
/// The local token is removed even when the server cannot be reached. The
/// returned message says what could not be done.
pub fn sign_out(client: &Client, store: &dyn TokenStore) -> Option<String> {
    let server_result = match client.sign_out() {
        // The token is already gone on the server, which is what we wanted.
        Ok(()) | Err(ApiError::Unauthorized) => Ok(()),
        Err(error) => Err(error),
    };
    let local_result = store.delete(client.base_url());

    match (server_result, local_result) {
        (Ok(()), Ok(())) => None,
        (Err(error), Ok(())) => Some(format!(
            "Signed out on this computer, but the server could not revoke the token ({}). \
             You can revoke it under API tokens in kviqi.",
            describe(&error)
        )),
        (_, Err(error)) => Some(format!("{error:#}")),
    }
}

/// The server no longer accepts the token: forget it. Returns the notice for
/// the sign-in screen.
pub fn end_expired_session(client: &Client, store: &dyn TokenStore) -> String {
    match store.delete(client.base_url()) {
        Ok(()) => SESSION_ENDED.to_string(),
        Err(error) => format!("{SESSION_ENDED} {error:#}"),
    }
}

#[cfg(test)]
mod tests {
    use std::cell::RefCell;
    use std::collections::BTreeMap;

    use anyhow::{Result, anyhow};

    use super::*;
    use kviqi_api::test_support::{fake_server, fake_server_with_headers};

    /// Tokens in memory. `broken` makes every call fail, like a missing Secret Service.
    #[derive(Default)]
    struct FakeStore {
        tokens: RefCell<BTreeMap<String, String>>,
        broken: bool,
    }

    impl FakeStore {
        fn check(&self) -> Result<()> {
            if self.broken {
                return Err(anyhow!("The keychain is locked"));
            }
            Ok(())
        }
    }

    impl TokenStore for FakeStore {
        fn load(&self, server_url: &str) -> Result<Option<String>> {
            self.check()?;
            Ok(self.tokens.borrow().get(server_url).cloned())
        }

        fn save(&self, server_url: &str, token: &str) -> Result<()> {
            self.check()?;
            self.tokens
                .borrow_mut()
                .insert(server_url.into(), token.into());
            Ok(())
        }

        fn delete(&self, server_url: &str) -> Result<()> {
            self.check()?;
            self.tokens.borrow_mut().remove(server_url);
            Ok(())
        }
    }

    fn store_with_token(server_url: &str) -> FakeStore {
        let store = FakeStore::default();
        store.save(server_url, "1|t").unwrap();
        store
    }

    #[test]
    fn an_unreadable_keychain_means_no_token_and_a_notice() {
        let store = FakeStore {
            broken: true,
            ..Default::default()
        };

        let (token, notice) = saved_token(&store, "https://kviqi.example.com");

        assert_eq!(token, None);
        let notice = notice.unwrap();
        assert!(notice.contains("The keychain is locked"), "{notice}");
        assert!(notice.ends_with(UNTIL_APP_CLOSES), "{notice}");
    }

    #[test]
    fn a_saved_token_is_found() {
        let store = store_with_token("https://kviqi.example.com");

        assert_eq!(
            saved_token(&store, "https://kviqi.example.com"),
            (Some("1|t".into()), None)
        );
    }

    #[test]
    fn completing_sign_in_saves_the_token() {
        let client = new_client("https://kviqi.example.com");
        let store = FakeStore::default();

        let (_, notice) = complete_sign_in(&store, &client, "1|new");

        assert_eq!(notice, None);
        assert_eq!(
            store.load("https://kviqi.example.com").unwrap(),
            Some("1|new".into())
        );
    }

    #[test]
    fn signing_out_revokes_and_forgets_the_token() {
        let (client, requests) = fake_server(vec![(204, "")]);
        let store = store_with_token(client.base_url());

        assert_eq!(sign_out(&client.with_token("1|t"), &store), None);

        assert_eq!(requests.recv().unwrap().method, "DELETE");
        assert_eq!(store.load(client.base_url()).unwrap(), None);
    }

    #[test]
    fn signing_out_a_token_the_server_already_dropped_is_fine() {
        let (client, _requests) = fake_server(vec![(401, r#"{"message":"Unauthenticated."}"#)]);
        let store = store_with_token(client.base_url());

        assert_eq!(sign_out(&client.with_token("1|t"), &store), None);
        assert_eq!(store.load(client.base_url()).unwrap(), None);
    }

    #[test]
    fn signing_out_forgets_the_token_even_when_the_server_fails() {
        let (client, _requests) = fake_server(vec![(500, r#"{"message":"Server Error"}"#)]);
        let store = store_with_token(client.base_url());

        let notice = sign_out(&client.with_token("1|t"), &store).unwrap();

        assert!(notice.contains("could not revoke the token"), "{notice}");
        assert_eq!(store.load(client.base_url()).unwrap(), None);
    }

    #[test]
    fn a_rejected_token_is_forgotten() {
        let client = new_client("https://kviqi.example.com").with_token("1|revoked");
        let store = store_with_token(client.base_url());

        assert_eq!(end_expired_session(&client, &store), SESSION_ENDED);
        assert_eq!(store.load(client.base_url()).unwrap(), None);
    }

    #[test]
    fn refuses_a_server_that_redirects() {
        let (client, _requests) = fake_server_with_headers(vec![(
            301,
            "Location: https://kviqi.example.com/api/v1/instance\r\n",
            "",
        )]);

        let error = check_server(client.base_url()).err().unwrap();

        assert_eq!(
            error,
            "The server moved to https://kviqi.example.com. Use that address instead."
        );
    }
}
