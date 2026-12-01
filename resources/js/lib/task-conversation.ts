import type { TTaskCommentData } from '@/lib/task-comment-helpers';

type TAgentRunData = App.Actions.AgentRun.Data.AgentRunData;

/** Which part of a task's conversation shows. */
export type TTaskConversationFilter = 'all' | 'comments' | 'runs';

/** How the composer sends: a comment, or a run for an agent. */
export type TTaskComposerMode = 'comment' | 'agent';

export type TTaskConversationItem =
    | { kind: 'comment'; key: string; at: string; comment: TTaskCommentData }
    | { kind: 'ask'; key: string; at: string; run: TAgentRunData }
    | { kind: 'run'; key: string; at: string; run: TAgentRunData };

/**
 * A run as the conversation shows it: the ask as a message from the person
 * who asked, then the agent's answer. A run whose asker is unknown is the
 * agent's message alone, which quotes the ask; so is a run started from a
 * comment, since that comment is the ask.
 */
function runConversationItems(run: TAgentRunData): TTaskConversationItem[] {
    const answer: TTaskConversationItem = {
        kind: 'run',
        key: `run-${run.public_id}`,
        at: run.created_at,
        run,
    };

    return run.requester_name === null || run.comment_public_id !== null
        ? [answer]
        : [
              {
                  kind: 'ask',
                  key: `ask-${run.public_id}`,
                  at: run.created_at,
                  run,
              },
              answer,
          ];
}

/**
 * The comments without the ones in `hiddenIds`, top-level or replies, as
 * threads keep their place.
 */
function withoutComments(
    comments: TTaskCommentData[],
    hiddenIds: Set<string>,
): TTaskCommentData[] {
    return comments
        .filter((comment) => !hiddenIds.has(comment.public_id))
        .map((comment) =>
            comment.replies.some((reply) => hiddenIds.has(reply.public_id))
                ? {
                      ...comment,
                      replies: comment.replies.filter(
                          (reply) => !hiddenIds.has(reply.public_id),
                      ),
                  }
                : comment,
        );
}

/**
 * Comment threads and agent runs in one list, oldest first, as a chat reads.
 * A thread sits where its first comment was written, and an ask comes right
 * before its answer (the sort keeps their order). A comment or reply that
 * holds a run's answer is left out, since the run's message shows it.
 */
export function buildTaskConversationItems(
    comments: TTaskCommentData[],
    runs: TAgentRunData[],
    filter: TTaskConversationFilter,
): TTaskConversationItem[] {
    const answerCommentIds = new Set(
        runs.flatMap((run) =>
            run.result_comment_public_id === null
                ? []
                : [run.result_comment_public_id],
        ),
    );
    const commentItems: TTaskConversationItem[] =
        filter === 'runs'
            ? []
            : withoutComments(comments, answerCommentIds).map((comment) => ({
                  kind: 'comment',
                  key: `comment-${comment.public_id}`,
                  at: comment.created_at,
                  comment,
              }));
    const runItems: TTaskConversationItem[] =
        filter === 'comments' ? [] : runs.flatMap(runConversationItems);

    return [...commentItems, ...runItems].sort(
        (first, second) =>
            new Date(first.at).getTime() - new Date(second.at).getTime(),
    );
}
