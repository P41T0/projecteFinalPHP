# Static Analysis Guide

This guide describes the repository's configured security and code-quality analysis.

## Tools

### PHPStan with Larastan

PHPStan is configured with Larastan in `phpstan.neon` at maximum level and analyzes `app/`.

```powershell
vendor/bin/phpstan analyse app --level=max --no-progress --memory-limit=1G
```

### Semgrep

The `security.yml` workflow scans application code with `p/security-audit`, `p/laravel`, `p/owasp-top-ten`, and `p/php`.

### Pint

Pint verifies PHP formatting.

```powershell
composer test:lint
```

### Static security tests

The Pest class `tests/Security/StaticAnalysisTest.php` scans application files for dangerous functions, weak random APIs, SQL patterns, mass assignment, authorization, validation, secrets, traversal, CSRF, security headers, and parameterized queries.

```powershell
php artisan test tests/Security/StaticAnalysisTest.php
```

The deliberately vulnerable code lives in `tests/Fixtures/Security/VulnerableCodeExamples.php.fixture`. It is not autoloaded or executed, and the production image excludes `tests/`. One test reads it to verify that the detectors flag insecure patterns; all other checks must pass on production code. The suite is part of `php artisan test` (the `Security` testsuite in `phpunit.xml`).

The CSRF scan checks individual literal POST forms and exempts forms submitted through Livewire. It is a source heuristic, not a Blade parser or proof of CSRF protection; dynamic markup and shared components require separate review.

## GitHub Actions workflows

| Workflow | Responsibility |
| --- | --- |
| `static-analysis.yml` | PHPStan, Semgrep, and Pint on pushes and pull requests targeting `develop` or `main`. |
| `security.yml` | Semgrep and Composer/pnpm dependency audits. |
| `codeql.yml` | CodeQL analysis for GitHub Actions workflows. CodeQL does not analyze PHP. |
| `lint.yml` | Docker-based Pint formatting check. |

See [ci.md](ci.md) for triggers and Docker stages.

## Addressing findings

- Use parameterized queries or Eloquent; never build SQL from untrusted input.
- Keep `$fillable` or `$guarded` protection on Eloquent models.
- Use the `admin` middleware or explicit ownership checks for protected operations.
- Validate uploaded files and all request fields before use.
- Keep secrets out of source code and logs.
- Preserve CSRF protection and the configured security middleware.

Some scanner findings are heuristics. Investigate the affected source and add or preserve a targeted test rather than suppressing a finding without understanding it.

## Resources

- [Laravel security documentation](https://laravel.com/docs/security)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHPStan documentation](https://phpstan.org/)
- [Semgrep documentation](https://semgrep.dev/docs/)
