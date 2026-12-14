"""Actual generated artwork shell, local synthetic data. Requires the complete checkout."""
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys
from playwright.sync_api import sync_playwright

if sys.flags.optimize:
    raise SystemExit('QA assertions disabled')
ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('export', ROOT / 'scripts/artwork-export.py')
export = importlib.util.module_from_spec(spec)
spec.loader.exec_module(export)
shell = export.read_text(ROOT / 'studio/artwork-card.html', 512 * 1024)
chromium = os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium')
no_sandbox = os.environ.get('CELEBRITTE_ISOLATED_QA_NO_SANDBOX') == '1'
qr = subprocess.check_output([os.environ.get('PHP_BIN', 'php'), str(ROOT / 'tests/fixtures/artwork_qr.php')], text=True).strip()
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=chromium, chromium_sandbox=not no_sandbox)
    page = browser.new_page()
    page.set_content(shell)
    project = page.evaluate("""() => {
      const p = fresh(designs[0]);
      return Object.fromEntries([...publishedKeys.map(k => [k,p[k]]),['art',{copies:[],overrides:{}}],['blocks',[]]]);
    }""")
    browser.close()
project.update(title='Ana & Mateo', intro='Te esperamos', date='12 diciembre', place='Buenos Aires')
for preset in export.FORMATS:
    payload = {'project': {**project, 'density': 'minimal' if preset in export.PHYSICAL else 'advanced'},
               'url': 'https://celebritte.com/test-user/event', 'locale': 'es'}
    if preset in export.PHYSICAL:
        payload['print'] = {'format': export.PHYSICAL[preset][0], 'qr': qr}
        if preset != 'postcard':
            payload['project'].update(title='Ana', intro='Te esperamos', date='12/12', place='BA', kicker='Fiesta')
    else:
        payload['digital'] = preset
    source = shell.replace(export.MARKER, json.dumps(payload, ensure_ascii=True))
    for kind in ('pdf', 'png', 'jpg'):
        data = export.render(shell, source, preset, kind, chromium, no_sandbox)
        assert len(data) > 1000
for preset in ('portrait', 'square'):
    payload = {'project': {**project, 'density': 'minimal'}, 'url': '/guest-view-lab/'+'a'*32+'/'+ 'b'*32,
               'locale': 'pt', 'guest': True, 'digital': preset}
    source = shell.replace(export.MARKER, json.dumps(payload, ensure_ascii=True))
    for kind in ('pdf', 'png', 'jpg'):
        assert len(export.render(shell, source, preset, kind, chromium, no_sandbox, True)) > 1000
print('Actual Studio artwork: 21 exports verified')
