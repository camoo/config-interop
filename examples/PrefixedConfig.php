<?php

declare(strict_types=1);

namespace ConfigInterop\Example;

use ConfigInterop\ConfigInterface;

/**
 * Prefix-scoped view over any ConfigInterface implementation.
 *
 * Delegates all key lookups to an inner ConfigInterface, prepending a
 * fixed prefix to every key. This class implements the canonical pattern
 * for withPrefix() chaining and may be used standalone or returned by
 * other implementations from their own withPrefix() method.
 *
 * Example:
 *   $db = new PrefixedConfig($config, 'database');
 *   $db->get('host')   // equivalent to $config->get('database.host')
 *   $db->get('port')   // equivalent to $config->get('database.port')
 *
 * The dot (.) separator is injected automatically; callers MUST NOT
 * include a trailing dot in the prefix.
 *
 * Chaining:
 *   $db->withPrefix('replica') // prefix becomes 'database.replica'
 *
 * Immutability: the inner object is never modified; each withPrefix() call
 * produces a new PrefixedConfig instance.
 */
final class PrefixedConfig implements ConfigInterface
{
    /**
     * @param ConfigInterface $inner  The underlying configuration store.
     * @param string          $prefix The active scope prefix (no trailing dot).
     *
     * @throws \InvalidArgumentException If $prefix is an empty string.
     */
    public function __construct(
        private readonly ConfigInterface $inner,
        private readonly string $prefix,
    ) {
        if ($prefix === '') {
            throw new \InvalidArgumentException(
                'Prefix must not be empty. Use the inner ConfigInterface directly for unscoped access.'
            );
        }
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        return $this->inner->has($this->resolveKey($key));
    }

    /**
     * {@inheritDoc}
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->inner->get($this->resolveKey($key), $default);
    }

    /**
     * Returns keys scoped under the active prefix, with the prefix stripped.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $all    = $this->inner->all();
        $result = [];
        $search = $this->prefix . '.';
        $len    = strlen($search);

        foreach ($all as $key => $value) {
            if (str_starts_with($key, $search)) {
                $result[substr($key, $len)] = $value;
            }
        }

        return $result;
    }

    /**
     * {@inheritDoc}
     *
     * Stacks the new prefix on top of the current one.
     */
    public function withPrefix(string $prefix): static
    {
        if ($prefix === '') {
            return $this;
        }

        return new static($this->inner, $this->prefix . '.' . $prefix);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Prepends the active prefix to a relative key.
     */
    private function resolveKey(string $key): string
    {
        return $this->prefix . '.' . $key;
    }
}

