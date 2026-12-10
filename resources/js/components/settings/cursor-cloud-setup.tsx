import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { DialogFormField } from '@/components/dialog-form-field';
import { SharedRuntimeCheckbox } from '@/components/settings/shared-runtime-checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { store as storeCursorCloud } from '@/routes/runtimes/cursor-cloud';

export interface ICursorCloudSetupProps {
    /** Whether you may add one the whole stack shares. */
    canShare: boolean;
}

/**
 * Adds Cursor Cloud as a place to run coding agents, with no machine of your
 * own: kviqi starts Cursor cloud agents with your Cursor API key.
 */
export function CursorCloudSetup({ canShare }: ICursorCloudSetupProps) {
    const [shared, setShared] = useState(false);

    return (
        <Form
            {...storeCursorCloud.form()}
            disableWhileProcessing
            resetOnSuccess
            className="grid gap-3.5"
        >
            {({ processing, errors }) => (
                <>
                    <p className="text-[13px] text-muted-foreground">
                        Create an API key in the{' '}
                        <a
                            href="https://cursor.com/dashboard"
                            target="_blank"
                            rel="noreferrer noopener"
                            className="font-medium text-primary underline-offset-2 hover:underline"
                        >
                            Cursor dashboard
                        </a>
                        , and give Cursor&apos;s GitHub app access to your
                        repositories.
                    </p>
                    <DialogFormField
                        label="Cursor API key"
                        htmlFor="cursor-api-key"
                        hint="Stored encrypted. kviqi only uses it to start and follow your agents' runs."
                        error={errors.api_key}
                    >
                        <Input
                            id="cursor-api-key"
                            name="api_key"
                            type="password"
                            autoComplete="off"
                            required
                        />
                    </DialogFormField>
                    <SharedRuntimeCheckbox
                        id="cursor-shared"
                        canShare={canShare}
                        checked={shared}
                        onChange={setShared}
                        error={errors.shared}
                    />
                    <Button
                        type="submit"
                        disabled={processing}
                        className="justify-self-start"
                    >
                        {processing ? <Spinner /> : null}
                        Add Cursor Cloud
                    </Button>
                </>
            )}
        </Form>
    );
}
