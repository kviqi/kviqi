<?php

namespace App\Actions\MailSettings\Helpers;

use Illuminate\Validation\ValidationException;

/**
 * Keeps a stack's SMTP host pointed at a public server, so it can't be aimed at kviqi's own
 * network or cloud metadata endpoints. A self-hosted install may allow local and private hosts
 * via `MAIL_ALLOW_PRIVATE_SMTP_HOSTS=true`.
 */
class EnsureSmtpHostAllowed
{
    /**
     * @throws ValidationException when the host is invalid, or is/resolves to a local or private address that isn't allowed
     */
    public function handle(string $host, string $field = 'host'): void
    {
        $trimmed = trim($host);

        if ($trimmed === '' || str_contains($trimmed, '://') || preg_match('/[\s\/@\\\\]/', $trimmed) === 1) {
            throw ValidationException::withMessages([
                $field => ['Enter only the SMTP host name or IP address, such as smtp.example.com.'],
            ]);
        }

        $unwrapped = trim($trimmed, '[]');
        $isIp = filter_var($unwrapped, FILTER_VALIDATE_IP) !== false;
        $isDomain = ! $isIp
            && ! str_contains($unwrapped, ':')
            && filter_var($unwrapped, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;

        if (! $isIp && ! $isDomain) {
            throw ValidationException::withMessages([
                $field => ['Enter a valid SMTP host name or IP address.'],
            ]);
        }

        if ((bool) config('mail.allow_private_smtp_hosts')) {
            return;
        }

        $lower = strtolower($unwrapped);
        if ($lower === 'localhost' || str_ends_with($lower, '.localhost')) {
            throw ValidationException::withMessages([
                $field => ['That host is local or private, which this server can\'t reach.'],
            ]);
        }

        $addresses = $isIp ? [$unwrapped] : $this->resolve($unwrapped);

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw ValidationException::withMessages([
                    $field => ['That host is local or private, which this server can\'t reach.'],
                ]);
            }
        }
    }

    /**
     * The host's addresses. A name that doesn't resolve has none, and the SMTP connection fails on its own.
     *
     * @return list<string>
     */
    private function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        return array_values(array_filter(array_map(
            static fn (array $record): ?string => isset($record['ip']) && is_string($record['ip'])
                ? $record['ip']
                : (isset($record['ipv6']) && is_string($record['ipv6']) ? $record['ipv6'] : null),
            is_array($records) ? $records : [],
        ), static fn (?string $address): bool => $address !== null));
    }
}
