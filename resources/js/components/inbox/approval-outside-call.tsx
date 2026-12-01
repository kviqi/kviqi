import { Plug } from 'lucide-react';

export interface IApprovalOutsideCallProps {
    call: App.Actions.AgentApproval.Data.ProposedOutsideCallData;
    /** What the call answered, once it was made. */
    result: string | null;
}

/**
 * A proposed call to an outside service's tool: the service, the tool and
 * exactly what would be sent, then what it answered once approved.
 */
export function ApprovalOutsideCall({
    call,
    result,
}: IApprovalOutsideCallProps) {
    return (
        <>
            <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <Plug className="size-3.5 shrink-0" aria-hidden />
                {call.connection}:{' '}
                <span className="font-mono">{call.tool}</span>
            </p>
            <div className="space-y-1.5">
                <p className="text-xs font-medium text-muted-foreground">
                    What it sends
                </p>
                <pre className="max-h-64 overflow-auto rounded-lg bg-muted/60 px-3 py-2 font-mono text-xs whitespace-pre-wrap">
                    {call.arguments}
                </pre>
            </div>
            {result ? (
                <p className="line-clamp-6 text-xs text-muted-foreground">
                    {result}
                </p>
            ) : null}
        </>
    );
}
