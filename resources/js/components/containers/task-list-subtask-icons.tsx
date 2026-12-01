import { cn } from '@/lib/utils';

export function TaskListSubtaskBranchIcon({
    className,
}: {
    className?: string;
}) {
    return (
        <svg
            width="13"
            height="13"
            viewBox="0 0 14 14"
            fill="none"
            aria-hidden="true"
            className={cn('shrink-0', className)}
        >
            <path
                d="M4 2V7C4 8.1 4.9 9 6 9H10"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="round"
            />
            <path
                d="M8 7L10 9L8 11"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
