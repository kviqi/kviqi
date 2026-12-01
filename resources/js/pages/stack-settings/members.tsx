import { Head } from '@inertiajs/react';
import { InviteList } from '@/components/members/invite-list';
import { InviteMemberForm } from '@/components/members/invite-member-form';
import { MemberList } from '@/components/members/member-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { index as membersIndex } from '@/routes/members';

export interface IMembersPageProps {
    members: App.Actions.Stack.Data.StackUserData[];
    invites: App.Actions.Stack.Data.StackInviteData[];
}

export default function Members({ members, invites }: IMembersPageProps) {
    return (
        <>
            <Head title="Members" />

            <SettingsPageHeader
                title="Members"
                description="The people in your stack. Admins manage members and stack settings. A stack always keeps at least one admin."
            />

            <SettingsCard title="Invite someone">
                <InviteMemberForm />
            </SettingsCard>

            <SettingsCard title="People">
                <div className="px-5 pb-5">
                    <MemberList members={members} />
                </div>
            </SettingsCard>

            <SettingsCard title="Waiting invites">
                <div className="px-5 pb-5">
                    <InviteList invites={invites} />
                </div>
            </SettingsCard>
        </>
    );
}

Members.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'Members',
            href: membersIndex(),
        },
    ],
};
