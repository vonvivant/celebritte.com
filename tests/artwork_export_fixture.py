"""Offline renderer contract test with a deliberately small synthetic shell, not Studio acceptance."""
import importlib.util
import json
from pathlib import Path
import tempfile
import os
import sys

if sys.flags.optimize:
    raise SystemExit('QA assertions disabled')
ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('export', ROOT / 'scripts/artwork-export.py')
export = importlib.util.module_from_spec(spec)
spec.loader.exec_module(export)
URL = 'https://celebritte.com/test-user/event'
SHELL = '''<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; connect-src 'none'"><style>
*{box-sizing:border-box}body{margin:0;font:16px system-ui;background:white} .artwork-main{max-width:640px;margin:auto;padding:12px}.canvas{container-type:inline-size}.page{background:#faefd9}.invite-card{padding:20px;display:grid;justify-items:center;align-content:center;overflow:hidden;color:#253c2d}.invite-card p{max-width:100%;overflow-wrap:anywhere}.artwork-note{padding:12px}.print-postcard .page{width:100mm;height:150mm;display:flex;flex-direction:column}.print-postcard .invite-card{flex:1;min-height:0}.artwork-qr{height:40mm;background:white;display:grid;justify-items:center}.artwork-qr img{width:30mm;height:30mm}.physical-landscape .page{width:90mm;height:50mm;flex-direction:row}.physical-portrait .page{width:50mm;height:90mm}.physical-landscape .artwork-qr{width:25mm;height:auto;align-content:center;font-size:9px}.physical-portrait .artwork-qr{height:25mm;font-size:9px}.physical-landscape .artwork-qr img,.physical-portrait .artwork-qr img{width:20mm;height:20mm}.physical-landscape .invite-card,.physical-portrait .invite-card{padding:5px;min-width:0;font-size:10px}.physical-landscape .invite-card h1,.physical-portrait .invite-card h1{font-size:15px;margin:2px 0}.digital-artwork .page{display:flex;flex-direction:column;overflow:hidden}.digital-artwork .invite-card{flex:1 1 0;min-height:0}.digital-portrait .page{aspect-ratio:9/16}.digital-square .page{aspect-ratio:1}.artwork-digital-label{background:white;text-align:center;font:11px system-ui;padding:5px}
</style></head><body class="artwork-body"><main class="artwork-main"><p id="notice" class="artwork-note">Laboratory preview</p><div class="canvas"><article id="preview" class="page"></article></div><p id="print-fit" hidden></p><button id="print-action" disabled hidden>Print</button><p id="status">Failed</p></main><script type="application/json" id="artwork-data">__CELEBRITTE_ARTWORK_PAYLOAD__</script><script>
const data=JSON.parse(document.querySelector('#artwork-data').textContent);const preview=document.querySelector('#preview');const card=document.createElement('section');card.className='invite-card';const title=document.createElement('h1');title.textContent=data.project.title;const intro=document.createElement('p');intro.textContent=data.project.intro;const link=document.createElement('a');link.className='open-invite';link.href=data.url;link.textContent='Open invitation';card.append(title,intro,link);preview.append(card);document.querySelector('#status').hidden=true;
if(data.digital){document.body.classList.add('digital-artwork','digital-'+data.digital);const note=document.createElement('div');note.className='artwork-digital-label';note.textContent=data.guest?'Private copy · session required':'Laboratory card';preview.append(note);preview.classList.add('print-fit-ok');document.querySelector('#print-action').disabled=false;}
if(data.print){document.body.classList.add('print-postcard','physical-'+data.print.format);const qr=document.createElement('div');qr.className='artwork-qr';const img=document.createElement('img');img.src=data.print.qr;qr.append(img,document.createTextNode('Laboratory postcard'));preview.append(qr);preview.classList.add('print-fit-ok');document.querySelector('#print-action').disabled=false;}
</script></body></html>'''
PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg=='

def source(preset, **changes):
    data = {'project': {'title': 'Ana & Mateo', 'intro': 'Una invitación para celebrar'}, 'url': URL, 'locale': 'es'}
    if preset in export.PHYSICAL:
        data['print'] = {'format': export.PHYSICAL[preset][0], 'qr': PNG}
    data.update(changes)
    return SHELL.replace(export.MARKER, json.dumps(data))

def rejects(call):
    try:
        call()
    except (ValueError, FileExistsError):
        return
    raise AssertionError('Expected rejection')

chromium = os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium')
no_sandbox = os.environ.get('CELEBRITTE_ISOLATED_QA_NO_SANDBOX') == '1'
for preset in export.FORMATS:
    for kind in ('pdf','png','jpg'):
        data = export.render(SHELL, source(preset), preset, kind, chromium, no_sandbox)
        assert len(data)>1000
        print(preset, kind, len(data))
private_path = '/guest-view-lab/' + 'a'*32 + '/' + 'b'*32
for preset in ('portrait', 'square'):
    private_source = source(preset, url=private_path, guest=True, digital=preset)
    rejects(lambda: export.extract_payload(SHELL, private_source, preset))
    for kind in ('pdf', 'png', 'jpg'):
        data = export.render(SHELL, private_source, preset, kind, chromium, no_sandbox, True)
        assert len(data) > 1000
        print('private', preset, kind, len(data))
rejects(lambda: export.extract_payload(SHELL, source('square', url=private_path+'?token=x', guest=True, digital='square'), 'square', True))
rejects(lambda: export.extract_payload(SHELL, source('square'), 'square', True))
rejects(lambda: export.extract_payload(SHELL, source('square', url=private_path, guest=True, digital='portrait'), 'square', True))
rejects(lambda: export.extract_payload(SHELL, source('postcard', url=private_path, guest=True, digital='square'), 'postcard', True))
rejects(lambda: export.extract_payload(SHELL, source('square')+'x', 'square'))
rejects(lambda: export.extract_payload(SHELL, source('square', url='https://evil.invalid/x'), 'square'))
rejects(lambda: export.extract_payload(SHELL, source('square'), 'postcard'))
rejects(lambda: export.extract_payload(SHELL, source('postcard'), 'portrait'))
rejects(lambda: export.extract_payload(SHELL, source('print-landscape'), 'print-portrait'))
rejects(lambda: export.extract_payload(SHELL, source('print-portrait'), 'postcard'))
rejects(lambda: export.extract_payload(SHELL, source('square', digital='portrait'), 'square'))
rejects(lambda: export.extract_payload(SHELL, source('square', url='https://celebritte.com/test--user/event'), 'square'))
assert export.extract_payload(SHELL, source('square', digital='square'), 'square')[0] == export.extract_payload(SHELL, source('square'), 'square')[0]
rejects(lambda: export.extract_payload(SHELL, source('square').replace('"locale": "es"','"locale": "es", "locale": "en"'), 'square'))
html,_=export.extract_payload(SHELL,source('square', project={'title':'</script><script>alert(1)</script>','intro':'literal'}),'square')
assert html.count('</script>')==SHELL.count('</script>')
rejects(lambda: export.render(SHELL,source('square',project={'title':'Test','intro':'long text '*2000}), 'square','png',chromium,no_sandbox))
with tempfile.TemporaryDirectory() as d:
    target=Path(d)/'new.png'
    export.publish(b'first',target)
    assert target.read_bytes()==b'first' and target.stat().st_mode & 0o777 == 0o600
    rejects(lambda: export.publish(b'other',target))
    assert target.read_bytes()==b'first' and len(list(Path(d).iterdir()))==1
print('Artwork export fixture: 21 real files (15 public, 6 private), malformed input, overflow and no-overwrite checks passed')
