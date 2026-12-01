<?php

namespace App\Actions\Shared\Helpers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GenerateStackKey
{
    public const int MIN_LENGTH = 2;

    public const int MAX_LENGTH = 64;

    public const string FORMAT_RULE = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function resolve(?string $providedKey, string $name, int $stackId, string $modelClass): string
    {
        return $this->resolveInScope(
            providedKey: $providedKey,
            name: $name,
            scopeColumn: 'stack_id',
            scopeId: $stackId,
            modelClass: $modelClass,
        );
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function resolveInScope(
        ?string $providedKey,
        string $name,
        string $scopeColumn,
        int $scopeId,
        string $modelClass,
        string $field = 'key',
    ): string {
        if ($providedKey !== null && $providedKey !== '') {
            $this->assertAvailableInScope($providedKey, $scopeColumn, $scopeId, $modelClass, $field);

            return $providedKey;
        }

        return $this->fromNameInScope($name, $scopeColumn, $scopeId, $modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function fromName(string $name, int $stackId, string $modelClass): string
    {
        return $this->fromNameInScope($name, 'stack_id', $stackId, $modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function fromNameInScope(string $name, string $scopeColumn, int $scopeId, string $modelClass): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'item';
        }

        $base = Str::limit($base, self::MAX_LENGTH - 4, '');

        $candidate = $base;
        $suffix = 2;

        while ($this->exists($candidate, $scopeColumn, $scopeId, $modelClass)) {
            $candidate = Str::limit($base, self::MAX_LENGTH - strlen((string) $suffix) - 1, '').'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function assertAvailable(string $key, int $stackId, string $modelClass): void
    {
        $this->assertAvailableInScope($key, 'stack_id', $stackId, $modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function assertAvailableInScope(
        string $key,
        string $scopeColumn,
        int $scopeId,
        string $modelClass,
        string $field = 'key',
    ): void {
        if ($this->exists($key, $scopeColumn, $scopeId, $modelClass)) {
            throw ValidationException::withMessages([
                $field => ['This key is already in use.'],
            ]);
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function exists(string $key, string $scopeColumn, int $scopeId, string $modelClass): bool
    {
        return $modelClass::query()
            ->where($scopeColumn, $scopeId)
            ->where('key', $key)
            ->exists();
    }
}
