<?php

declare(strict_types=1);

namespace ConfigInterop\Example;

use ConfigInterop\ConfigInterface;

/**
 * Array-backed reference implementation of ConfigInterface.
 *
 * Accepts a flat array<string, mixed> at construction time, where keys use
 * dot notation to represent hierarchy (e.g. 'database.host' => 'localhost').
 * Nested arrays are also supported and are internally flattened.
 *
 * This implementation is intentionally simple and suitable as a baseline for
 * unit tests, micro-framework bootstrapping, and specification compliance checks.
 *
 * Shape: flat, dot-notation keys (e.g. ['database.host' => 'localhost']).
 * Keys containing literal dots that are not hierarchical separators are
 * NOT supported — behaviour is undefined for such keys.
 */
final class ArrayConfig implements ConfigInterface
{
    /**
     * @var array<string, mixed> Internally stored flat key-value map.
     */
    private readonly array $data;

    /**
     * @param array<string, mixed> $data   Flat or nested configuration array.
     * @param string               $prefix Internal prefix applied to all lookups (used by withPrefix).
     */
    public function __construct(
        array $data,
        private readonly string $prefix = '',
    ) {
        $this->data = self::flatten($data);
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        $fullKey = $this->resolveKey($key);
        return array_key_exists($fullKey, $this->data) && $this->data[$fullKey] !== null;
    }

    /**
     * {@inheritDoc}
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $fullKey = $this->resolveKey($key);
        if (!array_key_exists($fullKey, $this->data)) {
            return $default;
        }
        return $this->data[$fullKey];
    }

    /**
     * Returns the scoped (or full) configuration as a flat array.
     *
     * When a prefix is active, only keys under that prefix are returned,
     * with the prefix stripped from each key.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->prefix === '') {
            return $this->data;
        }

        $prefixWithDot = $this->prefix . '.';
        $len = strlen($prefixWithDot);
        $result = [];

        foreach ($this->data as $k => $v) {
            if (str_starts_with($k, $prefixWithDot)) {
                $result[substr($k, $len)] = $v;
            }
        }

        return $result;
    }

    /**
     * {@inheritDoc}
     */
    public function withPrefix(string $prefix): static
    {
        if ($prefix === '') {
            return $this;
        }

        $newPrefix = $this->prefix !== ''
            ? $this->prefix . '.' . $prefix
            : $prefix;

        // Pass the original flat data (without the active prefix context) so
        // the new instance shares the same underlying store.
        return new static($this->data, $newPrefix);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Prepends the active prefix to a key when one is set.
     */
    private function resolveKey(string $key): string
    {
        return $this->prefix !== '' ? $this->prefix . '.' . $key : $key;
    }

    /**
     * Recursively flattens a nested array into dot-notation keys.
     *
     * @param  array<string, mixed> $array
     * @param  string               $parentKey
     * @return array<string, mixed>
     */
    private static function flatten(array $array, string $parentKey = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $parentKey !== '' ? $parentKey . '.' . $key : (string) $key;

            if (is_array($value) && $value !== []) {
                $result = array_merge($result, self::flatten($value, $fullKey));
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }
}

