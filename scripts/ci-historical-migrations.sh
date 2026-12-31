#!/usr/bin/env bash
set -euo pipefail

php=false
mysql=false
browser=false
migrations=false

while IFS= read -r -d '' path; do
    case "$path" in
        *.md|docs/*|LICENSE)
            ;;
        tests/e2e/*|playwright.config.ts)
            browser=true
            ;;
        tests/Security/*|tests/Fixtures/Security/*)
            php=true
            ;;
        tests/Feature/*MigrationTest.php|tests/Feature/UuidIdsTest.php|tests/Pest.php|tests/TestCase.php)
            php=true
            mysql=true
            migrations=true
            ;;
        tests/Feature/*|tests/Unit/*)
            php=true
            mysql=true
            ;;
        resources/css/*|resources/js/*|public/*|vite.config.js|package.json|pnpm-lock.yaml|pnpm-workspace.yaml|.npmrc)
            php=true
            browser=true
            ;;
        app/Http/Middleware/*)
            php=true
            mysql=true
            browser=true
            migrations=true
            ;;
        resources/views/*|lang/*|app/Http/*|app/Concerns/*)
            php=true
            mysql=true
            browser=true
            ;;
        *)
            php=true
            mysql=true
            browser=true
            migrations=true
            ;;
    esac
done

printf 'php=%s\nmysql=%s\nbrowser=%s\nmigrations=%s\n' "$php" "$mysql" "$browser" "$migrations"