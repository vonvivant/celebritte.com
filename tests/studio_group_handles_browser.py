"""Full Studio group handles regression; synthetic dispatch tests real DOM and handlers."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright
from catalog_fixture import PILOT_COUNT

html=(Path(__file__).resolve().parents[1]/'studio/pilot.html').read_text(encoding='utf-8')
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=b.new_page(viewport={'width':1440,'height':900},reduced_motion='reduce')
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content(html)
    ids=page.locator('#template option').evaluate_all('(nodes)=>nodes.map(n=>n.value)')
    assert len(ids)==PILOT_COUNT
    for id_ in ids:
        page.select_option('#template',id_)
        page.get_by_label('Nivel de detalle',exact=True).select_option('advanced')
        page.click('#botanicalCanvasMode')
        result=page.evaluate("""()=>{
          const first=canvasVisibleObjects().find(o=>!o.locked),svg=first.group.ownerSVGElement;
          for(const o of canvasVisibleObjects().filter(o=>!o.locked&&o.group.ownerSVGElement===svg).slice(0,2))canvasLayerSelection.add(o.id);
          updateCanvasNudge();
          const selected=()=>canvasVisibleObjects().filter(o=>canvasLayerSelection.has(o.id));
          const snapshot=()=>JSON.stringify(selected().map(o=>[o.id,o.start]));
          const gesture=(kind,factor,cancel)=>{const g=groupGeometry(),svg=g.objects[0].group.ownerSVGElement,handle=svg.querySelector('[data-group-handle='+kind+']');if(!handle)throw Error('missing handle');
            svg.setPointerCapture=()=>{};svg.hasPointerCapture=()=>false;
            const pivot={x:g.objects.reduce((s,o)=>s+o.x,0)/g.objects.length,y:g.objects.reduce((s,o)=>s+o.y,0)/g.objects.length};
            const m=svg.getScreenCTM(),p=new DOMPoint(pivot.x+200,pivot.y).matrixTransform(m),q=new DOMPoint(pivot.x+(kind==='scale'?200*factor:200*Math.cos(factor)),pivot.y+(kind==='rotate'?200*Math.sin(factor):0)).matrixTransform(m);
            const emit=(t,k,pt)=>t.dispatchEvent(new PointerEvent(k,{bubbles:true,button:0,pointerId:41,clientX:pt.x,clientY:pt.y,shiftKey:kind==='rotate'}));
            emit(handle,'pointerdown',p);emit(svg,'pointermove',q);emit(svg,cancel?'pointercancel':'pointerup',q);
          };
          const before=snapshot(),hist=history.length;
          gesture('scale',1.15,true);const cancelled=before===snapshot()&&history.length===hist;
          gesture('scale',9,false);const rejected=before===snapshot()&&history.length===hist;
          gesture('scale',1.15,false);const scaled=selected().every(o=>o.start.scale===115)&&history.length===hist+1;
          const scaledState=snapshot();by('undo').click();const undone=before===snapshot();by('redo').click();const redone=scaledState===snapshot();
          gesture('rotate',Math.PI/12,false);const rotated=selected().every(o=>o.start.rotation===15)&&history.length===hist+2;
          return {cancelled,rejected,scaled,undone,redone,rotated};
        }""")
        assert all(result.values()),(id_,result)
    assert not errors,errors
    b.close()
print('Group handles: all pilot selections, scale/rotate, cancel, limits, undo/redo')
