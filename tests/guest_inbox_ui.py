"""Isolated real Chromium test of exact inbox functions/fieldset, with simulated API."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1]
client=(root/'studio/guest-client.js').read_text(encoding='utf-8')
source=client[client.index('// Inbox is a separate authorized'):client.index('function status(message)')]
html=(root/'studio/guest-view.html').read_text(encoding='utf-8');start=html.index('<fieldset id="inbox-panel"');fieldset=html[start:html.index('</fieldset>',start)+len('</fieldset>')]
fixture=r'''
const by=id=>document.getElementById(id),el=(tag,text)=>{const node=document.createElement(tag);if(text!==undefined)node.textContent=text;return node;},endpoint='/fixture';
let state={},showCard=false,busy=false,epoch=0;
const fake={calls:[],canSend:true,postStatus:503,getStatus:200,deferred:false,release:null};
function projectRecord(o,keys){if(!o||typeof o!=='object'||Array.isArray(o)||Object.keys(o).length!==keys.length||Object.keys(o).some(k=>!keys.includes(k)))throw Error('invalid');}
function status(s){by('status').textContent=s;}function controls(){inboxControls();}function clearRsvp(){}
function clearView(){clearInbox();state=null;by('preview').hidden=true;}
async function read(ticket){if(ticket===epoch)status('Acceso no disponible.');}
async function request(suffix,options={}){
 const method=options.method||'GET';fake.calls.push({suffix,method,body:options.body?JSON.parse(options.body):null,headers:options.headers});
 if(method==='POST')return fake.postStatus===200?Response.json({result:'ALREADY_SUBMITTED'}):new Response('',{status:fake.postStatus});
 if(fake.deferred)await new Promise(resolve=>fake.release=resolve);
 if(fake.getStatus!==200)return new Response('',{status:fake.getStatus});
 const page=suffix.includes('/page/')?Number(suffix.split('/').pop()):0;
 return Response.json({canSend:fake.canSend,wishes:[{body:'<script>literal</scr'+'ipt>',createdAt:1800000000}],page,hasMore:page<9,csrf:fake.canSend?'1600.'+'a'.repeat(64):null});
}
'''
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--single-process']);page=browser.new_page(viewport={'width':320,'height':800});page.set_default_timeout(5000)
    errors=[];page.on('pageerror',lambda e:errors.append(str(e)));page.on('dialog',lambda d:d.accept())
    page.set_content('<style>[hidden]{display:none!important}fieldset{min-width:0}textarea,select{display:block;max-width:100%}</style><p id="status"></p><div id="preview"><button class="guest-inbox-trigger">Consultar mensajes</button></div>'+fieldset+'<script>'+fixture+source+"by('inbox-send').onclick=()=>inboxAction('send',inbox.page);by('inbox-prev').onclick=()=>inboxAction('read',inbox.page-1);by('inbox-next').onclick=()=>inboxAction('read',inbox.page+1);by('inbox-close').onclick=()=>clearInbox(true);by('inbox-discard').onclick=discardInbox;document.querySelector('.guest-inbox-trigger').onclick=()=>inboxAction();controls();</script>")
    trigger=page.get_by_role('button',name='Consultar mensajes');panel=page.locator('#inbox-panel');body=page.locator('#inbox-body');send=page.locator('#inbox-send')
    trigger.click();panel.wait_for();assert page.locator('#wish-list').inner_text()=='<script>literal</script>' and page.locator('#wish-list script').count()==0
    page.locator('#inbox-next').click();page.get_by_text('Página 2',exact=True).wait_for();assert page.evaluate('inbox.page')==1
    page.locator('#inbox-prev').click();page.get_by_text('Página 1',exact=True).wait_for()
    body.fill('🎉'*1001);send.click();page.get_by_text('Escribí un texto de hasta 4000 bytes.').wait_for();assert page.evaluate("fake.calls.filter(x=>x.method==='POST').length")==0
    body.fill('¡Felicidades!');page.locator('#inbox-kind').select_option('wish');send.click();page.get_by_text('No se pudo confirmar la operación. Consultá el estado o reintentá el mismo envío.').wait_for();assert body.is_disabled() and send.inner_text()=='Reintentar el mismo envío'
    first=page.evaluate("fake.calls.find(x=>x.method==='POST').body");assert len(first['requestId'])==32 and first['body']=='¡Felicidades!'
    assert page.locator('#inbox-request-id').input_value()==first['requestId'] and page.locator('#inbox-request-id').get_attribute('readonly') is not None
    page.evaluate('fake.postStatus=200');send.click();page.get_by_text('Mensaje recibido. Los deseos requieren aprobación para aparecer.').wait_for();assert page.evaluate("fake.calls.filter(x=>x.method==='POST').at(-1).body")==first and body.input_value()=='' and not body.is_disabled()
    assert page.locator('#inbox-request-id').input_value()!=first['requestId']
    # Re-enter a saved request ID after the in-memory attempt was discarded, then retype the exact payload.
    page.locator('#inbox-request-id').fill(first['requestId']);body.fill(first['body']);page.locator('#inbox-kind').select_option(first['kind']);send.click();page.get_by_text('Mensaje recibido. Los deseos requieren aprobación para aparecer.').wait_for();assert page.evaluate("fake.calls.filter(x=>x.method==='POST').at(-1).body")==first
    page.locator('#inbox-request-id').fill('bad');body.fill('Texto');before=page.evaluate("fake.calls.filter(x=>x.method==='POST').length");send.click();page.get_by_text('Revisá el código de reintento:',exact=False).wait_for();assert page.evaluate("fake.calls.filter(x=>x.method==='POST').length")==before
    page.evaluate('fake.getStatus=503');trigger.click();page.get_by_text('No se pudo confirmar la operación. Consultá el estado o reintentá el mismo envío.').wait_for();assert panel.is_hidden() and page.locator('#wish-list').inner_text()==''
    page.evaluate('fake.getStatus=200;fake.canSend=false');trigger.click();page.wait_for_function('inbox!==null&&!inbox.canSend');assert page.locator('#inbox-send-panel').is_hidden()
    page.evaluate('fake.deferred=true');trigger.click();page.wait_for_function('fake.release!==null');page.evaluate('epoch++;busy=false;clearView();controls();fake.release()');assert panel.is_hidden() and page.locator('#wish-list').inner_text()==''
    assert not errors,errors;browser.close()
print('Guest inbox UI: literal wishes, pages, UTF-8 budget, same request retry, public read-only, stale response passed')
