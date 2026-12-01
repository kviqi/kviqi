import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store as storeStatusSet } from '@/routes/status-sets';

export interface ICreateStatusSetDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
}

export function CreateStatusSetDialog({
    open,
    onOpenChange,
}: ICreateStatusSetDialogProps) {
    const [name, setName] = useState('');

    const handleOpenChange = (nextOpen: boolean): void => {
        if (!nextOpen) {
            setName('');
        }

        onOpenChange(nextOpen);
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Create status set</DialogTitle>
                    <DialogDescription>
                        New sets start with Open and Done statuses. You can add
                        more after creating.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...storeStatusSet.form()}
                    disableWhileProcessing
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        toast.success('Status set created');
                        handleOpenChange(false);
                    }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="status-set-name">Name</Label>
                                <Input
                                    id="status-set-name"
                                    name="name"
                                    value={name}
                                    onChange={(event) =>
                                        setName(event.target.value)
                                    }
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => handleOpenChange(false)}
                                    disabled={processing}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : null}
                                    Create
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
