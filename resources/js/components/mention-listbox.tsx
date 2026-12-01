import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { useFlipWhenClipped } from '@/hooks/use-flip-when-clipped';
import type { IUseMentionAtCursorReturn } from '@/hooks/use-mention-at-cursor';
import { mentionOptionId } from '@/lib/mention-at-cursor';
import { cn } from '@/lib/utils';

export interface IMentionListboxProps<TCandidate> {
    mention: Pick<
        IUseMentionAtCursorReturn<TCandidate>,
        'listId' | 'suggestions' | 'activeIndex' | 'select'
    >;
    /** A heading above a run of options, such as "Agents"; shown when it changes. */
    groupLabel?(candidate: TCandidate): string;
    renderOption(candidate: TCandidate, isActive: boolean): ReactNode;
    /** Where it sits and how wide and tall it is. */
    className: string;
    /** Each option's look; the picked one has `aria-selected`. */
    optionClassName: string;
}

/**
 * Who matches the `@` being typed, above the text box, or below it when the
 * area that clips it has no room above. The text box's arrows move through
 * it, and a click picks without taking focus from the text.
 */
export function MentionListbox<TCandidate extends { email: string }>({
    mention,
    groupLabel,
    renderOption,
    className,
    optionClassName,
}: IMentionListboxProps<TCandidate>) {
    const { listId, suggestions, activeIndex, select } = mention;
    const listRef = useFlipWhenClipped<HTMLDivElement>(suggestions.length);

    if (suggestions.length === 0) {
        return null;
    }

    return (
        <div
            ref={listRef}
            id={listId}
            role="listbox"
            aria-label="Mention"
            className={cn(
                'absolute bottom-full z-20 mb-1 overflow-y-auto border border-border bg-popover text-popover-foreground shadow-md data-[side=bottom]:top-full data-[side=bottom]:bottom-auto data-[side=bottom]:mt-1 data-[side=bottom]:mb-0',
                className,
            )}
        >
            {suggestions.map((candidate, index) => {
                const group = groupLabel?.(candidate);
                const startsGroup =
                    group !== undefined &&
                    (index === 0 ||
                        groupLabel?.(suggestions[index - 1]) !== group);
                const isActive = index === activeIndex;

                return (
                    <Fragment key={candidate.email}>
                        {startsGroup ? (
                            <div
                                role="presentation"
                                className="px-2 pt-1.5 pb-1 text-xs font-semibold text-muted-foreground"
                            >
                                {group}
                            </div>
                        ) : null}
                        <div
                            id={mentionOptionId(listId, index)}
                            role="option"
                            aria-selected={isActive}
                            onMouseDown={(event) => event.preventDefault()}
                            onClick={() => select(candidate)}
                            className={cn('cursor-pointer', optionClassName)}
                        >
                            {renderOption(candidate, isActive)}
                        </div>
                    </Fragment>
                );
            })}
        </div>
    );
}
