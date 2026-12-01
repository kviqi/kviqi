import { useEffect, useState } from 'react';
import {
    areTaskSheetFieldValuesEqual,
    buildTaskSheetFormState,
    changedTaskSheetFields,
    taskSheetVersion,
} from '@/components/containers/build-task-update-payload';
import type {
    ITaskSheetFormState,
    TTaskSheetField,
} from '@/components/containers/build-task-update-payload';
import type { TContainerTaskData } from '@/components/containers/types';
import { holdWorkspaceReloads } from '@/lib/workspace-realtime';

/**
 * Keeps the task sheet's edits in step with the task from the server. When a
 * newer task arrives, fields the user hasn't touched take the server's values
 * and the starting state moves to the newer task; touched fields keep the
 * user's edits. `hasConflict` is true while a touched field was also changed
 * on the server. `hasUnsavedWork` adds a comment or ask with unsent text
 * (`hasComposerDraft`), so closing, switching view and realtime reloads wait
 * for either.
 */
export function useTaskSheetFormState(
    task: TContainerTaskData,
    hasComposerDraft: boolean,
) {
    const [initialForm, setInitialForm] = useState(() =>
        buildTaskSheetFormState(task),
    );
    const [form, setForm] = useState(() => buildTaskSheetFormState(task));
    const [syncedVersion, setSyncedVersion] = useState(() =>
        taskSheetVersion(task),
    );
    const [conflictingFields, setConflictingFields] = useState<
        TTaskSheetField[]
    >([]);
    const latestVersion = taskSheetVersion(task);

    if (latestVersion !== syncedVersion) {
        const latestForm = buildTaskSheetFormState(task);
        const touchedFields = changedTaskSheetFields(initialForm, form);
        const remotelyChangedFields = changedTaskSheetFields(
            initialForm,
            latestForm,
        );

        setSyncedVersion(latestVersion);
        setInitialForm(latestForm);
        setForm(mergeTouchedFields(latestForm, form, touchedFields));
        setConflictingFields((current) => [
            ...new Set([
                ...current.filter((key) => touchedFields.includes(key)),
                ...touchedFields.filter(
                    (key) =>
                        remotelyChangedFields.includes(key) &&
                        !areTaskSheetFieldValuesEqual(
                            key,
                            form[key],
                            latestForm[key],
                        ),
                ),
            ]),
        ]);
    }

    const changedFields = changedTaskSheetFields(initialForm, form);
    const isDirty = changedFields.length > 0;
    const hasUnsavedWork = isDirty || hasComposerDraft;
    const hasConflict = conflictingFields.some((key) =>
        changedFields.includes(key),
    );

    /** Unsaved work holds workspace reloads so the sheet's data stays put. */
    useEffect(
        () => (hasUnsavedWork ? holdWorkspaceReloads() : undefined),
        [hasUnsavedWork],
    );

    const discardEditsForLatestTask = (): void => {
        const latestForm = buildTaskSheetFormState(task);

        setInitialForm(latestForm);
        setForm(latestForm);
        setConflictingFields([]);
    };

    const setField = <K extends TTaskSheetField>(
        key: K,
        value: ITaskSheetFormState[K],
    ): void => {
        setForm((current) => ({ ...current, [key]: value }));
    };

    return {
        form,
        initialForm,
        isDirty,
        hasUnsavedWork,
        hasConflict,
        discardEditsForLatestTask,
        setField,
    };
}

function mergeTouchedFields(
    latestForm: ITaskSheetFormState,
    editedForm: ITaskSheetFormState,
    touchedFields: TTaskSheetField[],
): ITaskSheetFormState {
    return touchedFields.reduce<ITaskSheetFormState>(
        (merged, key) => ({ ...merged, [key]: editedForm[key] }),
        latestForm,
    );
}
