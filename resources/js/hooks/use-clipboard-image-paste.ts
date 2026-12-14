import { useEffect, useRef } from 'react';
import type { RefObject } from 'react';
import { clipboardImageFiles, isEditableTarget } from '@/lib/clipboard-files';

const DIALOG_SELECTOR = '[role="dialog"], [role="alertdialog"]';

/**
 * Listens for clipboard image pastes while the surface is active, ignoring
 * events already handled by a focused editor or composer, or coming from a
 * separate dialog opened above this surface.
 */
export function useClipboardImagePaste(
    enabled: boolean,
    onImages: (files: File[]) => void,
    containerRef?: RefObject<HTMLElement | null>,
): void {
    const onImagesRef = useRef(onImages);

    useEffect(() => {
        onImagesRef.current = onImages;
    });

    useEffect(() => {
        if (!enabled) {
            return;
        }

        const handlePaste = (event: ClipboardEvent): void => {
            if (event.defaultPrevented) {
                return;
            }

            const targetDialog =
                event.target instanceof Element
                    ? event.target.closest(DIALOG_SELECTOR)
                    : null;
            const ownDialog =
                containerRef?.current?.closest(DIALOG_SELECTOR) ?? null;

            if (targetDialog !== null && targetDialog !== ownDialog) {
                return;
            }

            const images = clipboardImageFiles(event.clipboardData, {
                allowWithRichText: !isEditableTarget(event.target),
            });

            if (images.length === 0) {
                return;
            }

            event.preventDefault();
            onImagesRef.current(images);
        };

        window.addEventListener('paste', handlePaste);

        return () => window.removeEventListener('paste', handlePaste);
    }, [containerRef, enabled]);
}
