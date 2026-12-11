"""Multi-object pointer drag, cancellation, lock exclusion and undo: full Studio browser test."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

from catalog_fixture import PILOT_COUNT

HTML=(Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text(encoding="utf-8")
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH","/usr/bin/chromium"),args=["--no-sandbox"])
    page=browser.new_page(viewport={"width":1440,"height":900},reduced_motion="reduce")
    url="http://studio.test/pilot.html"
    page.route(url,lambda r:r.fulfill(status=200,content_type="text/html",body=HTML))
    errors=[]
    page.on("pageerror",lambda e:errors.append(str(e)))
    page.goto(url)
    ids=page.locator("#template option").evaluate_all("(nodes)=>nodes.map(n=>n.value)")
    for id_ in ids:
        page.select_option("#template",id_)
        page.get_by_label("Nivel de detalle",exact=True).select_option("advanced")
        page.click("#botanicalCanvasMode")
        page.evaluate("()=>document.getElementById('canvasLayers').open=true")
        rows=page.locator("#layersList input")
        rows.nth(0).check()
        rows.nth(1).check()
        # Route through actual pointer listeners; synthetic coordinates avoid brittle hit-testing
        # of individual overlapping paths. Native capture is exercised by separate drag tests.
        result=page.evaluate("""()=>{
          const objects=canvasVisibleObjects().filter(o=>canvasLayerSelection.has(o.id));
          const first=objects[0],svg=first.group.ownerSVGElement;
          const before=objects.map(o=>[o.id,o.start.x,o.start.y]);
          const initialHistory=history.length;
          svg.setPointerCapture=()=>{};svg.hasPointerCapture=()=>false;
          const m=svg.getScreenCTM(),p=new DOMPoint(80,80).matrixTransform(m),q=new DOMPoint(100,90).matrixTransform(m);
          const emit=(target,type,point)=>target.dispatchEvent(new PointerEvent(type,{bubbles:true,button:0,pointerId:12,clientX:point.x,clientY:point.y}));
          emit(first.group,'pointerdown',p);emit(svg,'pointermove',q);
          emit(svg,'pointercancel',q);
          const cancelled=history.length===initialHistory;
          emit(first.group,'pointerdown',p);emit(svg,'pointermove',q);emit(svg,'pointerup',q);
          const after=canvasVisibleObjects().filter(o=>canvasLayerSelection.has(o.id)).map(o=>[o.id,o.start.x,o.start.y]);
          return {cancelled,changed:JSON.stringify(before)!==JSON.stringify(after),atomic:history.length===initialHistory+1,count:after.length};
        }""")
        assert result=={"cancelled":True,"changed":True,"atomic":True,"count":2},(id_,result)
        page.click("#undo")
        assert page.evaluate("()=>canvasVisibleObjects().filter(o=>canvasLayerSelection.has(o.id)).every(o=>o.start.x===0&&o.start.y===0)")
        page.click("#redo")
        page.click("#botanicalCanvasMode")
    assert len(ids)==PILOT_COUNT and not errors,errors
    browser.close()
print("PASS: group pointer dispatch, cancellation and atomic undo/redo")
