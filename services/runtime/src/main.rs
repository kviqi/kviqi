//! `kviqi`: pairs this machine with a kviqi server and runs your agents.

use std::process::ExitCode;

use clap::{Args, Parser, Subcommand};
use kviqi_runtime::cli;
use kviqi_runtime::config::config_dir;

#[derive(Parser)]
#[command(
    name = "kviqi",
    version,
    about = "Runs kviqi agents on your own machine.",
    arg_required_else_help = true
)]
struct Arguments {
    #[command(subcommand)]
    command: Command,
}

/// Which server to pair with, and this machine's name there.
#[derive(Args)]
struct PairArgs {
    #[arg(long, value_name = "url")]
    server: Option<String>,
    /// Defaults to this machine's host name
    #[arg(long)]
    name: Option<String>,
    /// A one-time install token from the Runtimes page, so there is no code
    /// to approve. Also read from KVIQI_TOKEN.
    #[arg(long, value_name = "token")]
    token: Option<String>,
}

impl PairArgs {
    fn name(&self) -> String {
        self.name.clone().unwrap_or_else(kviqi_api::device_name)
    }

    fn token(&self) -> Option<String> {
        self.token
            .clone()
            .or_else(|| std::env::var("KVIQI_TOKEN").ok())
            .filter(|token| !token.trim().is_empty())
    }
}

/// Pairing, plus where this machine's tools get their models.
#[derive(Args)]
struct SetupArgs {
    #[command(flatten)]
    pair: PairArgs,
    /// Use Google Cloud Vertex AI in this project for Claude Code and Gemini CLI
    #[arg(long, value_name = "project", conflicts_with = "no_vertex", value_parser = kviqi_runtime::vertex::parse_name)]
    vertex: Option<String>,
    /// The Vertex AI region, such as europe-west1
    #[arg(long, value_name = "region", requires = "vertex", default_value = kviqi_runtime::vertex::DEFAULT_REGION, value_parser = kviqi_runtime::vertex::parse_name)]
    vertex_region: String,
    /// Stop using Vertex AI, and go back to each tool's own login
    #[arg(long)]
    no_vertex: bool,
}

impl SetupArgs {
    fn vertex(&self) -> Option<cli::VertexChoice> {
        if self.no_vertex {
            return Some(cli::VertexChoice::Off);
        }
        self.vertex.clone().map(|project| cli::VertexChoice::On {
            project,
            region: self.vertex_region.clone(),
        })
    }
}

#[derive(Subcommand)]
enum Command {
    /// Pair this machine with your account
    Login(PairArgs),
    /// Pair this machine and keep kviqi running in the background
    Setup(SetupArgs),
    /// Stop running in the background
    Stop,
    /// Run in this terminal instead
    Start {
        #[arg(long, value_name = "n", default_value_t = 1)]
        capacity: i64,
        /// Windows only: start kviqi again with no window, then exit.
        #[arg(long, hide = true)]
        background: bool,
        /// With `--background`: the config folder, as `KVIQI_CONFIG_DIR`.
        /// Windows starts kviqi at login with it, because a Run key can't set
        /// environment variables.
        #[arg(long, hide = true, requires = "background", value_name = "folder")]
        config_dir: Option<std::path::PathBuf>,
    },
    /// Show which server this machine is paired with
    Status,
    /// Check that everything works
    Doctor,
}

fn main() -> ExitCode {
    let command = Arguments::parse().command;
    let Some(config_dir) = config_dir() else {
        eprintln!(
            "Could not find your config folder: set HOME (APPDATA on Windows) or KVIQI_CONFIG_DIR."
        );
        return ExitCode::FAILURE;
    };

    let result = match command {
        Command::Login(pair) => cli::login(
            &config_dir,
            pair.server.as_deref(),
            &pair.name(),
            pair.token().as_deref(),
        )
        .map(|()| println!("Run: kviqi start")),
        Command::Setup(setup) => cli::setup(
            &config_dir,
            setup.pair.server.as_deref(),
            &setup.pair.name(),
            setup.pair.token().as_deref(),
            setup.vertex().as_ref(),
        ),
        Command::Stop => cli::stop(),
        Command::Start {
            background: true,
            config_dir,
            ..
        } => cli::start_in_background(config_dir.as_deref()),
        Command::Start { capacity, .. } => cli::start(&config_dir, capacity),
        // Fails when not paired, so the install script can tell an update.
        Command::Status => {
            println!("{}", cli::status(&config_dir));
            if kviqi_runtime::config::load(&config_dir).is_none() {
                return ExitCode::FAILURE;
            }
            Ok(())
        }
        Command::Doctor => {
            let (lines, all_ok) = cli::doctor(&config_dir);
            for line in lines {
                println!("{line}");
            }
            return if all_ok {
                ExitCode::SUCCESS
            } else {
                ExitCode::FAILURE
            };
        }
    };

    match result {
        Ok(()) => ExitCode::SUCCESS,
        Err(error) => {
            eprintln!("{error:#}");
            ExitCode::FAILURE
        }
    }
}
