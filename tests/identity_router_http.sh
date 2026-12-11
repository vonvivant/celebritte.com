#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# Loopback-only smoke test; never run a fixture on a publicly reachable address.
port=${CELEBRITTE_TEST_PORT:-18765}
[[ "$port" =~ ^[1-9][0-9]{3,4}$ ]] && (( port <= 65535 ))
work=$(mktemp -d)
"${PHP_BIN:-php}" -d expose_php=0 -d output_buffering=0 -S "127.0.0.1:$port" tests/identity_router.php >"$work/server.log" 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; rm -rf "$work"' EXIT
url="http://127.0.0.1:$port"
for ((i=0;i<30;i++)); do
    kill -0 "$pid"
    if curl --noproxy '*' --max-time 2 -fsS "$url/" >"$work/ready" 2>/dev/null && grep -Fxq '<p>synthetic form</p>' "$work/ready"; then break; fi
    sleep 0.1
done
kill -0 "$pid"
fetch() {
    curl --noproxy '*' --max-time 5 -sS -X "$1" -D "$work/headers.raw" -o "$work/body" "$url$2"
    tr -d '\r' <"$work/headers.raw" >"$work/headers"
    grep -Fq "HTTP/1.1 $3 " "$work/headers"
    grep -Fxiq 'Cache-Control: no-store' "$work/headers"
}
fetch GET / 200
grep -Fxq '<p>synthetic form</p>' "$work/body"
grep -Fxiq 'Content-Length: 21' "$work/headers"
fetch POST / 204
[[ ! -s "$work/body" ]]
[[ $(grep -ic '^Set-Cookie:' "$work/headers") == 2 ]]
grep -Fxiq 'Set-Cookie: fixture_a=one; Secure; HttpOnly' "$work/headers"
grep -Fxiq 'Set-Cookie: fixture_b=two; Secure; HttpOnly' "$work/headers"
! grep -qi '^Content-Length:' "$work/headers"
fetch PUT / 405
grep -Fxiq 'Allow: GET, POST' "$work/headers"
[[ ! -s "$work/body" ]]
! grep -qi '^Set-Cookie:' "$work/headers"
fetch POST /bad-credentials 400
[[ ! -s "$work/body" ]]
! grep -qi '^Set-Cookie:' "$work/headers"
echo 'OK: 4 loopback HTTP smoke scenarios (synthetic responses)'
