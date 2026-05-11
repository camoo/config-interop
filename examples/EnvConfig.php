<?php

declare(strict_types=1);

namespace ConfigInterop\Example;

use ConfigInterop\ConfigInterface;

/**
 * Environment-variable-backed implementation of ConfigInterface.
 *
 * Reads configuration values from PHP's environment (getenv() / $_ENV).
 * All key lookups are converted to UPPER_SNAKE_CASE by default, and an
 * optional prefix can be applied globally (e.g. "APP_" for "APP_DATABASE_HOST").
 *
 * Key transformation:
 *   - Dots are replaced with underscores.
 *   - The key is uppercased.
 *   - When $envPrefix is set it is prepended: get('database.host') resolves
 *     to getenv('APP_DATABASE_HOST') when $envPrefix = 'APP_'.
 *
 * All values are returned as strings (or null when absent), matching the
 * behaviour of getenv(). Callers are responsible for type-casting.
 *
 * Shape: dynamic; all() returns $_ENV filtered by $envPrefix (if set).
 *
 * Note: This implementation reads from the live environment on every call;
 *       it is intentionally not cached. Wrap with CachedConfigDecorator if
 *       snapshot behaviour is required.
 */
final class EnvConfig implements ConfigInterface
{
    /**
     * @param string $envPrefix Optional environment variable prefix (e.g. 'APP_').
     * @param string $prefix    Internal scope prefix applied via withPrefix().
     */
    public function __construct(
        private readonly string $envPrefix = '',
        private readonly string $prefix = '',
    ) {}

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        $value = $this->readEnv($key);
        return $value !== null;
    }

    /**
     * {@inheritDoc}
     *
     * @return mixed string value from environment, or $default when absent.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->readEnv($key);
        if ($value === null) {
            return $default;
        }
        return $value;
    }

    /**
     * Returns all environment variables matching the configured prefix.
     *
     * When $envPrefix is empty, returns a snapshot of $_ENV.
     * When a scope prefix ($prefix) is active, only matching keys are included
     * with the scope prefix stripped.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        /** @var array<string, mixed> $env */
        $env = $_ENV;
        $result = [];

        $filterPrefix = strtoupper($this->envPrefix);

        foreach ($env as $envKey => $value) {
            if ($filterPrefix !== '' && !str_starts_with((string) $envKey, $filterPrefix)) {
                continue;
            }

            // Strip the global env prefix and convert back to dot-notation.
            $stripped = $filterPrefix !== ''
                ? substr((string) $envKey, strlen($filterPrefix))
                : (string) $envKey;

            $configKey = strtolower(str_replace('_', '.', $stripped));

            // Apply scope prefix filter.
            if ($this->prefix !== '') {
                $scopePrefix = $this->prefix . '.';
                if (!str_starts_with($configKey, $scopePrefix)) {
                    continue;
                }
                $configKey = substr($configKey, strlen($scopePrefix));
            }

            $result[$configKey] = $value;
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

        return new static($this->envPrefix, $newPrefix);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Converts a dot-notation config key to an environment variable name and
     * reads it from the environment.
     *
     * @return string|null String value from the environment, or null when absent.
     */
    private function readEnv(string $key): ?string
    {
        $fullKey = $this->prefix !== '' ? $this->prefix . '.' . $key : $key;
        $envKey  = strtoupper($this->envPrefix . str_replace('.', '_', $fullKey));
        $value   = getenv($envKey);

        return $value === false ? null : $value;
    }
}

