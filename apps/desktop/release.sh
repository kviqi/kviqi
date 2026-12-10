#!/usr/bin/env bash
# Builds the kviqi desktop app for Linux, signs it, and publishes it to the
# releases repo, where installed apps find their updates.
#
#   apps/desktop/release.sh 0.2.0            publish 0.2.0
#   apps/desktop/release.sh 0.2.0 --dry-run  build, sign and check it, without publishing
#
# Run it on main, at the commit tagged desktop-v0.2.0. It signs with the update
# key in ~/.tauri/kviqi-desktop.key (or TAURI_SIGNING_PRIVATE_KEY_PATH) and asks
# for its password. The desktop-release skill describes the whole release.

set -euo pipefail

REPO="${KVIQI_DESKTOP_RELEASES_REPO:-kviqi/desktop}"
KEY="${TAURI_SIGNING_PRIVATE_KEY_PATH:-$HOME/.tauri/kviqi-desktop.key}"

fail() {
    echo "$*" >&2
    exit 1
}

version="${1:-}"
dry_run="${2:-}"
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ && ( -z "$dry_run" || "$dry_run" == "--dry-run" ) ]] \
    || fail "Usage: apps/desktop/release.sh <version> [--dry-run], such as 0.2.0"

root="$(git rev-parse --show-toplevel)"
desktop="$root/apps/desktop"
bundles="$root/target/release/bundle"
cd "$root"

# The commit being released.
crate_version="$(sed -n 's/^version = "\(.*\)"$/\1/p' "$desktop/Cargo.toml" | head -n 1)"
[[ "$crate_version" == "$version" ]] || fail "apps/desktop/Cargo.toml says $crate_version, not $version."

if [[ -z "$dry_run" ]]; then
    [[ -z "$(git status --porcelain)" ]] || fail "Commit or stash your changes first: the release must be exactly the tagged commit."
    head="$(git rev-parse HEAD)"
    [[ "$head" == "$(git rev-parse "desktop-v$version^{commit}" 2>/dev/null)" ]] \
        || fail "Check out the commit tagged desktop-v$version first."
    git fetch --quiet origin main
    git merge-base --is-ancestor "$head" origin/main || fail "desktop-v$version isn't on main."
    # An annotated tag points at its commit through the ^{} line, a lightweight one directly.
    pushed="$(git ls-remote origin "refs/tags/desktop-v$version^{}" "refs/tags/desktop-v$version" | sort -r -k2 | head -n 1 | cut -f1)"
    [[ "$pushed" == "$head" ]] || fail "Push the tag first: git push origin desktop-v$version"

    [[ "$(gh repo view "$REPO" --json isEmpty --jq .isEmpty)" == "false" ]] \
        || fail "$REPO has no commits, so GitHub can't tag a release there. Add a README to it first."
    if gh release view "v$version" --repo "$REPO" > /dev/null 2>&1; then
        fail "$REPO already has v$version. If it's a draft left by a failed run, delete it: gh release delete v$version --repo $REPO"
    fi
fi

# The key, and that installed apps trust it.
[[ -f "$KEY" && -f "$KEY.pub" ]] || fail "No update key at $KEY. Restore it and $KEY.pub from your password manager."
configured_key="$(node -p "require('$desktop/tauri.conf.json').plugins.updater.pubkey")"
[[ "$configured_key" == "$(cat "$KEY.pub")" ]] \
    || fail "The pubkey in apps/desktop/tauri.conf.json isn't $KEY.pub, so installed apps would refuse this update."

password="${TAURI_SIGNING_PRIVATE_KEY_PASSWORD-}"
if [[ -z "${TAURI_SIGNING_PRIVATE_KEY_PASSWORD+set}" ]]; then
    read -r -s -p "Password for the update key: " password || fail "No password given."
    echo
fi

# Build without the key, so only the signer below ever sees it. Old bundles go
# first, so only this version is uploaded.
rm -rf "$bundles"
(cd "$desktop" && env -u TAURI_SIGNING_PRIVATE_KEY -u TAURI_SIGNING_PRIVATE_KEY_PASSWORD \
    npx --no-install tauri build --config '{"bundle":{"createUpdaterArtifacts":false}}')

