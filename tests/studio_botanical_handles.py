"""Browser integration for direct scale/rotation handles; requires Chromium + Playwright."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

HTML=(Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text(encoding="utf-8")
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH","/usr/bin/chromium"),args=["--no-sandbox"])
    page=browser.new_page(viewport={"width":1440,"height":900},reduced_motion="reduce")
    url="http://studio.test/pilot.html"
    page.route(url,lambda r:r.fulfill(status=200,content_type="text/html",body=HTML))
    page.goto(url)
    page.select_option("#template","herbario-de-amor")
    page.get_by_label("Nivel de detalle",exact=True).select_option("advanced")
    page.click("#botanicalCanvasMode")
    # A central flower gives both handles room inside the artboard.
    page.get_by_label("Objeto botánico",exact=True).select_option("left-flower-1")
    group=page.locator('#preview [data-object-id="left-flower-1"]')
    for kind in ("scale","rotate"):
        handle=group.locator(f'[data-botanical-handle="{kind}"]')
        assert handle.count()==1
        handle.scroll_into_view_if_needed()
        before=group.get_attribute("transform")
        box=handle.bounding_box()
        x,y=box["x"]+box["width"]/2,box["y"]+box["height"]/2
        page.mouse.move(x,y)
        page.mouse.down()
        page.mouse.move(x+12,y+8,steps=5)
        page.mouse.up()
        after=group.get_attribute("transform")
        assert after!=before,(kind,before,after)
        page.click("#undo")
        assert group.get_attribute("transform")==before
        page.click("#redo")
        assert group.get_attribute("transform")==after
    page.click("#botanicalCanvasMode")
    assert page.locator(".botanical-handle").count()==0
    browser.close()
print("PASS: direct transformation handles and undo/redo")
