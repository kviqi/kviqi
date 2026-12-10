import { useId } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export interface IVertexSettings {
    enabled: boolean;
    project: string;
    region: string;
}

export const DEFAULT_VERTEX_SETTINGS: IVertexSettings = {
    enabled: false,
    project: '',
    region: 'global',
};

/** What the install command adds for Vertex AI, or nothing when it's off or has no project. */
export function vertexArguments({
    enabled,
    project,
    region,
}: IVertexSettings): string {
    const cleanProject = project.trim();

    if (!enabled || cleanProject === '') {
        return '';
    }

    return ` --vertex ${cleanProject} --vertex-region ${region.trim() || DEFAULT_VERTEX_SETTINGS.region}`;
}

/** Whose machine it is: someone's own computer, or one the whole stack shares. */
export type TMachineAudience = 'own' | 'shared';

const HINTS: Record<TMachineAudience, { off: string; on: string }> = {
    own: {
        off: 'Off: Claude Code and Gemini CLI use the login or API key you already have on this computer.',
        on: 'Your company’s Google Cloud project pays for the models. This computer needs a Google login, such as gcloud auth application-default login.',
    },
    shared: {
        off: 'Off: everyone’s shared agents use the login on the server, so give it the company’s API key, not a personal subscription.',
        on: 'Best for a team: the company’s Google Cloud project pays for the models. The server needs Google credentials, such as its service account.',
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

export interface IVertexAiChoiceProps {
    audience: TMachineAudience;
    value: IVertexSettings;
    onChange(value: IVertexSettings): void;
}

/**
 * Whether Claude Code and Gemini CLI on the machine get their models from
 * Google Cloud Vertex AI, paid for by a project, instead of the login already
 * on the machine. Either way the machine talks to the model directly.
 */
export function VertexAiChoice({
    audience,
    value,
    onChange,
}: IVertexAiChoiceProps) {
    const id = useId();
    const hints = HINTS[audience];

    return (
        <div className="grid gap-2">
            <div className="flex items-center gap-2">
                <Checkbox
                    id={id}
                    checked={value.enabled}
                    onCheckedChange={(checked) =>
                        onChange({ ...value, enabled: checked === true })
                    }
                />
                <Label htmlFor={id} className="font-normal">
                    Get models from Google Cloud Vertex AI
                </Label>
            </div>
            <p className="text-[12.5px] text-muted-foreground">
                {value.enabled ? hints.on : hints.off}
            </p>
            {value.enabled ? (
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
