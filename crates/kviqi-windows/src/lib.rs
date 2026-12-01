//! The few Windows calls kviqi needs that Rust's standard library does not
//! have, behind a safe API. Empty on other systems.

#[cfg(windows)]
mod job;
#[cfg(windows)]
mod std_handles;

#[cfg(windows)]
pub use job::JobObject;
#[cfg(windows)]
pub use std_handles::stop_inheriting_std_handles;
