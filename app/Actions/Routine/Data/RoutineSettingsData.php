<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The stack's routine setting and limits, for the routines page and stack settings.
 * `email_available` says whether this server can send email, which delivering by email and the
 * Email action need.
 */
#[TypeScript]
class RoutineSettingsData extends Data
{
    public function __construct(
        public readonly bool $enabled,
        public readonly bool $can_change,
        public readonly bool $email_available,
        public readonly int $max_active_per_person,
        public readonly int $max_active_per_stack,
    ) {}
}
