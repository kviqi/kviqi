import { useState } from 'react';

export interface IUseServerDraftReturn<TValue> {
    /** The draft while it was made from the current server value, else that value. */
    value: TValue;
    setDraft(value: TValue): void;
    clearDraft(): void;
}

/**
 * An optimistic local change to a value from the server, shown at once while
 * it saves. It is dropped as soon as the server value changes (`serverKey`),
 * so fresh data always wins, or when `clearDraft` puts the old value back.
 */
export function useServerDraft<TValue>(
    serverKey: string,
    serverValue: TValue,
): IUseServerDraftReturn<TValue> {
    const [draft, setDraftState] = useState<{
        baseKey: string;
        value: TValue;
    } | null>(null);

    return {
        value: draft?.baseKey === serverKey ? draft.value : serverValue,
        setDraft: (value) => setDraftState({ baseKey: serverKey, value }),
        clearDraft: () => setDraftState(null),
    };
}
