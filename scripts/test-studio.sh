#!/usr/bin/env bash
# Separate Studio runner: fail on missing prerequisites, never silently skip.
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ $# -gt 1 || ( $# -eq 1 && "$1" != "--browser" ) ]]; then
  echo 'Usage: scripts/test-studio.sh [--browser]' >&2
  exit 2
fi
command -v python3 >/dev/null
command -v node >/dev/null
python3 -c 'import sys; sys.exit("Python optimization disables QA assertions") if sys.flags.optimize else None'
python3 - <<'PY'
from pathlib import Path
import re, subprocess, tempfile
source=Path("studio/pilot.html").read_text()
scripts=re.findall(r"<script>(.*?)</script>",source,re.S)
assert scripts
with tempfile.TemporaryDirectory() as d:
    for i, script in enumerate(scripts):
        p=Path(d)/f"studio-{i}.js"
        p.write_text(script)
        subprocess.run(["node","--check",str(p)],check=True)
PY
# Each independent script is a separate process; preserve failures while collecting the rest.
failed=()
passed=0
run_studio_case() {
  local code=0
  python3 "$1" || code=$?
  if (( code != 0 )); then
    failed+=("$1 (exit $code)")
    printf 'FAIL Studio: %s (exit %s)\n' "$1" "$code" >&2
  else
    passed=$((passed+1))
  fi
}
for test in tests/studio_layer_duplicates.py tests/studio_copy_deletion.py tests/studio_group_scale.py tests/studio_group_rotation.py tests/studio_group_handles.py tests/studio_group_layout.py tests/studio_group_snap.py tests/studio_import.py tests/studio_autosave.py tests/studio_history.py tests/studio_group_membership.py tests/studio_static_export_logic.py; do
  run_studio_case "$test"
done
if [[ "${1:-}" == "--browser" ]]; then
  for test in tests/studio_*.py; do
    case "$test" in
      tests/studio_layer_duplicates.py|tests/studio_copy_deletion.py|tests/studio_group_scale.py|tests/studio_group_rotation.py|tests/studio_group_handles.py|tests/studio_group_layout.py|tests/studio_group_snap.py|tests/studio_import.py|tests/studio_autosave.py|tests/studio_history.py|tests/studio_group_membership.py|tests/studio_static_export_logic.py) continue ;;
    esac
    run_studio_case "$test"
  done
else
  echo "Browser suite NOT RUN; use --browser with Playwright/Chromium installed."
fi
printf 'Studio suites passed: %s; failed: %s\n' "$passed" "${#failed[@]}"
if (( ${#failed[@]} > 0 )); then
  printf 'FAILED Studio: %s\n' "${failed[@]}" >&2
  exit 1
fi
