import { router } from '@inertiajs/react';
import { AtSign, Bot, MessageSquare, SquareCheckBig } from 'lucide-react';
import { toast } from 'sonner';
import { markdownPreview } from '@/lib/message-task';

/** The payload of `.Notified` on the person's own channel. */
export interface INotifiedEvent {
    /** A new toast with the same key replaces the one before it. */
    key: string;
    title: string;
    /** Markdown, shown as one plain line. */
    body: string;
    /** A path in the app, opened when the toast is clicked. */
    url: string;
    icon: 'message' | 'mention' | 'task' | 'agent';
}

const ICONS = {
    message: MessageSquare,
    mention: AtSign,
    task: SquareCheckBig,
    agent: Bot,
};

/**
 * True when the page `url` opens is the one on screen: the same path, and
 * every query it names (such as a chat's `?chat=`) set the same way.
 */
function isOpenPage(url: string): boolean {
    const target = new URL(url, window.location.origin);
    const current = new URLSearchParams(window.location.search);

    return (
        target.pathname === window.location.pathname &&
        [...target.searchParams].every(
            ([key, value]) => current.get(key) === value,
        )
    );
}

/**
 * Pops something up in a toast that opens its page when clicked. Nothing
 * shows while that page is already open.
 */
export function showNotificationToast(event: INotifiedEvent): void {
    if (isOpenPage(event.url)) {
        return;
    }

    const Icon = ICONS[event.icon];

    toast.custom(
        (id) => (
            <button
                type="button"
                onClick={() => {
                    toast.dismiss(id);
                    router.visit(event.url);
                }}
                className="flex w-[356px] max-w-full items-start gap-3 rounded-lg border bg-popover p-4 text-left text-popover-foreground shadow-lg transition-colors hover:bg-accent"
            >
                <Icon
                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span className="min-w-0 space-y-0.5">
                    <span className="block truncate text-sm font-medium">
                        {event.title}
                    </span>
                    <span className="line-clamp-2 block text-[13px] text-muted-foreground">
                        {markdownPreview(event.body)}
                    </span>
                </span>
            </button>
        ),
        { id: event.key },
    );
}
