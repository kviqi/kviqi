<?php

namespace App\Actions\Routine\Helpers;

/**
 * Email addresses as routines take them: at most `MAX_RECIPIENTS` to one email, each a valid
 * address, kept trimmed, lower-case and once each. Allowed recipients may also be `@domain`.
 * Static, since Data classes' rules are.
 */
final class EmailAddresses
{
    public const int MAX_RECIPIENTS = 20;

    /**
     * An email address, or `@domain` for everyone at a domain.
     */
    public const string ADDRESS_OR_DOMAIN = '/^([^@\s]+)?@[^@\s]+\.[^@\s]+$/';

    /**
     * The validation rules for a list of addresses under `$field`.
     *
     * @param  list<mixed>  $listRules  rules for the list itself, before its type and size
     * @return array<string, list<mixed>>
     */
    public static function rules(string $field, array $listRules = ['bail', 'required']): array
    {
        return [
            $field => [...$listRules, 'array', 'list', 'min:1', 'max:'.self::MAX_RECIPIENTS],
            $field.'.*' => ['bail', 'required', 'string', 'email:filter', 'max:255', 'distinct:ignore_case'],
        ];
    }

    /**
     * @param  list<string>  $addresses
     * @return list<string>
     */
    public static function normalize(array $addresses): array
    {
        return array_values(array_unique(array_map(fn (string $address): string => mb_strtolower(trim($address)), $addresses)));
    }

    /**
     * The addresses that allowed recipients leave out, as given. An allowed recipient is an
     * address or `@domain`, compared without case. No allowed recipients (null) leaves nobody out.
     *
     * @param  list<string>  $addresses
     * @param  list<string>|null  $allowed
     * @return list<string>
     */
    public static function outside(array $addresses, ?array $allowed): array
    {
        if ($allowed === null) {
            return [];
        }

        $allowed = self::normalize($allowed);

        return array_values(array_filter($addresses, function (string $address) use ($allowed): bool {
            $address = mb_strtolower(trim($address));
            $domain = strrchr($address, '@');

            return ! in_array($address, $allowed, true) && ($domain === false || ! in_array($domain, $allowed, true));
        }));
    }
}
