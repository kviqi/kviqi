# kviqi machine for Coder

A Coder template for a Docker workspace that runs kviqi, so agents run while your laptop is closed.

The template holds **no logins**. Claude Code and GitHub are signed in once inside the workspace, by the person whose workspace it is, and the logins stay in its home folder. kviqi never handles them: it runs the official `claude` on the workspace, which uses whatever login is there.

Each workspace gets:

- An Ubuntu 26.04 image with git, Node.js 22 with npm, PHP 8.5 with Composer, and the GitHub CLI. Add your projects' tools to `build/Dockerfile`.
- Claude Code and kviqi, installed and kept up to date in the home folder.
- A home folder on a Docker volume, so the pairing, the logins and cloned repositories survive restarts and template updates.

## What you need

- A Linux server with Docker and Coder. One small VM is enough for one workspace: 4 cores and 8 GB of memory.
- A Coder user for each person who has a workspace.
- A way for Claude Code to sign in: your Claude subscription, an Anthropic API key, or a Google Cloud project with Claude in Vertex AI.

## Set it up

1. Push the template from this folder:

    ```bash
    coder templates push kviqi
    ```

2. In kviqi, open **Runtimes**:
    - For your own machine, choose **Connect this computer**, make the install command and copy the token after `--token`.
    - For a machine the stack shares, choose **Make a shared install token** under **Add a shared machine** (stack admins only).

    Either token works once, for 10 minutes.

3. In Coder, create a workspace from the template. Set **kviqi server** to your kviqi address, and paste the token into **kviqi install token**.
4. Once it runs, sign in once in its terminal (`coder ssh <workspace>` works from any computer):

    ```bash
    gh auth login
    ```

    ```bash
    claude
    ```

    In Claude, type `/login`. It shows a link to open in your own browser. To use an API key or Vertex AI instead, set it up as on any machine: see [Claude Code](../../../docs/features/agents.md#claude-code) and [Google Cloud Vertex AI](../../../docs/features/agents.md#google-cloud-vertex-ai).

5. Restart the workspace, so git uses the GitHub login. It appears under **Runtimes**. Pick it for your agents.

A machine the stack shares should use the company's logins: see [Shared agents](../../../docs/features/agents.md#shared-agents).

Several workspaces fit on one Coder server, each with its own container and home folder. Size the server for how many run at once.

## When something is wrong

- **The workspace doesn't show up in kviqi:** open a terminal in the workspace and read `/tmp/coder-startup-script.log`. A token that expired or was used already says so. Make a new one, put it in the workspace's parameters and restart it. The log also says when GitHub isn't signed in.
- **Runs fail:** read `~/kviqi.log`, and run `kviqi doctor` in the workspace's terminal.
- **Updating kviqi or Claude Code:** restart the workspace. The startup script updates both.
