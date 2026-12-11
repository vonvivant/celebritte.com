#!/usr/bin/env bash
# Run one local PHP QA command with every diagnostic enabled. Never use for live credentials.
set -euo pipefail
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
status=0
"${PHP_BIN:-php}" -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 "$@" >"$work/output" 2>&1 || status=$?
cat "$work/output"
if grep -Eq '(^|[[:space:]])(PHP )?(Deprecated|Warning|Notice|Strict Standards):' "$work/output"; then
    echo 'PHP diagnostic blocks acceptance' >&2
    exit 1
fi
exit "$status"
