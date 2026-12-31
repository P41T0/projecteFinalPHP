#!/usr/bin/env bash
set -euo pipefail

check() {
    local expected=$1
    shift
    local actual
    actual=$(printf '%s\0' "$@" | bash scripts/ci-historical-migrations.sh)
    if [[ "$actual" != "$expected" ]]; then
        printf 'Unexpected selection for %s:\n%s\nExpected:\n%s\n' "$*" "$actual" "$expected" >&2
        exit 1
    fi
}

check $'php=false\nmysql=false\nbrowser=false\nmigrations=false' 'docs/validation.md' 'README.md'
check $'php=false\nmysql=false\nbrowser=true\nmigrations=false' 'tests/e2e/pages.spec.ts'
check $'php=true\nmysql=false\nbrowser=false\nmigrations=false' 'tests/Security/StaticAnalysisTest.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=false' 'tests/Feature/Auth/AuthenticationTest.php'
check $'php=true\nmysql=false\nbrowser=true\nmigrations=false' 'resources/js/passkeys.js'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'resources/views/home.blade.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'app/Http/Controllers/OrderController.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'database/migrations/new.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'app/Models/User.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'app/Http/Middleware/SetLocale.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=true' 'tests/Feature/PasskeyIdMigrationTest.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=true' 'tests/Feature/UuidIdsTest.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' '.github/workflows/tests.yml'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'some new directory/unknown file'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'tests/e2e/pages.spec.ts' 'tests/Feature/Auth/AuthenticationTest.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'tests/e2e/pages.spec.ts' 'database/migrations/new.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'database/migrations/old.php' 'docs/renamed.md'

echo 'CI test selection checks passed.'
