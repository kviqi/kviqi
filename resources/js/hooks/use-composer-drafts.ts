import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useId,
    useState,
} from 'react';

type TReportComposerDraft = (composerId: string, hasDraft: boolean) => void;

/**
 * Where composers report unsent text: the task sheet provides it, so closing
 * the sheet, switching between sheet and modal, and realtime reloads all wait
 * for drafts as they do for unsaved edits.
 */
export const ComposerDraftContext = createContext<TReportComposerDraft | null>(
    null,
);

export interface IUseComposerDraftsReturn {
    /** True while any composer inside has unsent text. */
    hasDraft: boolean;
    reportDraft: TReportComposerDraft;
}

/** Tracks which composers inside a `ComposerDraftContext` have unsent text. */
export function useComposerDrafts(): IUseComposerDraftsReturn {
    const [draftIds, setDraftIds] = useState<ReadonlySet<string>>(
        () => new Set(),
    );

    const reportDraft = useCallback(
        (composerId: string, hasDraft: boolean): void => {
            setDraftIds((current) => {
                if (current.has(composerId) === hasDraft) {
                    return current;
                }

                const next = new Set(current);

                if (hasDraft) {
                    next.add(composerId);
                } else {
                    next.delete(composerId);
                }

                return next;
            });
        },
        [],
    );

    return { hasDraft: draftIds.size > 0, reportDraft };
}

/** Reports whether this composer has unsent text, until it unmounts. */
export function useReportComposerDraft(hasDraft: boolean): void {
    const reportDraft = useContext(ComposerDraftContext);
    const composerId = useId();

    useEffect(() => {
        if (reportDraft === null) {
            return;
        }

        reportDraft(composerId, hasDraft);

        return () => {
            reportDraft(composerId, false);
        };
    }, [composerId, hasDraft, reportDraft]);
}
