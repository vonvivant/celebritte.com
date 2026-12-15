"""Real-browser artwork/postcard acceptance, synthetic data only."""
import json
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[1]
SHELL = (ROOT / "studio/artwork-card.html").read_text(encoding="utf-8")
# Use a real local QR from the encoder via a PHP fixture, not a remote QR service.
import subprocess
qr = subprocess.check_output([os.environ.get("PHP_BIN", "php"), str(ROOT / "tests/fixtures/artwork_qr.php")], text=True).strip()
url = "https://celebritte.com/test-user/event"
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH", "/usr/bin/chromium"), args=["--no-sandbox"])
    page = browser.new_page(viewport={"width": 1280, "height": 900}, reduced_motion="reduce")
    external, errors = [], []
    page.on("request", lambda r: external.append(r.url) if r.url.startswith(("http:", "https:")) else None)
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.set_content(SHELL)
    projects = page.evaluate("""() => designs.map(d => {
      const p = fresh(d);
      return Object.fromEntries([...publishedKeys.map(k => [k,p[k]]),['art',{copies:[],overrides:{}}],['blocks',[]]]);
    })""")
    assert len(projects) == 50
    def load(project, print_mode=False, digital=None, physical='postcard'):
        payload = {"project": project, "url": url, "locale": "es"}
        if print_mode:
            payload["print"] = {"format": physical, "qr": qr}
        if digital is not None:
            payload['digital'] = digital
        encoded = json.dumps(payload, ensure_ascii=True).replace("<", "\\u003c").replace(">", "\\u003e").replace("&", "\\u0026")
        assert SHELL.count("__CELEBRITTE_ARTWORK_PAYLOAD__") == 1
        page.goto('about:blank')
        page.set_content(SHELL.replace("__CELEBRITTE_ARTWORK_PAYLOAD__", encoded))
        page.wait_for_function("document.querySelector('#status').hidden")
    for project in projects:
        for density in ("minimal", "intermediate", "advanced"):
            load({**project, "density": density})
            # innerText applies CSS text-transform; compare authored content, not typography.
            heading = page.locator(".invite-card h1")
            assert heading.text_content() == project["title"], (project["style"], density, heading.text_content())
            assert heading.is_visible()
            if project["style"] in ("noir", "vinyl", "crown"):
                assert heading.evaluate("(e)=>getComputedStyle(e).textTransform") == "uppercase"
            assert page.locator(".invite-card a.open-invite").get_attribute("href") == url
            assert page.locator(".invite-card button").count() == 0
            assert page.locator(".opening-art").count() == (0 if density == "minimal" else 1)
            assert page.locator(".invite-card").evaluate("(e)=>e.scrollWidth<=e.clientWidth+1")
    page.set_viewport_size({"width": 360, "height": 800})
    for project in projects:
        load(project)
        assert page.locator(".invite-card").evaluate("(e)=>e.scrollWidth<=e.clientWidth+1")
        assert page.locator(".invite-card h1").is_visible()
    page.set_viewport_size({"width": 1280, "height": 900})
    base = {**projects[0], "title": "Ana & Mateo", "intro": "Te esperamos", "date": "12 diciembre", "place": "Buenos Aires", "density": "minimal", "cardPhoto": "off"}
    # cardPhoto is present only inside optional media, not the public root.
    del base["cardPhoto"]
    load(base, True)
    page.wait_for_function("document.querySelector('.artwork-qr img').complete")
    page.wait_for_function("!document.querySelector('#print-action').disabled")
    assert page.locator(".artwork-qr img").get_attribute("src") == qr
    dims = page.locator("#preview").evaluate("(e)=>[e.getBoundingClientRect().width,e.getBoundingClientRect().height]")
    assert abs(dims[0] - 100 * 96 / 25.4) < 1 and abs(dims[1] - 150 * 96 / 25.4) < 1
    page.emulate_media(media="print")
    assert page.locator("#preview").is_visible()
    page.emulate_media(media="screen")
    load({**base, "intro": ("Línea larga de invitación. " * 45)[:1200]}, True)
    page.wait_for_function("document.querySelector('.artwork-qr img').complete")
    assert page.locator("#print-action").is_disabled()
    page.emulate_media(media="print")
    assert not page.locator("#preview").is_visible()
    assert page.locator("#print-fit").is_visible()
    page.emulate_media(media="screen")
    for physical, w, h in (('landscape', 90, 50), ('portrait', 50, 90)):
        load({**base, 'title': 'Ana', 'intro': 'Te esperamos', 'date': '12/12', 'place': 'BA', 'kicker': 'Fiesta'}, True, physical=physical)
        page.wait_for_function("document.querySelector('.artwork-qr img').complete")
        page.wait_for_function("!document.querySelector('#print-action').disabled")
        dims = page.locator('#preview').evaluate("(e)=>[e.getBoundingClientRect().width,e.getBoundingClientRect().height]")
        assert abs(dims[0]-w*96/25.4)<1 and abs(dims[1]-h*96/25.4)<1
        qr_width = page.locator('.artwork-qr img').evaluate("(e)=>e.getBoundingClientRect().width")
        assert abs(qr_width-20*96/25.4)<1
        load({**base, 'intro': 'Texto largo '*100}, True, physical=physical)
        page.wait_for_function("document.querySelector('.artwork-qr img').complete")
        assert page.locator('#print-action').is_disabled()
    for width in (1280, 360):
        page.set_viewport_size({'width': width, 'height': 900})
        for preset, ratio in (('portrait', 9/16), ('square', 1)):
            load(base, digital=preset)
            page.wait_for_function("!document.querySelector('#print-action').disabled")
            dims = page.locator('#preview').evaluate("(e)=>[e.getBoundingClientRect().width,e.getBoundingClientRect().height]")
            assert abs(dims[0]/dims[1]-ratio)<.01
            assert page.locator('.artwork-digital-label').is_visible()
            assert page.locator('.invite-card h1').is_visible()
            assert page.locator('#print-action').inner_text()=='Guardar PDF'
    load({**base, "intro": ("Línea larga de invitación. " * 45)[:1200]}, digital='square')
    assert page.locator('#print-action').is_disabled()
    assert not page.locator('.invite-card h1').is_visible()
    page.emulate_media(media="print")
    assert not page.locator("#preview").is_visible()
    page.emulate_media(media="screen")
    assert not external and not errors, (external, errors)
    browser.close()
print("Artwork: 150 variants, physical postcard dimensions and overflow guard")
