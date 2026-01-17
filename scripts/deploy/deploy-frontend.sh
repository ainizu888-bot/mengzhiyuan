#!/usr/bin/env bash
set -euo pipefail

frontend_dir="${1:-frontend}"

if [[ ! -d "$frontend_dir" ]]; then
  echo "frontend dir not found: $frontend_dir" >&2
  exit 1
fi

command -v npm >/dev/null 2>&1 || { echo "npm not found" >&2; exit 1; }

pushd "$frontend_dir" >/dev/null

npm ci
npm run build

popd >/dev/null

echo "Frontend build done"

