import { AssignedAvatarStack } from '@/components/containers/task-assign-box-parts';
import type { TContainerMemberData } from '@/components/containers/types';

const MAX_VISIBLE_MEMBERS = 4;

export interface IContainerMemberAvatarsProps {
    members: TContainerMemberData[];
}

/** The container's people as overlapping tiles, then "+N". */
export function ContainerMemberAvatars({
    members,
}: IContainerMemberAvatarsProps) {
    if (members.length === 0) {
        return null;
    }

    return (
        <span
            role="group"
            aria-label={`${members.length} ${members.length === 1 ? 'member' : 'members'}`}
            title={members.map((member) => member.name).join(', ')}
        >
            <AssignedAvatarStack
                people={members}
                max={MAX_VISIBLE_MEMBERS}
                avatarClassName="size-7 rounded-[7px]"
            />
        </span>
    );
}
