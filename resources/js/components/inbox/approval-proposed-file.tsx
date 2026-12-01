import { CircleAlert, FileText, ListChecks } from 'lucide-react';
import { useState } from 'react';
import {
    ApprovalFileText,
    hasHiddenParts,
} from '@/components/inbox/approval-file-text';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useProposedFileText } from '@/hooks/use-proposed-file-text';
import { formatFileSize } from '@/lib/project-files';

type TProposedFileData = App.Actions.AgentApproval.Data.ProposedFileData;

export interface IApprovalProposedFileProps {
    approvalPublicId: string;
    file: TProposedFileData;
}

/** The warning for text a formatted view would hide. */
export const HIDDEN_PARTS_WARNING =
    'This file has hidden parts, such as HTML comments. Check the raw text.';

/**
 * A file an agent wants to save in a project: its name, where it goes,
 * whether it is a new version, its size, and its text as it would be stored.
 * The card has its start; the whole of it loads on request.
 */
export function ApprovalProposedFile({
    approvalPublicId,
    file,
}: IApprovalProposedFileProps) {
    const [wantsWhole, setWantsWhole] = useState(false);
    const whole = useProposedFileText(
        approvalPublicId,
        file.truncated && wantsWhole,
    );
    const text = whole.content ?? file.preview;

    return (
        <div className="space-y-2.5">
            <div>
                <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <FileText className="size-3.5 shrink-0" aria-hidden />
                    {file.is_new_version ? 'New version' : 'New file'}
                </p>
                <p className="text-[15px] font-semibold break-words">
                    {file.name}
                </p>
                <p className="text-[13px] text-muted-foreground">
                    In {file.project_name} · {formatFileSize(file.size)}
                </p>
                {file.task_title ? (
                    <p className="mt-0.5 inline-flex max-w-full items-center gap-1.5 text-[13px] text-muted-foreground">
                        <ListChecks className="size-3.5 shrink-0" aria-hidden />
                        <span className="truncate">On {file.task_title}</span>
                    </p>
                ) : null}
            </div>
            {hasHiddenParts(text) ? (
                <Alert>
                    <CircleAlert aria-hidden />
                    <AlertDescription>{HIDDEN_PARTS_WARNING}</AlertDescription>
                </Alert>
            ) : null}
            <ApprovalFileText name={file.name} text={text} />
            {file.truncated && whole.content === null ? (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={whole.isLoading}
                    onClick={() => setWantsWhole(true)}
                >
                    {whole.isLoading ? <Spinner /> : null}
                    {whole.failed
                        ? 'Couldn’t load the rest. Try again'
                        : 'Show the whole file'}
                </Button>
            ) : null}
        </div>
    );
}
