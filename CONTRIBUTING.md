# Contributing to Config Interoperability Draft

Thank you for your interest in contributing to this configuration interoperability proposal.
Please read this document carefully before opening an issue or pull request.

---

## Scope of This Repository

This repository is a **specification + reference scaffold**, not a general-purpose library.
Contributions must stay within the following scope:

- Improving the PSR draft document (`docs/config-interop-draft.md`)
- Fixing bugs or specification violations in the reference examples (`examples/`)
- Improving test coverage for existing behavioural contracts (`tests/`)
- Clarifying PHPDoc on `src/` interfaces
- Fixing CI, tooling, or documentation issues

Contributions that are **out of scope**:

- Adding mutation methods (`set`, `merge`, `push`, …) to any interface or example
- Introducing runtime dependencies in `composer.json`
- Adding framework-specific adapters or DI container bindings
- Changing the `ConfigInterop` namespace

---

## Getting Started

```bash
git clone https://github.com/camoo/config-interop.git
cd config-interop
composer install
composer check        # runs PHPUnit + PHPStan
```

Ensure all checks pass before submitting a PR.

---

## PHP Standards

All PHP files in this repository must:

- Begin with `declare(strict_types=1);`
- Target **PHP 8.2+** — do not use features unavailable in 8.2
- Include PHPDoc on every `public` member (even when native types are present)
- Pass `php -l <file>` (no syntax errors)
- Pass PHPStan at level 9 (`composer analyse`)

---

## Commit Messages

Use [Conventional Commits](https://www.conventionalcommits.org/):

```
<type>(<scope>): <short description>
```

**Types:** `feat`, `fix`, `docs`, `test`, `chore`, `refactor`

**Examples:**

```
docs(psr): clarify withPrefix empty-string behaviour
fix(examples): handle null values in CachedConfigDecorator sentinel
test(compliance): add chained withPrefix test case
chore(ci): add PHPStan workflow
```

One logical change per commit. Do **not** bundle interface changes with documentation changes.

---

## Pull Request Checklist

Before submitting a PR, confirm:

- [ ] `composer test` passes
- [ ] `composer analyse` passes (PHPStan level 9)
- [ ] All PHP files pass `php -l`
- [ ] PHPDoc is present on all new or modified public members
- [ ] The PR title follows the Conventional Commits format
- [ ] If the PR changes `src/` interfaces, `docs/config-interop-draft.md` is updated accordingly
- [ ] No runtime dependencies have been added to `composer.json`

---

## Reporting Issues

When reporting a specification ambiguity or bug, please:

1. Reference the specific section of `docs/config-interop-draft.md` (or method in `src/`)
2. Provide a minimal reproducible example
3. Describe the expected vs. actual behaviour
4. Label the issue appropriately (`spec`, `bug`, `question`, `enhancement`)

---

## Code of Conduct

This project follows the [PHP-FIG Code of Conduct](https://www.php-fig.org/bylaws/code-of-conduct/).
All contributors are expected to adhere to it.

---

## License

By contributing to this repository, you agree that your contributions will be licensed under the MIT License.

