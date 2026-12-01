import {
    parseSprintPointsFormValue,
    sprintPointsToFormValue,
} from '@/components/containers/sprint-point-options';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    areTimeEstimateFormValuesEqual,
    formatTimeEstimateFormValue,
    resolveTimeEstimateMinutes,
} from '@/lib/time-estimate';

type TTaskType = TContainerTaskData['type'];
type TTaskPriority = NonNullable<TContainerTaskData['priority']>;
type TTaskRoi = NonNullable<TContainerTaskData['roi']>;

export interface ITaskSheetFormState {
    containerPublicId: string;
    type: TTaskType;
    title: string;
    description: string;
    dueDate: string;
    statusKey: string;
    timeEstimate: string;
    sprintPoints: string;
    priority: TTaskPriority | '';
    roi: TTaskRoi | '';
    teamKey: string;
}

export function buildTaskSheetFormState(
    task: TContainerTaskData,
): ITaskSheetFormState {
    return {
        containerPublicId: task.main_container.public_id,
        type: task.type,
        title: task.title,
        description: task.description ?? '',
        dueDate: task.due_date ?? '',
        statusKey: task.viewed_status.key,
        timeEstimate: formatTimeEstimateFormValue(task.time_estimate_minutes),
        sprintPoints: sprintPointsToFormValue(task.sprint_points),
        priority: task.priority ?? '',
        roi: task.roi ?? '',
        teamKey: task.team?.key ?? '',
    };
}

/**
 * Changes whenever the server sends a newer copy of the task.
 */
export function taskSheetVersion(task: TContainerTaskData): string {
    return `${task.viewed_status.key}-${task.updated_at}`;
}

export type TTaskSheetField = keyof ITaskSheetFormState;

export function areTaskSheetFieldValuesEqual<K extends TTaskSheetField>(
    key: K,
    left: ITaskSheetFormState[K],
    right: ITaskSheetFormState[K],
): boolean {
    if (key === 'timeEstimate') {
        return areTimeEstimateFormValuesEqual(String(left), String(right));
    }

    return left === right;
}

/**
 * The fields whose values differ between two form states.
 */
export function changedTaskSheetFields(
    from: ITaskSheetFormState,
    to: ITaskSheetFormState,
): TTaskSheetField[] {
    return (Object.keys(from) as TTaskSheetField[]).filter(
        (key) => !areTaskSheetFieldValuesEqual(key, from[key], to[key]),
    );
}

export function resolveTaskUpdateTimeEstimateMinutes(
    form: ITaskSheetFormState,
): number | null | 'invalid' {
    return resolveTimeEstimateMinutes(form.timeEstimate);
}

type TUpdateTaskPayloadKey = keyof App.Actions.Task.Data.UpdateTaskData;

function emptyToNull(value: string): string | null {
    return value.trim() === '' ? null : value;
}

/** Each form field's API key and how its value is sent. */
const UPDATE_PAYLOAD_FIELDS: Record<
    TTaskSheetField,
    [
        TUpdateTaskPayloadKey,
        (
            form: ITaskSheetFormState,
            timeEstimateMinutes: number | null,
        ) => unknown,
    ]
> = {
    containerPublicId: [
        'container_public_id',
        (form) => form.containerPublicId,
    ],
    type: ['type', (form) => form.type],
    title: ['title', (form) => form.title],
    description: ['description', (form) => emptyToNull(form.description)],
    dueDate: ['due_date', (form) => emptyToNull(form.dueDate)],
    statusKey: ['status_key', (form) => form.statusKey],
    timeEstimate: ['time_estimate_minutes', (_form, minutes) => minutes],
    sprintPoints: [
        'sprint_points',
        (form) => parseSprintPointsFormValue(form.sprintPoints),
    ],
    priority: ['priority', (form) => emptyToNull(form.priority)],
    roi: ['roi', (form) => emptyToNull(form.roi)],
    teamKey: ['team_key', (form) => emptyToNull(form.teamKey.trim())],
};

/**
 * Builds an update with only the fields the user changed since `initialForm`,
 * so a save never overwrites fields someone else changed meanwhile.
 */
export function buildTaskUpdatePayload(
    form: ITaskSheetFormState,
    initialForm: ITaskSheetFormState,
    options: {
        includeStatusKey: boolean;
        timeEstimateMinutes: number | null;
    },
): Partial<App.Actions.Task.Data.UpdateTaskData> {
    const payload: Record<string, unknown> = {};

    for (const field of changedTaskSheetFields(initialForm, form)) {
        if (field === 'statusKey' && !options.includeStatusKey) {
            continue;
        }

        const [apiKey, serialize] = UPDATE_PAYLOAD_FIELDS[field];

        payload[apiKey] = serialize(form, options.timeEstimateMinutes);
    }

    return payload as Partial<App.Actions.Task.Data.UpdateTaskData>;
}
