import type { ReactNode } from 'react';
import { ForYouAvatar } from '@/components/for-you/for-you-avatar';
import { formatRelativeTime } from '@/lib/format-relative-time';

export interface IForYouDetailIntroProps {
    author: { name: string; isAgent: boolean };
    /** When it happened. */
    at: string;
    title: string;
    body: string;
    /** On the right of the author, such as a verdict. */
    aside?: ReactNode;
}

/**
 * The top of the detail pane: who it is from and when, its title, and what
 * they said in full.
 */
export function ForYouDetailIntro({
    author,
    at,
    title,
    body,
    aside,
}: IForYouDetailIntroProps) {
    return (
        <>
            <div className="flex items-center gap-3">
                <ForYouAvatar
                    name={author.name}
                    isAgent={author.isAgent}
                    size="lg"
                />
                <div className="flex min-w-0 flex-col">
                    <span className="truncate font-semibold">
                        {author.name}
                    </span>
                    <span className="text-[13px] text-muted-foreground">
                        {formatRelativeTime(at)}
                    </span>
                </div>
                {aside}
            </div>
            <h2 className="text-[19px] leading-snug font-semibold">{title}</h2>
            <p className="rounded-xl border bg-background px-4 py-3.5 text-[14px] leading-relaxed break-words whitespace-pre-wrap">
                {body}
            </p>
        </>
    );
}
