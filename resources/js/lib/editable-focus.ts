/** Whether the focus is in a field you type in, so keys belong to it. */
export function isEditableFocused(): boolean {
    const el = document.activeElement;

    if (!(el instanceof HTMLElement)) {
        return false;
    }

    const tag = el.tagName;

    return (
        tag === 'INPUT' ||
        tag === 'TEXTAREA' ||
        tag === 'SELECT' ||
        el.isContentEditable
    );
}