deb="$bundles/deb/kviqi_${version}_amd64.deb"
appimage="$bundles/appimage/kviqi_${version}_amd64.AppImage"
for file in "$deb" "$appimage"; do
    [[ -f "$file" ]] || fail "The build didn't make $file."
    TAURI_SIGNING_PRIVATE_KEY_PASSWORD="$password" \
        npx --no-install tauri signer sign --private-key-path "$KEY" --app-version "$version" "$file" > /dev/null
done

# Check every signature the way installed apps will: made with the key they
# trust, over this file, for this version.
VERSION="$version" PUBKEY="$configured_key" node - "$deb" "$appimage" <<'NODE'
const crypto = require('crypto');
const fs = require('fs');

const decodeLines = (text) => Buffer.from(text.trim(), 'base64').toString('utf8').split('\n');
const publicKey = Buffer.from(decodeLines(process.env.PUBKEY)[1], 'base64');
const keyId = publicKey.subarray(2, 10);
const ed25519 = crypto.createPublicKey({
    key: { kty: 'OKP', crv: 'Ed25519', x: publicKey.subarray(10, 42).toString('base64url') },
    format: 'jwk',
});

for (const file of process.argv.slice(2)) {
    const [, signatureLine, trustedLine, globalLine] = decodeLines(fs.readFileSync(`${file}.sig`, 'utf8'));
    const signature = Buffer.from(signatureLine, 'base64');
    const trusted = trustedLine.replace(/^trusted comment: /, '');
    const contents = fs.readFileSync(file);
    const signed = signature.subarray(0, 2).toString() === 'ED'
        ? crypto.createHash('blake2b512').update(contents).digest()
        : contents;

    const problems = [
        !signature.subarray(2, 10).equals(keyId) && 'it was signed with another key',
        !crypto.verify(null, signed, ed25519, signature.subarray(10, 74)) && "the signature doesn't match the file",
        !crypto.verify(null, Buffer.concat([signature.subarray(10, 74), Buffer.from(trusted)]), ed25519, Buffer.from(globalLine, 'base64'))
            && "the signature's version can't be trusted",
        !trusted.split('\t').includes(`version:${process.env.VERSION}`) && `it isn't signed for version ${process.env.VERSION}`,
    ].filter(Boolean);

    if (problems.length > 0) {
        console.error(`Installed apps would refuse ${file}: ${problems.join(', ')}.`);
        process.exit(1);
    }
}
NODE

# latest.json: what installed apps read to find this version.
out="$(mktemp -d)"
[[ -n "$dry_run" ]] || trap 'rm -rf "$out"' EXIT
cp "$deb" "$appimage" "$out/"
(cd "$out" && sha256sum -- *.deb *.AppImage > SHA256SUMS)

DOWNLOADS="https://github.com/$REPO/releases/download/v$version" \
    VERSION="$version" DEB="$deb" APPIMAGE="$appimage" OUT="$out/latest.json" \
    node -e '
        const fs = require("fs");
        const path = require("path");
        const platform = (file) => ({
            signature: fs.readFileSync(`${file}.sig`, "utf8").trim(),
            url: `${process.env.DOWNLOADS}/${path.basename(file)}`,
        });
        const appimage = platform(process.env.APPIMAGE);
        fs.writeFileSync(process.env.OUT, JSON.stringify({
            version: process.env.VERSION,
            notes: "",
            pub_date: new Date().toISOString().replace(/\.\d+Z$/, "Z"),
            platforms: {
                "linux-x86_64": appimage,
                "linux-x86_64-appimage": appimage,
                "linux-x86_64-deb": platform(process.env.DEB),
            },
        }, null, 2) + "\n");
    '

if [[ -n "$dry_run" ]]; then
    echo "Built, signed and checked $version without publishing. The release's files are in $out"
    exit 0
fi

# A draft first, so installed apps never see the release before all of its files.
gh release create "v$version" "$out"/* \
    --repo "$REPO" \
    --draft \
    --title "kviqi desktop $version" \
    --notes "Download the .deb for Ubuntu and Debian, or the AppImage for any Linux. An installed app finds this update by itself and asks before restarting."
gh release edit "v$version" --repo "$REPO" --draft=false --latest

echo "Published https://github.com/$REPO/releases/tag/v$version"
