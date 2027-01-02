# Continuous integration

GitHub Actions workflows are defined in `.github/workflows/`. They run checks on GitHub-hosted runners and use Docker images for formatting, dependency audits, database tests, and application image builds.

## Workflows

| Workflow | Triggers | Checks |
| --- | --- | --- |
| `lint.yml` | Pushes and pull requests targeting `develop` or `main` | Builds the `app-test` image and runs Pint, frontend formatting, Compose configuration checks, Hadolint, and actionlint. |
| `tests.yml` | Pushes to `feature/docker-setup`, `develop`, or `main`; pull requests targeting `develop` or `main` | Selects Pest on PHP 8.5 and 8.6 and disposable MySQL tests based on changed files. Selected MySQL jobs build both application images. |
| `codeql.yml` | Pushes and pull requests targeting `develop` or `main`; every Monday at 04:23 UTC | Runs CodeQL for GitHub Actions workflows. |
| `security.yml` | Pushes and pull requests targeting `develop` or `main`; every Monday at 04:23 UTC | Runs Semgrep, Composer/pnpm audits, an SPDX SBOM generator, and Trivy high/critical container scanning. |
| `browser-tests.yml` | Pushes and pull requests targeting `develop` or `main` | For relevant changes, starts the application and MySQL with Docker Compose, checks database readiness and local TLS, installs Chromium, and runs Playwright. Container logs are shown on failure before cleanup. No external browser-test repository or token is required. |

## Test selection

The test and browser workflows compare the PR base with the tested merge commit, or the previous and current commits for a push. The shared selection rules are in `scripts/ci-historical-migrations.sh`; `scripts/test-ci-selection.sh` checks representative combinations on every run. Documentation-only changes skip these test jobs; changes limited to browser tests run Playwright, while PHP test-only changes run PHP tests without Playwright. Application changes select the relevant PHP, MySQL, and browser jobs; unknown paths conservatively select all of them. A missing previous commit on a new branch also selects everything. If the comparison fails, the workflow fails instead of silently skipping tests.

When changes are confined to individual test files, CI runs the changed PHP or Playwright files rather than the whole suite. Password reset and registration actions also have explicit mappings to their related tests, including the static and formatting checks; registration selects the browser workflow tests. CSS and JavaScript changes select the formatting test and all browser tests. Multiple changes combine their selections. Deleted, unrecognized, or shared test files and application code without an explicit mapping fall back to the affected full suites. These mappings are maintained manually and are not automatic dependency tracking: update them when test dependencies change. Selection is at file level, not individual test case level.

Historical migration tests and the MySQL rollback guard run when migration files, migration tests, or related application, dependency, configuration, and test infrastructure files change. Other PHP runs exclude the `historical-migrations` Pest group. SQLite and MySQL feature tests still apply migrations to initialize their disposable test databases; this does not inspect or modify an existing installation. Pushes and PRs follow the same selection rules, while local commands continue to run the full suite by default. Lint and security workflows retain their existing triggers and checks.

## Docker image targets

The CI builds these stages from the repository's [Dockerfile](../Dockerfile):

- `app` is the PHP-FPM application image, including built frontend assets; `app-fpm` is the equivalent deployment target.
- `nginx-prod` serves the production frontend behind an external TLS proxy. `nginx-local` adds local self-signed TLS generation and renewal.
- `app-test` contains the PHP development dependencies used by tests and linting.
- `frontend-build` contains Node.js, pnpm, and the installed frontend dependencies; the pnpm audit job uses it for `pnpm audit`.

The `tests.yml` workflow builds `app` and `app-test` but does not push them to a registry or upload them as artifacts. The images exist only on the temporary GitHub runner for the duration of the job.

## Security and dependency checks

CodeQL analyzes GitHub Actions workflows using its `security-extended` query suite; it does not support PHP. Semgrep scans application code using the `security-audit`, Laravel, OWASP Top 10, and PHP rulesets.

The Composer and pnpm audit jobs independently build the relevant Docker stages and run:

```sh
docker run --rm project-php-audit composer audit
docker run --rm project-frontend-audit pnpm audit
```

The jobs run independently, so a failure in one does not prevent the other from running. Each audit runs only if its image build succeeds, and findings fail its job; inspect its output and update dependencies or otherwise resolve the reported advisories. The audits are intentionally blocking rather than silently accepting known vulnerabilities.

The production image scan uses `--ignore-unfixed`. A HIGH or CRITICAL finding
fails CI only when Trivy reports a fixed version. Findings for which Debian or
the upstream package has no fixed version are reported in the scan output but
do not block the workflow. Review the SBOM and scan results, and upgrade or
change the base image when a fix becomes available.

Audit results change as advisories are published. Check the latest [security workflow](../.github/workflows/security.yml) run for the current Composer and pnpm audit results.

## Reproducing image builds and checks locally

```sh
docker build --target app -t project-app:local .
docker build --target app-test -t project-tests:local .
docker run --rm project-tests:local composer test:lint
docker compose --profile test run --build --rm test

docker build --target app-test -t project-php-audit .
docker run --rm project-php-audit composer audit
docker build --target frontend-build -t project-frontend-audit .
docker run --rm project-frontend-audit pnpm audit
```

To reproduce the browser workflow locally, use the Docker and Playwright commands in [validation.md](validation.md). GitHub Actions runs pinned action revisions whose implementations use Node.js 24. Keep action pins and `pnpm-lock.yaml` synchronized with workflow and dependency changes. Code simplicity is reviewed manually; the workflows enforce formatting and analysis rules but do not impose an arbitrary complexity threshold.
