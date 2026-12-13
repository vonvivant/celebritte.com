"""Isolated real Chromium test of the exact guest RSVP functions and fieldset; no network/SQL or art QA."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

root=Path(__file__).resolve().parents[1]
# Test the exact authored functions and generated control markup, without the unrelated art factory.
client=(root/'studio/guest-client.js').read_text(encoding='utf-8')
source=client[client.index('// Family RSVP is loaded on demand'):client.index('// Inbox is a separate authorized')]
html=(root/'studio/guest-view.html').read_text(encoding='utf-8')
start=html.index('<fieldset id="rsvp-panel"')
fieldset=html[start:html.index('</fieldset>',start)+len('</fieldset>')]
fixture=r'''
const by=id=>document.getElementById(id),endpoint='/fixture';
let state={},showCard=false,busy=false,epoch=0;
const fake={calls:[],status:'pending',confirmed:0,capacity:4,version:'9007199254740993',postStatus:200,getStatus:200,deferred:false,release:null};
function projectRecord(o,keys){if(!o||typeof o!=='object'||Array.isArray(o)||Object.keys(o).length!==keys.length||Object.keys(o).some(k=>!keys.includes(k)))throw Error('invalid');}
function status(s){by('status').textContent=s;}
function controls(){rsvpControls();}function clearInbox(){}
function clearView(){clearRsvp();state=null;by('preview').hidden=true;}
async function read(ticket){if(ticket===epoch)status('La invitación no está disponible o requiere un código.');}
async function request(suffix,options={}){
 const method=options.method||'GET';fake.calls.push({suffix,method,body:options.body?JSON.parse(options.body):null,headers:options.headers});
 if(method==='POST'){
  if(fake.postStatus!==200)return new Response('',{status:fake.postStatus});
  const body=JSON.parse(options.body);fake.status=body.status;fake.confirmed=body.confirmed;fake.version=String(BigInt(fake.version)+1n);return Response.json({result:'UPDATED'});
 }
 if(fake.deferred)await new Promise(resolve=>fake.release=resolve);
 if(fake.getStatus!==200)return new Response('',{status:fake.getStatus});
 return Response.json({capacity:fake.capacity,confirmed:fake.confirmed,status:fake.status,version:fake.version,csrf:'1600.'+'a'.repeat(64)});
}
'''
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--single-process'])
    page=browser.new_page(viewport={'width':320,'height':800});page.set_default_timeout(5000)
    errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content('<style>[hidden]{display:none!important}fieldset{min-width:0}input,select{display:block;max-width:100%}</style><p id="status"></p><div id="preview"><button class="guest-rsvp-trigger">Consultar asistencia</button></div>'+fieldset+'<script>'+fixture+source+"by('rsvp-status').onchange=rsvpControls;by('rsvp-save').onclick=()=>rsvpAction(true);by('rsvp-cancel').onclick=clearRsvp;document.querySelector('.guest-rsvp-trigger').onclick=()=>rsvpAction();controls();</script>")
    panel=page.locator('#rsvp-panel');button=page.get_by_role('button',name='Consultar asistencia');save=page.locator('#rsvp-save');count=page.locator('#rsvp-count');choice=page.locator('#rsvp-status')
    assert panel.is_hidden();button.click();panel.wait_for();assert count.is_disabled() and count.get_attribute('max')=='4'
    choice.select_option('confirmed');count.fill('5');save.click();page.get_by_text('Revisá el cupo de tu invitación.').wait_for();assert page.evaluate("fake.calls.filter(x=>x.method==='POST').length")==0
    count.fill('3');save.click();page.get_by_text('Tu respuesta quedó confirmada.').wait_for();assert panel.is_visible() and count.input_value()=='3'
    assert page.evaluate("fake.calls.find(x=>x.method==='POST').body")=={'version':'9007199254740993','status':'confirmed','confirmed':3}
    assert page.evaluate("fake.calls.find(x=>x.method==='POST').headers['X-Celebritte-CSRF']")=='1600.'+'a'*64
    page.evaluate("fake.postStatus=409;fake.version='9007199254740997'");choice.select_option('declined');save.click();page.get_by_text('El estado cambió o venció la autorización. Revisá los datos antes de volver a guardar.').wait_for();assert choice.input_value()=='confirmed' and page.evaluate('rsvp.version')=='9007199254740997'
    assert page.evaluate("fake.calls.filter(x=>x.method==='POST').length")==2
    page.evaluate('fake.postStatus=200');choice.select_option('declined');save.click();page.get_by_text('Tu respuesta quedó confirmada.').wait_for();assert count.is_disabled() and page.evaluate("fake.calls.filter(x=>x.method==='POST').at(-1).body.confirmed")==0
    page.locator('#rsvp-cancel').click();assert panel.is_hidden() and page.evaluate('rsvp===null')
    page.evaluate('fake.deferred=true');button.click();page.wait_for_function('fake.release!==null');page.evaluate('epoch++;busy=false;clearView();controls();fake.release()');page.wait_for_function('rsvp===null');assert panel.is_hidden() and page.locator('#rsvp-summary').inner_text()==''
    page.evaluate('fake.deferred=false;fake.getStatus=404;state={};by("preview").hidden=false');button.click();page.get_by_text('La invitación no está disponible o requiere un código.').wait_for();assert panel.is_hidden() and page.locator('#preview').is_hidden()
    assert not errors,errors
    browser.close()
print('Guest RSVP UI: capacity, decimal CAS, conflict, decline, close, late response and denied read passed')
