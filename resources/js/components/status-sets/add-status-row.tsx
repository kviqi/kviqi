import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { DEFAULT_STATUS_COLOR } from '@/components/status-sets/status-color-presets';
import type { TStatusType } from '@/components/status-sets/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { store as storeStatus } from '@/routes/status-sets/statuses';

export interface IAddStatusRowProps {
    statusSetKey: string;
    type: TStatusType;
    /** The group's name, for the input's label. */
    label: string;
    nextSortOrder: number;
}

/**
 * "Add a status" as a quiet row at the end of a group. It opens into a name
 * field and stays open after adding, so several can go in one after another.
 */
export function AddStatusRow({
    statusSetKey,
    type,
    label,
    nextSortOrder,
}: IAddStatusRowProps) {
    const [isAdding, setIsAdding] = useState(false);
    const [name, setName] = useState('');

    const close = (): void => {
        setIsAdding(false);
        setName('');
    };

    if (!isAdding) {
        return (
            <button
                type="button"
                className="mx-1.5 mt-0.5 mb-2 flex h-11 w-[calc(100%-0.75rem)] items-center gap-2 rounded-lg px-2.5 text-[13.5px] text-muted-foreground transition-colors hover:bg-muted/60 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:h-9"
                onClick={() => setIsAdding(true)}
            >
                <Plus className="size-3.5" aria-hidden />
                Add a status
            </button>
        );
    }

    return (
        <Form
            {...storeStatus.form(statusSetKey)}
            disableWhileProcessing
            options={{ preserveScroll: true }}
            onSuccess={() => {
                setName('');
                toast.success('Status added');
            }}
            onError={() => toast.error('Could not add status')}
            className="mx-1.5 mt-0.5 mb-2 px-1"
        >
            {({ processing, errors }) => (
                <>
                    <div className="flex items-center gap-2">
                        <Input
                            name="name"
                            value={name}
                            placeholder="NEW STATUS"
                            aria-label={`Name for a new ${label} status`}
                            className="h-11 uppercase md:h-9"
                            required
                            autoFocus
                            onChange={(event) => setName(event.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Escape') {
                                    close();
                                }
                            }}
                        />
                        <input
                            type="hidden"
                            name="color"
                            value={DEFAULT_STATUS_COLOR}
                        />
                        <input type="hidden" name="type" value={type} />
                        <input
                            type="hidden"
                            name="sort_order"
                            value={nextSortOrder}
                        />
                        <Button
                            type="submit"
                            size="sm"
                            className="h-11 md:h-9"
                            disabled={processing || name.trim() === ''}
                        >
                            {processing ? <Spinner /> : null}
                            Add
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            className="h-11 md:h-9"
                            onClick={close}
                        >
                            Cancel
                        </Button>
                    </div>
                    <InputError message={errors.name} className="mt-1" />
                </>
            )}
        </Form>
    );
}
