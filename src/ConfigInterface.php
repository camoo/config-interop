<?php

declare(strict_types=1);

namespace ConfigInterop;

use InvalidArgumentException;

/**
 * Describes a read-only, immutable configuration container.
 *
 * Implementations MUST NOT expose any mutation methods (set, merge, push, etc.).
 * All retrieval methods MUST be side effect free.
 *
 * Keys use dot-notation for prefix scoping (e.g. "database.host").
 * Keys containing literal dots are NOT supported; behaviour is undefined.
 */
interface ConfigInterface
{
    /**
     * Returns true if the given key exists and its stored value is not null.
     *
     * Implementations MUST return false when:
     *   - the key does not exist in the configuration tree, OR
     *   - the key exists but its value is null.
     *
     * @param string $key The configuration key to check.
     */
    public function has(string $key): bool;

    /**
     * Returns the value for the given key, or $default when not found.
     *
     * This method MUST NOT throw for a missing key.
     * When the stored value is null, null is returned (not $default).
     *
     * @param string $key     The configuration key.
     * @param mixed  $default Value to return when the key is absent.
     *
     * @return mixed The stored value, or $default.
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Returns the complete configuration tree as a flat or nested array.
     *
     * The exact shape (flat vs. nested) is implementation-defined but MUST
     * be documented by each implementation.
     *
     * @return array<string, mixed>
     */
    public function all(): array;

    /**
     * Returns an immutable scoped configuration view for the given prefix.
     *
     * All key lookups on the returned view are automatically prefixed:
     *   $scoped = $config->withPrefix('database');
     *   $scoped->get('host') === $config->get('database.host') // true
     *
     * The dot (.) character is used as the separator.
     * Keys containing literal dots are NOT supported.
     *
     * Calling withPrefix('') SHOULD return the same or an equivalent object.
     * This method MUST NOT modify the original instance.
     *
     * @param string $prefix The prefix to scope all key lookups under.
     *
     * @return static A new scoped view; the concrete type is preserved.
     *
     * @throws InvalidArgumentException If the prefix is malformed.
     */
    public function withPrefix(string $prefix): static;
}

