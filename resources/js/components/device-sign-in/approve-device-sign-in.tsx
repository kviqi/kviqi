import { Form } from '@inertiajs/react';
import { ShieldAlertIcon } from 'lucide-react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { approve } from '@/routes/device';

type ApproveDeviceSignInProps = {
    signIn: App.Actions.DeviceSignIn.Data.DeviceSignInRequestData;
};

export function ApproveDeviceSignIn({ signIn }: ApproveDeviceSignInProps) {
    return (
        <Form {...approve.form()} className="flex flex-col gap-6">
            {({ processing, errors }) => (
                <>
                    <input
                        type="hidden"
                        name="user_code"
                        value={signIn.user_code}
                    />

                    <div className="flex flex-col items-center gap-2 rounded-lg border p-4 text-center">
                        <p className="text-sm text-muted-foreground">
                            Device name, as the app sent it
                        </p>
                        <p className="max-w-full font-mono text-sm break-all">
                            {signIn.device_name}
                        </p>
                        <p className="font-mono text-3xl font-semibold tracking-[0.3em]">
                            {signIn.user_code}
                        </p>
                    </div>

                    <Alert>
                        <ShieldAlertIcon />
                        <AlertDescription>
                            Approving gives this device full access to your
                            kviqi account. Only approve a code you started
                            yourself, on your own computer. You can revoke it
                            later in API token settings.
                        </AlertDescription>
                    </Alert>

                    <InputError message={errors.user_code} />

                    <div className="flex flex-col gap-3">
                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Approve
                        </Button>
                        <p className="text-center text-sm text-muted-foreground">
                            Not you? Close this page.
                        </p>
                    </div>
                </>
            )}
        </Form>
    );
}
