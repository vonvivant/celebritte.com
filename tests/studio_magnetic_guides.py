"""Magnetic guide integration. Browser execution required; pure math tested separately."""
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
    page.goto(url)
    ids=page.locator("#template option").evaluate_all("(nodes)=>nodes.map(n=>n.value)")
    for id_ in ids:
        page.select_option("#template",id_)
        page.get_by_label("Nivel de detalle",exact=True).select_option("advanced")
        assert page.locator("#canvasSnap").is_disabled()
        page.click("#botanicalCanvasMode")
        assert page.locator("#canvasSnap").is_enabled()
        # Exercise actual projection and draft functions with the rendered SVG.
        result=page.evaluate("""()=>{
          const plate=state.style!=='botanical';
          const svg=document.querySelector('#preview '+(plate?'.invitation-plate':'.botanical-atlas'));
          const group=svg.querySelector(plate?'[data-art-object]':'[data-object-id]');
          const a=captureAlignment(svg,group,plate);
          const start=plate?plateObjectValue(null):{...objectDefaults};
          const g={svg,kind:'move',alignment:a,start};
          // Deterministic candidate within three screen pixels.
          a.targets={x:[a.moving.x[0]+2/a.units.x],y:[a.moving.y[0]]};
          const draft=magneticDraft(g,{...start},false);
          const shown=svg.querySelectorAll('.canvas-magnetic-guides line').length;
          const free=magneticDraft(g,{...start},true);
          return {shown,cleared:!svg.querySelector('.canvas-magnetic-guides'),free:free.x===start.x,valid:Number.isFinite(draft.x)};
        }""")
        assert result=={"shown":2,"cleared":True,"free":True,"valid":True},(id_,result)
        page.click("#canvasSnap")
        assert page.locator("#canvasSnap").get_attribute("aria-pressed")=="false"
        page.click("#canvasSnap")
        page.click("#botanicalCanvasMode")
        assert page.locator(".canvas-magnetic-guides").count()==0
    browser.close()
print(f"PASS: {PILOT_COUNT} rendered styles, guide projection, free move and toggle")
