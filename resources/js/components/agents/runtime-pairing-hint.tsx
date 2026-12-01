import { Link } from '@inertiajs/react';
import { index as runtimesIndex } from '@/routes/runtimes';

/** How to connect this computer, so your agents have somewhere to run. */
export function RuntimePairingHint() {
    return (
        <div className="rounded-xl border border-dashed border-border p-4 text-sm">
            <p className="font-semibold">Connect this computer first</p>
            <p className="mt-1 text-muted-foreground">
                Your agents run on your own machine. Install kviqi and pair it
                on the{' '}
                <Link
                    href={runtimesIndex()}
                    className="font-medium text-primary underline-offset-2 hover:underline"
                >
                    Runtimes page
                </Link>
                . It takes one command.
            </p>
        </div>
    );
}
