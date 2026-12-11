import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { approve } from '@/routes/runtimes';

export interface IPairWithCodeFormProps {
    /** Filled in when a computer's link brought you here. */
    code: string;
}

/** Approve the pairing code a computer shows: the desktop app or `kviqi setup`. */
export function PairWithCodeForm({ code }: IPairWithCodeFormProps) {
    return (
        <Form {...approve.form()} disableWhileProcessing>
            {({ processing, errors }) => (
                <>
                    <div className="flex flex-wrap items-center gap-2">
                        <Input
                            id="user_code"
                            name="user_code"
                            defaultValue={code}
                            placeholder="Pairing code"
                            aria-label="Pairing code"
                            autoComplete="off"
                            autoFocus={code === ''}
                            required
                            aria-invalid={errors.user_code ? true : undefined}
                            className="w-36 bg-background"
                        />
                        <Input
                            id="runtime_name"
                            name="name"
                            placeholder="Name, such as Work laptop"
                            aria-label="Name for this computer"
                            aria-describedby="runtime_name_hint"
                            autoComplete="off"
                            maxLength={255}
                            aria-invalid={errors.name ? true : undefined}
                            className="min-w-0 flex-1 bg-background"
                        />
                        <Button
                            type="submit"
                            disabled={processing}
                            className="min-h-11 sm:min-h-[38px]"
                        >
                            {processing ? <Spinner /> : null}
                            Approve
                        </Button>
                    </div>
                    <p
                        id="runtime_name_hint"
                        className="mt-1.5 text-xs text-muted-foreground"
                    >
                        The name you'll pick it by when an agent should run
                        there. Leave it empty to use the computer's own name.
                    </p>
                    <InputError className="mt-1.5" message={errors.name} />
                    <InputError className="mt-1.5" message={errors.user_code} />
                </>
            )}
        </Form>
    );
}
