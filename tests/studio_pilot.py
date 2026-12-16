"""Offline Chromium smoke; no services, accounts or guest data."""
from pathlib import Path
import base64
import json
import os
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

ROOT = Path(__file__).resolve().parents[1]
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width': 1440, 'height': 900})
    errors, external = [], []
    page.on('pageerror', lambda error: errors.append(str(error)))
    page.on('request', lambda request: external.append(request.url) if request.url.startswith(('http:', 'https:')) else None)
    page.set_content((ROOT/'studio/pilot.html').read_text(encoding='utf-8'))
    options = page.locator('#template option').evaluate_all('(opts) => opts.map(o => o.value)')
    assert len(options) == len(set(options)) == PILOT_COUNT
    compositions, titles, orders = set(), set(), set()
    for option in options:
        page.locator('#template').select_option(option)
        compositions.add(page.locator('#preview').get_attribute('class'))
        titles.add(page.locator('#preview h1').text_content())
        orders.add(tuple(page.locator('.section').evaluate_all('(nodes) => nodes.map(n => n.dataset.type)')))
        assert page.locator('.section').count() == 8
        for mode in ['mobile', 'desktop']:
            page.locator('#'+mode).click()
            assert page.locator('#preview').evaluate('(e) => e.scrollWidth <= e.clientWidth+1')
            assert page.locator('#preview h1').is_visible()
    assert len(compositions) == len(titles) == len(orders) == PILOT_COUNT, (len(compositions), len(titles), len(orders))
    page.locator('#template').select_option(options[0])
    title = page.get_by_label('Título principal', exact=True)
    title.fill('<script>literal</script>'); title.blur()
    assert page.locator('#preview h1').text_content() == '<script>literal</script>'
    assert page.locator('#preview script').count() == 0
    page.locator('#undo').click(); assert page.locator('#preview h1').text_content() == 'Valentina & Mateo'
    page.locator('#redo').click(); assert page.locator('#preview h1').text_content() == '<script>literal</script>'
    # Searching and filtering never discard the current project or its history.
    page.locator('#templateSearch').fill('petalos')
    assert page.locator('#templateCount').inner_text().startswith('1 de 50')
    assert page.locator('#template option').evaluate_all('(opts) => opts.map(o => o.value)') == [options[0], 'petalos-de-seda']
    assert page.locator('#preview h1').text_content() == '<script>literal</script>'
    page.locator('#templateFamily').select_option('Lujo y elegancia')
    assert page.locator('#templateCount').inner_text().startswith('0 de 50')
    assert page.locator('#template').input_value() == options[0]
    page.locator('#undo').click()
    assert page.locator('#preview h1').text_content() == 'Valentina & Mateo'
    page.locator('#redo').click()
    assert page.locator('#preview h1').text_content() == '<script>literal</script>'
    page.locator('#templateClear').click()
    assert page.locator('#template option').count() == PILOT_COUNT
    page.locator('#templateFamily').select_option('Florales y románticas')
    assert page.locator('#templateCount').inner_text().startswith('1 de 50')
    page.locator('#template').select_option('petalos-de-seda')
    assert page.locator('#template option').count() == 1
    assert page.locator('#preview h1').text_content() == 'Sofía'
    page.locator('#templateClear').click()
    page.locator('#template').select_option(options[0])
    assert page.locator('#template option').count() == PILOT_COUNT
    # The current RGB editor commits a draft HEX explicitly, not on blur.
    color = page.get_by_label('Fondo HEX', exact=True)
    color.fill('#123456'); color.press('Enter')
    assert page.locator('#preview').evaluate('(e) => e.style.getPropertyValue("--bg")') == '#123456'
    page.locator('#blocks details').first.locator('summary').click()
    page.get_by_label('Título de sección', exact=True).first.fill('Lugar y fecha'); page.get_by_label('Título de sección', exact=True).first.blur()
    assert page.locator('.section h2').first.inner_text() == 'Lugar y fecha'
    page.get_by_role('button',name='↓ Datos del evento',exact=True).click()
    assert page.locator('.section').nth(1).get_attribute('data-type') == 'details'
    page.locator('#addType').select_option('text'); page.locator('#add').click(); assert page.locator('.section').count() == 9
    page.locator('#blocks details').last.locator('summary').click()
    page.get_by_role('button',name='Duplicar Un mensaje especial',exact=True).click(); assert page.locator('.section').count() == 10
    page.locator('#blocks details').last.locator('summary').click()
    page.get_by_role('button',name='Eliminar Un mensaje especial',exact=True).last.click(); assert page.locator('.section').count() == 9
    page.get_by_role('button',name='Confirmar (demo)').click(); assert 'no se guardó' in page.locator('#status').inner_text()
    page.locator('#reset').click(); assert page.locator('.section').count() == 8
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/n0cAAAAASUVORK5CYII=')
    photo = page.get_by_label('Foto de portada (opcional)', exact=True)
    photo.set_input_files({'name': 'fixture.png', 'mimeType': 'image/png', 'buffer': png})
    assert page.locator('.hero img').wait_for() is None
    assert page.locator('.hero img').get_attribute('src').startswith('data:image/png;base64,')
    page.locator('#theme').get_by_role('button', name='Quitar imagen').click()
    assert page.locator('.hero img').count() == 0
    photo.set_input_files({'name': 'fixture.svg', 'mimeType': 'image/svg+xml', 'buffer': b'<svg/>'})
    assert page.locator('.hero img').count() == 0
    page.locator('#status').get_by_text('JPG, PNG o WebP', exact=False).wait_for()
    with page.expect_download() as download_info:
        page.locator('#export').click()
    export = json.loads(download_info.value.path().read_text(encoding='utf-8'))
    assert export['schemaVersion'] == 1 and export['id'] == options[0] and len(export['blocks']) == 8
    page.set_viewport_size({'width': 320, 'height': 800}); page.locator('#mobile').click()
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth + 1')
    assert not errors and not external, (errors, external)
    browser.close()
print(f'OK: {PILOT_COUNT} distinct pilot compositions, {PILOT_COUNT * 2} preview checks, editing, reorder, duplicate/delete, undo/redo, image restrictions, JSON export, isolation and 320px viewport')
