# Static Analysis Guide

This guide describes the repository's configured security and code-quality analysis.

## Tools

### PHPStan with Larastan

PHPStan is configured with Larastan in `phpstan.neon` at maximum level and analyzes `app/`. The file `app/Examples/VulnerableCodeExamples.php` is excluded because it intentionally contains vulnerable examples.

```powershell
vendor/bin/phpstan analyse app --level=max --no-progress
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
./vendor/bin/pest tests/Security/StaticAnalysisTest.php
```

The vulnerable examples directory is intentionally excluded from normal production assumptions and is used to verify that heuristic tests detect insecure patterns.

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
