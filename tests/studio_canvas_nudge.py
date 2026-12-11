"""Selection without movement and accessible nudge controls all catalogued pilots."""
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
        assert page.locator("#canvasNudge").is_hidden()
        page.click("#botanicalCanvasMode")
        assert page.locator("#canvasNudge").is_visible()
        before=page.evaluate("()=>selectedCanvasObject().start.x")
        page.get_by_role("button",name="Mover a la derecha",exact=True).click()
        assert page.evaluate("()=>selectedCanvasObject().start.x")==before+1
        page.get_by_role("button",name="Mover a la derecha",exact=True).press("Shift+ArrowRight")
        assert page.evaluate("()=>selectedCanvasObject().start.x")==before+11
        page.click("#undo")
        assert page.evaluate("()=>selectedCanvasObject().start.x")==before+1
        page.click("#cardMode")
        assert page.evaluate("()=>selectedCanvasObject().start.x")==before+1
        page.click("#botanicalCanvasMode")
        assert page.locator("#canvasNudge").is_hidden()
    assert len(ids)==PILOT_COUNT and not errors,errors
    browser.close()
print("PASS: nudge controls, keyboard, undo and card parity in twelve pilots")
