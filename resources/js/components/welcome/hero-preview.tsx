import type { ReactNode } from 'react';
import { AgentTag } from '@/components/inbox/agent-tag';
import { StatusPill } from '@/components/status-sets/status-pill';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

export interface IPreviewCardProps {
    title: string;
    /** A muted line after the title, such as "· 6 people". */
    subtitle: string;
    className?: string;
    children: ReactNode;
}

/** A made-up window of the app: a titled card for a front-page picture, hidden from screen readers. */
export function PreviewCard({
    title,
    subtitle,
    className,
    children,
}: IPreviewCardProps) {
    return (
        <div
            aria-hidden
            className={cn(
                'overflow-hidden rounded-2xl border border-border bg-card text-card-foreground',
                className,
            )}
        >
            <p className="border-b border-border px-4 py-3 font-extrabold">
                {title}{' '}
                <span className="text-[13px] font-medium text-muted-foreground">
                    {subtitle}
                </span>
            </p>
            {children}
        </div>
    );
}

interface IPreviewMessageProps {
    author: { name: string; avatar_emoji?: string };
    /** "Agent" or "Tool" beside the name; a person has none. */
    tag?: string;
    time: string;
    children: ReactNode;
}

/** One message in a made-up thread: an avatar tile, the name, the text. */
export function PreviewMessage({
    author,
    tag,
    time,
    children,
}: IPreviewMessageProps) {
    return (
        <div className="flex gap-2.5">
            <UserAvatar
                user={author}
                variant="tile"
                className="size-[30px] rounded-lg text-[13px]"
            />
            <div className="min-w-0 text-[14.5px] leading-normal">
                <p className="flex items-center gap-1.5 text-sm">
                    <b>{author.name}</b>
                    {tag ? <AgentTag label={tag} /> : null}
                    <span className="text-xs text-muted-foreground">
                        {time}
                    </span>
                </p>
                {children}
            </div>
        </div>
    );
}

/** An @mention in a made-up message. */
export function PreviewMention({ name }: { name: string }) {
    return (
        <span className="rounded-[4px] bg-primary/10 px-0.5 font-medium text-primary">
            @{name}
        </span>
    );
}

export interface IHeroPreviewProps {
    /** The AI tool the agent ran with, which follows the hero's headline. */
    toolName: string;
}

/**
 * A made-up task with an agent on it: you tag it, it answers and proposes
 * two subtasks for your approval. Decoration, so it is hidden from screen
 * readers; the hero's text says the same thing.
 */
export function HeroPreview({ toolName }: IHeroPreviewProps) {
    return (
        <div
            aria-hidden
            className="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-[0_24px_60px_-24px_rgb(27_34_50/0.3)]"
        >
            <div className="flex items-center gap-2.5 border-b border-border px-4 py-3.5">
                <StatusPill name="In progress" color="var(--primary)" />
                <span className="truncate text-[15px] font-bold">
                    Find out why checkout is slow on mobile
                </span>
            </div>
            <div className="flex flex-col gap-4 p-4">
                <PreviewMessage author={{ name: 'Ida Lund' }} time="10:02">
                    <p>
                        <PreviewMention name="Researcher" /> can you dig into
                        this before standup?
                    </p>
                </PreviewMessage>
                <PreviewMessage
                    author={{ name: 'Researcher', avatar_emoji: '🔎' }}
                    tag="Agent"
                    time="10:04"
                >
                    <p>
                        Three images on the payment step are 2–4 MB each and
                        block the first paint. Compressing them should save
                        about 1.8 s. I'd split it into two subtasks.
                    </p>
                    <div className="mt-2.5 rounded-xl border border-border bg-muted/40 px-3.5 py-3">
                        <p className="text-[13px] font-bold">Add 2 subtasks?</p>
                        <p className="mt-1 text-[13px] text-muted-foreground">
                            Compress payment images · Lazy-load the card logos
                        </p>
                        <div className="mt-2.5 flex gap-2">
                            <span className="rounded-md bg-primary px-3 py-1 text-[13px] font-semibold text-primary-foreground">
                                Approve
                            </span>
                            <span className="rounded-md border border-border px-3 py-1 text-[13px] font-semibold">
                                Decline
                            </span>
                        </div>
                    </div>
                    <p className="mt-2 text-xs text-muted-foreground">
                        Ran on Ida's laptop with {toolName} · 41 s
                    </p>
                </PreviewMessage>
            </div>
        </div>
    );
}
