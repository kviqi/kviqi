---
paths:
  - '{app,config}/**/*.php'
---

# Appconfig

## Queue every job on ai
The main worker listens to the `ai` queue. Do not dispatch onto `default` or any other queue name. Jobs call `onQueue('ai')`. Broadcast events set `$broadcastQueue = 'ai'`. The queue connection's queue name falls back to `ai`. The one exception is `RunApiAgentJob`, which runs for up to ten minutes: it goes on the `agents` connection and queue, with its own worker and `retry_after`.
