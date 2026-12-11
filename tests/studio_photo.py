"""Photo framing and parity regression; local image only, no commercial approval."""
import base64
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

ROOT = Path(__file__).resolve().parents[1]
PNG = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/n0cAAAAASUVORK5CYII=')
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width': 1440, 'height': 900}, reduced_motion='reduce')
    errors, external = [], []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('request', lambda r: external.append(r.url) if r.url.startswith(('http:', 'https:')) else None)
    page.set_content((ROOT/'studio/pilot.html').read_text(encoding='utf-8'))
    ids = page.locator('#template option').evaluate_all('(nodes) => nodes.map(n => n.value)')
    assert len(ids) == len(set(ids)) == PILOT_COUNT
    for id_ in ids:
        page.select_option('#template', id_)
        page.get_by_label('Foto de portada (opcional)', exact=True).set_input_files({'name':'sample.png','mimeType':'image/png','buffer':PNG})
        page.locator('.hero .invitation-photo img').wait_for()
        source = page.locator('.hero .invitation-photo img').get_attribute('src')
        for mode in ('desktop','mobile'):
            page.click('#'+mode)
            page.click('#cardMode')
            assert page.locator('.invite-card .invitation-photo img').get_attribute('src') == source
            page.get_by_label('Marco de fotografía', exact=True).select_option('circle')
            assert page.locator('.invite-card .photo-circle').count() == 1
            page.get_by_label('Encuadre horizontal', exact=True).select_option('75')
            page.get_by_label('Encuadre vertical', exact=True).select_option('25')
            page.get_by_label('Ajuste de fotografía', exact=True).select_option('contain')
            assert page.locator('.invite-card img').evaluate('(e) => e.style.objectPosition') == '75% 25%'
            assert page.locator('.invite-card img').evaluate('(e) => e.style.objectFit') == 'contain'
            page.get_by_label('Foto en tarjeta', exact=True).select_option('off')
            assert page.locator('.invite-card img').count() == 0
            page.click('#undo')
            assert page.locator('.invite-card img').count() == 1
            page.get_by_role('button',name='Abrir invitación').click()
            assert page.locator('.hero .photo-circle img').get_attribute('src') == source
            page.get_by_label('Marco de fotografía', exact=True).select_option('auto')
        page.locator('#theme').get_by_role('button',name='Quitar imagen',exact=True).click()
        assert page.locator('.hero img').count() == 0
    assert not errors and not external, (errors, external)
    browser.close()
print(f'OK: {PILOT_COUNT * 2} card/hero photo checks, framing, crop, visibility, undo, isolation')
