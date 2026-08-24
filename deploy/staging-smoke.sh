#!/usr/bin/env bash
set -euo pipefail

base_url="${STAGING_URL:-}"
if [[ -z "$base_url" || "$base_url" != https://* ]]; then
  echo "Set STAGING_URL to the HTTPS staging origin (for example https://staging.example.tz)." >&2
  exit 2
fi
base_url="${base_url%/}"
tmp_dir="$(mktemp -d)"
trap 'rm -rf "$tmp_dir"' EXIT

check_status() {
  local path="$1" expected="$2" name="$3"
  local code
  code="$(curl --silent --show-error --output "$tmp_dir/body" --dump-header "$tmp_dir/headers" --max-time 15 --write-out '%{http_code}' "$base_url$path")"
  if [[ ! "$code" =~ ^($expected)$ ]]; then
    echo "FAIL $name: HTTP $code" >&2
    exit 1
  fi
  echo "PASS $name: HTTP $code"
}

check_status "/health" "200" "health endpoint"
grep -qi '^x-request-id:' "$tmp_dir/headers" || { echo "FAIL health: X-Request-ID missing" >&2; exit 1; }
grep -qi '^x-content-type-options: *nosniff' "$tmp_dir/headers" || { echo "FAIL health: nosniff header missing" >&2; exit 1; }
check_status "/" "200" "public home"
check_status "/login" "200" "login page"
check_status "/admin" "302|303" "guest admin protection"

if [[ -n "${SMOKE_DIGITAL_ADDRESS:-}" ]]; then
  check_status "/api/addresses/${SMOKE_DIGITAL_ADDRESS}" "200" "known public address"
fi

echo "Staging smoke checks passed. No data-changing request was sent."
