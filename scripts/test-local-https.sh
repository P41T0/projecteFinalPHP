#!/usr/bin/env bash
set -euo pipefail

docker() {
    MSYS_NO_PATHCONV=1 command docker "$@"
}

http_port="${APP_PORT:-8080}"
https_port="${HTTPS_PORT:-8443}"
certificate="$(mktemp)"
old_certificate="$(mktemp)"
headers="$(mktemp)"
body="$(mktemp)"
upload=""
cleanup() {
    if [ -n "$upload" ]; then
        docker compose exec -T app rm -f "storage/app/public/$upload"
    fi
    rm -f "$certificate" "$old_certificate" "$headers" "$body"
}
trap cleanup EXIT

docker compose exec -T nginx nginx -t
image="$(docker compose images -q nginx)"
if docker run --rm -e HTTPS_PORT=8443 -e APP_URL=http://localhost:8080 "$image" > /dev/null 2>&1; then
    echo 'Nginx accepted an inconsistent HTTPS origin' >&2
    exit 1
fi
if docker run --rm --entrypoint sh "$image" -c '
    mkdir -p /etc/nginx/local-tls/broken
    printf invalid > /etc/nginx/local-tls/broken/cert.pem
    printf invalid > /etc/nginx/local-tls/broken/key.pem
    ln -s broken /etc/nginx/local-tls/current
    exec /usr/local/bin/local-tls renew
' > /dev/null 2>&1; then
    echo 'An invalid existing certificate was accepted' >&2
    exit 1
fi
docker run --rm --entrypoint sh "$image" -c '
    set -e
    mkdir -p /etc/nginx/local-tls/old
    openssl req -x509 -newkey rsa:3072 -sha256 -nodes -days 1 \
        -keyout /etc/nginx/local-tls/old/key.pem -out /etc/nginx/local-tls/old/cert.pem \
        -subj /CN=localhost -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
        -addext "extendedKeyUsage=serverAuth" > /dev/null 2>&1
    ln -s old /etc/nginx/local-tls/current
    /usr/local/bin/local-tls renew
    test "$(readlink /etc/nginx/local-tls/current)" != old
    openssl x509 -in /etc/nginx/local-tls/current/cert.pem -noout -checkend 2592000
'
docker compose exec -T nginx cat /etc/nginx/local-tls/current/cert.pem > "$certificate"
docker compose exec -T nginx sh -c '
    test "$(stat -c %a /etc/nginx/local-tls/current/key.pem)" = 600
    test "$(openssl x509 -in /etc/nginx/local-tls/current/cert.pem -noout -pubkey)" = \
         "$(openssl pkey -in /etc/nginx/local-tls/current/key.pem -pubout)"
'
openssl x509 -in "$certificate" -noout -checkhost localhost | grep -q 'does match'
openssl x509 -in "$certificate" -noout -checkip 127.0.0.1 | grep -q 'does match'

curl --silent --show-error --dump-header "$headers" --output /dev/null \
    "http://localhost:$http_port/example?one=two"
grep -qi '^HTTP/1.1 308' "$headers"
grep -qi "^Location: https://localhost:$https_port/example?one=two" "$headers"

if curl --silent --show-error -H 'Host: attacker.invalid' \
    "http://127.0.0.1:$http_port/" > /dev/null 2>&1; then
    echo 'Unexpected response for untrusted Host header' >&2
    exit 1
fi

curl --cacert "$certificate" --fail --silent --show-error \
    --dump-header "$headers" --output "$body" "https://localhost:$https_port/"
if grep -qi '^Strict-Transport-Security:' "$headers"; then
    echo 'Local HSTS would prevent redirection between nonstandard ports' >&2
    exit 1
fi
grep -qi '^Set-Cookie:.*secure' "$headers"
grep -q "https://localhost:$https_port" "$body"
asset="$(grep -oE "https://localhost:$https_port/build/assets/[^\" ]+" "$body" | head -n 1)"
curl --cacert "$certificate" --fail --silent --show-error "$asset" > /dev/null
mapfile -t dynamic_assets < <(grep -oE "https://localhost:$https_port/(flux/flux\\.js|livewire-[^/]+/livewire\\.js)[^\" ]*" "$body")
if [ "${#dynamic_assets[@]}" -ne 2 ]; then
    echo 'Expected Livewire and Flux script URLs in the page' >&2
    exit 1
fi
for asset in "${dynamic_assets[@]}"; do
    curl --cacert "$certificate" --fail --silent --show-error "$asset" > /dev/null
done
upload="$(docker compose exec -T app sh -c 'f=$(mktemp storage/app/public/https-check.XXXXXXXX); printf "upload check" > "$f"; chmod 644 "$f"; basename "$f"')"
test "$(curl --cacert "$certificate" --fail --silent --show-error "https://localhost:$https_port/storage/$upload")" = 'upload check'
curl --cacert "$certificate" --fail --silent --show-error \
    "https://localhost:$https_port/health/ready" > /dev/null
curl --cacert "$certificate" --fail --silent --show-error \
    "https://127.0.0.1:$https_port/health/ready" > /dev/null

cp "$certificate" "$old_certificate"
old_fingerprint="$(openssl x509 -in "$certificate" -noout -fingerprint -sha256)"
docker compose restart nginx
for attempt in $(seq 1 20); do
    if curl --cacert "$certificate" --fail --silent \
        "https://localhost:$https_port/health/ready" > /dev/null; then
        break
    fi
    if [ "$attempt" -eq 20 ]; then
        echo 'Nginx did not restart with the existing certificate' >&2
        exit 1
    fi
    sleep 1
done
docker compose exec -T nginx cat /etc/nginx/local-tls/current/cert.pem > "$certificate"
test "$old_fingerprint" = "$(openssl x509 -in "$certificate" -noout -fingerprint -sha256)"
docker compose exec -T nginx local-tls renew true
docker compose exec -T nginx cat /etc/nginx/local-tls/current/cert.pem > "$certificate"
new_fingerprint="$(openssl x509 -in "$certificate" -noout -fingerprint -sha256)"
test "$old_fingerprint" != "$new_fingerprint"
for attempt in $(seq 1 20); do
    if curl --cacert "$certificate" --fail --silent \
        "https://localhost:$https_port/health/ready" > /dev/null; then
        if curl --cacert "$old_certificate" --fail --silent \
            "https://localhost:$https_port/health/ready" > /dev/null; then
            echo 'The previous certificate unexpectedly still validates' >&2
            exit 1
        fi
        echo 'Local TLS, redirect, application, and renewal checks passed'
        exit 0
    fi
    sleep 1
done
echo 'Nginx did not serve the renewed certificate' >&2
exit 1
