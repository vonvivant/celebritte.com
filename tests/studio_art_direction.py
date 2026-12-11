"""Preview and ornament regression for all catalogued pilots; not artistic approval."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

ROOT = Path(__file__).resolve().parents[1]
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width': 1440, 'height': 900})
    page.set_default_timeout(5000)
    errors, external = [], []
    page.on('pageerror', lambda error: errors.append(str(error)))
    page.on('request', lambda request: external.append(request.url) if request.url.startswith(('http:', 'https:')) else None)
    page.set_content((ROOT/'studio/pilot.html').read_text(encoding='utf-8'))
    ids = page.locator('#template option').evaluate_all('(nodes) => nodes.map(e => e.value)')
    assert len(ids) == len(set(ids)) == PILOT_COUNT
    for id_ in ids:
        page.select_option('#template', id_)
        for mode in ('desktop', 'mobile'):
            page.click('#' + mode)
            assert page.locator('#preview').evaluate('(e) => e.scrollWidth <= e.clientWidth + 1'), id_
            assert page.locator('.section').count() == 8
    page.select_option('#template', 'herbario-de-amor')
    assert page.locator('.botanical-atlas').count() == 2
    page.get_by_label('Ilustración de portada', exact=True).select_option('off')
    assert page.locator('.botanical-atlas').count() == 0
    page.click('#undo')
    assert page.locator('.botanical-atlas').count() == 2
    page.get_by_label('Título principal', exact=True).fill('Nombre editable')
    page.get_by_label('Título principal', exact=True).blur()
    assert page.locator('.hero h1').inner_text() == 'Nombre editable'
    page.click('#undo')
    assert page.locator('.hero h1').inner_text() == 'Valentina & Mateo'
    page.select_option('#template', 'petalos-de-seda')
    assert page.locator('.art-ornament ellipse').count() == 40
    page.set_viewport_size({'width': 320, 'height': 800})
    page.locator('#mobile').evaluate('(e) => e.click()')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth + 1')
    page.select_option('#template', 'pasaporte-al-si')
    assert page.locator('.art-ornament').count() == 0
    assert not errors and not external, (errors, external)
    browser.close()
print(f'OK: {PILOT_COUNT} pilots, {PILOT_COUNT * 2} preview checks, editable title and ornaments, undo, 320px and isolation')
