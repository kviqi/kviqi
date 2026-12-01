import { Head, usePage } from '@inertiajs/react';
import { CircleCheckIcon } from 'lucide-react';
import { ApproveDeviceSignIn } from '@/components/device-sign-in/approve-device-sign-in';
import { DeviceCodeLookup } from '@/components/device-sign-in/device-code-lookup';

type DeviceApprovePageProps = {
    sign_in: App.Actions.DeviceSignIn.Data.DeviceSignInRequestData | null;
    code: string;
};

export default function DeviceApprove({
    sign_in: signIn,
    code,
}: DeviceApprovePageProps) {
    const { flash } = usePage();
    const wasJustApproved = flash.device_signed_in === true;

    return (
        <>
            <Head title="Sign in to the desktop app" />

            {signIn !== null && <ApproveDeviceSignIn signIn={signIn} />}

            {wasJustApproved && (
                <div className="flex flex-col items-center gap-2 rounded-lg border p-6 text-center">
                    <CircleCheckIcon className="size-8 text-primary" />
                    <p className="font-medium">You are signed in.</p>
                    <p className="text-sm text-muted-foreground">
                        You can go back to the app now.
                    </p>
                </div>
            )}

            {signIn === null && !wasJustApproved && (
                <div className="flex flex-col gap-4">
                    {code !== '' && (
                        <p className="text-center text-sm text-muted-foreground">
                            This code is not valid or has expired. Start signing
                            in again in the app.
                        </p>
                    )}
                    <DeviceCodeLookup code={code} />
                </div>
            )}
        </>
    );
}

DeviceApprove.layout = {
    title: 'Sign in to the desktop app',
    description: 'Approve the code shown in the kviqi app.',
};
