<?php

namespace App\Actions\ProjectFile\Readers;

use RuntimeException;

/**
 * Why an Office file can't be read, in words for the person.
 */
class UnreadableOfficeFile extends RuntimeException {}
