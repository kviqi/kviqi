# Security

Please don't report security problems in public issues.

Report them privately through GitHub: on [kviqi/kviqi](https://github.com/kviqi/kviqi), open **Security**, then **Report a vulnerability**. Say what you found, how to reproduce it, and what it lets someone do.

You'll get an answer within a week. Fixes go into the next release, and the [changelog](CHANGELOG.md) says what was fixed once it's out.

Only the latest release gets security fixes.

## What's in scope

- The kviqi server: the web app, its API and its MCP servers
- The `kviqi` runtime in `services/runtime`
- The desktop app in `apps/desktop`

Agents run the AI tools you installed, under your own login, on a machine you chose. What those tools do there is outside kviqi's control. A way to make kviqi itself do more than it should, such as reach another stack's data or get past an approval, is in scope.
