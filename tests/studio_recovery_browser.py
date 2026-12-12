"""Full Studio recovery on a real local HTTP origin, including reload and undo."""
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from threading import Thread
from pathlib import Path
import os
from playwright.sync_api import sync_playwright, expect

source=(Path(__file__).resolve().parents[1]/'studio/pilot.html').read_bytes()
class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path!='/': self.send_error(404); return
        self.send_response(200);self.send_header('Content-Type','text/html; charset=utf-8');self.send_header('Content-Length',str(len(source)));self.end_headers();self.wfile.write(source)
    def log_message(self,*args): pass

with ThreadingHTTPServer(('127.0.0.1',0),Handler) as server:
    thread=Thread(target=server.serve_forever,daemon=True);thread.start()
    try:
        with sync_playwright() as p:
            browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
            page=browser.new_page()
            origin='http://127.0.0.1:'+str(server.server_port)
            external=[];errors=[]
            page.on('pageerror',lambda e:errors.append(str(e)))
            page.on('request',lambda r:external.append(r.url) if r.url.startswith(('http:','https:')) and not r.url.startswith(origin+'/') else None)
            page.goto(origin+'/')
            page.locator('#recoveryRestore').click();expect(page.locator('#recoveryStatus')).to_contain_text('No hay copia')
            page.locator('#template').select_option('marea-de-perlas')
            page.get_by_label('Título principal',exact=True).fill('Copia de laboratorio');page.get_by_label('Título principal',exact=True).blur()
            page.locator('#recoverySave').click();expect(page.locator('#recoveryStatus')).to_contain_text('Copia local guardada')
            page.reload()
            before=page.evaluate('JSON.stringify(state)')
            assert page.locator('#preview h1').inner_text()!='Copia de laboratorio'
            page.locator('#recoveryRestore').click();expect(page.locator('#recoveryStatus')).to_contain_text('Copia local recuperada')
            assert page.locator('#preview h1').inner_text()=='Copia de laboratorio'
            page.locator('#undo').click();assert page.evaluate('JSON.stringify(state)')==before
            page.locator('#redo').click();assert page.locator('#preview h1').inner_text()=='Copia de laboratorio'
            page.locator('#recoveryClear').click();expect(page.locator('#recoveryStatus')).to_contain_text('Copia local eliminada')
            assert page.locator('#preview h1').inner_text()=='Copia de laboratorio'
            page.locator('#recoveryRestore').click();expect(page.locator('#recoveryStatus')).to_contain_text('No hay copia')
            assert not external and not errors,(external,errors)
            browser.close()
    finally:
        server.shutdown();thread.join(timeout=5)
print('Studio real local IndexedDB recovery passed')
