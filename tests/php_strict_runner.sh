#!/usr/bin/env bash
# Isolated shell regression; no version spoofing in the real acceptance runner.
set -euo pipefail
cd "$(dirname "$0")/.."
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
cat >"$work/fake php" <<'PHP'
#!/usr/bin/env bash
[[ "$1 $2 $3 $4 $5 $6" == '-d error_reporting=-1 -d display_errors=stderr -d log_errors=0' ]] || exit 99
shift 6
case "$1" in
    clean) echo 'OK' ;;
    deprecated) echo 'PHP Deprecated: synthetic diagnostic' >&2 ;;
    warning) echo 'Warning: synthetic diagnostic' ;;
    notice) echo 'PHP Notice: synthetic diagnostic' ;;
    strict) echo 'Strict Standards: synthetic diagnostic' ;;
    failure) exit 7 ;;
    space) [[ "$2" == 'argument with spaces' ]] || exit 98 ;;
    *) exit 97 ;;
esac
PHP
chmod +x "$work/fake php"
export PHP_BIN="$work/fake php"
check() {
    local expected=$1 result=0
    shift
    bash scripts/php-strict.sh "$@" >"$work/log" 2>&1 || result=$?
    [[ "$result" == "$expected" ]] || { cat "$work/log"; exit 1; }
}
check 0 clean
check 1 deprecated
check 1 warning
check 1 notice
check 1 strict
check 7 failure
check 0 space 'argument with spaces'
echo '7 strict PHP runner checks passed'
