<?php

namespace App\Mcp\Tools\Personal;

use Illuminate\Auth\AuthenticationException;

/**
 * A tool for stack admins only. It is listed only for them, and its action still checks.
 */
abstract class AdminTool extends PersonalTool
{
    protected function registersForCaller(): bool
    {
        try {
            return $this->person()->isStackAdmin();
        } catch (AuthenticationException) {
            return false;
        }
    }
}
