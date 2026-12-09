"""Herbario shared artwork, color editor and density; run with Chromium/Playwright."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

HTML=(Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text(encoding="utf-8")
URL="http://studio.test/pilot.html"
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH","/usr/bin/chromium"),args=["--no-sandbox"])
    for width in (390,1440):
        for reduced in ("reduce","no-preference"):
            page=browser.new_page(viewport={"width":width,"height":900},reduced_motion=reduced)
            page.route(URL,lambda r:r.fulfill(status=200,content_type="text/html",body=HTML))
            errors=[]
            page.on("pageerror",lambda e:errors.append(str(e)))
            page.goto(URL)
            page.select_option("#template","herbario-de-amor")
            def count(selector): return page.locator("#preview "+selector).count()
            def density(level): page.get_by_label("Nivel de detalle",exact=True).select_option(level)
            for level,n in (("minimal",0),("intermediate",6),("advanced",14)):
                density(level)
                assert count(".atlas-leaves")==n
                page.click("#cardMode")
                assert count(".atlas-leaves")==n
                page.get_by_role("button",name="Abrir invitación").click()
                assert count(".atlas-leaves")==n
            box=page.locator(".rgb-field").filter(has=page.get_by_text("Color del follaje",exact=True))
            box.get_by_label("Color del follaje HEX",exact=True).fill("#123456")
            box.get_by_role("button",name="Aplicar HEX").click()
            assert count('.atlas-leaves path[fill="#123456"]')==112
            assert page.evaluate("JSON.parse(localStorage.getItem('celebritte.studio.colors.v1'))[0]")=="#123456"
            page.click("#cardMode")
            assert count('.atlas-leaves path[fill="#123456"]')==112
            page.get_by_label("Follaje",exact=True).select_option("off")
            assert count(".atlas-leaves")==0
            page.click("#undo")
            assert count(".atlas-leaves")==14
            page.get_by_label("Ilustración de portada",exact=True).select_option("off")
            assert count(".botanical-atlas")==0
            page.click("#undo")
            assert count(".botanical-atlas")==2
            page.get_by_label("Animaciones",exact=True).select_option("off")
            assert page.locator("#preview .atlas-unfurl").first.evaluate("(e)=>getComputedStyle(e).animationName")=="none"
            assert page.locator("#preview").evaluate("(e)=>e.scrollWidth<=e.clientWidth+1")
            assert not errors,errors
            page.close()
    browser.close()
print("PASS: botanical layers, density, card parity, color history, undo and motion")
