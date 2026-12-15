#!/usr/bin/env python3
"""Recovery sets: exact authenticated inventory, no overwrite, no cross-set substitution."""
import json
import os
import shutil
import subprocess
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get('PHP_BIN', 'php')
checks = 0
def check(ok):
    global checks
    if not ok:
        raise AssertionError(f'check {checks+1} failed')
    checks += 1
def run(*args, good=True):
    result = subprocess.run([PHP, '-d', 'memory_limit=12M', '-d', 'error_reporting=-1', str(ROOT/'scripts/backup-artifact.php'), *map(str,args)], capture_output=True, timeout=60)
    check(result.returncode == (0 if good else 1))
    check((b'BACKUP_ARTIFACT_OK' in result.stdout) == good)
    check(not any(x in result.stderr for x in (b'Warning:', b'Deprecated:', b'Fatal error:')))
def mkdir(parent,name):
    d=parent/name;d.mkdir(mode=0o700);return d
def private(path,data):
    path.write_bytes(data);path.chmod(0o600)
with tempfile.TemporaryDirectory(prefix='celeb-set-') as tmp:
    root=Path(tmp).resolve()
    key=root/'key';wrong=root/'wrong'
    run('keygen',key);run('keygen',wrong)
    source=mkdir(root,'source')
    db=source/'dump.sql';media=source/'media.bin';config=source/'configuration'
    private(db,b'Synthetic SQL\n');private(media,os.urandom(3*65536+9));private(config,b'')
    sealed=mkdir(root,'sealed');other=mkdir(root,'other')
    args=[f'media={media}',f'database={db}',f'config={config}']
    run('backup-set',key,sealed,*args);run('backup-set',key,other,*args)
    check(sorted(p.name for p in sealed.iterdir())==['config.enc','database.enc','manifest.enc','media.enc'])
    run('verify-set',key,sealed);run('verify-set',wrong,sealed,good=False)
    restored=mkdir(root,'restored');run('restore-set',key,sealed,restored)
    for name,path in [('database',db),('media',media),('config',config)]:
        check((restored/f'{name}.bin').read_bytes()==path.read_bytes())
        check((restored/f'{name}.bin').stat().st_mode & 0o777 == 0o600)
    marker=json.loads((restored/'restore-complete.json').read_text())
    check(marker['version']==1 and [m['role'] for m in marker['members']]==['config','database','media'])
    run('restore-set',key,sealed,restored,good=False)
    run('backup-set',key,sealed,*args,good=False)
    for name,alter in [
        ('missing',lambda d:(d/'media.enc').unlink()),
        ('extra',lambda d:private(d/'extra',b'not listed')),
        ('swapped',lambda d:shutil.copyfile(other/'media.enc',d/'media.enc')),
        ('wrong-manifest',lambda d:shutil.copyfile(other/'manifest.enc',d/'manifest.enc')),
        ('corrupted',lambda d:private(d/'database.enc',(d/'database.enc').read_bytes()[:-1])),
        ('symlink',lambda d:((d/'media.enc').unlink(),(d/'media.enc').symlink_to(other/'media.enc'))),
    ]:
        d=mkdir(root,name)
        for path in sealed.iterdir():shutil.copy2(path,d/path.name)
        alter(d);out=mkdir(root,'out-'+name)
        run('verify-set',key,d,good=False);run('restore-set',key,d,out,good=False)
        check(list(out.iterdir())==[])
    for i,invalid in enumerate([[f'../x={db}'],[f'manifest={db}'],[f'a={db}',f'a={media}'],[f'a={db}',f'b={db}'],[f'a={db}',f'b={source/"missing"}'],[f'a={key}']]):
        empty=mkdir(root,f'invalid-{i}')
        run('backup-set',key,empty,*invalid,good=False);check(list(empty.iterdir())==[])
    # Even a manifest sealed with the correct key must conform to the exact canonical schema.
    malformed=[
        b'{"version":1,"version":1,"members":[]}',
        json.dumps(dict(version=2,members=marker['members']),separators=(',',':')).encode(),
        json.dumps(dict(version=1,members=list(reversed(marker['members']))),separators=(',',':')).encode(),
        json.dumps(dict(version=1,members=[dict(marker['members'][0],role='../escape')]),separators=(',',':')).encode(),
        json.dumps(dict(version=1,members=[dict(marker['members'][0],bytes='1')]),separators=(',',':')).encode(),
    ]
    for i,payload in enumerate(malformed):
        d=mkdir(root,f'forged-{i}');out=mkdir(root,f'forged-out-{i}')
        for path in sealed.iterdir():
            if path.name!='manifest.enc':shutil.copy2(path,d/path.name)
        plain=source/'bad-manifest';private(plain,payload)
        run('backup',key,plain,d/'manifest.enc')
        run('verify-set',key,d,good=False);run('restore-set',key,d,out,good=False)
        check(list(out.iterdir())==[])
    partial=mkdir(root,'partial');shutil.copy2(sealed/'database.enc',partial/'database.enc')
    run('verify-set',key,partial,good=False)
print(f'{checks} backup set checks passed')
