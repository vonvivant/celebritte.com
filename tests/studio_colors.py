"""RGB picker and MRU browser checks. Run with Playwright and Chromium."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

HTML=(Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text(encoding="utf-8")
URL="http://studio.test/pilot.html"
KEY="celebritte.studio.colors.v1"
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH","/usr/bin/chromium"),args=["--no-sandbox"])
    page=browser.new_page(viewport={"width":1100,"height":850})
    page.route(URL,lambda route:route.fulfill(status=200,content_type="text/html",body=HTML))
    errors=[]
    page.on("pageerror",lambda e:errors.append(str(e)))
    page.goto(URL)
    assert page.evaluate("(k)=>localStorage.getItem(k)",KEY) is None
    box=page.locator(".rgb-field").first
    def apply_hex(value):
        box.get_by_label("Fondo HEX",exact=True).fill(value)
        box.get_by_role("button",name="Aplicar HEX").click()
    def history():
        return page.evaluate("(k)=>JSON.parse(localStorage.getItem(k)||'[]')",KEY)
    for n in range(31):
        apply_hex(f"#{n:06X}")
    assert history()==[f"#{n:06X}" for n in range(30,0,-1)]
    apply_hex("#00000a")
    assert history()[0]=="#00000A" and len(set(history()))==30
    before=history()
    apply_hex("#ZZZZZZ")
    assert history()==before
    for channel,value in zip("RGB",("53","77","60")):
        box.get_by_label("Fondo "+channel,exact=True).fill(value)
    box.get_by_role("button",name="Aplicar RGB").click()
    assert history()[0]=="#354D3C"
    assert page.locator("#preview").evaluate("e=>e.style.getPropertyValue('--bg')")=="#354D3C"
    page.locator(".rgb-field").nth(1).get_by_role("button",name="Aplicar #354D3C a Texto",exact=True).click()
    assert page.locator("#preview").evaluate("e=>e.style.getPropertyValue('--ink')")=="#354D3C"
    assert history().count("#354D3C")==1
    assert box.locator('input[type=range]').count()==0
    assert box.locator('.chromatic-wheel').count()==1
    assert box.locator('.chromatic-square').count()==1
    # Set value/saturation to full, then select the red hue at the top of the wheel.
    square=box.locator('.chromatic-square')
    r=square.bounding_box()
    square.click(position={'x':r['width']-1,'y':1})
    wheel=box.locator('.chromatic-wheel')
    r=wheel.bounding_box()
    wheel.click(position={'x':r['width']/2,'y':1})
    red=page.locator("#preview").evaluate("e=>e.style.getPropertyValue('--bg')")
    assert history()[0]==red
    assert int(red[1:3],16)>240 and int(red[3:5],16)<20 and int(red[5:7],16)<20,red
    # Keyboard equivalent: change hue and explicitly apply.
    wheel.press('ArrowRight')
    wheel.press('Enter')
    assert history()[0]==page.locator("#preview").evaluate("e=>e.style.getPropertyValue('--bg')")
    apply_hex("#354D3C")
    page.click("#undo")
    assert history()[0]=="#354D3C"
    page.reload()
    assert history()[0]=="#354D3C"
    assert page.locator(".rgb-field").first.locator(".recent-swatch").count()==30
    page.get_by_role("button",name="Borrar colores recientes").click()
    assert history()==[]
    assert page.locator(".recent-swatch").count()==0
    assert not errors,errors
    browser.close()
print("PASS: RGB/HEX, 30 unique MRU, cross-field reuse, reload and clear")
