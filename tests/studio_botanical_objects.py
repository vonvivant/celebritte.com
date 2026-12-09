"""Individual botanical objects: shared state, bounded controls and MRU. Browser required."""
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
    page.get_by_text("Objetos individuales · Herbario",exact=True).click()
    selector=page.get_by_label("Objeto botánico",exact=True)
    assert selector.locator("option").count()==54
    selector.select_option("left-leaf-0")
    obj=page.locator('#preview [data-object-id="left-leaf-0"]')
    page.get_by_label("Desplazamiento X",exact=True).fill("12")
    page.get_by_label("Desplazamiento X",exact=True).blur()
    assert obj.get_attribute("transform").startswith("translate(60 265)")
    page.get_by_label("Opacidad del objeto (%)",exact=True).fill("50")
    page.get_by_label("Opacidad del objeto (%)",exact=True).blur()
    assert obj.get_attribute("opacity")=="0.5"
    box=page.locator(".rgb-field").filter(has=page.get_by_text("Color del objeto",exact=True))
    box.get_by_label("Color del objeto HEX",exact=True).fill("#123456")
    box.get_by_role("button",name="Aplicar HEX").click()
    assert obj.locator('path[fill="#123456"]').count()==8
    assert page.evaluate("JSON.parse(localStorage.getItem('celebritte.studio.colors.v1'))[0]")=="#123456"
    page.click("#cardMode")
    assert obj.locator('path[fill="#123456"]').count()==8
    page.get_by_label("Visibilidad del objeto",exact=True).select_option("off")
    assert obj.count()==0
    page.click("#undo")
    assert obj.count()==1
    page.get_by_text("Objetos individuales · Herbario",exact=True).click()
    page.get_by_role("button",name="Restablecer objeto",exact=True).click()
    assert obj.get_attribute("opacity")=="1"
    assert obj.locator('path[fill="#123456"]').count()==0
    assert not errors,errors
    browser.close()
print("PASS: individual botanical controls, RGB history, card parity and undo")
