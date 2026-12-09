"""Offline demo smoke tests; no production or commercial approval."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import os

ROOT = Path(__file__).resolve().parent
DEMO = ROOT / 'herbario-de-amor.html'
if not DEMO.exists():
    DEMO = ROOT.parent / 'studio' / 'demos' / 'herbario-de-amor.html'
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    for width in (390, 1100):
        for reduced in ('reduce', 'no-preference'):
            page = browser.new_page(viewport={'width': width, 'height': 850}, reduced_motion=reduced)
            errors, external = [], []
            page.on('pageerror', lambda e: errors.append(str(e)))
            page.on('request', lambda r: external.append(r.url) if r.url.startswith(('http:', 'https:')) else None)
            page.set_content(DEMO.read_text(encoding='utf-8'))
            for level in ('minimal', 'intermediate', 'advanced'):
                page.select_option('#density', level)
                assert page.locator('#book').evaluate('(e,l)=>e.classList.contains(l)', level)
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
                assert page.locator('#story').is_hidden()
                page.locator('#open').press('Enter')
                assert page.locator('#story').is_visible()
                assert page.locator('#storyTitle').evaluate('e=>document.activeElement===e')
                assert page.locator('#open').get_attribute('aria-expanded') == 'true'
                page.locator('#rsvp').click()
                assert 'no se guardó' in page.locator('#status').inner_text()
                page.locator('#reset').click()
                assert page.locator('#story').is_hidden()
            page.locator('#motion').uncheck()
            assert not page.locator('body').evaluate("e=>e.classList.contains('motion')")
            assert not errors and not external, (errors, external)
            page.close()
    browser.close()
print('PASS: 12 combinations; opening, focus, RSVP simulation, reset, motion, overflow and network isolation')
