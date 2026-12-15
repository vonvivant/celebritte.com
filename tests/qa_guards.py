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
    designs = {'one': {'name': 'One', 'family': 'Family'}, 'two': {'name': 'Two', 'family': 'Family'}}
    plan = {'schemaVersion': 2, 'target': 2, 'concepts': [dict(data, id=id_, status='pilot') for id_, data in designs.items()]}
    (lab / 'studio/catalog-plan.json').write_text(json.dumps(plan), encoding='utf-8')
    sample = {'designs': designs, 'originals': {'one': ['a'], 'two': ['b']}, 'fonts': ['f1', 'f2']}
    projects = [dict(data, id=id_, style=id_) for id_, data in designs.items()]
    projects_json = json.dumps(projects, separators=(',', ':'))
    canonical = json.dumps(sample, separators=(',', ':')) + '\n'
    target.write_text(canonical, encoding='utf-8')

    def invoke(output, *args):
        env = dict(os.environ, PATH=str(lab / 'bin') + os.pathsep + os.environ['PATH'], PYTHONOPTIMIZE='2', FIXTURE_OUTPUT=output)
        return run([sys.executable, str(lab / 'scripts/studio-manifest.py'), *args], env)

    r = invoke(canonical + projects_json, '--projects')
    check(r.returncode == 0 and r.stdout.strip() == projects_json, 'Valid manifest rejected')
    for malformed in (
        canonical.rstrip(),
        json.dumps(dict(sample, originals={'one': ['a']})) + '\n' + projects_json,
        json.dumps(dict(sample, originals={'one': ['a'], 'two': ['a']})) + '\n' + projects_json,
        json.dumps(dict(sample, fonts=['f1', 'f1'])) + '\n' + projects_json,
        json.dumps(dict(sample, designs={'one': designs['one'], 'alien': designs['two']})) + '\n' + projects_json,
        canonical + '[]',
        canonical + json.dumps([projects[0], projects[0]]),
        canonical + json.dumps([projects[0], dict(projects[1], family='Wrong')]),
        canonical + json.dumps([projects[0], dict(projects[1], style='one')]),
        canonical + json.dumps([projects[0], dict(projects[1], style='unknown')]),
    ):
        r = invoke(malformed, '--write')
        check(r.returncode != 0 and target.read_text(encoding='utf-8') == canonical, 'Invalid manifest replaced target')
    target.write_text('drift\n', encoding='utf-8')
    r = invoke(canonical + projects_json)
    check(r.returncode != 0 and 'manifest drift' in r.stderr and target.read_text(encoding='utf-8') == 'drift\n', 'Drift accepted')
    r = invoke(canonical + projects_json, '--write')
    check(r.returncode == 0 and target.read_text(encoding='utf-8') == canonical, 'Explicit regeneration failed')


# Exercise the real orchestration in an isolated directory with harmless synthetic executables.
# A failing independent suite must not hide a later failure, nor turn the final status green.
with tempfile.TemporaryDirectory() as directory:
    lab=Path(directory)
    for sub in ('scripts','tests','bin'):
        (lab/sub).mkdir()
    shutil.copyfile(root/'scripts/test-all.sh',lab/'scripts/test-all.sh')
    stub='''#!/bin/sh
printf '%s\n' "$1" >> "$QA_TRACE"
case ",$QA_FAIL," in *,"$1",*) exit 7;; esac
exit 0
'''
    for relative in ('scripts/php-strict.sh','scripts/test.sh','scripts/test-studio.sh','tests/identity_router_http.sh'):
        file=lab/relative
        # The PHP adapter receives a script path; other bash suites need their own stable label.
        file.write_text(stub if relative.endswith('php-strict.sh') else stub.replace('"$1"', '"'+relative+'"'),encoding='utf-8')
        file.chmod(0o700)
    for name in ('python3','node'):
        file=lab/'bin'/name
        # The genuine optimization gate still runs, not a fake success.
        prefix='#!/bin/sh\nif [ "$1" = "-c" ]; then exec "$QA_REAL_PYTHON" "$@"; fi\n'
        file.write_text(prefix+stub.split('\n',1)[1],encoding='utf-8')
        file.chmod(0o700)
    trace=lab/'trace'
    def exercise(failures):
        trace.write_text('',encoding='utf-8')
        env=dict(os.environ,PATH=str(lab/'bin')+os.pathsep+os.environ['PATH'],QA_TRACE=str(trace),
                 QA_FAIL=','.join(failures),QA_REAL_PYTHON=sys.executable,PYTHONOPTIMIZE='0')
        r=run(['bash',str(lab/'scripts/test-all.sh')],env)
        return r,trace.read_text(encoding='utf-8').splitlines()
    r,seen=exercise([])
    check(r.returncode==0 and 'Local PHP and Studio regressions completed' in r.stdout and 'scripts/test-studio.sh' in seen,'Healthy runner rejected')
    r,seen=exercise(['tests/owner_events_browser.py','tests/guest_rsvp_ui.py'])
    check(r.returncode==1 and 'FAILED: owner_events_browser.py (exit 7)' in r.stderr and 'FAILED: guest_rsvp_ui.py (exit 7)' in r.stderr,'Multiple failures not reported')
    check('scripts/test-studio.sh' in seen and 'Local PHP and Studio regressions completed' not in r.stdout,'Independent suites skipped or false acceptance')
    r,seen=exercise(['scripts/preflight.php'])
    check(r.returncode==7 and 'scripts/test.sh' not in seen and 'scripts/test-studio.sh' not in seen,'Failed prerequisite was bypassed')
    r,seen=exercise(['scripts/studio-manifest.py'])
    check(r.returncode==1 and 'FAILED: studio-server-parity (exit 7)' in r.stderr and 'scripts/test-studio.sh' in seen,'Pipeline failure masked')

