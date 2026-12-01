import type {
    TAiProvider,
    TAiProviderOption,
} from '@/components/dashboard/standup-types';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export interface IAiModelFieldProps {
    id: string;
    provider: TAiProvider;
    providerOption: TAiProviderOption | undefined;
    model: string;
    onChange(model: string): void;
}

/** A free model id for OpenRouter, or a pick from the provider's models. */
export function AiModelField({
    id,
    provider,
    providerOption,
    model,
    onChange,
}: IAiModelFieldProps) {
    if (provider === 'openrouter') {
        return (
            <>
                <Input
                    id={id}
                    value={model}
                    onChange={(event) => onChange(event.target.value)}
                    placeholder="openai/gpt-4o-mini"
                    autoComplete="off"
                />
                <p className="mt-1.5 text-[13px] text-muted-foreground">
                    Use an OpenRouter model id, such as openai/gpt-4o-mini.
                </p>
            </>
        );
    }

    return (
        <Select value={model} onValueChange={onChange}>
            <SelectTrigger
                id={id}
                className="h-11 w-full rounded-lg sm:h-[38px]"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {(providerOption?.models ?? []).map((modelName) => (
                    <SelectItem key={modelName} value={modelName}>
                        {modelName}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
