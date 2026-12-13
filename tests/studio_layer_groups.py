"""Verify saved groups, geometry locks, undo and card parity in the full Studio."""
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
        page.evaluate("()=>document.getElementById('canvasLayers').open=true")
        rows=page.locator("#layersList input")
        rows.nth(0).check()
        rows.nth(1).check()
        page.click("#layersGroup")
        assert page.evaluate("()=>state.layerGroups[state.style][0].ids.length")==2
        page.get_by_label("Nombre de group-1",exact=True).fill("Rosas y luz")
        page.get_by_role("button",name="Renombrar group-1",exact=True).click()
        assert page.evaluate("()=>state.layerGroups[state.style][0].name")=="Rosas y luz"
        assert page.get_by_role("button",name="Renombrar group-1",exact=True).is_disabled()
        page.get_by_label("Nombre de group-1",exact=True).fill("Grupo 1")
        page.get_by_role("button",name="Renombrar group-1",exact=True).click()
        assert page.evaluate("()=>state.layerGroups[state.style][0].name")=="Grupo 1"

        page.click("#layersClear")
        page.get_by_role("button",name="Seleccionar Grupo 1",exact=True).click()
        assert page.evaluate("()=>canvasLayerSelection.size")==2
        if rows.count() >= 3:
            rows.nth(2).check()
            page.get_by_role("button",name="Añadir selección a Grupo 1",exact=True).click()
            assert page.evaluate("()=>state.layerGroups[state.style][0].ids.length")==3
            page.click("#undo")
            assert page.evaluate("()=>state.layerGroups[state.style][0].ids.length")==2
            page.click("#redo")
            page.click("#layersClear")
            rows.nth(2).check()
            page.get_by_role("button",name="Quitar selección de Grupo 1",exact=True).click()
            assert page.evaluate("()=>state.layerGroups[state.style][0].ids.length")==2
            page.click("#layersClear")
            page.get_by_role("button",name="Seleccionar Grupo 1",exact=True).click()
        page.click("#layersLock")
        assert page.evaluate("()=>state.layerLocks[state.style].length")==2
        assert page.evaluate("()=>canvasLayerSelection.size")==0
        assert rows.nth(0).is_disabled() and rows.nth(1).is_disabled()
        page.click("#undo")
        assert page.evaluate("()=>(state.layerLocks[state.style]||[]).length")==0
        page.click("#redo")
        assert rows.nth(0).is_disabled()
        page.click("#cardMode")
        assert rows.nth(0).is_disabled()
        page.click("#layersUnlock")
        page.get_by_role("button",name="Seleccionar Grupo 1",exact=True).click()
        assert page.evaluate("()=>canvasLayerSelection.size")==2
        page.get_by_role("button",name="Desagrupar Grupo 1",exact=True).click()
        assert page.evaluate("()=>state.layerGroups[state.style].length")==0
        page.click("#botanicalCanvasMode")
    assert len(ids)==PILOT_COUNT and not errors,errors
    browser.close()
print("PASS: group membership, locks, history and card parity in all current pilots")
