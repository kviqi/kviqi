<?php

namespace App\Actions\AgentConnection\Helpers;

use Illuminate\Validation\ValidationException;

/**
 * Keeps a connection to a public HTTPS server, so an outside MCP connection can't be pointed at
 * kviqi's own network. A self-hosted install may allow local and private addresses in config.
 */
class EnsureConnectionUrlAllowed
{
    /**
     * @throws ValidationException when the URL isn't HTTPS, or its host is or resolves to a local or private address that isn't allowed
     */
    public function handle(string $url, string $field = 'url'): void
    {
        $parts = parse_url($url);
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || ! is_string($host) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw ValidationException::withMessages([$field => ['Use the server\'s full HTTPS address, such as https://example.com/mcp.']]);
        }

        if (config('services.mcp_connections.allow_private_addresses')) {
            return;
        }

        $host = trim($host, '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolve($host);

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw ValidationException::withMessages([$field => ['That address is local or private, which this server can\'t reach.']]);
            }
        }
    }

    /**
     * The host's addresses. A name that doesn't resolve has none, and the call to it fails on its own.
     *
     * @return array<int, string>
     */
    private function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        return collect(is_array($records) ? $records : [])
            ->map(fn (array $record): ?string => $record['ip'] ?? $record['ipv6'] ?? null)
            ->filter()
            ->values()
            ->all();
    }
}
