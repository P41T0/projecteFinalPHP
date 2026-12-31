#!/usr/bin/env bash
set -euo pipefail

php=false
mysql=false
browser=false
migrations=false
php_all=false
browser_all=false
php_files=()
browser_files=()

add_php_file() {
    if [[ "$1" =~ ^tests/(Feature|Unit|Security)/[a-zA-Z0-9_/-]+Test\.php$ && -f "$1" ]]; then
        local file
        for file in "${php_files[@]}"; do
            [[ "$file" != "$1" ]] || return 0
        done
        php_files+=("$1")
    else
        php_all=true
    fi
}

add_browser_file() {
    if [[ "$1" =~ ^tests/e2e/[a-zA-Z0-9_/-]+\.spec\.ts$ && -f "$1" ]]; then
        local file
        for file in "${browser_files[@]}"; do
            [[ "$file" != "$1" ]] || return 0
        done
        browser_files+=("$1")
    else
        browser_all=true
    fi
}

add_auth_checks() {
    php=true
    mysql=true
    add_php_file "$1"
    add_php_file tests/Feature/FormattingTest.php
    add_php_file tests/Security/StaticAnalysisTest.php
}

while IFS= read -r -d '' path; do
    case "$path" in
        *.md|docs/*|LICENSE)
            ;;
        tests/e2e/*.spec.ts)
            browser=true
            add_browser_file "$path"
            ;;
        tests/e2e/*|playwright.config.ts)
            browser=true
            browser_all=true
            ;;
        tests/Security/*Test.php)
            php=true
            add_php_file "$path"
            ;;
        tests/Fixtures/Security/*)
            php=true
            add_php_file tests/Security/StaticAnalysisTest.php
            ;;
        tests/Feature/*MigrationTest.php|tests/Feature/UuidIdsTest.php)
            php=true
            mysql=true
            migrations=true
            add_php_file "$path"
            ;;
        tests/Pest.php|tests/TestCase.php)
            php=true
            mysql=true
            migrations=true
            php_all=true
            ;;
        tests/Feature/*Test.php|tests/Unit/*Test.php)
            php=true
            mysql=true
            add_php_file "$path"
            ;;
        app/Actions/Fortify/ResetUserPassword.php)
            add_auth_checks tests/Feature/Auth/PasswordResetTest.php
            ;;
        app/Actions/Fortify/CreateNewUser.php)
            add_auth_checks tests/Feature/Auth/RegistrationTest.php
            browser=true
            add_browser_file tests/e2e/workflows.spec.ts
            ;;
        tests/Feature/*|tests/Unit/*|tests/Security/*)
            php=true
            mysql=true
            migrations=true
            php_all=true
            ;;
        resources/css/*|resources/js/*)
            php=true
            browser=true
            add_php_file tests/Feature/FormattingTest.php
            browser_all=true
            ;;
        public/*|vite.config.js|package.json|pnpm-lock.yaml|pnpm-workspace.yaml|.npmrc)
            php=true
            browser=true
            php_all=true
            browser_all=true
            ;;
        app/Http/Middleware/*)
            php=true
            mysql=true
            browser=true
            migrations=true
            php_all=true
            browser_all=true
            ;;
        resources/views/*|lang/*|app/Http/*|app/Concerns/*)
            php=true
            mysql=true
            browser=true
            php_all=true
            browser_all=true
            ;;
        *)
            php=true
            mysql=true
            browser=true
            migrations=true
            php_all=true
            browser_all=true
            ;;
    esac
done

if [[ "$php_all" == true ]]; then
    php_selection=all
else
    php_selection=$(IFS=,; echo "${php_files[*]}")
fi

if [[ "$browser_all" == true ]]; then
    browser_selection=all
else
    browser_selection=$(IFS=,; echo "${browser_files[*]}")
fi

printf 'php=%s\nmysql=%s\nbrowser=%s\nmigrations=%s\nphp_files=%s\nbrowser_files=%s\n' \
    "$php" "$mysql" "$browser" "$migrations" "$php_selection" "$browser_selection"