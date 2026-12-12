"""Two pages, one real HTTP origin: recovery, transactional conflict and manual-slot isolation."""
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
            context=browser.new_context()
            a,b=context.new_page(),context.new_page()
            origin='http://127.0.0.1:'+str(server.server_port)
            for page in (a,b): page.goto(origin+'/')
            a.locator('#recoverySave').click()
            expect(a.locator('#recoveryStatus')).to_contain_text('Copia local guardada')
            manual=a.evaluate("recoveryAccess('read')")
            a.locator('#autoToggle').click()
            expect(a.locator('#autoStatus')).to_have_text('Autoguardado confirmado.',timeout=10000)
            b.locator('#autoToggle').click()
            expect(b.locator('#autoStatus')).to_contain_text('Ya existe una copia')
            b.locator('#autoRestore').click()
            expect(b.locator('#autoStatus')).to_contain_text('Copia automática recuperada')
            # Disable the debounce during deliberate contention by invoking the actual
            # controller in a controlled order, not by assuming wall-clock scheduling.
            b.evaluate("async()=>{await autoAction('toggle');if(autoTimer!==null){clearTimeout(autoTimer);autoTimer=null;}}")
            a.evaluate("async()=>{change(s=>s.title='Primera edición');await autoFlush()}")
            b.evaluate("async()=>{change(s=>s.title='Segunda edición');await autoFlush()}")
            expect(b.locator('#autoStatus')).to_contain_text('Otra pestaña')
            assert not b.evaluate('autoEnabled')
            assert a.evaluate("async()=>JSON.parse((await autoAccess('read')).raw).title")=='Primera edición'
            assert a.evaluate("recoveryAccess('read')")==manual
            a.locator('#autoToggle').click()
            a.reload()
            assert not a.evaluate('autoEnabled')
            a.locator('#autoRestore').click()
            expect(a.locator('#autoStatus')).to_contain_text('Copia automática recuperada')
            assert a.locator('#preview h1').inner_text()=='Primera edición'
            a.locator('#autoClear').click()
            expect(a.locator('#autoStatus')).to_contain_text('Copia automática eliminada')
            assert a.evaluate("async()=> (await autoAccess('read')).raw") is None
            assert a.evaluate("recoveryAccess('read')")==manual
            browser.close()
    finally:
        server.shutdown();thread.join(timeout=5)
print('Studio autosave real IndexedDB contention passed')
