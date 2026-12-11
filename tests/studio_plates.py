"""Bespoke SVG plate regression; no commercial or visual certification."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[1]
PILOTS = {'petalos-de-seda':'floral','noir-dore':'noir','luna-de-cristal':'fairytale','pasaporte-al-si':'travel','blanco-editorial':'editorial','postal-del-ayer':'postal','la-gran-funcion':'cinema','orbita-de-colores':'kids','nivel-siguiente':'gaming','luz-de-gracia':'grace','foro-horizonte':'forum','villa-limone':'limone','atelier-marfil':'atelier'}
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width':1440,'height':900}, reduced_motion='reduce')
    errors, external = [], []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('request', lambda r: external.append(r.url) if r.url.startswith(('http:','https:')) else None)
    page.set_content((ROOT/'studio/pilot.html').read_text(encoding='utf-8'))
    for id_, style in PILOTS.items():
        page.select_option('#template', id_)
        for mode in ('desktop','mobile'):
            page.click('#'+mode)
            for density in ('intermediate','advanced'):
                page.get_by_label('Nivel de detalle',exact=True).select_option(density)
                plate = page.locator('.hero .invitation-plate')
                assert plate.get_attribute('data-plate') == style
                assert 1 <= plate.locator('*').count() <= 349
                geometry = plate.inner_html()
                page.click('#cardMode')
                card = page.locator('.invite-card .invitation-plate')
                assert card.inner_html() == geometry
                page.get_by_label('Escala de ilustración',exact=True).select_option('125')
                page.get_by_label('Opacidad de ilustración',exact=True).select_option('70')
                assert card.evaluate("(e) => e.style.getPropertyValue('--plate-scale')") == '1.25'
                assert card.evaluate('(e) => e.style.opacity') == '0.7'
                page.click('#undo')
                page.get_by_label('Ilustración de portada',exact=True).select_option('off')
                assert page.locator('.invitation-plate').count() == 0
                page.click('#undo')
                page.get_by_role('button',name='Abrir invitación').click()
                assert plate.get_attribute('data-plate') == style
                assert page.locator('#preview').evaluate('(e) => e.scrollWidth <= e.clientWidth + 1')
            page.get_by_label('Nivel de detalle',exact=True).select_option('minimal')
            assert page.locator('.invitation-plate').count() == 0
            page.click('#cardMode')
            assert page.locator('.invitation-plate').count() == 0
            page.click('#cardMode')
    page.select_option('#template','herbario-de-amor')
    assert page.locator('.invitation-plate').count() == 0
    assert not errors and not external, (errors,external)
    browser.close()
print('OK: eleven plates, shared geometry, editing, density, views and isolation')