# Nested runners must also continue independent tests after their hard gates.
with tempfile.TemporaryDirectory() as directory:
    lab=Path(directory)
    for sub in ('scripts','tests','bin','src','public'):
        (lab/sub).mkdir()
    for name in ('test.sh','test-studio.sh'):
        shutil.copyfile(root/'scripts'/name,lab/'scripts'/name)
    stub='''#!/bin/sh
printf '%s\n' "$1" >> "$QA_TRACE"
case ",$QA_FAIL," in *,"$1",*) exit 7;; esac
exit 0
'''
    (lab/'scripts/php-strict.sh').write_text(stub,encoding='utf-8')
    (lab/'tests/php_strict_runner.sh').write_text('#!/bin/sh\nexit 0\n',encoding='utf-8')
    (lab/'tests/dummy.php').touch()
    for name in ('studio_card.py','studio_z_fixture.py'):
        (lab/'tests'/name).touch()
    for name in ('python3','node'):
        file=lab/'bin'/name
        file.write_text('#!/bin/sh\nif [ "$1" = "-c" ]; then exec "$QA_REAL_PYTHON" "$@"; fi\nif [ "$1" = "-" ]; then cat >/dev/null; exit 0; fi\n'+stub.split('\n',1)[1],encoding='utf-8')
        file.chmod(0o700)
    trace=lab/'trace'
    def nested(name,failures,args=()):
        trace.write_text('',encoding='utf-8')
        env=dict(os.environ,PATH=str(lab/'bin')+os.pathsep+os.environ['PATH'],QA_TRACE=str(trace),
                 QA_FAIL=','.join(failures),QA_REAL_PYTHON=sys.executable,PYTHONOPTIMIZE='0')
        r=run(['bash',str(lab/'scripts'/name),*args],env)
        return r,trace.read_text(encoding='utf-8').splitlines()
    r,seen=nested('test.sh',['tests/rate_limit.php','tests/remember_planner.php'])
    check(r.returncode==1 and 'FAILED PHP: tests/rate_limit.php (exit 7)' in r.stderr and 'FAILED PHP: tests/remember_planner.php (exit 7)' in r.stderr,'Nested PHP failure aggregation')
    check('scripts/migration-plan.php' in seen,'PHP suite after failures omitted')
    r,seen=nested('test.sh',['-l'])
    check(r.returncode!=0 and 'tests/publication_policy.php' not in seen,'PHP lint failure bypassed')
    r,seen=nested('test-studio.sh',['tests/studio_group_scale.py','tests/studio_card.py'],('--browser',))
    check(r.returncode==1 and 'FAILED Studio: tests/studio_group_scale.py (exit 7)' in r.stderr and 'FAILED Studio: tests/studio_card.py (exit 7)' in r.stderr,'Nested Studio failure aggregation')
    check('tests/studio_z_fixture.py' in seen,'Studio browser suite after failure omitted')
    r,seen=nested('test-studio.sh',[],('--browser',))
    check(r.returncode==0 and 'Studio suites passed:' in r.stdout,'Healthy Studio runner rejected')

# The SQL CI launcher cannot provision anything outside an explicitly hosted disposable run.
for env,args in (
    (dict(os.environ,GITHUB_ACTIONS='false',RUNNER_ENVIRONMENT='github-hosted'),['--disposable-ci']),
    (dict(os.environ,GITHUB_ACTIONS='true',RUNNER_ENVIRONMENT='self-hosted'),['--disposable-ci']),
    (dict(os.environ,GITHUB_ACTIONS='true',RUNNER_ENVIRONMENT='github-hosted'),[]),
    (dict(os.environ,GITHUB_ACTIONS='true',RUNNER_ENVIRONMENT='github-hosted'),['--disposable-ci','extra']),
):
    r=run(['bash',str(root/'scripts/ci-mariadb-lab.sh'),*args],env)
    check(r.returncode==2 and 'Refusing: GitHub-hosted disposable CI only' in r.stderr,'Unsafe SQL CI invocation accepted')
for name in ('test.sh','test-studio.sh','ci-mariadb-lab.sh'):
    r=run(['bash','-n',str(root/'scripts'/name)],os.environ)
    check(r.returncode==0,'Invalid shell syntax: '+name)

print(f'{count} QA guard checks passed (synthetic manifest and orchestration fixtures)')
