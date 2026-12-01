import type { KeyboardEvent } from 'react';

/** IME composition keydowns report this key code in Safari, which leaves `isComposing` unset. */
const IME_COMPOSITION_KEY_CODE = 229;

/** True with a mouse or trackpad; on touch devices Enter adds a new line instead. */
function hasFinePointer(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(pointer: fine)').matches
    );
}

/**
 * True for an Enter that should send or save: not Shift + Enter, not while
 * composing text, and not on touch devices, where a button sends.
 */
export function isPlainEnter(
    event: KeyboardEvent<HTMLTextAreaElement>,
): boolean {
    return (
        event.key === 'Enter' &&
        !event.shiftKey &&
        !event.nativeEvent.isComposing &&
        event.keyCode !== IME_COMPOSITION_KEY_CODE &&
        hasFinePointer()
    );
}
