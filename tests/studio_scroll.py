"""Progressive section reveals, editor controls and explicit opening; browser required."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

ROOT = Path(__file__).resolve().parents[1]
HTML = (ROOT / 'studio/pilot.html').read_text(encoding='utf-8')
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    for reduced in ('no-preference', 'reduce'):
        page = browser.new_page(viewport={'width': 1440, 'height': 900}, reduced_motion=reduced)
        errors = []
        page.on('pageerror', lambda e: errors.append(str(e)))
        page.set_content(HTML)
        ids = page.locator('#template option').evaluate_all('(nodes) => nodes.map(n => n.value)')
        assert len(ids) == PILOT_COUNT
        for id_ in ids:
            page.select_option('#template', id_)
            page.get_by_label('Nivel de detalle', exact=True).select_option('advanced')
            page.click('#cardMode')
            page.get_by_role('button', name='Abrir invitación').press('Enter')
            assert page.locator('.hero h1').evaluate('(e) => document.activeElement === e')
            assert page.locator('#preview').evaluate("(e) => e.classList.contains('just-opened')")
            section = page.locator('.section').last
            section.scroll_into_view_if_needed()
            if reduced == 'no-preference':
                section.evaluate("(e) => e.scrollIntoView({block:'center'})")
                # Observe class via locator; CSP must remain free of unsafe-eval.
                page.locator('.section:last-child.section-arrived').wait_for(state='visible')
            else:
                assert page.locator('.section-arrived').count() == 0
            assert section.is_visible()
            page.get_by_label('Transiciones de secciones', exact=True).select_option('off')
            assert page.locator('.section-arrived').count() == 0
            page.get_by_label('Transiciones de secciones', exact=True).select_option('on')
            page.get_by_label('Animaciones', exact=True).select_option('off')
            assert page.locator('.section-arrived').count() == 0
        assert not errors, errors
        page.close()
    browser.close()
print('OK: progressive scroll, focus and motion controls')
