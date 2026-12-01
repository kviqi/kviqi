import { Info } from 'lucide-react';
import { useId } from 'react';
import { SegmentedControl } from '@/components/segmented-control';
import { Input } from '@/components/ui/input';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

/** Where Claude Code gets its models: a Claude login or API key, or Vertex AI. */
type TSignIn = 'login' | 'vertex';

export interface IVertexSettings {
    signIn: TSignIn;
    project: string;
    region: string;
}

export const DEFAULT_VERTEX_SETTINGS: IVertexSettings = {
    signIn: 'login',
    project: '',
    region: 'global',
};

/** What the install command adds for Vertex AI, or nothing for a Claude login or without a project. */
export function vertexArguments({
    signIn,
    project,
    region,
}: IVertexSettings): string {
    const cleanProject = project.trim();

    if (signIn !== 'vertex' || cleanProject === '') {
        return '';
    }

    return ` --vertex ${cleanProject} --vertex-region ${region.trim() || DEFAULT_VERTEX_SETTINGS.region}`;
}

/** Whose machine it is: someone's own computer, or one the whole stack shares. */
export type TMachineAudience = 'own' | 'shared';

const VERTEX_OPTION = {
    value: 'vertex',
    label: 'Google Cloud Vertex AI',
} as const;

const COPY: Record<
    TMachineAudience,
    {
        options: { value: TSignIn; label: string }[];
        hints: Record<TSignIn, string>;
    }
> = {
    own: {
        options: [
            { value: 'login', label: 'Your Claude login' },
            VERTEX_OPTION,
        ],
        hints: {
            login: 'Claude Code uses the Claude login or API key you already have on this computer.',
            vertex: 'Claude Code gets its models from your company’s Google Cloud project, which pays for them. This computer needs a Google login, such as gcloud auth application-default login.',
        },
    },
    shared: {
        options: [
            { value: 'login', label: 'The machine’s Claude login' },
            VERTEX_OPTION,
        ],
        hints: {
            login: 'Claude Code uses the Claude login or API key set up on the server. Everyone’s shared agents use it, so give it the company’s API key. A personal Claude subscription is only for its owner’s own machine.',
            vertex: 'Best for a team. Claude Code gets its models from the company’s Google Cloud project, which pays for them. The server needs Google credentials, such as its service account.',
        },
    },
};

const VERTEX_FIELDS: {
    key: 'project' | 'region';
    label: string;
    placeholder: string;
}[] = [
    {
        key: 'project',
        label: 'Google Cloud project',
        placeholder: 'Project, such as acme-ai',
    },
    {
        key: 'region',
        label: 'Vertex AI region',
        placeholder: 'Region, such as europe-west1',
    },
];

export interface IClaudeSignInChoiceProps {
    audience: TMachineAudience;
    value: IVertexSettings;
    onChange(value: IVertexSettings): void;
}

/**
 * Where Claude Code and Gemini CLI on the machine get their models: a Claude
 * login or API key, or Google Cloud Vertex AI, paid for by a project instead
 * of anyone's own login. Either way the machine talks to the model directly.
 */
export function ClaudeSignInChoice({
    audience,
    value,
    onChange,
}: IClaudeSignInChoiceProps) {
    const id = useId();
    const copy = COPY[audience];

    return (
        <div className="grid gap-2">
            <div className="flex items-center gap-1.5">
                <span id={`${id}-label`} className="text-[13px] font-semibold">
                    How Claude signs in
                </span>
                <Tooltip>
                    <TooltipTrigger asChild>
                        <button
                            type="button"
                            aria-label="What does this mean?"
                            className="inline-flex size-6 items-center justify-center rounded-md text-muted-foreground hover:text-foreground"
                        >
                            <Info aria-hidden className="size-3.5" />
                        </button>
                    </TooltipTrigger>
                    <TooltipContent className="max-w-72 text-[12.5px] leading-snug">
                        Agents run Claude Code on this machine. It gets its
                        model either with a Claude login or API key, or from
                        Claude in a Google Cloud project (Vertex AI). The
                        machine talks to the model itself: nothing goes through
                        kviqi. This doesn’t change which system you install for.
                    </TooltipContent>
                </Tooltip>
            </div>
            <SegmentedControl<TSignIn>
                aria-labelledby={`${id}-label`}
                value={value.signIn}
                options={copy.options}
                onChange={(signIn) => onChange({ ...value, signIn })}
            />
            <p className="text-[12.5px] text-muted-foreground">
                {copy.hints[value.signIn]}
            </p>
            {value.signIn === 'vertex' ? (
                <div className="grid gap-2 sm:grid-cols-2">
                    {VERTEX_FIELDS.map((field) => (
                        <Input
                            key={field.key}
                            aria-label={field.label}
                            placeholder={field.placeholder}
                            value={value[field.key]}
                            onChange={(event) =>
                                onChange({
                                    ...value,
                                    [field.key]: event.target.value,
                                })
                            }
                            pattern="[a-z0-9\-]+"
                            autoComplete="off"
                            className="h-11 rounded-lg bg-background font-mono text-[13px] sm:h-9"
                        />
                    ))}
                </div>
            ) : null}
        </div>
    );
}
