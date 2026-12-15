"""Card/microsite parity across all pilots and densities; no publishing."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

ROOT = Path(__file__).resolve().parents[1]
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
        for density in ('minimal', 'intermediate', 'advanced'):
            page.get_by_label('Nivel de detalle', exact=True).select_option(density)
            # The two surfaces can have distinct CSS casing; authored text must match.
            title = page.locator('.hero h1').text_content()
            for mode in ('desktop', 'mobile'):
                page.click('#'+mode)
                page.click('#cardMode')
                assert page.locator('.invite-card h1').text_content() == title
                assert page.locator('.invite-card').evaluate('(e) => e.scrollWidth <= e.clientWidth + 1')
                assert page.locator('.invite-card').evaluate('(e) => getComputedStyle(e).animationName') == 'none'
                assert page.locator('.opening-art').count() == (0 if density == 'minimal' else 1)
                page.get_by_role('button', name='Abrir invitación').press('Enter')
                assert page.locator('.hero h1').text_content() == title
                assert page.locator('.hero h1').evaluate('(e) => document.activeElement === e')
                assert page.locator('.section').count() == 8
    page.select_option('#template', ids[0])
    page.click('#cardMode')
    page.get_by_label('Título principal', exact=True).fill('Texto compartido')
    page.get_by_label('Título principal', exact=True).blur()
    assert page.locator('.invite-card h1').text_content() == 'Texto compartido'
    page.click('#undo')
    assert page.locator('.invite-card h1').text_content() == 'Valentina & Mateo'
    page.get_by_label('Ilustración de portada', exact=True).select_option('off')
    assert page.locator('.opening-art').count() == 0
    page.click('#cardMode')
    assert page.locator('.section').count() == 8
    assert not errors and not external, (errors, external)
    browser.close()
print(f'OK: {PILOT_COUNT * 3 * 2} card/microsite combinations, shared edits, focus, reduced motion and isolation')
