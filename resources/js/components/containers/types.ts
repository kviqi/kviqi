export type TContainerData = App.Actions.Container.Data.ContainerData;
export type TContainerMemberData =
    App.Actions.Container.Data.ContainerMemberData;
export type TContainerSavedViewData =
    App.Actions.Container.Data.ContainerSavedViewData;
export type TContainerTaskData = App.Actions.Task.Data.ContainerTaskData;
export type TContainerTaskList = TContainerTaskData[];
export type TTaskAssigneeData = App.Actions.Task.Data.TaskAssigneeData;
export type TSidebarContainerData =
    App.Actions.Container.Data.SidebarContainerData;
export type TStatusData = App.Actions.StatusSet.Data.StatusData;
export type TStatusSummary = App.Actions.Task.Data.StatusSummaryData;
export type TTeamData = App.Actions.Team.Data.TeamData;
/** A status set in the sidebar's shared data, with its statuses' colors. */
export type TNavigationStatusSetData =
    App.Actions.Navigation.Data.NavigationStatusSetData;
export interface TStatusSetOption {
    key: string;
    name: string;
}
