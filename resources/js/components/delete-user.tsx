import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useRef } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { DestructiveDialogHeader } from '@/components/destructive-dialog-header';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

/**
 * The red area at the bottom of the profile page. Its button asks for your
 * password before the account is deleted.
 */
export default function DeleteUser() {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <section
            aria-labelledby="delete-account-title"
            className="flex flex-col gap-4 rounded-xl border border-destructive/30 bg-destructive/5 px-5 py-4 sm:flex-row sm:items-center"
        >
            <div className="flex-1">
                <h2
                    id="delete-account-title"
                    className="text-base font-bold text-destructive-foreground"
                >
                    Delete account
                </h2>
                <p className="mt-0.5 text-[13.5px] text-muted-foreground">
                    Removes your account and everything in it. This cannot be
                    undone. You will be asked for your password.
                </p>
            </div>

            <Dialog>
                <DialogTrigger asChild>
                    <Button
                        variant="outline"
                        className="min-h-11 shrink-0 border-destructive/60 font-semibold text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground sm:min-h-9"
                        data-test="delete-user-button"
                    >
                        Delete account…
                    </Button>
                </DialogTrigger>
                <DialogContent role="alertdialog">
                    <DestructiveDialogHeader
                        icon={TriangleAlert}
                        title="Delete your account?"
                        description="Your account and everything in it are deleted for good. Enter your password to confirm."
                    />

                    <Form
                        {...ProfileController.destroy.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        onError={() => passwordInput.current?.focus()}
                        resetOnSuccess
                        className="grid gap-4"
                    >
                        {({ resetAndClearErrors, processing, errors }) => (
                            <>
                                <div className="grid gap-1.5 sm:pl-[52px]">
                                    <Label htmlFor="password">Password</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        ref={passwordInput}
                                        autoComplete="current-password"
                                        aria-invalid={
                                            errors.password ? true : undefined
                                        }
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                resetAndClearErrors()
                                            }
                                        >
                                            Cancel
                                        </Button>
                                    </DialogClose>

                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                        data-test="confirm-delete-user-button"
                                    >
                                        {processing ? <Spinner /> : null}
                                        Delete account
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
