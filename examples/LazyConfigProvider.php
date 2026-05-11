<?php

declare(strict_types=1);

namespace ConfigInterop\Example;

use ConfigInterop\ConfigInterface;
use ConfigInterop\ConfigProviderInterface;

/**
 * Lazy-loading ConfigProviderInterface implementation.
 *
 * Defers the construction of the underlying ConfigInterface until the first
 * call to getConfig(). The resolved instance is then cached for subsequent
 * calls, ensuring the factory closure runs exactly once.
 *
 * This pattern is useful for:
 *   - Deferring expensive I/O (file reads, database queries) until config
 *     is actually needed.
 *   - Integrating with DI containers that register providers eagerly but
 *     resolve dependencies lazily.
 *
 * Usage:
 *   $provider = new LazyConfigProvider(static function (): ConfigInterface {
 *       return new ArrayConfig(require __DIR__ . '/config.php');
 *   });
 *
 *   // Config file is not loaded until this line:
 *   $config = $provider->getConfig();
 *
 * Thread safety: PHP's single-threaded execution model makes double-checked
 * locking unnecessary; the closure is simply called once.
 */
final class LazyConfigProvider implements ConfigProviderInterface
{
    /**
     * @var ConfigInterface|null Memoised instance after first resolution.
     */
    private ?ConfigInterface $resolved = null;

    /**
     * @param \Closure(): ConfigInterface $factory Factory that produces the config instance.
     */
    public function __construct(
        private readonly \Closure $factory,
    ) {}

    /**
     * Returns the ConfigInterface instance, constructing it on first call.
     *
     * Subsequent calls return the same cached instance.
     */
    public function getConfig(): ConfigInterface
    {
        if ($this->resolved === null) {
            $this->resolved = ($this->factory)();
        }

        return $this->resolved;
    }
}

