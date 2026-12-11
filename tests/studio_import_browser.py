"""Browser integration for local project import; no service/network required."""
from pathlib import Path
import json
import os
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[1]
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(accept_downloads=True)
    errors, external = [], []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('request', lambda r: external.append(r.url) if r.url.startswith(('http:', 'https:')) else None)
    page.set_content((ROOT/'studio/pilot.html').read_text(encoding='utf-8'))
    original = page.evaluate('JSON.stringify(state)')
    title = page.locator('#preview h1')
    page.locator('#template').select_option('grulla-de-papel')
    page.get_by_label('Título principal', exact=True).fill('Proyecto recuperado')
    page.get_by_label('Título principal', exact=True).blur()
    with page.expect_download() as dl:
        page.locator('#export').click()
    exported = json.loads(Path(dl.value.path()).read_text())
    page.locator('#template').select_option('estancia-del-sur')
    before = page.evaluate('JSON.stringify(state)')
    def upload(value):
        page.locator('#importFile').set_input_files({'name':'project.json','mimeType':'application/json','buffer':json.dumps(value).encode()})
    upload(exported)
    page.locator('#status').get_by_text('Proyecto importado.', exact=False).wait_for()
    assert title.inner_text() == 'Proyecto recuperado'
    assert page.locator('#template').input_value() == exported['id']
    assert page.evaluate('JSON.stringify(state)') == json.dumps(exported, ensure_ascii=False, separators=(',',':'))
    page.locator('#undo').click()
    assert page.evaluate('JSON.stringify(state)') == before
    page.locator('#redo').click()
    assert title.inner_text() == 'Proyecto recuperado'
    recovered = page.evaluate('JSON.stringify(state)')
    invalid = {**exported, 'image':'https://example.invalid/x.png'}
    upload(invalid)
    page.locator('#status').get_by_text('No se pudo importar.', exact=False).wait_for()
    assert page.evaluate('JSON.stringify(state)') == recovered
    assert not errors and not external, (errors, external)
    browser.close()
print('Studio import browser integration passed')
