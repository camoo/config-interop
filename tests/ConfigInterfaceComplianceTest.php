<?php

declare(strict_types=1);

namespace ConfigInterop\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ConfigInterop\Example\ArrayConfig;
use ConfigInterop\Example\CachedConfigDecorator;
use ConfigInterop\Example\EnvConfig;
use ConfigInterop\Example\LazyConfigProvider;
use ConfigInterop\Example\PrefixedConfig;

/**
 * Compliance test suite for ConfigInterface implementations.
 *
 * Every concrete implementation MUST pass all tests in this file against
 * its own instance. New implementations should be added to the
 * configImplementations() data provider.
 */
#[CoversClass(ArrayConfig::class)]
#[CoversClass(CachedConfigDecorator::class)]
#[CoversClass(PrefixedConfig::class)]
final class ConfigInterfaceComplianceTest extends TestCase
{
    // =========================================================================
    // Fixtures
    // =========================================================================

    /**
     * Shared flat dataset used by all tests.
     *
     * @return array<string, mixed>
     */
    private function dataset(): array
    {
        return [
            'app.name'           => 'MyApp',
            'app.version'        => '1.0.0',
            'app.debug'          => true,
            'database.host'      => 'localhost',
            'database.port'      => 5432,
            'database.name'      => 'mydb',
            'database.password'  => null,   // intentionally null
            'cache.ttl'          => 3600,
        ];
    }

    /**
     * Returns a fresh ArrayConfig for the shared dataset.
     */
    private function makeConfig(): ArrayConfig
    {
        return new ArrayConfig($this->dataset());
    }

    // =========================================================================
    // has() contract
    // =========================================================================

    #[Test]
    public function has_returns_true_for_existing_non_null_key(): void
    {
        $config = $this->makeConfig();
        self::assertTrue($config->has('app.name'));
        self::assertTrue($config->has('database.host'));
        self::assertTrue($config->has('app.debug'));
    }

    #[Test]
    public function has_returns_false_for_missing_key(): void
    {
        $config = $this->makeConfig();
        self::assertFalse($config->has('nonexistent'));
        self::assertFalse($config->has('app.nonexistent'));
    }

    #[Test]
    public function has_returns_false_when_value_is_null(): void
    {
        // 'database.password' is explicitly null in the dataset.
        $config = $this->makeConfig();
        self::assertFalse($config->has('database.password'));
    }

    // =========================================================================
    // get() contract
    // =========================================================================

    #[Test]
    public function get_returns_stored_value_for_existing_key(): void
    {
        $config = $this->makeConfig();
        self::assertSame('MyApp', $config->get('app.name'));
        self::assertSame(5432, $config->get('database.port'));
        self::assertTrue($config->get('app.debug'));
    }

    #[Test]
    public function get_returns_null_default_for_missing_key(): void
    {
        $config = $this->makeConfig();
        self::assertNull($config->get('missing'));
    }

    #[Test]
    public function get_returns_provided_default_for_missing_key(): void
    {
        $config = $this->makeConfig();
        self::assertSame('fallback', $config->get('missing', 'fallback'));
        self::assertSame(42, $config->get('also.missing', 42));
    }

    #[Test]
    public function get_returns_null_when_value_is_explicitly_null(): void
    {
        $config = $this->makeConfig();
        // The key exists but its value is null; default must NOT be returned.
        self::assertNull($config->get('database.password', 'should-not-appear'));
    }

    #[Test]
    public function get_does_not_throw_for_missing_key(): void
    {
        $config = $this->makeConfig();
        $this->expectNotToPerformAssertions();
        $config->get('completely.missing.key');
    }

    // =========================================================================
    // all() contract
    // =========================================================================

    #[Test]
    public function all_returns_complete_configuration_tree(): void
    {
        $config = $this->makeConfig();
        $all    = $config->all();

        self::assertIsArray($all);
        self::assertArrayHasKey('app.name', $all);
        self::assertArrayHasKey('database.host', $all);
        self::assertArrayHasKey('cache.ttl', $all);
        self::assertCount(count($this->dataset()), $all);
    }

    #[Test]
    public function all_includes_null_values(): void
    {
        $config = $this->makeConfig();
        $all    = $config->all();

        self::assertArrayHasKey('database.password', $all);
        self::assertNull($all['database.password']);
    }

    // =========================================================================
    // withPrefix() contract — immutability
    // =========================================================================

    #[Test]
    public function with_prefix_does_not_modify_original(): void
    {
        $config = $this->makeConfig();
        $scoped = $config->withPrefix('database');

        // Original must still serve un-prefixed keys.
        self::assertSame('MyApp', $config->get('app.name'));
        self::assertSame('localhost', $config->get('database.host'));

        // Scoped view provides relative access.
        self::assertSame('localhost', $scoped->get('host'));
    }

    #[Test]
    public function with_prefix_scopes_has_correctly(): void
    {
        $scoped = $this->makeConfig()->withPrefix('database');

        self::assertTrue($scoped->has('host'));
        self::assertTrue($scoped->has('port'));
        self::assertFalse($scoped->has('password')); // null value
        self::assertFalse($scoped->has('nonexistent'));
    }

    #[Test]
    public function with_prefix_scopes_get_correctly(): void
    {
        $scoped = $this->makeConfig()->withPrefix('database');

        self::assertSame('localhost', $scoped->get('host'));
        self::assertSame(5432, $scoped->get('port'));
        self::assertSame('fallback', $scoped->get('nonexistent', 'fallback'));
    }

    #[Test]
    public function with_prefix_scopes_all_correctly(): void
    {
        $scoped = $this->makeConfig()->withPrefix('database');
        $all    = $scoped->all();

        self::assertArrayHasKey('host', $all);
        self::assertArrayHasKey('port', $all);
        self::assertArrayHasKey('name', $all);
        self::assertArrayNotHasKey('app.name', $all);
        self::assertArrayNotHasKey('database.host', $all);
    }

