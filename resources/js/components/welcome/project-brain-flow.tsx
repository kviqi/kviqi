import { ProjectOverviewPreview } from '@/components/welcome/project-overview-preview';

interface IBrainItem {
    title: string;
    detail: string;
}

const SOURCES: ReadonlyArray<IBrainItem> = [
    { title: 'Tasks and comments', detail: 'every update' },
    { title: 'Files', detail: 'PDF, Word, Excel, slides, images' },
    { title: 'Notice board', detail: 'pinned decisions' },
    { title: 'Project chat', detail: "the team's channel" },
    { title: 'Skills', detail: 'how this team does things' },
];

const ASKERS: ReadonlyArray<IBrainItem> = [
    { title: 'You', detail: '"Ask anything about this project"' },
    { title: 'Agents on its tasks', detail: 'context before they start' },
    { title: 'Agents in its chat', detail: 'answers when tagged' },
    { title: 'Your own AI', detail: 'Claude or ChatGPT over MCP' },
];

/** One side of the brain: a label and a list of rows. */
function BrainList({
    label,
    items,
}: {
    label: string;
    items: ReadonlyArray<IBrainItem>;
}) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <p className="text-[13px] font-bold text-muted-foreground">
                {label}
            </p>
            <ul className="mt-3.5 flex flex-col gap-2 text-sm">
                {items.map((item) => (
                    <li
                        key={item.title}
                        className="rounded-[10px] border border-border px-3 py-2.5"
                    >
                        <b>{item.title}</b>{' '}
                        <span className="text-muted-foreground">
                            · {item.detail}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** What feeds a project's brain, its overview as the face of it, and who can ask it. */
export function ProjectBrainFlow() {
    return (
        <div className="grid gap-5 lg:grid-cols-3">
            <BrainList label="Everything feeds it" items={SOURCES} />
            <ProjectOverviewPreview />
            <BrainList label="Anyone can ask it" items={ASKERS} />
        </div>
    );
}
