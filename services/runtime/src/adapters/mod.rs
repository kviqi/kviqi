//! The agents this runtime can run.

pub mod antigravity;
pub mod claude;
pub mod codex;
pub mod cursor;
pub mod fake;
pub(crate) mod gateway;
pub mod gemini;
mod kviqi_skills;
pub mod opencode;
pub(crate) mod prompt;
pub mod qwen;
pub mod run;
pub mod tool;
pub(crate) mod workspace;

pub use antigravity::AntigravityAdapter;
pub use claude::ClaudeAdapter;
pub use codex::CodexAdapter;
pub use cursor::CursorAdapter;
pub use fake::FakeAdapter;
pub use gemini::GeminiAdapter;
pub use opencode::OpencodeAdapter;
pub use qwen::QwenAdapter;
pub use tool::ToolOptions;
