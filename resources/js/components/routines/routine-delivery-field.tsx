import { useState } from 'react';
import InputError from '@/components/input-error';
import { RoutineAddressInput } from '@/components/routines/routine-address-input';
import { RoutineChatPicker } from '@/components/routines/routine-chat-picker';
import { RoutineTaskPicker } from '@/components/routines/routine-task-picker';
import { SegmentedControl } from '@/components/segmented-control';
import { FORM_INPUT_SIZE_CLASS } from '@/lib/form-field-classes';
import { firstError, NO_MAILER_TEXT } from '@/lib/routines';
import { cn } from '@/lib/utils';

type TRoutineDeliveryData = App.Actions.Routine.Data.RoutineDeliveryData;
type TConversationData = App.Actions.Conversation.Data.ConversationData;

type TKindOption = { value: App.Enums.RoutineDeliveryKind; label: string };

const KIND_OPTIONS: TKindOption[] = [
    { value: 'inbox', label: 'Your inbox' },
    { value: 'channel', label: 'A chat' },
    { value: 'task', label: 'A task' },
];

const EMAIL_OPTION: TKindOption = { value: 'email', label: 'Email' };

export interface IRoutineDeliveryFieldProps {
    value: TRoutineDeliveryData;
    onChange(value: TRoutineDeliveryData): void;
    conversations: TConversationData[];
    agentName: string | null;
    /** The task it delivers to now (its title, when you can see it), and the scope to find another in. */
    task: { initialTitle: string | null; scopePublicId: string | null };
    /** Whether kviqi can send email, and the addresses as typed. */
    email: {
        isAvailable: boolean;
        addresses: string;
        onAddressesChange(text: string): void;
    };
    /** The form's errors, keyed like `delivery.task`. */
    errors: Record<string, string | undefined>;
}

/** "Delivers to": where each run's answer goes, with no approval. */
export function RoutineDeliveryField({
    value,
    onChange,
    conversations,
    agentName,
    task,
    email,
    errors,
}: IRoutineDeliveryFieldProps) {
    const [taskTitle, setTaskTitle] = useState(task.initialTitle);
    // A routine that already emails keeps the option, even with no mailer now.
    const showsEmail = email.isAvailable || value.kind === 'email';

    return (
        <div className={cn('grid gap-2', FORM_INPUT_SIZE_CLASS)}>
            <span
                id="routine-delivery-label"
                className="text-[13px] font-semibold"
            >
                Delivers to
            </span>
            <SegmentedControl
                aria-labelledby="routine-delivery-label"
                value={value.kind}
                options={
                    showsEmail ? [...KIND_OPTIONS, EMAIL_OPTION] : KIND_OPTIONS
                }
                onChange={(kind) => onChange({ ...value, kind })}
            />

            {value.kind === 'inbox' ? (
                <span className="text-[12.5px] text-muted-foreground">
                    Your conversation with {agentName ?? 'the agent'}.
                </span>
            ) : null}

            {value.kind === 'channel' ? (
                <RoutineChatPicker
                    conversations={conversations}
                    value={value.conversation}
                    onChange={(conversation) =>
                        onChange({ ...value, conversation })
                    }
                />
            ) : null}

            {value.kind === 'task' ? (
                <RoutineTaskPicker
                    title={value.task === null ? null : (taskTitle ?? 'A task')}
                    onPick={(picked) => {
                        onChange({ ...value, task: picked?.publicId ?? null });
                        setTaskTitle(picked?.title ?? null);
                    }}
                    scopePublicId={task.scopePublicId}
                />
            ) : null}

            {value.kind === 'email' ? (
                <>
                    <RoutineAddressInput
                        aria-label="Email addresses"
                        value={email.addresses}
                        onChange={email.onAddressesChange}
                        placeholder="you@example.com, anna@example.com"
                    />
                    <span className="text-[12.5px] text-muted-foreground">
                        Up to 20 addresses, separated by commas. It is sent from
                        kviqi, with replies going to you.
                    </span>
                </>
            ) : null}

            {email.isAvailable ? null : (
                <span className="text-[12.5px] text-muted-foreground">
                    {NO_MAILER_TEXT}
                </span>
            )}

            <InputError message={firstError(errors, 'delivery')} />
        </div>
    );
}
