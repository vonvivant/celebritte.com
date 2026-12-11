#!/usr/bin/env python3
"""Run actual CLI encryption/restore on disposable data, never on a database."""
import os
import pathlib
import subprocess
import tempfile
import stat

ROOT = pathlib.Path(__file__).resolve().parents[1]
PHP = os.environ.get('PHP_BIN', 'php')
checks = 0


def check(condition):
    global checks
    if not condition:
        raise AssertionError(f'check {checks + 1} failed')
    checks += 1


def run(*args, success=True, code=None):
    result = subprocess.run([PHP, str(ROOT / 'scripts/backup-artifact.php'), *map(str, args)], capture_output=True)
    check(result.returncode == (0 if success else 1) if code is None else result.returncode == code)
    check((b'BACKUP_ARTIFACT_OK' in result.stdout) == success)


def private(path, content):
    path.write_bytes(content)
    path.chmod(0o600)


with tempfile.TemporaryDirectory(prefix='celebrite-backup-') as folder:
    d = pathlib.Path(folder).resolve()
    key, other, source, backup, second, restored = [d / n for n in ('key', 'other', 'source', 'backup', 'second', 'restored')]
    original = b'private synthetic SQL\x00\xff\n' * 1000
    private(source, original)
    run('keygen', key)
    check(len(key.read_bytes()) == 32 and stat.S_IMODE(key.stat().st_mode) == 0o600)
    run('keygen', key, success=False)
    run('keygen', other)
    run('backup', key, source, backup)
    run('backup', key, source, second)
    check(backup.read_bytes() != second.read_bytes() and original not in backup.read_bytes())
    check(stat.S_IMODE(backup.stat().st_mode) == 0o600)
    run('verify', key, backup)
    run('restore', key, backup, restored)
    check(restored.read_bytes() == original and stat.S_IMODE(restored.stat().st_mode) == 0o600)
    run('restore', key, backup, restored, success=False)
    check(restored.read_bytes() == original)
    run('verify', other, backup, success=False)
    run('restore', other, backup, d / 'wrong', success=False)
    check(not (d / 'wrong').exists())
    tampered = d / 'tampered'
    raw = backup.read_bytes()
    private(tampered, raw[:-1] + bytes([raw[-1] ^ 1]))
    run('verify', key, tampered, success=False)
    private(tampered, raw[:-1])
    run('restore', key, tampered, d / 'truncated', success=False)
    check(not (d / 'truncated').exists())
    source.chmod(0o644)
    run('backup', key, source, d / 'unsafe', success=False)
    source.chmod(0o600)
    (d / 'symlink').symlink_to(source)
    run('backup', key, d / 'symlink', d / 'unsafe', success=False)
    os.link(source, d / 'hardlink')
    run('backup', key, source, d / 'unsafe', success=False)
    (d / 'hardlink').unlink()
    (d / 'public').mkdir(mode=0o755)
    run('backup', key, source, d / 'public' / 'unsafe', success=False)
    private(d / 'empty', b'')
    run('backup', key, d / 'empty', d / 'empty.enc')
    run('restore', key, d / 'empty.enc', d / 'empty.out')
    check((d / 'empty.out').read_bytes() == b'')
    with (d / 'large').open('wb') as f:
        f.truncate(16777217)
    (d / 'large').chmod(0o600)
    run('backup', key, d / 'large', d / 'large.enc', success=False)
    check(not (d / 'large.enc').exists())
    run('wrong', success=False, code=2)
    check(not list(d.glob('.backup-*')))
print(f'{checks} backup CLI checks passed')
