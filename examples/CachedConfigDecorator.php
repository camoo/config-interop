<?php

declare(strict_types=1);

namespace ConfigInterop\Example;

use ConfigInterop\ConfigInterface;

/**
 * Caching decorator for any ConfigInterface implementation.
 *
 * Wraps an existing ConfigInterface and memoises the results of get() and
 * all() calls in an in-memory cache for the lifetime of the instance.
 * has() is derived from the cached get() result and does not hit the
 * inner implementation more than once per key.
 *
 * This decorator is useful when the underlying implementation performs
 * expensive I/O on every call (e.g. EnvConfig, database-backed configs).
 *
 * Immutability: withPrefix() returns a new CachedConfigDecorator wrapping
 * a prefixed view of the inner implementation; neither this object nor the
 * wrapped object is mutated.
 *
 * Cache invalidation: not supported — create a new instance to invalidate.
 */
final class CachedConfigDecorator implements ConfigInterface
{
    /**
     * @var array<string, mixed> Per-key memoisation cache.
     */
    private array $cache = [];

    /**
     * @var bool Whether all() has already been computed and cached.
     */
    private bool $allCached = false;

    /**
     * @var array<string, mixed> Cached result of all().
     */
    private array $allCache = [];

    /**
     * Sentinel value used to differentiate "key not present" from null values.
     */
    private readonly object $miss;

    /**
     * @param ConfigInterface $inner The wrapped configuration source.
     */
    public function __construct(
        private readonly ConfigInterface $inner,
    ) {
        $this->miss = new \stdClass();
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        $value = $this->getCached($key);
        return $value !== $this->miss && $value !== null;
    }

    /**
     * {@inheritDoc}
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->getCached($key);
        if ($value === $this->miss) {
            return $default;
        }
        return $value;
    }

    /**
     * {@inheritDoc}
     */
    public function all(): array
    {
        if (!$this->allCached) {
            $this->allCache  = $this->inner->all();
            $this->allCached = true;
        }
        return $this->allCache;
    }

    /**
     * {@inheritDoc}
     *
     * Returns a new CachedConfigDecorator wrapping a prefixed view.
     */
    public function withPrefix(string $prefix): static
    {
        if ($prefix === '') {
            return $this;
        }

        return new static($this->inner->withPrefix($prefix));
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Returns the cached value for $key, or the miss sentinel when absent.
     *
     * @return mixed The stored value, or $this->miss when the key does not exist.
     */
    private function getCached(string $key): mixed
    {
        if (!array_key_exists($key, $this->cache)) {
            // Use a sentinel so we can cache null without confusing it with a miss.
            $value = $this->inner->get($key, $this->miss);
            $this->cache[$key] = $value;
        }

        return $this->cache[$key];
    }
}

