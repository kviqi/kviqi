import { Form } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import type { TStatusSetData } from '@/components/status-sets/types';
import { Spinner } from '@/components/ui/spinner';
import { update as updateStatusSet } from '@/routes/status-sets';

export interface IStatusSetNameFormProps {
    statusSet: TStatusSetData;
}

/**
 * The set's name as the page title, edited in place. Enter or leaving the
 * field saves it when it changed; Escape puts the saved name back.
 */
export function StatusSetNameForm({ statusSet }: IStatusSetNameFormProps) {
    return (
        <Form
            {...updateStatusSet.form(statusSet.key)}
            options={{ preserveScroll: true, preserveState: true }}
            onSuccess={() => toast.success('Status set updated')}
            onError={() => toast.error('Could not rename status set')}
            className="min-w-0 flex-1"
        >
            {({ processing, errors, recentlySuccessful }) => (
                <>
                    <div className="flex min-w-0 items-center gap-2">
                        <input
                            name="name"
                            aria-label="Status set name"
                            defaultValue={statusSet.name}
                            required
                            readOnly={processing}
                            className="-ml-1.5 w-full max-w-md min-w-0 truncate rounded-md bg-transparent px-1.5 py-0.5 text-[22px] font-bold text-foreground outline-none hover:bg-muted/60 focus-visible:bg-background focus-visible:ring-2 focus-visible:ring-ring"
                            onBlur={(event) => {
                                const input = event.currentTarget;

                                if (
                                    !processing &&
                                    input.value.trim() !== statusSet.name
                                ) {
                                    input.form?.requestSubmit();
                                }
                            }}
                            onKeyDown={(event) => {
                                if (
                                    event.key === 'Enter' &&
                                    event.currentTarget.value.trim() ===
                                        statusSet.name
                                ) {
                                    event.preventDefault();
                                    event.currentTarget.blur();

                                    return;
                                }

                                if (event.key === 'Escape') {
                                    event.currentTarget.value = statusSet.name;
                                    event.currentTarget.blur();
                                }
                            }}
                        />
                        {processing ? (
                            <Spinner className="text-muted-foreground" />
                        ) : null}
                        {recentlySuccessful ? (
                            <span className="inline-flex shrink-0 items-center gap-1 text-[13px] text-messages-done">
                                <Check className="size-3.5" aria-hidden />
                                Saved
                            </span>
                        ) : null}
                    </div>
                    <InputError message={errors.name} />
                </>
            )}
        </Form>
    );
}
