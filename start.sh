#!/usr/bin/env bash
# Prepares and starts Sharkyfy on macOS or Linux, with MySQL running.
exec node "$(dirname "$0")/scripts/start.mjs" --built "$@"
