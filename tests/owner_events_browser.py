"""Chromium owner-event UI contract smoke with a synthetic fetch adapter, not PHP/SQL acceptance."""
from pathlib import Path
import os
from playwright.sync_api import sync_playwright

html=(Path(__file__).resolve().parents[1]/'studio/owner-events.html').read_text()
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=browser.new_page(viewport={'width':1100,'height':900})
    errors=[];requests=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.on('request',lambda r:requests.append(r.url))
    page.set_content(html)
    assert page.get_by_text('Esta pantalla necesita un contexto de laboratorio autorizado.').is_visible()
    page.close()
    page=browser.new_page(viewport={'width':1100,'height':900});page.set_default_timeout(5000)
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.on('request',lambda r:requests.append(r.url))
    page.evaluate("""()=>{window.rows=[];window.denied=false;window.calls=[];window.fetch=async(url,options={})=>{const method=options.method||'GET';calls.push([url,method]);if(denied)return new Response('',{status:404});if(method==='GET')return new Response(JSON.stringify({events:rows,eventCsrf:'synthetic'}));const f=Object.fromEntries(options.body);if(f.csrf!=='synthetic')throw Error('csrf');if(f.op==='create'){rows.push({id:'c'.repeat(32),slug:f.slug,title:f.title,version:'1',lifecycle:'DRAFT',visibility:'PRIVATE'});return new Response(JSON.stringify({result:'CREATED'}));}const row=rows[0];if(f.version!==row.version)return new Response('',{status:409});if(f.op==='update'){row.title=f.title;row.slug=f.slug;row.version=String(BigInt(row.version)+1n);return new Response(JSON.stringify({result:'UPDATED'}));}if(f.op==='archive'||f.op==='restore'){row.lifecycle=f.op==='archive'?'ARCHIVED':'DRAFT';row.version=String(BigInt(row.version)+1n);return new Response(JSON.stringify({result:f.op==='archive'?'ARCHIVED':'RESTORED'}));}throw Error('unexpected');};}""")
    page.set_content(html.replace('data-lab-path=""','data-lab-path="/owner-events-lab/'+'a'*32+'"'))
    page.get_by_text('Eventos actualizados.',exact=True).wait_for()
    assert page.get_by_text('Todavía no tenés eventos.').is_visible()
    page.get_by_label('Nombre del evento').fill('<script>literal</script>')
    page.get_by_label('Identificador de URL').fill('bad/path')
    page.get_by_role('button',name='Crear borrador').click()
    assert page.get_by_text('Revisá el nombre y el identificador.').is_visible()
    assert page.evaluate('calls.length')==1
    page.get_by_label('Identificador de URL').fill('mi-fiesta')
    page.get_by_role('button',name='Crear borrador').click()
    page.get_by_text('Borrador guardado.',exact=True).wait_for()
    assert page.get_by_role('heading',name='<script>literal</script>').is_visible()
    assert page.locator('#events script').count()==0
    page.get_by_label('Nombre del borrador').fill('Mi celebración')
    page.get_by_role('button',name='Guardar borrador').click()
    page.get_by_text('Borrador guardado.',exact=True).wait_for()
    assert page.get_by_role('heading',name='Mi celebración').is_visible()
    page.get_by_label('Nombre del borrador').fill('Sin guardar')
    page.get_by_role('searchbox',name='Buscar eventos').fill('NO-COINCIDE')
    assert page.locator('#no-matches').is_visible() and page.locator('#events .event').is_hidden()
    page.get_by_role('searchbox',name='Buscar eventos').fill('CELEBRACION')
    assert page.get_by_label('Nombre del borrador').input_value()=='Sin guardar'
    page.get_by_label('Estado del evento').select_option('ARCHIVED')
    assert page.locator('#events .event').is_hidden()
    page.get_by_role('button',name='Limpiar filtros').click()
    assert page.get_by_label('Nombre del borrador').input_value()=='Sin guardar'
    page.get_by_label('Nombre del borrador').fill('Mi celebración')
    page.evaluate("rows[0].version='9007199254740993'")
    page.get_by_role('button',name='Guardar borrador').click()
    page.get_by_text('Los datos cambiaron o se alcanzó un límite. Revisá los eventos actualizados.').wait_for()
    page.get_by_role('button',name='Archivar borrador').click()
    page.get_by_role('button',name='Cancelar',exact=True).click()
    assert page.evaluate("rows[0].lifecycle")=='DRAFT'
    page.get_by_role('button',name='Archivar borrador').click()
    page.get_by_role('button',name='Confirmar archivo').click()
    page.get_by_text('Borrador archivado.',exact=True).wait_for()
    # Scope the status to the rendered event, not the filter option with the same label.
    assert page.locator('#events .event').get_by_text('Archivado',exact=True).is_visible()
    assert page.evaluate("rows[0].lifecycle")=='ARCHIVED'
    assert page.get_by_role('button',name='Guardar borrador').count()==0
    page.get_by_role('button',name='Recuperar borrador').click()
    page.get_by_role('button',name='Confirmar recuperación').click()
    page.get_by_text('Borrador recuperado.',exact=True).wait_for()
    assert page.get_by_role('button',name='Guardar borrador').is_visible()
    assert page.evaluate("rows[0].lifecycle")=='DRAFT'
    page.set_viewport_size({'width':320,'height':800})
    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth+1')
    page.evaluate('denied=true')
    page.get_by_role('button',name='Actualizar eventos').click()
    page.get_by_text('Acceso o servicio no disponible (404).').wait_for()
    assert page.locator('#content').is_hidden() and page.locator('#events').inner_text()==''
    assert not errors and not requests,(errors,requests)
    browser.close()
print('Owner events Chromium smoke passed: create, edit, conflict, archive, literal text, mobile and revocation')
