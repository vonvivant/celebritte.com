"""Layer selection and atomic multi-object nudges in all catalogued pilots."""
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
        page.locator("#canvasLayers summary").click()
        rows=page.locator("#layersList input")
        assert rows.count()>1
        if id_=="herbario-de-amor":
            page.locator('[data-layer-id="left-leaf-0"]').check()
            page.locator('[data-layer-id="right-leaf-0"]').check()
        else:
            rows.nth(0).check()
            rows.nth(1).check()
        snapshot=lambda:page.evaluate("()=>canvasVisibleObjects().filter(o=>canvasLayerSelection.has(o.id)).map(o=>[o.id,o.start.x,o.start.y,o.mirrored])")
        before=snapshot()
        assert len(before)==2
        page.get_by_role("button",name="Mover a la derecha",exact=True).click()
        after=snapshot()
        assert all(a[1]==b[1]+(-1 if b[3] else 1) for a,b in zip(after,before)),(id_,before,after)
        page.click("#undo")
        assert snapshot()==before
        page.click("#redo")
        assert snapshot()==after
        page.click("#cardMode")
        assert snapshot()==after
        page.click("#layersClear")
        assert snapshot()==[]
        assert page.locator(".canvas-layer-outline").count()==0
        page.click("#botanicalCanvasMode")
        assert page.locator("#canvasLayers").is_hidden()
        # Close the details panel for the next template.
        page.evaluate("()=>document.getElementById('canvasLayers').open=false")
    assert len(ids)==PILOT_COUNT and not errors,errors
    browser.close()
print("PASS: multi-selection, shared bounded translation, undo/redo and card parity")
