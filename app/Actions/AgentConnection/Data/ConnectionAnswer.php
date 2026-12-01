<?php

namespace App\Actions\AgentConnection\Data;

/**
 * What an outside tool answered, as text: its structured content as JSON when it has some, an
 * error when it answered with one or couldn't be reached.
 */
final readonly class ConnectionAnswer
{
    /**
     * @param  array<array-key, mixed>|null  $structured
     */
    public function __construct(
        public string $text,
        public bool $isError,
        public ?array $structured = null,
    ) {}
}
