"""Object inspector integration: real Chromium, local Studio only."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT=Path(__file__).resolve().parents[1]
HTML=(ROOT/'studio/pilot.html').read_text(encoding='utf-8')
PILOTS=['petalos-de-seda','noir-dore','luna-de-cristal','pasaporte-al-si','blanco-editorial','postal-del-ayer','la-gran-funcion','orbita-de-colores','nivel-siguiente','luz-de-gracia','foro-horizonte','villa-limone','atelier-marfil']
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=browser.new_page(viewport={'width':1440,'height':900},reduced_motion='reduce')
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content(HTML)
    for pilot in PILOTS:
        page.select_option('#template',pilot)
        page.get_by_text('Objetos individuales · ilustración',exact=True).click()
        select=page.get_by_label('Objeto de ilustración',exact=True)
        ids=select.locator('option').evaluate_all('(nodes)=>nodes.map(n=>n.value)')
        assert ids and len(ids)==len(set(ids))
        select.select_option(ids[0])
        layer=page.locator('.invitation-plate [data-art-object="'+ids[0]+'"]')
        page.get_by_label('Posición X de ilustración',exact=True).fill('999')
        page.get_by_label('Posición X de ilustración',exact=True).blur()
        assert layer.evaluate("(e)=>e.style.transform.includes('100px')")
        page.get_by_label('Visibilidad de objeto de ilustración',exact=True).select_option('off')
        assert layer.evaluate("(e)=>e.style.display")=='none'
        page.click('#cardMode')
        assert layer.evaluate("(e)=>e.style.display")=='none'
        page.click('#undo')
        assert layer.evaluate("(e)=>e.style.display")!='none'
        page.get_by_role('button',name='Abrir invitación').click()
        page.get_by_label('Nivel de detalle',exact=True).select_option('minimal')
        assert page.locator('.invitation-plate').count()==0
        page.get_by_label('Nivel de detalle',exact=True).select_option('advanced')
        assert layer.count()==1
    page.select_option('#template','herbario-de-amor')
    assert page.locator('.botanical-atlas').count()==2
    assert not errors,errors
    browser.close()
print('PASS: eleven illustration inspectors, bounded transform, card parity, undo, density, botanical preservation')
