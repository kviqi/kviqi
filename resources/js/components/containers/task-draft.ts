/** Which status shows the inline "new task" row; shared by the list and the board. */
export interface ITaskDraftControl {
    statusKey: string | null;
    onStatusKeyChange(statusKey: string | null): void;
}
