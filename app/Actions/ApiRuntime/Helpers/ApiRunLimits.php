<?php

namespace App\Actions\ApiRuntime\Helpers;

/**
 * How far a run on an API machine may go before it stops and says why, so a stuck loop can't
 * run up a bill. They match a general agent's run on a machine.
 */
final class ApiRunLimits
{
    public const int MAX_SECONDS = 600;

    public const int MAX_TOOL_CALLS = 25;

    /** The cost cap of an agent that doesn't set its own. */
    public const float DEFAULT_COST_CAP_USD = 2.0;

    /** How long one call to the provider may take. */
    public const int REQUEST_TIMEOUT_SECONDS = 120;

    /** The most a model may write in one step. */
    public const int MAX_OUTPUT_TOKENS = 16000;

    /** How many runs one API machine runs at once when it starts due routines and follow-ups. */
    public const int MAX_RUNNING_PER_MACHINE = 5;
}
