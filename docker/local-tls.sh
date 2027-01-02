#!/bin/sh
set -eu

directory=/etc/nginx/local-tls
current="$directory/current"
renew_before=2592000

validate_certificate() {
    certificate="$1/cert.pem"
    key="$1/key.pem"
    test -f "$certificate" && test -f "$key" || return 1
    cert_public="$(openssl x509 -in "$certificate" -pubkey -noout)" || return 1
    key_public="$(openssl pkey -in "$key" -pubout)" || return 1
    [ "$cert_public" = "$key_public" ] || return 1
    openssl verify -no_check_time -CAfile "$certificate" -verify_hostname localhost "$certificate" > /dev/null || return 1
    openssl verify -no_check_time -CAfile "$certificate" -verify_ip 127.0.0.1 "$certificate" > /dev/null || return 1
}

renew_certificate() {
    force="${1:-false}"
    if [ -e "$current" ]; then
        validate_certificate "$current" || {
            echo "Existing local TLS certificate or key is invalid" >&2
            return 1
        }
        if [ "$force" != true ] && openssl x509 -in "$current/cert.pem" -checkend "$renew_before" -noout > /dev/null; then
            return 0
        fi
    elif [ -L "$current" ]; then
        echo "Local TLS certificate link is broken" >&2
        return 1
    fi

    candidate="$(mktemp -d "$directory/cert.XXXXXXXX")" || return 1
    openssl req -x509 -newkey rsa:3072 -sha256 -nodes -days 90 -quiet \
        -keyout "$candidate/key.pem" -out "$candidate/cert.pem" \
        -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
        -addext "extendedKeyUsage=serverAuth" > /dev/null || {
            echo "Could not generate the local TLS certificate" >&2
            return 1
        }
    chmod 600 "$candidate/key.pem" || return 1
    validate_certificate "$candidate" || {
        echo "Generated local TLS certificate or key is invalid" >&2
        return 1
    }

    previous=""
    if [ -L "$current" ]; then
        previous="$(readlink "$current")" || return 1
    elif [ -e "$current" ]; then
        echo "Local TLS certificate path is not a symbolic link" >&2
        return 1
    fi
    next="$directory/.current.$(basename "$candidate")"
    ln -s "$(basename "$candidate")" "$next" || return 1
    mv -Tf "$next" "$current" || return 1

    if [ -f /run/nginx.pid ]; then
        if ! nginx -t || ! nginx -s reload; then
            if [ -n "$previous" ]; then
                ln -s "$previous" "$next" || return 1
                mv -Tf "$next" "$current" || return 1
            fi
            echo "Could not reload Nginx with the renewed certificate" >&2
            return 1
        fi
    fi
    expiry="$(openssl x509 -in "$current/cert.pem" -noout -enddate)" || return 1
    echo "Local TLS certificate installed: $expiry"
}

umask 077
mkdir -p "$directory"
chmod 700 "$directory"

case "${1:-start}" in
    start)
        case "${HTTPS_PORT:-8443}" in
            *[!0-9]*|'') echo "HTTPS_PORT must be a port number" >&2; exit 1 ;;
        esac
        if [ "${HTTPS_PORT:-8443}" -lt 1 ] || [ "${HTTPS_PORT:-8443}" -gt 65535 ]; then
            echo "HTTPS_PORT must be between 1 and 65535" >&2
            exit 1
        fi
        export HTTPS_PORT="${HTTPS_PORT:-8443}"
        if [ "${APP_URL:-https://localhost:8443}" != "https://localhost:$HTTPS_PORT" ]; then
            echo "APP_URL must be https://localhost:$HTTPS_PORT for local HTTPS" >&2
            exit 1
        fi
        envsubst '${HTTPS_PORT}' < /etc/nginx/nginx-local.conf.template > /etc/nginx/nginx.conf
        renew_certificate
        nginx -t
        (
            while sleep 43200; do
                renew_certificate || echo "Local TLS renewal failed; retrying in 12 hours" >&2
            done
        ) &
        exec nginx -g 'daemon off;'
        ;;
    renew)
        renew_certificate "${2:-false}"
        ;;
    *)
        echo "Usage: local-tls [start|renew [true]]" >&2
        exit 1
        ;;
esac