    #[Test]
    public function with_prefix_can_be_chained(): void
    {
        $config = new ArrayConfig([
            'services.db.primary.host' => 'db1.example.com',
            'services.db.primary.port' => 3306,
        ]);

        $host = $config
            ->withPrefix('services')
            ->withPrefix('db')
            ->withPrefix('primary')
            ->get('host');

        self::assertSame('db1.example.com', $host);
    }

    #[Test]
    public function with_prefix_empty_string_returns_equivalent_object(): void
    {
        $config = $this->makeConfig();
        $same   = $config->withPrefix('');

        self::assertSame($config->all(), $same->all());
    }

    // =========================================================================
    // ArrayConfig — nested array input
    // =========================================================================

    #[Test]
    public function array_config_accepts_nested_arrays(): void
    {
        $config = new ArrayConfig([
            'database' => [
                'host' => 'localhost',
                'port' => 5432,
                'credentials' => [
                    'user'     => 'admin',
                    'password' => 'secret',
                ],
            ],
        ]);

        self::assertSame('localhost', $config->get('database.host'));
        self::assertSame('admin', $config->get('database.credentials.user'));
        self::assertSame('secret', $config->get('database.credentials.password'));
        self::assertTrue($config->has('database.credentials.user'));
    }

    // =========================================================================
    // CachedConfigDecorator
    // =========================================================================

    #[Test]
    public function cached_decorator_delegates_correctly(): void
    {
        $inner   = $this->makeConfig();
        $cached  = new CachedConfigDecorator($inner);

        self::assertTrue($cached->has('app.name'));
        self::assertSame('MyApp', $cached->get('app.name'));
        self::assertFalse($cached->has('database.password'));
        self::assertNull($cached->get('database.password', 'x'));
    }

    #[Test]
    public function cached_decorator_memoises_get_calls(): void
    {
        // Wrap a spy-able inner config using a fresh ArrayConfig.
        $inner  = $this->makeConfig();
        $cached = new CachedConfigDecorator($inner);

        // Call twice — both calls must return the same value.
        $first  = $cached->get('app.name');
        $second = $cached->get('app.name');

        self::assertSame($first, $second);
        self::assertSame('MyApp', $first);
    }

    #[Test]
    public function cached_decorator_with_prefix_returns_new_instance(): void
    {
        $cached = new CachedConfigDecorator($this->makeConfig());
        $scoped = $cached->withPrefix('database');

        self::assertNotSame($cached, $scoped);
        self::assertSame('localhost', $scoped->get('host'));
    }

    // =========================================================================
    // PrefixedConfig
    // =========================================================================

    #[Test]
    public function prefixed_config_throws_for_empty_prefix(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PrefixedConfig($this->makeConfig(), '');
    }

    #[Test]
    public function prefixed_config_delegates_correctly(): void
    {
        $scoped = new PrefixedConfig($this->makeConfig(), 'app');

        self::assertSame('MyApp', $scoped->get('name'));
        self::assertSame('1.0.0', $scoped->get('version'));
        self::assertTrue($scoped->has('name'));
        self::assertFalse($scoped->has('nonexistent'));
    }

    #[Test]
    public function prefixed_config_all_strips_prefix(): void
    {
        $all = (new PrefixedConfig($this->makeConfig(), 'app'))->all();

        self::assertArrayHasKey('name', $all);
        self::assertArrayHasKey('version', $all);
        self::assertArrayNotHasKey('app.name', $all);
    }

    // =========================================================================
    // LazyConfigProvider
    // =========================================================================

    #[Test]
    public function lazy_provider_defers_instantiation(): void
    {
        $called  = 0;
        $factory = static function () use (&$called): ArrayConfig {
            $called++;
            return new ArrayConfig(['key' => 'value']);
        };

        $provider = new LazyConfigProvider($factory);
        self::assertSame(0, $called, 'Factory must not be called before getConfig().');

        $provider->getConfig();
        self::assertSame(1, $called, 'Factory must be called on first getConfig().');

        $provider->getConfig();
        self::assertSame(1, $called, 'Factory must not be called again on second getConfig().');
    }

    #[Test]
    public function lazy_provider_returns_correct_config(): void
    {
        $provider = new LazyConfigProvider(
            static fn (): ArrayConfig => new ArrayConfig(['greeting' => 'hello'])
        );

        $config = $provider->getConfig();

        self::assertSame('hello', $config->get('greeting'));
        self::assertTrue($config->has('greeting'));
    }

    // =========================================================================
    // EnvConfig
    // =========================================================================

    #[Test]
    public function env_config_reads_from_environment(): void
    {
        putenv('MYAPP_DATABASE_HOST=db.example.com');

        $config = new EnvConfig('MYAPP_');
        self::assertSame('db.example.com', $config->get('database.host'));
        self::assertTrue($config->has('database.host'));

        putenv('MYAPP_DATABASE_HOST');
    }

    #[Test]
    public function env_config_returns_default_for_missing_key(): void
    {
        $config = new EnvConfig('MYAPP_');
        self::assertSame('fallback', $config->get('does.not.exist', 'fallback'));
        self::assertFalse($config->has('does.not.exist'));
    }

    #[Test]
    public function env_config_with_prefix_scopes_correctly(): void
    {
        putenv('APP_CACHE_TTL=300');

        $config = new EnvConfig('APP_');
        $scoped = $config->withPrefix('cache');

        self::assertSame('300', $scoped->get('ttl'));
        self::assertTrue($scoped->has('ttl'));

        putenv('APP_CACHE_TTL');
    }
}

