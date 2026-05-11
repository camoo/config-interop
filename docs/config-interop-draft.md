# PSR-X: Common Interface for Configuration Access

**Status:** Draft Proposal  
**Editor:** TBD  
**Sponsor:** TBD  
**Start Date:** 2026-05-11  

---

## Abstract

This document defines a common interface for reading immutable configuration values in PHP applications and libraries. The interface is intentionally minimal, framework-neutral, and static-analysis-friendly, enabling library authors to consume configuration without coupling to any specific framework or implementation.

---

## Motivation

Configuration is a universal concern in PHP software. Every non-trivial application reads configuration values at runtime — database credentials, feature flags, service endpoints, logging levels. Yet, despite this universality, no shared PHP interface for *reading* configuration exists.

The result is predictable: library authors either accept raw arrays (losing type safety and IDE support), couple to a framework's container (creating hard dependencies), or define their own bespoke interfaces (causing fragmentation). End users must write adapter code when switching frameworks or reusing libraries across projects.

This proposal addresses the fragmentation by defining the smallest possible read-only interface that all frameworks and libraries can implement, consume, and compose without sacrificing their own internal models.

---

## Goals

1. Define a common interface for reading configuration values in PHP.
2. Ensure the interface is immutable — no mutation methods of any kind.
3. Support prefix-based key scoping to allow module-level configuration access.
4. Be static-analysis-friendly (PHPStan, Psalm) through precise PHPDoc and `static` returns.
5. Require no runtime dependencies beyond PHP itself.
6. Be adoptable by existing frameworks without requiring breaking changes to their internal implementations.

---

## Non-Goals

1. **Loading or parsing** configuration files (YAML, TOML, JSON, .env, PHP arrays). This is intentionally delegated to user-space.
2. **Validating or type-casting** configuration values. Schema validation belongs in user-space (e.g., `symfony/config`).
3. **Writing or mutating** configuration at runtime. This PSR is strictly read-only.
4. **Environment variable management** (dotenv loading, env precedence). The `ConfigInterface` may be backed by environment variables; managing them is not its concern.
5. **Dependency injection container integration**. `ConfigProviderInterface` is the bridge; container binding is implementation-specific.
6. **Hierarchical merging** of configuration from multiple sources. composition patterns are left to implementations.

---

## Terminology

