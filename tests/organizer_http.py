#!/usr/bin/env python3
"""Loopback PHP and offline Chromium fetch bridge; no direct browser network, MariaDB, TLS or real sessions."""
import hashlib
import http.client
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import tempfile
import time
from playwright.sync_api import sync_playwright

ROOT=Path(__file__).resolve().parents[1]
FIXTURE=ROOT/'tests/fixtures/organizer_http_lab.php'
with tempfile.TemporaryDirectory() as directory:
    root=Path(directory)
    (root/'web').mkdir(mode=0o700)
    token=secrets.token_hex(32)
    (root/'session.digest').write_text(hashlib.sha256(token.encode()).hexdigest())
    for name in ('csrf.hex','quota.hex'):
        (root/name).write_text(secrets.token_hex(32))
    state={'id':'d'*32,'capacity':3,'confirmed':0,'status':'pending','version':9007199254740993}
    (root/'state.json').write_text(json.dumps([state]))
    content={'schedule':[{'id':'1'*32,'title':'Recepción','start':'2027-01-01T18:00:00Z','end':'2027-01-01T19:00:00Z','visibility':'private','version':1}], 'wishlist':[{'id':'2'*32,'title':'Libro','description':'Regalo de prueba','quantity':1,'priority':3,'status':'desired','visibility':'private','link':None,'version':1}], 'inbox':[{'id':'3'*32,'kind':'message','body':'<script>literal</script>','moderation':'pending','read':False,'archived':False,'createdAt':1,'version':1}]}
    (root/'content.json').write_text(json.dumps(content))
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]
    origin=f'http://127.0.0.1:{port}'
    env=dict(os.environ,CELEBRITTE_ORGANIZER_LAB=str(root)); env.pop('PHP_CLI_SERVER_WORKERS',None)
    with (root/'server.log').open('wb') as log:
        server=subprocess.Popen([os.environ.get('PHP_BIN','php'),'-d','expose_php=0','-d','output_buffering=0','-d','display_errors=0','-S',f'127.0.0.1:{port}','-t',str(root/'web'),str(FIXTURE)],env=env,stdout=log,stderr=log)
        try:
            for _ in range(50):
                assert server.poll() is None
                try:
                    with socket.create_connection(('127.0.0.1',port),timeout=.2): break
                except OSError: time.sleep(.1)
            else: raise RuntimeError('Server not ready')
            with sync_playwright() as p:
                browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
                page=browser.new_page(viewport={'width':1100,'height':900}); page.set_default_timeout(5000)
                errors=[]; external=[]
                page.on('pageerror',lambda e:errors.append(str(e)))
                page.on('request',lambda r:external.append(r.url))
                # Browser network is deliberately unused. HTTP goes to the local fixture via http.client.
                def exchange(path, method='GET', body=None):
                    assert path.startswith(('/organizer/','/organizer-lab/','/owner-events/','/owner-events-lab/'))
                    headers={'Host':f'127.0.0.1:{port}','Cookie':'__Host-celebritte_session='+token,'Sec-Fetch-Site':'same-origin'}
                    if method=='POST': headers.update({'Origin':origin,'Content-Type':'application/x-www-form-urlencoded'})
                    connection=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
                    try:
                        connection.request(method,path,body=body,headers=headers)
                        response=connection.getresponse(); payload=response.read().decode('utf-8')
                        return {'status':response.status,'body':payload,'headers':dict(response.getheaders())}
                    finally: connection.close()
                page.expose_function('labExchange',exchange)
                page.evaluate("""()=>{window.fetch=async(url,options={})=>{const result=await window.labExchange(url,options.method||'GET',options.body?.toString()||null);return new Response(result.body,{status:result.status,headers:result.headers});};}""")
                ui=exchange('/organizer-lab/'+'b'*32+'/'+'c'*32)
                assert ui['status']==200 and ui['headers']['Cache-Control']=='no-store'
                page.set_content(ui['body']); page.get_by_text('Datos actualizados.',exact=True).wait_for()
                assert page.locator('#metrics strong').all_text_contents()==['3','0','3','0']
                assert page.locator('#inbox').get_by_text('<script>literal</script>',exact=True).count()==1
                assert page.locator('#inbox script').count()==0
                page.get_by_role('searchbox',name='Buscar en mensajes').fill('NO-COINCIDE')
                assert page.locator('#inbox .organizer-record').filter(visible=True).count()==0
                page.locator('#inbox').get_by_role('button',name='Limpiar filtros').click()
                assert page.locator('#inbox').get_by_text('<script>literal</script>',exact=True).is_visible()
                page.locator('#invitations').get_by_label('Estado de asistencia').select_option('confirmed')
                assert page.locator('#invitations .invite').filter(visible=True).count()==0
                page.locator('#invitations').get_by_role('button',name='Limpiar filtros').click()
                assert page.locator('#invitations .invite').filter(visible=True).count()==1
                csv=exchange('/organizer/'+'b'*32+'/'+'c'*32+'/rsvp.csv')
                assert csv['status']==200 and csv['headers']['Cache-Control']=='no-store'
                assert csv['headers']['Content-Type']=='text/csv; charset=UTF-8'
                assert csv['body'].startswith('invitation_id,status,capacity,confirmed,declined,pending')
                assert page.get_by_role('link',name='Descargar asistencia (.csv)').get_attribute('href').endswith('/rsvp.csv')
                assert page.locator('#schedule').get_by_text('Recepción').is_visible()
                assert page.locator('#wishlist').get_by_text('Libro').is_visible()
                wishlist_csv=exchange('/organizer/'+'b'*32+'/'+'c'*32+'/wishlist.csv')
                assert wishlist_csv['status']==200 and wishlist_csv['headers']['Cache-Control']=='no-store'
                assert 'text:Libro' in wishlist_csv['body']
                assert page.get_by_role('link',name='Descargar regalos (.csv)').get_attribute('href').endswith('/wishlist.csv')
                page.locator('#invitations .invite select').select_option('confirmed'); page.locator('#invitations .invite input').fill('2'); page.get_by_role('button',name='Guardar',exact=True).click()
                page.get_by_text('Asistencia guardada.',exact=True).wait_for()
                assert page.locator('#metrics strong').all_text_contents()==['3','2','0','1']
                saved=json.loads((root/'state.json').read_text())[0]; assert saved['version']==9007199254740994 and saved['confirmed']==2
                # A separate synthetic update makes the current UI stale; it must reload on 409 without overwriting.
                saved['version']+=1; (root/'state.json').write_text(json.dumps([saved]))
                page.locator('#invitations .invite select').select_option('declined'); page.get_by_role('button',name='Guardar',exact=True).click()
                page.get_by_text('Los datos cambiaron. Se recargaron; revisá antes de guardar.',exact=True).wait_for()
                assert json.loads((root/'state.json').read_text())[0]['confirmed']==2
                # Persist private owner settings, reload and clear the goal without exposing guest data.
                page.get_by_label('Meta de personas').fill('5')
                page.get_by_label('Compartir deseos aprobados').select_option('1')
                page.get_by_role('button',name='Guardar preferencias').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert json.loads((root/'settings.json').read_text())=={'guestTarget':5,'shareWishes':True,'version':1}
                assert page.locator('#goal progress').get_attribute('value')=='4000'
                page.get_by_label('Meta de personas').fill('')
                page.get_by_role('button',name='Guardar preferencias').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert json.loads((root/'settings.json').read_text())=={'guestTarget':None,'shareWishes':True,'version':2}
                assert page.get_by_text('Sin meta definida',exact=True).is_visible()
                # Manual money goals: exact cents, no payment, immutable currency after save.
                page.get_by_label('Meta de recaudación (vacío: sin meta)').fill('1000,00')
                page.get_by_label('Importe declarado',exact=True).fill('250,25')
                page.get_by_label('Valor de referencia por unidad').fill('20,00')
                page.get_by_label('Cantidad de unidades').fill('10')
                page.get_by_label('Importe cubierto declarado').fill('300')
                page.get_by_role('button',name='Guardar metas monetarias').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                goals=json.loads((root/'money-goals.json').read_text())
                assert goals['version']=='1' and goals['fields']['fundDeclared']==25025
                assert page.get_by_label('Moneda de las metas').is_disabled()
                assert page.get_by_role('progressbar',name='Recaudación declarada').get_attribute('value')=='2502'
                assert page.get_by_role('progressbar',name='Referencia de tarjetas').get_attribute('value')=='10000'
                page.get_by_label('Importe declarado',exact=True).fill('500,00')
                page.get_by_role('button',name='Guardar metas monetarias').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert json.loads((root/'money-goals.json').read_text())['version']=='2'
                # Create a new pending invitation, edit capacity, then remove it without touching finalized RSVP.
                new=page.locator('#invitations .content-form').last
                new.get_by_label('Cupos invitación').fill('4');new.get_by_role('button',name='Crear invitación').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert page.locator('#metrics strong').all_text_contents()==['7','2','4','1']
                pending=page.locator('#invitations .content-form').filter(has=page.get_by_role('button',name='Eliminar invitación',exact=True))
                pending.get_by_label('Cupos invitación').fill('5');pending.get_by_role('button',name='Guardar invitación').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert page.locator('#metrics strong').all_text_contents()==['8','2','5','1']
                pending.get_by_role('button',name='Eliminar invitación').click();page.get_by_role('button',name='Confirmar eliminación invitación').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert page.locator('#metrics strong').all_text_contents()==['3','2','0','1']
                # Create/update/delete schedule and gift; moderate inbox through the same HTTP router.
                new=page.locator('#schedule .content-form').filter(has=page.get_by_role('button',name='Crear actividad',exact=True))
                assert new.count()==1  # The separate main-event timing editor is not an activity form.
                new.get_by_label('Título actividad').fill('Cena')
                new.get_by_text('Convertir horario local',exact=True).click()
                new.get_by_label('Zona horaria IANA',exact=True).fill('America/Argentina/Buenos_Aires')
                new.get_by_label('Inicio local',exact=True).fill('2027-01-01T16:00')
                new.get_by_label('Fin local',exact=True).fill('2027-01-01T17:00')
                new.get_by_role('button',name='Aplicar horario local a UTC').click()
                assert new.get_by_label('Inicio UTC (AAAA-MM-DDTHH:MM:SSZ)').input_value()=='2027-01-01T19:00:00Z'
                assert new.get_by_label('Fin UTC (AAAA-MM-DDTHH:MM:SSZ)').input_value()=='2027-01-01T20:00:00Z'
                assert len(json.loads((root/'content.json').read_text())['schedule'])==1
                new.get_by_label('Zona horaria IANA',exact=True).fill('America/New_York')
                new.get_by_label('Inicio local',exact=True).fill('2026-03-08T02:30')
                new.get_by_role('button',name='Aplicar horario local a UTC').click()
                assert new.get_by_text('Esa hora local no existe en la zona elegida.').is_visible()
                assert new.get_by_label('Inicio UTC (AAAA-MM-DDTHH:MM:SSZ)').input_value()=='2027-01-01T19:00:00Z'
                new.get_by_role('button',name='Crear actividad').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert len(json.loads((root/'content.json').read_text())['schedule'])==2
                first=page.locator('#schedule .content-form').filter(has=page.get_by_role('button',name='Guardar actividad',exact=True)).first
                first.get_by_label('Título actividad').fill('Bienvenida')
                first.get_by_role('button',name='Guardar actividad').click();page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert json.loads((root/'content.json').read_text())['schedule'][0]['title']=='Bienvenida'
                first=page.locator('#schedule .content-form').filter(has=page.get_by_role('button',name='Guardar actividad',exact=True)).first
                first.get_by_role('button',name='Eliminar actividad').click();first.get_by_role('button',name='Confirmar eliminación actividad').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for()
                assert len(json.loads((root/'content.json').read_text())['schedule'])==1
                new=page.locator('#wishlist .content-form').last;new.get_by_label('Título regalo').fill('Flores');new.get_by_role('button',name='Crear regalo').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert len(json.loads((root/'content.json').read_text())['wishlist'])==2
                first=page.locator('#wishlist .content-form').first;first.get_by_label('Estado regalo').select_option('received');first.get_by_role('button',name='Guardar regalo').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert any(x['status']=='received' for x in json.loads((root/'content.json').read_text())['wishlist'])
                first=page.locator('#wishlist .content-form').first;first.get_by_role('button',name='Eliminar regalo').click();first.get_by_role('button',name='Confirmar eliminación regalo').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert len(json.loads((root/'content.json').read_text())['wishlist'])==1
                page.locator('#inbox').get_by_label('Leído',exact=True).select_option('1');page.get_by_role('button',name='Guardar mensaje').click()
                page.get_by_text('Contenido guardado.',exact=True).wait_for();assert json.loads((root/'content.json').read_text())['inbox'][0]['read'] is True
                page.set_viewport_size({'width':320,'height':800}); assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
                # Real PHP router, separate browser document and synthetic sequential fixture.
                owner=browser.new_page(viewport={'width':320,'height':800});owner.set_default_timeout(5000)
                owner.on('pageerror',lambda e:errors.append(str(e)));owner.on('request',lambda r:external.append(r.url))
                owner.expose_function('labExchange',exchange)
                owner.evaluate("""()=>{window.fetch=async(url,options={})=>{const result=await window.labExchange(url,options.method||'GET',options.body?.toString()||null);return new Response(result.body,{status:result.status,headers:result.headers});};}""")
                ui=exchange('/owner-events-lab/'+'b'*32);assert ui['status']==200
                owner.set_content(ui['body']);owner.get_by_text('Eventos actualizados.',exact=True).wait_for()
                owner.get_by_label('Nombre del evento').fill('Fiesta privada');owner.get_by_label('Identificador de URL').fill('fiesta-privada')
                owner.get_by_role('button',name='Crear borrador').click();owner.get_by_text('Borrador guardado.',exact=True).wait_for()
                assert json.loads((root/'events.json').read_text())[0]['lifecycle']=='DRAFT'
                owner.get_by_role('button',name='Archivar borrador').click();owner.get_by_role('button',name='Confirmar archivo').click()
                owner.get_by_text('Borrador archivado.',exact=True).wait_for()
                assert json.loads((root/'events.json').read_text())[0]['lifecycle']=='ARCHIVED'
                assert owner.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
                owner.close()
                # Revoke the synthetic digest and confirm the UI clears the private dashboard DOM.
                (root/'session.digest').write_text(''); page.get_by_role('button',name='Actualizar datos').click()
                page.get_by_text('Acceso o servicio no disponible (404).',exact=True).wait_for(); assert page.locator('#content').is_hidden() and page.locator('#inbox').inner_text()==''
                assert not errors and not external,(errors,external)
                browser.close()
            print('OK: loopback organizer GET/RSVP, exact version, stale conflict, content CRUD/moderation, text safety, revocation and mobile layout')
        finally:
            server.terminate()
            try: server.wait(timeout=5)
            except subprocess.TimeoutExpired: server.kill(); server.wait(timeout=5)
