#!/bin/sh
# Runs every time the workspace starts. It installs or updates Claude Code and
# kviqi in the home volume, pairs kviqi once with the install token, and starts
# it in the background. Its output is in /tmp/coder-startup-script.log, and
# kviqi's own in ~/kviqi.log.
set -eu

export PATH="$HOME/.local/bin:$PATH"

if [ -z "${KVIQI_SERVER:-}" ]; then
    echo "Set the workspace's kviqi server, then restart it." >&2
    exit 1
fi
server="${KVIQI_SERVER%/}"

# Coding agents clone and push with git, signed in through the GitHub CLI once
# someone has run `gh auth login` in the workspace.
github_signed_in=false
if gh auth status >/dev/null 2>&1; then
    github_signed_in=true
    gh auth setup-git
fi

# Claude Code's own installer. It keeps itself up to date afterwards.
if ! command -v claude >/dev/null 2>&1; then
    curl -fsSL https://claude.ai/install.sh | bash
fi

# Install or update kviqi without its background service: containers have no
# systemd, so this script starts it instead. Downloaded first, so a failed
# download stops here instead of running nothing.
installer=$(mktemp)
curl -fsSL "$server/kviqi/install" -o "$installer"
KVIQI_NO_SETUP=1 sh "$installer"
rm -f "$installer"

if ! kviqi status >/dev/null 2>&1; then
    if [ -z "${KVIQI_TOKEN:-}" ]; then
        echo "kviqi is not paired. In kviqi, open Runtimes and make an install token (see the kviqi install token parameter). Put it in this workspace's kviqi install token and restart it." >&2
        exit 0
    fi
    kviqi login --server "$server" --token "$KVIQI_TOKEN"
fi
unset KVIQI_TOKEN

nohup kviqi start --capacity "${KVIQI_CAPACITY:-1}" >>"$HOME/kviqi.log" 2>&1 &
echo "kviqi is running. Its log is ~/kviqi.log."

# The template holds no logins, so say when GitHub still needs signing in.
if [ "$github_signed_in" = false ]; then
    echo "GitHub isn't signed in: run 'gh auth login' in the workspace's terminal." >&2
fi
