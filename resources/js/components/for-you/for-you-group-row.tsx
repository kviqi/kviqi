import { Check, Mail, MailOpen, Undo2 } from 'lucide-react';
import { ContainerDot } from '@/components/containers/container-dot';
import { ForYouIconButton } from '@/components/for-you/for-you-icon-button';
import { ForYouPill } from '@/components/for-you/for-you-pill';
import { ForYouRemindMenu } from '@/components/for-you/for-you-remind-menu';
import { ForYouRow, ForYouRowCount } from '@/components/for-you/for-you-row';
import type { IUseForYouActionsReturn } from '@/hooks/use-for-you-actions';
import {
    formatRemindAt,
    groupCountLabel,
    groupPillOf,
    groupTitle,
    isGroupNew,
} from '@/lib/for-you';
import type { TForYouGroup, TForYouView } from '@/lib/for-you';
import { formatRelativeTime } from '@/lib/format-relative-time';

export interface IForYouGroupRowProps {
    group: TForYouGroup;
    view: TForYouView;
    isSelected: boolean;
    onSelect(): void;
    actions: IUseForYouActionsReturn;
}

/** A task that changed, as one row: who changed it last, what they said, and its verdict. */
export function ForYouGroupRow({
    group,
    view,
    isSelected,
    onSelect,
    actions,
}: IForYouGroupRowProps) {
    const latest = group.lines[0];
    const pill = groupPillOf(group);
    const count = groupCountLabel(group);
    const isNew = view === 'inbox' && isGroupNew(group);
    const isDone = view === 'done';

    return (
        <ForYouRow
            isSelected={isSelected}
            isNew={isNew}
            onSelect={onSelect}
            author={{ name: latest.actor_name, isAgent: latest.from_agent }}
            title={groupTitle(group)}
            titleAside={count ? <ForYouRowCount label={count} /> : null}
            latest={
                <>
                    {pill ? <ForYouPill pill={pill} /> : null}
                    <span className="truncate">
                        <span className="font-medium text-foreground/80">
                            {latest.actor_name ?? 'kviqi'}
                        </span>{' '}
                        {latest.body}
                    </span>
                </>
            }
            project={
                group.task ? (
                    <>
                        <ContainerDot
                            publicId={group.task.main_container.public_id}
                        />
                        <span className="truncate">
                            {group.task.main_container.name}
                        </span>
                    </>
                ) : null
            }
            time={
                group.remind_at
                    ? `Back ${formatRemindAt(group.remind_at)}`
                    : formatRelativeTime(group.updated_at)
            }
            actions={
                isDone ? (
                    <ForYouIconButton
                        icon={Undo2}
                        label="Back to the inbox"
                        onClick={() => actions.restoreGroup(group)}
                    />
                ) : (
                    <>
                        <ForYouRemindMenu
                            onPick={(at) => actions.remindGroup(group, at)}
                            onBringBack={
                                group.remind_at
                                    ? () => actions.remindGroup(group, null)
                                    : undefined
                            }
                        />
                        {view === 'inbox' ? (
                            <ForYouIconButton
                                icon={isNew ? MailOpen : Mail}
                                label={isNew ? 'Mark read' : 'Mark unread'}
                                onClick={() => actions.toggleRead(group)}
                            />
                        ) : null}
                        <ForYouIconButton
                            icon={Check}
                            label="Done"
                            isOutlined
                            onClick={() => actions.markDone(group)}
                        />
                    </>
                )
            }
        />
    );
}
