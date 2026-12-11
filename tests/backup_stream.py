#!/usr/bin/env python3
"""Exercise both framed authentication and bounded-memory streaming on synthetic files."""
import hashlib
import os
import stat
import subprocess
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get('PHP_BIN', 'php')
CHUNK = 65536
PREFIX = len(b'CELEBRITTE-BACKUP-2\n') + 24
FRAME = CHUNK + 17
checks = 0


def check(ok):
    global checks
    if not ok:
        raise AssertionError(f'check {checks + 1} failed')
    checks += 1


def run(*args, good=True):
    result = subprocess.run([PHP, '-d', 'memory_limit=12M', '-d', 'error_reporting=-1', str(ROOT/'scripts/backup-artifact.php'), *map(str, args)], capture_output=True, timeout=60)
    check(result.returncode == (0 if good else 1))
    check((b'BACKUP_ARTIFACT_OK' in result.stdout) == good)
    check(not any(x in result.stderr for x in (b'Warning:', b'Deprecated:', b'Fatal error:')))


def private(path, data):
    path.write_bytes(data)
    path.chmod(0o600)


def digest(path):
    with path.open('rb') as source:
        return hashlib.file_digest(source, 'sha256').hexdigest()


with tempfile.TemporaryDirectory(prefix='celeb-stream-') as folder:
    d = Path(folder).resolve()
    key, wrong = d/'key', d/'wrong-key'
    run('keygen', key); run('keygen', wrong)
    for size in (0, 1, CHUNK-1, CHUNK, CHUNK+1, 2*CHUNK, 32*1024*1024+19):
        source, sealed, restored = d/f'in-{size}', d/f'cipher-{size}', d/f'out-{size}'
        with source.open('wb') as f:
            remaining = size
            while remaining:
                n = min(CHUNK, remaining)
                f.write(os.urandom(n)); remaining -= n
        source.chmod(0o600)
        run('backup-stream', key, source, sealed)
        check(sealed.stat().st_size == PREFIX + size + (size//CHUNK+1)*17)
        run('verify-stream', key, sealed)
        run('restore-stream', key, sealed, restored)
        check(digest(source) == digest(restored))
        check(stat.S_IMODE(restored.stat().st_mode) == 0o600 and stat.S_IMODE(sealed.stat().st_mode) == 0o600)
    source, sealed = d/f'in-{2*CHUNK}', d/f'cipher-{2*CHUNK}'
    raw = sealed.read_bytes()
    run('backup-stream', key, source, d/'other-cipher')
    check((d/'other-cipher').read_bytes() != raw)
    run('verify-stream', wrong, sealed, good=False)
    run('restore-stream', wrong, sealed, d/'bad-output', good=False)
    check(not (d/'bad-output').exists())
    for bad in (raw[:PREFIX-1], raw[:-1], raw[:-17], raw+b'\0', raw[:PREFIX]+raw[PREFIX+FRAME:PREFIX+2*FRAME]+raw[PREFIX:PREFIX+FRAME]+raw[PREFIX+2*FRAME:], raw[:PREFIX+FRAME]+raw[PREFIX+FRAME+1:], raw[:-1]+bytes([raw[-1]^1]), b'X'+raw[1:]):
        private(d/'corrupt', bad)
        run('verify-stream', key, d/'corrupt', good=False)
        run('restore-stream', key, d/'corrupt', d/'bad-output', good=False)
        check(not (d/'bad-output').exists())
    run('restore-stream', key, sealed, source, good=False)
    check(digest(source) == digest(d/f'out-{2*CHUNK}'))
    source.chmod(0o644); run('backup-stream', key, source, d/'bad-output', good=False); source.chmod(0o600)
    (d/'symlink').symlink_to(source); run('backup-stream', key, d/'symlink', d/'bad-output', good=False)
    os.link(source, d/'hardlink'); run('backup-stream', key, source, d/'bad-output', good=False); (d/'hardlink').unlink()
    (d/'public').mkdir(mode=0o755); run('restore-stream', key, sealed, d/'public'/'bad-output', good=False)
    with (d/'oversize').open('wb') as f: f.truncate(1073741825)
    (d/'oversize').chmod(0o600); run('backup-stream', key, d/'oversize', d/'bad-output', good=False)
    run('backup', key, source, d/'v1')
    run('verify-stream', key, d/'v1', good=False)
    run('verify', key, sealed, good=False)
    run('verify', key, d/'v1')
    check(not list(d.glob('.backup-*')))
    check(not (d/'bad-output').exists())
print(f'{checks} streaming backup CLI checks passed')
