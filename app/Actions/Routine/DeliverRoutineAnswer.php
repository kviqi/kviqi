<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Routine\Helpers\RecordRoutineEmail;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutineEmailSource;
use App\Models\AiRun;

class DeliverRoutineAnswer
{
    public function __construct(
        private readonly RecordRoutineEmail $recordRoutineEmail,
    ) {}

    /**
     * Beside posting a finished run's result in kviqi: a routine that delivers to email addresses
     * sends a successful run's answer there too, with no approval, since its owner chose them.
     * Where it delivers is read from the run's context, as the run was told. The email keeps no
     * body: it is the run's answer.
     */
    public function handle(AiRun $run): void
    {
        if ($run->routine_id === null || $run->status !== AgentRunStatus::Succeeded) {
            return;
        }

        $delivery = RoutineDeliveryData::fromStored((array) ($run->context_snapshot['routine']['delivery'] ?? []));

        if ($delivery->kind !== RoutineDeliveryKind::Email || ($delivery->addresses ?? []) === []) {
            return;
        }

        $this->recordRoutineEmail->handle(
            $run,
            RoutineEmailSource::Delivery,
            $delivery->addresses,
            (string) ($run->context_snapshot['routine']['name'] ?? 'Routine'),
            body: null,
        );
    }
}