The key words "MUST", "MUST NOT", "REQUIRED", "SHALL", "SHALL NOT", "SHOULD", "SHOULD NOT", "RECOMMENDED", "MAY", and "OPTIONAL" in this document are to be interpreted as described in [RFC 2119](https://www.ietf.org/rfc/rfc2119.txt).

**Configuration key**: A string identifier for a configuration value. Keys within a prefix scope are relative to that scope.

**Dot notation**: The convention of using the period character (`.`) as a hierarchical separator in configuration keys. For example, `database.host` refers to the `host` entry under the `database` group.

**Prefix**: A string prepended to configuration keys in a scoped view, separated from the relative key by a dot.

**Implementation**: Any class that implements `ConfigInterface` or `ConfigProviderInterface`.

---

## Specification

### 1. Interface Definitions

#### 1.1 `ConfigInterop\ConfigInterface`

```php
<?php

declare(strict_types=1);

namespace ConfigInterop;

interface ConfigInterface
{
    /**
     * Returns true if the given key exists and its value is not null.
     *
     * @param string $key
     */
    public function has(string $key): bool;

    /**
     * Returns the stored value for the given key, or $default when absent.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Returns the full configuration tree as an array.
     *
     * @return array<string, mixed>
     */
    public function all(): array;

    /**
     * Returns an immutable scoped view for the given prefix.
     *
     * @param string $prefix
     * @return static
     */
    public function withPrefix(string $prefix): static;
}
```

#### 1.2 `ConfigInterop\ConfigProviderInterface`

```php
<?php

declare(strict_types=1);

namespace ConfigInterop;

interface ConfigProviderInterface
{
    /**
     * Returns a ConfigInterface instance.
     *
     * @return ConfigInterface
     */
    public function getConfig(): ConfigInterface;
}
```

---

### 2. Behavioral Requirements

#### 2.1 `has(string $key): bool`

- Implementations MUST return `true` if and only if the key exists in the configuration store **and** its stored value is not `null`.
- Implementations MUST return `false` when the key is absent.
- Implementations MUST return `false` when the key exists but its value is `null`.
- Implementations MUST NOT throw an exception for a missing key.
- Implementations SHOULD NOT produce side effects.

#### 2.2 `get(string $key, mixed $default = null): mixed`

- Implementations MUST return the stored value when the key exists, regardless of whether the value is `null`.
- Implementations MUST return `$default` when the key does not exist.
- When the key exists with a stored value of `null`, implementations MUST return `null` — not `$default`.
- Implementations MUST NOT throw an exception for a missing key.
- Implementations SHOULD NOT produce side effects.

#### 2.3 `all(): array`

- Implementations MUST return a value of type `array<string, mixed>`.
- The returned array MUST represent the complete configuration tree visible in the current scope (affected by any active prefix).
- The returned array MAY be flat (dot-notation keys) or nested. Implementations MUST document which shape they produce.
- The returned array MUST include keys with `null` values.
- Implementations SHOULD return a snapshot; mutating the returned array MUST NOT affect the configuration store.

#### 2.4 `withPrefix(string $prefix): static`

- Implementations MUST return an object of the same or a compatible concrete type (`static`).
- The returned object MUST scope all key lookups such that `$scoped->get('key')` is equivalent to `$original->get($prefix . '.' . 'key')`.
- The returned object MUST be immutable; it MUST NOT share mutable state with the original.
- The original object MUST NOT be modified.
- When `$prefix` is an empty string, implementations SHOULD return `$this` or an equivalent object.
- Implementations MAY throw `\InvalidArgumentException` for malformed prefixes; they MUST document this in PHPDoc.

#### 2.5 `getConfig(): ConfigInterface` (ConfigProviderInterface)

- Implementations MAY return the same instance on every call (singleton) or a new instance each time.
- The returned instance MUST satisfy all requirements of `ConfigInterface`.
- Implementations MUST NOT throw for routine invocations; exceptions are permitted only for unrecoverable initialisation failures.

---

### 3. Immutability Guarantees

`ConfigInterface` is a **read-only** interface. The following guarantees apply to all conforming implementations:

1. No method defined by `ConfigInterface` MAY mutate the internal state of the implementation.
2. Implementations MUST NOT define or expose `set()`, `push()`, `merge()`, `remove()`, `reset()`, or any analogous mutation method *as part of* the configuration value store that is accessible through `ConfigInterface`.
3. `withPrefix()` MUST produce a new object; it MUST NOT modify the receiver.
4. The array returned by `all()` SHOULD be a copy; callers MUST NOT rely on modifying it to affect the configuration store.

Rationale: Immutability allows multiple subsystems to hold the same `ConfigInterface` reference with confidence that no other subsystem can alter the values they observe.

---

### 4. Prefix Scoping Semantics

The dot character (`.`) is the canonical key separator defined by this PSR. The following rules govern prefix scoping:

1. `$config->withPrefix('a')` returns a view where every key `k` is resolved as `a.k` against the original configuration.
2. Prefix scoping MUST be composable: `$config->withPrefix('a')->withPrefix('b')` MUST be equivalent to `$config->withPrefix('a.b')`.
3. Leading and trailing dots in a prefix are NOT supported; behaviour is undefined.
4. Keys containing literal dot characters that are not intended as scope separators are NOT supported; implementations MUST document this limitation.
5. `withPrefix('')` SHOULD return the receiver itself or an object that is behaviourally equivalent across all four interface methods.

---

### 5. Error Handling Recommendations

- `has()` and `get()` MUST NOT throw for missing keys.
- Implementations MAY throw `\InvalidArgumentException` for an empty-string key passed to `has()` or `get()`, and MUST document this in PHPDoc when they do.
- Implementations MAY throw `\InvalidArgumentException` for malformed prefix strings (e.g., leading or trailing dots).
- Implementations MUST NOT throw `\RuntimeException` or any subclass for ordinary missing-key access.
- Exceptions thrown by `getConfig()` SHOULD be `\RuntimeException` subclasses and SHOULD clearly communicate the initialisation failure.

---

## Implementation Recommendations

1. **Back `all()` with a flat dot-notation array** for predictable iteration and static analysis. Nested arrays are acceptable but add complexity for consumers performing `array_map` / `array_filter` operations.

2. **Use a sentinel object** (e.g., `new \stdClass()`) rather than a magic string as a cache-miss marker inside caching decorators, so that `null` values are preserved correctly.

3. **Share the underlying data store** across `withPrefix()` calls rather than copying the entire array. Store only the active prefix string in the child instance.

4. **Do not eagerly validate all keys** on construction. Validation at read time keeps construction cheap and avoids coupling config loading to config validation.

5. **Implement `ConfigProviderInterface` for DI container registration**, not `ConfigInterface` directly, when lazy initialisation or lifecycle management is required.

6. **Document the shape of `all()`** explicitly (flat vs. nested) so consumers can make informed decisions about whether to use `all()` or to call `get()` for specific keys.

---

## Security Considerations

1. `ConfigInterface` does not define access controls. Implementations that need to restrict access to sensitive keys (e.g., secrets) MUST implement that logic at the application layer, not within the interface.

2. Because `get()` returns `mixed`, callers MUST NOT interpolate configuration values into security-sensitive contexts (SQL queries, shell commands, HTML output) without appropriate sanitisation.

3. Implementations backed by environment variables SHOULD be aware that environment values may be accessible to other processes on the same host. Sensitive values (passwords, tokens) SHOULD be accessed via dedicated secret management systems and SHOULD be stored in memory only as long as necessary.

4. The `all()` method returns all configuration including potentially sensitive keys. Callers MUST NOT log or expose the output of `all()` without first redacting sensitive fields.

---

## Performance Considerations

1. `get()` and `has()` SHOULD operate in **O(1)** average time. Array-backed implementations naturally satisfy this requirement.

2. `all()` may involve iteration over the full configuration tree. Consumers that need a single key SHOULD prefer `get()` over `all()`.

3. Implementations that perform I/O on every call (file reads, database queries, HTTP fetches) SHOULD document this behaviour and SHOULD be wrapped in a caching decorator when used in hot code paths.

4. `withPrefix()` SHOULD be cheap — ideally allocating only a new wrapper object with a prefix string, without copying the underlying data store.

5. `ConfigProviderInterface` implementations are encouraged to memoize the constructed `ConfigInterface` instance to avoid repeated initialisation overhead.

---

## Backward Compatibility Considerations

1. This PSR introduces new interfaces. Existing codebases are not affected until they opt in.

2. Adding new methods to `ConfigInterface` in a future minor or patch revision would break all existing implementations. Any extension to the interface MUST be proposed as a new PSR or as a new interface in a new namespace.

3. Frameworks that already ship their own config interfaces MAY introduce a thin adapter class implementing `ConfigInterface` without modifying their existing APIs.

4. The `static` return type on `withPrefix()` requires PHP 8.0+. This PSR mandates PHP 8.2+ as the minimum version.

---

## Examples

### Example 1 — Array-Backed Configuration

```php
use ConfigInterop\Example\ArrayConfig;

$config = new ArrayConfig([
    'app' => [
        'name'    => 'MyApp',
        'version' => '2.0.0',
        'debug'   => false,
    ],
    'database' => [
        'host' => 'localhost',
        'port' => 5432,
        'name' => 'production',
    ],
]);

echo $config->get('app.name');         // MyApp
echo $config->get('database.port');    // 5432
var_dump($config->has('app.debug'));   // bool(true) — false is not null

$db = $config->withPrefix('database');
echo $db->get('host');                 // localhost
echo $db->get('missing', 'default');  // default
```

### Example 2 — Environment-Variable-Backed Configuration

```php
// putenv / $_ENV already contains:
// APP_DATABASE_HOST=db.example.com
// APP_DATABASE_PORT=5432

use ConfigInterop\Example\EnvConfig;

$config = new EnvConfig(envPrefix: 'APP_');
echo $config->get('database.host');     // db.example.com

$db = $config->withPrefix('database');
echo $db->get('host');                  // db.example.com
echo $db->get('port');                  // 5432 (as string)
```

### Example 3 — Caching Decorator

```php
use ConfigInterop\Example\ArrayConfig;
use ConfigInterop\Example\CachedConfigDecorator;

$source = new ArrayConfig(require 'config/app.php');
$config = new CachedConfigDecorator($source);

// Resolved once; subsequent calls return cached values.
$config->get('database.host');
$config->get('database.host');
```

### Example 4 — Module-Scoped Configuration Usage

```php
use ConfigInterop\ConfigInterface;

final class Mailer
{
    public function __construct(
        private readonly ConfigInterface $config
    ) {}

    public function send(string $to, string $subject, string $body): void
    {
        $mail = $this->config->withPrefix('mail');

        $host     = $mail->get('host', 'localhost');
        $port     = (int) $mail->get('port', 25);
        $fromAddr = $mail->get('from.address', 'noreply@example.com');

        // ... send via $host:$port
    }
}

// Bootstrap:
$mailer = new Mailer($config->withPrefix('services'));
// Now $mailer internally resolves 'services.mail.host', etc.
```

### Example 5 — Lazy-Loaded Provider

```php
use ConfigInterop\Example\ArrayConfig;
use ConfigInterop\Example\LazyConfigProvider;

$provider = new LazyConfigProvider(static function (): ArrayConfig {
    // Expensive: reads from disk, decrypts secrets, etc.
    $raw = parse_ini_file('/etc/myapp/config.ini', process_sections: true);
    return new ArrayConfig($raw);
});

// Config file is NOT read until getConfig() is first called.
$config = $provider->getConfig();
$config->get('database.host');
```

---

## Reference Implementation Ideas

Frameworks wishing to add `ConfigInterface` support without breaking changes may follow one of these patterns:

**Adapter pattern** — wrap the existing config object:

```php
use ConfigInterop\ConfigInterface;

final class SymfonyConfigAdapter implements ConfigInterface
{
    public function __construct(
        private readonly \Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface $bag,
        private readonly string $prefix = '',
    ) {}

    public function has(string $key): bool {
        $k = $this->resolveKey($key);
        return $this->bag->has($k) && $this->bag->get($k) !== null;
    }

    public function get(string $key, mixed $default = null): mixed {
        $k = $this->resolveKey($key);
        return $this->bag->has($k) ? $this->bag->get($k) : $default;
    }

    public function all(): array {
        return $this->bag->all();
    }

    public function withPrefix(string $prefix): static {
        $newPrefix = $this->prefix !== '' ? $this->prefix . '.' . $prefix : $prefix;
        return new static($this->bag, $newPrefix);
    }

    private function resolveKey(string $key): string {
        return $this->prefix !== '' ? $this->prefix . '.' . $key : $key;
    }
}
```

**Direct implementation** — implement `ConfigInterface` in the framework's own config class by adding the four methods to the existing class (or a subclass), following all behavioral requirements defined in Section 2.

---

## FAQ

**Q: Why is there no `set()` method?**  
A: Adding mutation to the interface would break the immutability guarantees that allow multiple consumers to safely share the same instance. Each framework's implementation may provide mutation via its own API; this PSR only standardises the read path.

**Q: Why does `has()` return `false` for `null` values?**  
A: This follows the semantics established by PSR-11 (Container) and is consistent with user expectations: a `null` value typically signals "not configured" rather than "explicitly configured as null". Libraries should use `get()` when they need to distinguish between absent and null.

**Q: Why use dot notation and not slash or colon?**  
A: Dot notation is already the dominant convention in the PHP ecosystem (Laravel, Symfony ParameterBag expressions, Neon). Using it minimises friction for adopters.

**Q: Can keys contain dots as non-separator characters?**  
A: Not in the default model. Implementations may define escape mechanisms, but they MUST document them, and this PSR does not define a standard escape syntax.

**Q: Why is the minimum PHP version 8.2?**  
A: `readonly` constructor promotion and the `never` type (used in strict PHPStan annotations) became stable in PHP 8.1, while intersection types and `readonly` classes in 8.2. PHP 8.2 is the first LTS-viable release after 8.1 and provides the best foundation for long-lived PSR interfaces.

**Q: What about typed config values (e.g., `getInt()`, `getBool()`)?**  
A: Out of scope. Type casting is application-level concern. Libraries that need strict typing should define typed value objects or use `get()` with explicit casts on their own access layer.

**Q: Can two implementations be structurally compatible if one returns flat arrays from `all()` and the other returns nested?**  
A: They satisfy the same interface but consumers of `all()` may behave differently. This is an intentional trade-off; the specification requires documenting the shape. Consumers that rely on `all()` shape should either use a single known implementation or use `get()` for individual keys.

---

## Prior Art / Ecosystem Comparison

| Framework | Config Class | Mutable? | Framework-coupled? | Typed? | Prefix scoping? |
|-----------|-------------|----------|-------------------|--------|----------------|
| Symfony | `ParameterBag` | ✅ `set()` | ✅ DI-coupled | Partial | ❌ |
| Laravel | `Illuminate\Config\Repository` | ✅ `set()`, `push()` | ✅ IoC-coupled | ❌ | Via `get('a.b')` only |
| Laminas | `Laminas\Config\Config` | Optional (`setReadOnly()`) | Partial | ❌ ArrayAccess | ❌ |
| Nette | `Nette\Utils\ArrayHash` | ✅ ArrayAccess | Partial | ❌ | ❌ |
| PSR-11 (Container) | `ContainerInterface` | ❌ | ❌ | ❌ | ❌ |
| **PSR-X (this)** | `ConfigInterface` | ❌ | ❌ | `mixed` | ✅ `withPrefix()` |

### Key Differences from PSR-11 (Container Interface)

PSR-11 defines a container for arbitrary services resolved by identifier. PSR-X defines a container specifically for **scalar or structured configuration values** with the additional semantics of:

- Dot-notation hierarchy and prefix scoping
- A meaningful default-value parameter on `get()`
- `has()` semantics that account for `null` values
- An `all()` introspection method

PSR-X intentionally does NOT replace PSR-11; the two interfaces are orthogonal and commonly used together.

### Why Not Use PSR-11 for Config?

PSR-11's `get()` throws `NotFoundExceptionInterface` for missing identifiers and has no `$default` parameter. Configuration access does not warrant exceptions for missing keys — defaulting silently is the expected and idiomatic behaviour.

