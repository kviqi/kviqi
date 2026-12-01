import { show as showContainer } from '@/routes/containers';
import { index as containerNotes } from '@/routes/containers/notes';
import { show as showTask } from '@/routes/tasks';
import { show as showTodo } from '@/routes/todos';

export type TSearchHitData = App.Actions.Search.Data.SearchHitData;

export function searchHitHref(hit: TSearchHitData): string {
    switch (hit.type) {
        case 'task':
            return showTask.url(hit.public_id);
        case 'container':
            return showContainer.url(hit.public_id);
        case 'comment':
            if (hit.task_public_id) {
                return showTask.url(hit.task_public_id);
            }

            if (hit.container_public_id) {
                return showContainer.url(hit.container_public_id);
            }

            return '#';
        case 'note':
            return hit.container_public_id
                ? containerNotes.url(hit.container_public_id)
                : '#';
        case 'todo':
            return showTodo.url(hit.public_id);
    }
}
