# Continuous integration

GitHub Actions workflows are defined in `.github/workflows/`. They run checks on GitHub-hosted runners and use Docker images for formatting, dependency audits, database tests, and application image builds.

## Workflows

| Workflow | Triggers | Checks |
| --- | --- | --- |
| `lint.yml` | Pushes and pull requests targeting `develop` or `main` | Builds the `app-test` image and runs Pint with `composer test:lint`. |
| `tests.yml` | Pushes to `feature/docker-setup`, `develop`, or `main`; pull requests targeting `develop` or `main` | Runs Pest on PHP 8.5 and 8.6, then uses a disposable MySQL service for migration, seeding, the irreversible cleanup rollback guard, and application tests. It also builds the production `app` and test `app-test` images. |
| `codeql.yml` | Pushes and pull requests targeting `develop` or `main`; every Monday at 04:23 UTC | Runs CodeQL for GitHub Actions workflows. |
| `security.yml` | Pushes and pull requests targeting `develop` or `main`; every Monday at 04:23 UTC | Runs Semgrep security rules and Composer and pnpm dependency audits. |
| `browser-tests.yml` | Pushes and pull requests targeting `develop` or `main` | Starts the application and MySQL with Docker Compose, installs Chromium, and runs the repository's Playwright suite. It checks pages, `ca`/`es`/`en` localization, checkout, authentication, product publishing, and administration access. No external browser-test repository or token is required. |

## Docker image targets

The CI builds these stages from the repository's [Dockerfile](../Dockerfile):

- `app` is the production image, including built frontend assets.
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
