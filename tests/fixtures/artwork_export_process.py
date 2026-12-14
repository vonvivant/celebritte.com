"""Synthetic child only: checks command boundary, never renders customer content."""
import os
from pathlib import Path
import sys

assert len(sys.argv) in (7, 8)
private = len(sys.argv) == 8
assert not private or sys.argv[7] == '--private-guest'
source, target = map(Path, sys.argv[1:3])
assert sys.argv[3] == '--preset' and sys.argv[5] == '--chromium'
assert '--isolated-qa-no-sandbox' not in sys.argv
assert source.parent == target.parent == Path.cwd()
assert source.stat().st_mode & 0o777 == 0o600
assert 'CELEBRITTE_EXPORT_SECRET' not in os.environ
assert os.environ['HOME'] == str(Path.cwd())
mode = source.read_text()
if mode == 'fail':
    sys.exit(3)
if mode == 'missing':
    sys.exit(0)
if mode == 'symlink':
    target.symlink_to(source)
else:
    with target.open('xb') as stream:
        if mode == 'oversize':
            stream.truncate(16777217)
        else:
            stream.write((('private:' if private else 'fixture:') + sys.argv[4] + ':' + target.suffix[1:]).encode())
    target.chmod(0o644 if mode == 'world-readable' else 0o600)
