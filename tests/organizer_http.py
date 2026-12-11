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
    (root/'state.json').write_text(json.dumps(state))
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
                    assert path.startswith('/organizer/') or path.startswith('/organizer-lab/')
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
                assert page.locator('#schedule').get_by_text('Recepción').is_visible()
                assert page.locator('#wishlist').get_by_text('Libro').is_visible()
                page.locator('#invitations select').select_option('confirmed'); page.locator('#invitations input').fill('2'); page.get_by_role('button',name='Guardar').click()
                page.get_by_text('Asistencia guardada.',exact=True).wait_for()
                assert page.locator('#metrics strong').all_text_contents()==['3','2','0','1']
                saved=json.loads((root/'state.json').read_text()); assert saved['version']==9007199254740994 and saved['confirmed']==2
                # A separate synthetic update makes the current UI stale; it must reload on 409 without overwriting.
                saved['version']+=1; (root/'state.json').write_text(json.dumps(saved))
                page.locator('#invitations select').select_option('declined'); page.get_by_role('button',name='Guardar').click()
                page.get_by_text('Los datos cambiaron. Se recargaron; revisá antes de guardar.',exact=True).wait_for()
                assert json.loads((root/'state.json').read_text())['confirmed']==2
                page.set_viewport_size({'width':320,'height':800}); assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
                # Revoke the synthetic digest and confirm the UI hides the private dashboard.
                (root/'session.digest').write_text(''); page.get_by_role('button',name='Actualizar datos').click()
                page.get_by_text('Acceso o servicio no disponible (404).',exact=True).wait_for(); assert page.locator('#content').is_hidden()
                assert not errors and not external,(errors,external)
                browser.close()
            print('OK: loopback organizer GET/RSVP, exact version, stale conflict, text safety, revocation and mobile layout')
        finally:
            server.terminate()
            try: server.wait(timeout=5)
            except subprocess.TimeoutExpired: server.kill(); server.wait(timeout=5)
