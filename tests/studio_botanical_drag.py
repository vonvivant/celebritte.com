"""Botanical canvas drag: browser-level interaction regression, isolated local route."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright
HTML=(Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text(encoding="utf-8")
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH","/usr/bin/chromium"),args=["--no-sandbox"])
    page=browser.new_page(viewport={"width":1440,"height":900},reduced_motion="reduce")
    url="http://studio.test/pilot.html"
    page.route(url,lambda r:r.fulfill(status=200,content_type="text/html",body=HTML))
    errors=[]
    page.on("pageerror",lambda e:errors.append(str(e)))
    page.goto(url)
    page.select_option("#template","herbario-de-amor")
    page.get_by_label("Nivel de detalle",exact=True).select_option("advanced")
    page.click("#botanicalCanvasMode")
    assert page.locator("#botanicalCanvasMode").get_attribute("aria-pressed")=="true"
    for side in ("left","right"):
        group=page.locator(f'#preview [data-object-id="{side}-leaf-0"]')
        # Dispatch a real pointer gesture on a painted leaf. Scroll the target into view first.
        leaf=group.locator("path[fill]").nth(1)
        leaf.scroll_into_view_if_needed()
        xy=leaf.evaluate("""e=>{const b=e.getBBox(),m=e.getScreenCTM(),p=new DOMPoint(b.x+b.width/2,b.y+b.height/2).matrixTransform(m);return {x:p.x,y:p.y}}""")
        before=group.get_attribute("transform")
        page.mouse.move(xy["x"],xy["y"])
        page.mouse.down()
        page.mouse.move(xy["x"]+(12 if side=="left" else -12),xy["y"]+8,steps=5)
        page.mouse.up()
        after=group.get_attribute("transform")
        assert after!=before,(side,before,after)
        page.click("#undo")
        assert group.get_attribute("transform")==before
        page.click("#redo")
        assert group.get_attribute("transform")==after
    page.click("#cardMode")
    assert page.locator('#preview [data-object-id="right-leaf-0"]').get_attribute("transform")==after
    page.click("#botanicalCanvasMode")
    assert page.locator(".botanical-selection").count()==0
    page.get_by_label("Nivel de detalle",exact=True).select_option("minimal")
    assert page.locator("#botanicalCanvasMode").is_disabled()
    assert not errors,errors
    browser.close()
print("PASS: botanical pointer drag, mirrored coordinate conversion, undo/redo, card parity")
