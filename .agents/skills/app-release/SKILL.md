---
name: app-release
description: >-
  How to release kviqi: write the changelog entry, tag the version, and publish
  a clean copy to the public kviqi/kviqi repo. Activate when asked to release,
  ship or publish kviqi, cut or tag a version, write release notes or the
  changelog, or update what the /changelog page shows. For the `kviqi` runtime
  program, see `runtime-release` instead.
---

# Releasing kviqi

kviqi is developed in this private repo. A release goes to the public repo, `kviqi/kviqi` (`services.kviqi_public.repo`), as **one clean commit** of the files at the release's tag, without the paths in `.publishignore`, plus the same tag and a GitHub release. The private history, branches and pull requests never leave this repo.

`CHANGELOG.md` is the one record of what changed. The `/changelog` page shows it (`ListChangelog`), and its entry becomes the GitHub release's notes.

Publishing is outward-facing and can't be taken back, so **never tag or publish without the owner's go-ahead** for that version.

## Steps

1. **Start from main.** It is up to date and clean. Run `composer checks` and the tests of what changed. CI may not run, so don't count on it.
2. **Find what changed** since the last release tag: `git describe --tags --match 'v*' --abbrev=0`, then `git log --first-parent --format='%s' <tag>..main` and the merged pull requests (`gh pr list --state merged --base main --search "merged:>=<date of the tag>"`). Read their descriptions, not just the titles.
3. **Pick the version.** It's `0.x` for now: a minor bump (`0.2.0`) when something new can be done, a patch (`0.1.1`) for fixes only.
4. **Write the entry** at the top of `CHANGELOG.md`, below the intro (format and style below).
5. **Open a pull request** with only that change, titled `Release <version>`, and merge it once the owner agrees.
6. **Check what would go public**, on main after the merge: `git tag v<version>` locally, then `php artisan kviqi:publish-release <version> --dry-run`, then `git tag -d v<version>`. It needs no token. It says what it left out and where the copy is. Look through it for anything private: a new internal doc, a machine's address, a person's name or email. A path that must stay private goes in `.publishignore`, in a pull request before the release.
7. **Tag and push:** `git tag -a v<version> -m "kviqi <version>"`, then `git push origin v<version>`. Pushing the tag starts the **Publish kviqi** workflow (`.github/workflows/publish-release.yml`), which publishes with the `KVIQI_RELEASES_TOKEN` secret. Watch it with `gh run list --workflow publish-release.yml`. A 401 or 403 means the secret has expired: tell the owner. Out of Actions minutes: publish from the laptop instead.
8. **Or publish from the laptop:** `php artisan kviqi:publish-release <version>`, with `KVIQI_PUBLIC_TOKEN` in `.env` (a token owned by the kviqi org), or `gh` signed in with write access to `kviqi/kviqi`. The workflow can also be started by hand from the Actions tab, with the version.
9. **After:** Laravel Cloud deploys main as usual, so `/changelog` shows the new entry after the deploy. Check that the release is on `github.com/kviqi/kviqi/releases`. If the runtime changed too, release it with `runtime-release`. Its builds go to their own repo, `kviqi/runtime`, so app releases never become the release installs download from.

## The entry

```markdown
## 0.2.0 - 2026-12-14

One or two sentences on what this release is about.

### New

- **Shared calendars.** See every project's due dates in one calendar.

### Improved

- Boards load faster on big projects.

### Fixed

- Comments with long links no longer overflow on phones.

### Self-hosting

- Add the `KVIQI_FOO` setting, as `.env.example` describes.
```

- The heading is exactly `## <version> - <YYYY-MM-DD>`, a plain hyphen with spaces. `ListChangelog` reads it, and anything else isn't shown.
- Sections, in this order, only those with items: **New**, **Improved**, **Fixed**, **Security**, **Self-hosting**. The page gives New, Improved, Fixed and Security their own color.
- **Write for the people who use kviqi, not for developers.** Say what they can do now, or what works better, in plain words. Start a new feature with its name in bold.
- One line per item. No pull request numbers, class names, file names or internal task names.
- Leave out refactors, tests, docs and other changes nobody using kviqi would notice.
- **Self-hosting** lists what someone running their own server must do: a new setting, a worker, the scheduler, a slow migration. Laravel Cloud steps for kviqi.com stay in the pull requests, not here.
- Security fixes say what was fixed only once it's out, and never how to exploit it.

## `.publishignore`

One path per line, from the repo root, with folders ending in `/`. It lists what stays private: how kviqi.com is hosted, design prototypes, and anything with private details. When you add something private to the repo, add it here in the same pull request.
