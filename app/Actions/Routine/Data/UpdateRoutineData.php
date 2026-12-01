<?php

namespace App\Actions\Routine\Data;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine's settings, all of them, as `CreateRoutineData` has them. The screens send the whole
 * form, and the MCP tool fills in what it leaves out from the routine as it is.
 */
#[TypeScript]
class UpdateRoutineData extends CreateRoutineData {}
