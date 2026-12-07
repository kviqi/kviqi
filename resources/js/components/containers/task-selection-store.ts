/** The list's selection, outside React, so a row can watch only its own box. */
export interface ITaskSelectionStore {
    subscribe(listener: () => void): () => void;
    /** The selected ids that the list still shows; the same set until it changes. */
    getSelectedIds(): ReadonlySet<string>;
    /** The list's selectable ids, in order, for ranges and Select all. */
    setOrderedIds(ids: string[]): void;
    /** Selects or deselects one task; `range` (Shift) does every task since the last one clicked. */
    toggle(taskPublicId: string, options?: { range?: boolean }): void;
    setSelected(taskPublicIds: string[], selected: boolean): void;
    selectAll(): void;
    clear(): void;
}

/**
 * The picked ids, by public id. Ids that leave the list after a reload stop
 * counting as selected, and drop out at the next change.
 */
export function createTaskSelectionStore(): ITaskSelectionStore {
    const listeners = new Set<() => void>();
    let orderedIds: string[] = [];
    let listedIds: ReadonlySet<string> = new Set();
    let pickedIds: ReadonlySet<string> = new Set();
    let selectedIds: ReadonlySet<string> = new Set();
    let anchorId: string | null = null;

    const update = (nextPickedIds: ReadonlySet<string>): void => {
        pickedIds = nextPickedIds;
        const nextSelectedIds = new Set(
            [...pickedIds].filter((id) => listedIds.has(id)),
        );

        if (
            nextSelectedIds.size === selectedIds.size &&
            [...nextSelectedIds].every((id) => selectedIds.has(id))
        ) {
            return;
        }

        selectedIds = nextSelectedIds;
        listeners.forEach((listener) => listener());
    };

    const setSelected = (ids: string[], selected: boolean): void => {
        const next = new Set([...pickedIds].filter((id) => listedIds.has(id)));

        for (const id of ids) {
            if (selected) {
                next.add(id);
            } else {
                next.delete(id);
            }
        }

        update(next);
    };

    return {
        subscribe: (listener) => {
            listeners.add(listener);

            return () => {
                listeners.delete(listener);
            };
        },
        getSelectedIds: () => selectedIds,
        setOrderedIds: (ids) => {
            orderedIds = ids;
            listedIds = new Set(ids);
            update(pickedIds);
        },
        toggle: (id, options = {}) => {
            const selected = !selectedIds.has(id);
            const from = anchorId ? orderedIds.indexOf(anchorId) : -1;
            const to = orderedIds.indexOf(id);

            anchorId = id;

            if (options.range && from !== -1 && to !== -1) {
                const [start, end] = from < to ? [from, to] : [to, from];
                setSelected(orderedIds.slice(start, end + 1), selected);

                return;
            }

            setSelected([id], selected);
        },
        setSelected,
        selectAll: () => setSelected(orderedIds, true),
        clear: () => {
            anchorId = null;
            update(new Set());
        },
    };
}
