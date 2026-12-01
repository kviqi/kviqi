<?php

namespace App\Actions\AgentRuntime;

class BuildRuntimeInstallScript
{
    private const string TEMPLATE = <<<'SH'
        #!/bin/sh
        # Installs kviqi, which runs your kviqi agents on this machine, and pairs
        # it with {server_url} when given a token:
        #   curl -fsSL {server_url}/kviqi/install | sh -s -- --token <token> [setup options]
        # With KVIQI_NO_SETUP=1 it only installs or updates kviqi, and pairs nothing.
        set -eu

        server="{server_url}"
        releases="${KVIQI_RELEASES_URL:-{releases_url}}"
        token="${KVIQI_TOKEN:-}"

        # --token first; anything after it, such as --vertex <project>, goes to kviqi setup.
        if [ "${1:-}" = "--token" ]; then
            token="${2:-}"
            shift
            [ $# -gt 0 ] && shift
        fi

        case "$(uname -s)" in
            Linux) os="unknown-linux-musl" ;;
            Darwin) os="apple-darwin" ;;
            *) echo "kviqi: there is no download for $(uname -s) yet." >&2; exit 1 ;;
        esac
        case "$(uname -m)" in
            x86_64 | amd64) arch="x86_64" ;;
            arm64 | aarch64) arch="aarch64" ;;
            *) echo "kviqi: there is no download for $(uname -m) yet." >&2; exit 1 ;;
        esac
        file="kviqi-$arch-$os.tar.gz"

        if command -v sha256sum >/dev/null 2>&1; then
            sha256() { sha256sum "$1" | cut -d ' ' -f 1; }
        else
            sha256() { shasum -a 256 "$1" | cut -d ' ' -f 1; }
        fi

        work=$(mktemp -d)
        trap 'rm -rf "$work"' EXIT

        echo "Downloading $file..."
        if ! curl -fsSL "$releases/$file" -o "$work/$file" || ! curl -fsSL "$releases/$file.sha256" -o "$work/$file.sha256"; then
            echo "kviqi: could not download $releases/$file" >&2
            exit 1
        fi
        if [ "$(sha256 "$work/$file")" != "$(cut -d ' ' -f 1 < "$work/$file.sha256")" ]; then
            echo "kviqi: the download does not match its checksum, so it was not installed." >&2
            exit 1
        fi

        dir="${KVIQI_INSTALL_DIR:-$HOME/.local/bin}"
        mkdir -p "$dir"
        tar -xzf "$work/$file" -C "$work"
        chmod 755 "$work/kviqi"
        mv "$work/kviqi" "$dir/kviqi"
        echo "Installed $("$dir/kviqi" --version) to $dir/kviqi"

        case ":$PATH:" in
            *":$dir:"*) ;;
            *) echo "Add $dir to your PATH to run kviqi by name." ;;
        esac

        if [ -n "${KVIQI_NO_SETUP:-}" ]; then
            # Only install, such as in a container that starts kviqi itself.
            :
        elif [ -n "$token" ]; then
            "$dir/kviqi" setup --server "$server" --token "$token" "$@"
        elif "$dir/kviqi" status >/dev/null 2>&1; then
            # Already paired: this was an update, so restart on the new version.
            "$dir/kviqi" setup "$@"
        else
            echo "Next, pair it from a terminal where claude works:"
            echo "  $dir/kviqi setup --server $server"
        fi

        SH;

    /**
     * A shell script for Linux and macOS that downloads the newest kviqi
     * build, checks it against its published checksum, puts it in
     * `~/.local/bin`, and pairs it when given an install token. Run again
     * without a token, it updates kviqi and restarts it. `KVIQI_NO_SETUP`
     * makes it only install, for containers that start kviqi themselves.
     */
    public function handle(string $serverUrl): string
    {
        return strtr(self::TEMPLATE, [
            '{server_url}' => $serverUrl,
            '{releases_url}' => ListRuntimeDownloads::releasesUrl(),
        ]);
    }
}
