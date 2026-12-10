import { RuntimeRiskNotice } from '@/components/agents/runtime-risk-notice';
import { PairWithCodeForm } from '@/components/settings/pair-with-code-form';
import { SettingsCard } from '@/components/settings/settings-card';

export interface IApprovePairingCardProps {
    /** The pairing code from the link the computer opened. */
    code: string;
}

/**
 * Shown first when a computer sent you here to approve it: the kviqi desktop
 * app turning on agents, or `kviqi setup`. Nothing needs installing for it.
 */
export function ApprovePairingCard({ code }: IApprovePairingCardProps) {
    return (
        <SettingsCard
            title="Approve this computer"
            description={
                <>
                    A computer asked to run your agents, from the kviqi desktop
                    app or <code className="font-mono">kviqi setup</code>. Check
                    that it shows the same code, then approve it. There’s
                    nothing to install. <RuntimeRiskNotice />
                </>
            }
            className="border-primary/40"
        >
            <div className="px-5 pb-5">
                <PairWithCodeForm code={code} />
            </div>
        </SettingsCard>
    );
}
