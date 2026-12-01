import type { Auth } from '@/types/auth';

declare module 'react' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            workspace: App.Actions.User.Data.MeStackData | null;
            sidebarOpen: boolean;
            next_todo: App.Actions.Todo.Data.NextTodoData | null;
            assignable_agents: App.Actions.Agent.Data.AssignableAgentData[];
            files_max_size_mb: number;
            inbox_unread_count: number;
            activity_unread_count: number;
            [key: string]: unknown;
        };
    }
}
