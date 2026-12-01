import type { TContainerTaskData } from '@/components/containers/types';
import { cn } from '@/lib/utils';

type TTag = TContainerTaskData['tags'][number];

const COLOR_CLASSES: Record<TTag['color'], string> = {
    red: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    orange: 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300',
    yellow: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-300',
    green: 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300',
    blue: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    purple: 'bg-purple-100 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300',
    pink: 'bg-pink-100 text-pink-700 dark:bg-pink-500/15 dark:text-pink-300',
    gray: 'bg-muted text-muted-foreground',
};

export interface ITaskTagBadgesProps {
    tags: TTag[];
    className?: string;
}

/** Tags as soft pills in their own color, each with its name. */
export function TaskTagBadges({ tags, className }: ITaskTagBadgesProps) {
    if (tags.length === 0) {
        return null;
    }

    return (
        <div
            className={cn(
                'flex min-w-0 flex-wrap items-center gap-1',
                className,
            )}
        >
            {tags.map((tag) => (
                <span
                    key={tag.public_id}
                    className={cn(
                        'max-w-32 truncate rounded-[5px] px-[7px] py-0.5 text-xs leading-4 font-medium',
                        COLOR_CLASSES[tag.color],
                    )}
                    title={`${tag.name} (${tag.scope === 'global' ? 'global' : 'container'} tag)`}
                >
                    {tag.name}
                </span>
            ))}
        </div>
    );
}
