"""Direct plate editing: browser regression across all catalogued pilots."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright
from catalog_fixture import PLATE_COUNT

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
    count=0
    for id_ in ids:
        page.select_option("#template",id_)
        if id_=="herbario-de-amor":
            continue
        page.get_by_label("Nivel de detalle",exact=True).select_option("advanced")
        page.click("#botanicalCanvasMode")
        assert page.locator("#botanicalCanvasMode").get_attribute("aria-pressed")=="true"
        selector=page.get_by_label("Objeto de ilustración",exact=True)
        obj=selector.locator("option").first.get_attribute("value")
        selector.select_option(obj)
        group=page.locator(f'#preview [data-art-object="{obj}"]')
        assert group.count()==1
        for kind in ("scale","rotate"):
            handle=page.locator(f'#preview [data-plate-handle="{kind}"]')
            assert handle.count()==1
            handle.scroll_into_view_if_needed()
            before=group.evaluate("e=>e.style.transform")
            box=handle.bounding_box()
            x,y=box["x"]+box["width"]/2,box["y"]+box["height"]/2
            page.mouse.move(x,y)
            page.mouse.down()
            page.mouse.move(x+12,y+8,steps=5)
            page.mouse.up()
            after=group.evaluate("e=>e.style.transform")
            assert after!=before,(id_,kind,before,after)
            page.click("#undo")
            assert group.evaluate("e=>e.style.transform")==before
            page.click("#redo")
            assert group.evaluate("e=>e.style.transform")==after
        page.click("#cardMode")
        assert group.evaluate("e=>e.style.transform")==after
        page.click("#botanicalCanvasMode")
        assert page.locator(".plate-selection").count()==0
        page.get_by_label("Nivel de detalle",exact=True).select_option("minimal")
        assert page.locator("#botanicalCanvasMode").is_disabled()
        count+=1
    assert count==PLATE_COUNT
    assert not errors,errors
    browser.close()
print(f"PASS: {PLATE_COUNT} plates, handles, undo/redo and card parity")
