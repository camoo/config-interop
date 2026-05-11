<?php

declare(strict_types=1);

namespace ConfigInterop;

/**
 * Describes a factory or provider that produces a ConfigInterface instance.
 *
 * This interface acts as the bridge between dependency injection containers
 * and configuration consumers. Libraries that need configuration SHOULD
 * accept ConfigInterface directly; ConfigProviderInterface is intended for
 * bootstrapping and lazy instantiation scenarios.
 *
 * Implementations MAY return the same instance on every call (singleton)
 * or a new instance each time; the returned object MUST be immutable.
 */
interface ConfigProviderInterface
{
    /**
     * Returns a ConfigInterface instance.
     *
     * @return ConfigInterface
     */
    public function getConfig(): ConfigInterface;
}

