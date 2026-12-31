#!/usr/bin/env bash
set -euo pipefail

check() {
    local expected="$1"$'\n'"php_files=$2"$'\n'"browser_files=$3"
    shift 3
    local actual
    actual=$(printf '%s\0' "$@" | bash scripts/ci-historical-migrations.sh)
    if [[ "$actual" != "$expected" ]]; then
        printf 'Unexpected selection for %s:\n%s\nExpected:\n%s\n' "$*" "$actual" "$expected" >&2
        exit 1
    fi
}

check $'php=false\nmysql=false\nbrowser=false\nmigrations=false' '' '' 'docs/validation.md' 'README.md'
check $'php=false\nmysql=false\nbrowser=true\nmigrations=false' '' 'tests/e2e/pages.spec.ts' 'tests/e2e/pages.spec.ts'
check $'php=false\nmysql=false\nbrowser=true\nmigrations=false' '' 'all' 'tests/e2e/deleted.spec.ts'
check $'php=true\nmysql=false\nbrowser=false\nmigrations=false' 'tests/Security/StaticAnalysisTest.php' '' 'tests/Security/StaticAnalysisTest.php'
check $'php=true\nmysql=false\nbrowser=false\nmigrations=false' 'tests/Security/StaticAnalysisTest.php' '' 'tests/Fixtures/Security/VulnerableCodeExamples.php.fixture'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=false' 'tests/Feature/Auth/AuthenticationTest.php' '' 'tests/Feature/Auth/AuthenticationTest.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=false' 'all' '' 'tests/Feature/DeletedTest.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=false' 'tests/Feature/Auth/PasswordResetTest.php,tests/Feature/FormattingTest.php,tests/Security/StaticAnalysisTest.php' '' 'app/Actions/Fortify/ResetUserPassword.php' 'tests/Feature/Auth/PasswordResetTest.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'tests/Feature/Auth/RegistrationTest.php,tests/Feature/FormattingTest.php,tests/Security/StaticAnalysisTest.php' 'tests/e2e/workflows.spec.ts' 'app/Actions/Fortify/CreateNewUser.php'
check $'php=true\nmysql=false\nbrowser=true\nmigrations=false' 'tests/Feature/FormattingTest.php' 'all' 'resources/js/passkeys.js'
check $'php=true\nmysql=false\nbrowser=true\nmigrations=false' 'tests/Feature/FormattingTest.php' 'all' 'resources/css/app.css'
check $'php=true\nmysql=false\nbrowser=true\nmigrations=false' 'all' 'all' 'package.json'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'all' 'all' 'resources/views/home.blade.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'all' 'all' 'app/Http/Controllers/OrderController.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'database/migrations/new.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'app/Models/User.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'app/Http/Middleware/SetLocale.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=true' 'tests/Feature/PasskeyIdMigrationTest.php' '' 'tests/Feature/PasskeyIdMigrationTest.php'
check $'php=true\nmysql=true\nbrowser=false\nmigrations=true' 'tests/Feature/UuidIdsTest.php' '' 'tests/Feature/UuidIdsTest.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' '.github/workflows/tests.yml'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'some new directory/unknown file'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=false' 'tests/Feature/Auth/AuthenticationTest.php' 'tests/e2e/pages.spec.ts' 'tests/e2e/pages.spec.ts' 'tests/Feature/Auth/AuthenticationTest.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'tests/e2e/pages.spec.ts' 'database/migrations/new.php'
check $'php=true\nmysql=true\nbrowser=true\nmigrations=true' 'all' 'all' 'database/migrations/old.php' 'docs/renamed.md'

echo 'CI test selection checks passed.'
