# Routines

A routine is an agent that works on a schedule by itself: "every Friday at 8, write the status of the kviqi launch".

## Make one

Open **Routines** in the sidebar and choose **New routine**, use the `create_routine` tool from your own AI through the [personal MCP](mcp.md), or ask one of your general agents in a chat ("send me the launch status every Friday at 8"). A routine has:

- **Agent:** one of your general agents, or a shared one. It runs on that agent's machine.
- **Schedule:** every 1, 2, 3, 4, 6, 8 or 12 hours (counted from midnight), daily at a time, weekly on some days at a time, or monthly on a day. Always in a time zone.
- **Instructions:** what to do, in plain words. Name skills it should use if you like.
- **Scope:** optionally one project, list or sprint. The run sees stack-wide containers plus its scope.
- **May do:** for each of Comment, Tasks, Statuses, Chat and Files: **Off**, **Ask first** (it becomes an approval card for you) or **Do it** (done straight away). Comment, Tasks, Statuses and Files need a scope. Comment set to **Do it** also lets the agent ask Greptile to review pull requests on tasks in the scope, when the stack has a Greptile key; **Ask first** doesn't. Files lets the agent save Markdown and text files, such as a weekly report, to the scope's Files.
- **Delivers to:** your inbox (your conversation with the agent), a chat or channel you're in, a task's comments, or email addresses.

Start from a template if you like: *Weekly project status*, *Daily project standup* (emailed to you), *Weekly report to files* (saves a Markdown report to project Files), *Project chat to tasks* (turns chat action items into proposed tasks), *Overdue task check-in* (proposes comments on overdue tasks), *Daily stale tasks*, *Tasks waiting for review* or *Weekly finished work*. Each comes with a built-in skill that says how to do the job (a workspace, project or agent skill with the same name wins over it), plus a suggested schedule, delivery and safe **Ask first** permissions you can adjust.

At most 10 active routines per person and 50 per stack.

## How it runs

- The agent's machine has to be on. kviqi starts due routines when the runtime syncs, like follow-ups.
- A run less than 12 hours late (or less than its interval, if shorter) still runs once. Older ones are skipped, shown as **Missed**, and you get one note.
- One run at a time. Each run gets the last successful answer, so "what changed since last week" works.
- After 3 failed runs in a row it pauses itself and tells you. It also pauses when you lose access to its agent, scope or delivery target.
- A run sees only what you see, and writes only in its scope and only what May do allows. Changing May do, or deleting the routine, applies to a run that is already going.

## Agents propose routines

A general agent can list your routines and their recent runs, and offers a routine when something you ask sounds recurring. If you agree, it proposes one with `propose_routine`, or a change, pause, resume or delete with `propose_routine_change`. Each proposal is an approval card showing the whole routine (or what changes), with any Do it marked; nothing happens until you approve, and it is checked again when you do. An agent proposes only routines that use itself and changes only those, and a routine's own runs can't propose routines. A routine made this way shows which agent proposed it.

## Email

Email needs a real mailer on the server (not `log` or `array`); without one the email options are hidden.

- **Delivers to email:** the run's answer is emailed to the addresses you set, and also lands in your inbox.
- **May do: Email** gives the agent a `send_email` tool, so it can write its own emails, for example one per supplier. Ask first makes each one an approval card; Do it sends straight away.
- **Allowed recipients:** addresses or whole domains (`@supplier.dk`). When set, the agent can't email anyone else. Without them, Do it can email anyone, so a misleading comment or document could steer it.
- Emails come from kviqi's address with you as Reply-To and a footer naming the agent, you and the routine. An email to only you has a link to pause the routine.
- Every email is kept in the run's history. kviqi sets no sending limits.

## Who manages it

You change, pause, resume, run now and delete your own routines. Stack admins can see, pause and delete anyone's, and turn routines off for the stack in **Stack settings → Routines**. While they're off, nothing starts.

## MCP

`list_routine_templates`, `list_routines`, `get_routine`, `create_routine`, `update_routine`, `pause_routine`, `resume_routine`, `delete_routine`, `run_routine_now`, `list_routine_runs` and, for stack admins, `set_routines_enabled`.
