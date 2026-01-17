#!/usr/bin/env bash
set -euo pipefail

mode="${1:-production}"
backend_dir="${2:-backend}"

fail_count=0

fail() {
  printf '[FAIL] %s\n' "$1" >&2
  fail_count=$((fail_count + 1))
}

warn() {
  printf '[WARN] %s\n' "$1" >&2
}

ok() {
  printf '[OK]   %s\n' "$1"
}

env_path="${backend_dir}/.env"
if [[ ! -f "$env_path" ]]; then
  fail "${env_path} not found"
  exit 1
fi
ok "${env_path} exists"

app_key="$(grep -E '^[[:space:]]*APP_KEY=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*APP_KEY=//')"
jwt_secret="$(grep -E '^[[:space:]]*JWT_SECRET=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*JWT_SECRET=//')"
app_env="$(grep -E '^[[:space:]]*APP_ENV=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*APP_ENV=//')"
app_debug="$(grep -E '^[[:space:]]*APP_DEBUG=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*APP_DEBUG=//')"
cors_allowed="$(grep -E '^[[:space:]]*CORS_ALLOWED_ORIGINS=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*CORS_ALLOWED_ORIGINS=//')"
db_user="$(grep -E '^[[:space:]]*DB_USERNAME=' "$env_path" | tail -n 1 | sed -E 's/^[[:space:]]*DB_USERNAME=//')"

if [[ "$mode" == "production" ]]; then
  [[ -n "$app_key" ]] && ok 'APP_KEY is set' || fail 'APP_KEY is missing'
  [[ -n "$jwt_secret" ]] && ok 'JWT_SECRET is set' || fail 'JWT_SECRET is missing'
  [[ "$app_env" == "production" ]] && ok 'APP_ENV=production' || fail "APP_ENV must be production (current: ${app_env:-empty})"
  [[ "$app_debug" == "false" ]] && ok 'APP_DEBUG=false' || fail "APP_DEBUG must be false (current: ${app_debug:-empty})"
  if [[ -z "${cors_allowed:-}" ]]; then
    fail 'CORS_ALLOWED_ORIGINS is missing'
  elif [[ "$cors_allowed" == "*" ]]; then
    fail 'CORS_ALLOWED_ORIGINS must not be *'
  else
    ok 'CORS_ALLOWED_ORIGINS is set'
  fi
  [[ "$db_user" == "root" ]] && warn 'DB_USERNAME is root (use least-privileged user in production)' || true
else
  [[ -n "$app_key" ]] && ok 'APP_KEY is set' || warn 'APP_KEY is missing'
  [[ -n "$jwt_secret" ]] && ok 'JWT_SECRET is set' || warn 'JWT_SECRET is missing'
  [[ -n "$app_env" ]] && ok "APP_ENV=$app_env" || warn 'APP_ENV is missing'
  [[ -n "$app_debug" ]] && ok "APP_DEBUG=$app_debug" || warn 'APP_DEBUG is missing'
fi

if [[ $fail_count -gt 0 ]]; then
  printf 'Preflight failed: %s\n' "$fail_count" >&2
  exit 1
fi

printf 'Preflight passed\n'

