"""Isolated recovery transaction/control tests with simulated IndexedDB and import."""
from pathlib import Path
import os
from playwright.sync_api import sync_playwright, expect

source=(Path(__file__).resolve().parents[1]/'studio/pilot.html').read_text(encoding='utf-8')
js=source[source.index('// Explicit, single-slot recovery'):source.index('// Shared RGB history:')]
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=b.new_page()
    page.set_content('<button id="recoverySave"></button><button id="recoveryRestore"></button><button id="recoveryClear"></button><p id="recoveryStatus"></p>')
    stub="""const by=id=>document.getElementById(id);let state={title:'original'},projectRevision=0,importTicket=0;const PROJECT_MAX_BYTES=1024;function projectFail(){throw Error('invalid')}function validateProject(x){if(typeof x.title!=='string')projectFail();return {state:x}}function projectImages(){return []}async function decodeProjectImage(){} async function importProject(blob){try{const x=validateProject(JSON.parse(await blob.text()));state=x.state;projectRevision++;return true}catch{return false}}
    let saved,failMode='',closed=0;const indexedDB={open(){const req={};setTimeout(()=>{if(failMode==='open'){req.onerror();return;}if(failMode==='blocked'){req.onblocked();return;}req.result={close(){closed++},transaction(){const tx={abort(){tx.onabort?.()},objectStore(){const op=(kind,value)=>{const r={};setTimeout(()=>{if(failMode==='abort'){tx.onabort();return;}r.result=kind==='read'?saved:undefined;r.onsuccess();setTimeout(()=>{if(kind==='write')saved=value;if(kind==='clear')saved=undefined;tx.oncomplete();},0);},5);return r};return {get(){return op('read')},put(v){return op('write',v)},delete(){return op('clear')}}}};return tx}};req.onsuccess();},0);return req}};"""
    page.evaluate('()=>{'+stub+'\n'+js+'\nObject.assign(window,{act:recoveryAction,access:recoveryAccess,readState:()=>state,edit:title=>{state={title};projectRevision++},busy:()=>recoveryBusy,fail:v=>failMode=v,closeCount:()=>closed});}')
    page.evaluate("act('read')");expect(page.locator('#recoveryStatus')).to_have_text('No hay copia local guardada.')
    page.evaluate("act('write')");assert page.evaluate("access('read')")=='{"title":"original"}'
    page.evaluate("edit('new')");page.evaluate("act('read')");assert page.evaluate('readState()')=={'title':'original'}
    page.evaluate("edit('replacement')");page.evaluate("act('write')");assert page.evaluate("access('read')")=='{"title":"replacement"}'
    page.evaluate("edit('x'.repeat(1100))");page.evaluate("act('write')");assert page.evaluate("access('read')")=='{"title":"replacement"}'
    page.evaluate("access('write', '{bad')");page.evaluate("edit('safe')");page.evaluate("act('read')");assert page.evaluate('readState()')=={'title':'safe'}
    page.evaluate("access('write', 17)");page.evaluate("act('read')");assert page.evaluate('readState()')=={'title':'safe'}
    page.evaluate("access('write','{\"title\":\"old\"}')");page.evaluate("async()=>{const pending=act('read');edit('later');await pending}");assert page.evaluate('readState()')=={'title':'later'}
    page.evaluate("act('clear')");assert page.evaluate("access('read')") is None and page.evaluate('readState()')=={'title':'later'}
    for mode in ('open','blocked','abort'):
        page.evaluate('(mode)=>fail(mode)',mode);page.evaluate("act('write')");expect(page.locator('#recoveryStatus')).to_contain_text('No se completó');assert not page.evaluate('busy()');assert page.locator('#recoverySave').is_enabled()
    assert page.evaluate('closeCount()')>0
    b.close()
print('PASS: 12 recovery scenarios in Chromium, simulated IndexedDB and editor/import')
