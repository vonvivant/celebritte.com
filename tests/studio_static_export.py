"""Offline HTML regression on the exact Studio with real browser DOM; no network needed."""
from pathlib import Path
import os
from playwright.sync_api import sync_playwright, expect

html=(Path(__file__).resolve().parents[1]/'studio/pilot.html').read_text(encoding='utf-8')
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=browser.new_page()
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content(html)
    ids=page.locator('#template option').evaluate_all('(nodes)=>nodes.map(n=>n.value)')
    assert len(ids)>=25
    for id_ in ids:
        page.select_option('#template',id_)
        page.get_by_label('Nivel de detalle',exact=True).select_option('advanced')
        for card in (False,True):
            raw=page.evaluate("""async card=>{
                showCard=card;botanicalCanvasMode=true;render();
                const first=canvasVisibleObjects()[0];if(first){for(const o of canvasVisibleObjects().filter(o=>o.group.ownerSVGElement===first.group.ownerSVGElement).slice(0,2))canvasLayerSelection.add(o.id);updateCanvasNudge();}
                const before=JSON.stringify(state),rev=projectRevision;
                const blob=staticExportDocument(by('preview'),document.querySelector('head > style').textContent,card?'card':'site');
                if(JSON.stringify(state)!==before||projectRevision!==rev)throw Error('mutated');
                return await blob.text();
            }""",card)
            result=page.evaluate("""raw=>{const d=new DOMParser().parseFromString(raw,'text/html');return {
                title:d.querySelector('h1').textContent,
                blocked:d.querySelectorAll('script,button,input,form,iframe,object,embed,a,link,[data-art-object],[data-object-id],.canvas-layer-outline,.plate-selection,.botanical-selection,.canvas-magnetic-guides,.canvas-group-handles,.canvas-group-handle').length,
                photos:[...d.images].every(i=>i.getAttribute('src').startsWith('data:image/')),
                csp:d.querySelector('meta[http-equiv="Content-Security-Policy"]').content,
                motion:d.querySelector('article').classList.contains('motion-off')
            }}""",raw)
            assert result['title'] and result['blocked']==0 and result['photos'] and result['motion']
            assert "script-src 'none'" in result['csp'] and "connect-src 'none'" in result['csp']
    page.evaluate("()=>{change(s=>s.title='<img src=x onerror=alert(1)>');showCard=true;render()}")
    raw=page.evaluate("async()=>await staticExportDocument(by('preview'),document.querySelector('head > style').textContent,'card').text()")
    assert page.evaluate("raw=>new DOMParser().parseFromString(raw,'text/html').querySelector('h1').textContent",raw)=='<img src=x onerror=alert(1)>'
    assert not errors,errors
    browser.close()
print('Offline HTML: all current templates, card/site, literal text and editor exclusion')
