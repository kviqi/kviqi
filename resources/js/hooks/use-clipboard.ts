// Credit: https://usehooks-ts.com/
import { useState } from 'react';
import { toast } from 'sonner';

export type CopiedValue = string | null;
export type CopyFn = (text: string) => Promise<boolean>;
export type UseClipboardReturn = [CopiedValue, CopyFn];

/** Writes text to the clipboard, and says whether it worked. */
async function writeToClipboard(text: string): Promise<boolean> {
    if (!navigator?.clipboard) {
        console.warn('Clipboard not supported');

        return false;
    }

    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch (error) {
        console.warn('Copy failed', error);

        return false;
    }
}

/**
 * Copies text and says so in a toast: "Link copied", or "Could not copy the
 * link".
 */
export async function copyWithToast(
    text: string,
    label: string,
): Promise<void> {
    if (await writeToClipboard(text)) {
        toast.success(`${label} copied`);
    } else {
        toast.error(`Could not copy the ${label.toLowerCase()}`);
    }
}

export function useClipboard(): UseClipboardReturn {
    const [copiedText, setCopiedText] = useState<CopiedValue>(null);

    const copy: CopyFn = async (text) => {
        const copied = await writeToClipboard(text);
        setCopiedText(copied ? text : null);

        return copied;
    };

    return [copiedText, copy];
}
