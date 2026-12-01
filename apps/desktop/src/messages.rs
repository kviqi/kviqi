//! Messages that more than one place shows, kept in one spot so they stay the same.

/// The server stopped accepting the token.
pub const SESSION_ENDED: &str = "Your session has ended. Sign in again.";

/// Added when the token cannot be kept in the keychain.
pub const UNTIL_APP_CLOSES: &str = "You will stay signed in only until you close the app.";

/// The sign-in code ran out before it was approved.
pub const SIGN_IN_EXPIRED: &str = kviqi_api::CODE_EXPIRED;
