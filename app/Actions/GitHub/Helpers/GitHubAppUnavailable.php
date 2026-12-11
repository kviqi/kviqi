<?php

namespace App\Actions\GitHub\Helpers;

use RuntimeException;

/**
 * The stack's kviqi GitHub App can't give a run a login. The message says why, for the person.
 */
class GitHubAppUnavailable extends RuntimeException {}
