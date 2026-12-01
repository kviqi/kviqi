<?php

namespace App\Actions\ApiRuntime\Helpers;

use RuntimeException;

/**
 * Ends a run on an API machine before the model is done: a limit was reached, or someone
 * cancelled it. `errorCode` is what the run reports; a cancelled run reports nothing, as it is
 * already finished.
 */
class ApiRunStopped extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public function wasCancelled(): bool
    {
        return $this->errorCode === 'cancelled';
    }
}
