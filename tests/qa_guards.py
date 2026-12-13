"""Offline regression for QA guards; a fake Node process supplies deterministic manifest output."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

root = Path(__file__).resolve().parents[1]
count = 0


def check(ok, message):
    global count
    if not ok:
        raise RuntimeError(message)
    count += 1


def run(args, env):
    return subprocess.run(args, env=env, capture_output=True, text=True, timeout=15)


# Both real runners must fail before executing suites when assertions are disabled.
for level in ('1', '2'):
    env = dict(os.environ, PYTHONOPTIMIZE=level)
    for runner, args in [('test-all.sh', []), ('test-studio.sh', ['--browser'])]:
        r = run(['bash', str(root / 'scripts' / runner), *args], env)
        check(r.returncode == 1 and 'Python optimization disables QA assertions' in r.stderr, runner)
for args in (['--brower'], ['--browser', 'extra']):
    r = run(['bash', str(root / 'scripts/test-studio.sh'), *args], os.environ)
    check(r.returncode == 2 and 'Usage:' in r.stderr, 'Invalid Studio runner arguments accepted')

# This fixture tests Python validation and write/check semantics, not the actual JavaScript factory.
with tempfile.TemporaryDirectory() as directory:
    lab = Path(directory)
    (lab / 'scripts').mkdir()
    (lab / 'studio').mkdir()
    (lab / 'bin').mkdir()
    shutil.copyfile(root / 'scripts/studio-manifest.py', lab / 'scripts/studio-manifest.py')
    (lab / 'studio/pilot.html').write_text(' '.join([
        'const designs=', 'const by=id=>', 'function fresh(', 'function change(',
        'const BOTANICAL_LEAVES=', 'function botanicalInventory(', 'const objectDefaults=',
        'function boundedObjectNumber(', 'const plateObjectDefaults=', 'let selectedPlateObject',
        'function plateCanvasTransform(', 'function plateHandleDraft(', ' const textKeys=', ' projectRecord(raw,keys);',
    ]), encoding='utf-8')
    fake = lab / 'bin/node'
    fake.write_text('#!/bin/sh\ncat >/dev/null\nprintf "%s\\n" "$FIXTURE_OUTPUT"\n', encoding='utf-8')
    fake.chmod(0o700)
    target = lab / 'studio/server-manifest.json'
    sample = {'designs': {'one': {}, 'two': {}}, 'originals': {'one': ['a'], 'two': ['b']}, 'fonts': ['f1', 'f2']}
    canonical = json.dumps(sample, separators=(',', ':')) + '\n'
    target.write_text(canonical, encoding='utf-8')

    def invoke(output, *args):
        env = dict(os.environ, PATH=str(lab / 'bin') + os.pathsep + os.environ['PATH'], PYTHONOPTIMIZE='2', FIXTURE_OUTPUT=output)
        return run([sys.executable, str(lab / 'scripts/studio-manifest.py'), *args], env)

    r = invoke(canonical + '[]', '--projects')
    check(r.returncode == 0 and r.stdout.strip() == '[]', 'Valid manifest rejected')
    for malformed in (
        canonical.rstrip(),
        json.dumps(dict(sample, originals={'one': ['a']})) + '\n[]',
        json.dumps(dict(sample, originals={'one': ['a'], 'two': ['a']})) + '\n[]',
        json.dumps(dict(sample, fonts=['f1', 'f1'])) + '\n[]',
    ):
        r = invoke(malformed, '--write')
        check(r.returncode != 0 and target.read_text(encoding='utf-8') == canonical, 'Invalid manifest replaced target')
    target.write_text('drift\n', encoding='utf-8')
    r = invoke(canonical + '[]')
    check(r.returncode != 0 and 'manifest drift' in r.stderr and target.read_text(encoding='utf-8') == 'drift\n', 'Drift accepted')
    r = invoke(canonical + '[]', '--write')
    check(r.returncode == 0 and target.read_text(encoding='utf-8') == canonical, 'Explicit regeneration failed')

print(f'{count} QA guard checks passed (synthetic manifest factory)')
