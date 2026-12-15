"""Private panel lifecycle regression in Chromium with controlled, synthetic responses."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

root=Path(__file__).resolve().parents[1]
fixture=r'''<script>
window.pending=[];window.fetch=(url,options={})=>new Promise(resolve=>{
 pending.push({method:options.method||'GET',resolve});
});
window.answer=(i,data,status=200)=>pending[i].resolve(new Response(JSON.stringify(data),{status}));
window.leave=()=>window.dispatchEvent(new Event('pagehide'));
window.restore=()=>window.dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true}));
</script>'''
def payload(kind,title):
    if kind=='owner':
        return {'events':[{'id':'c'*32,'slug':'fixture','title':title,'version':'1','lifecycle':'DRAFT','visibility':'PRIVATE'}],'eventCsrf':'fixture'}
    return {'csrf':'fixture','contentCsrf':'fixture-content','dashboard':{
        'rsvp':{'invited':2,'confirmed':0,'pending':2,'declined':0},
        'invitations':[{'id':'c'*32,'version':'1','capacity':2,'confirmed':0,'status':'pending'}],
        'schedule':{'items':[]},'wishlist':[],
        'inbox':{'unread':1,'items':[{'kind':'message','body':title,'createdAt':1800000000,'moderation':'pending','read':False,'archived':False}]}}}

def settle(page):
    page.evaluate('async()=>{await new Promise(resolve=>setTimeout(resolve,0));await new Promise(resolve=>setTimeout(resolve,0));}')

with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage'])
    for kind,name in [('owner','owner-events.html'),('organizer','organizer.html')]:
        html=(root/'studio'/name).read_text(encoding='utf-8')
        if kind=='owner':
            html=html.replace('data-lab-path=""','data-lab-path="/owner-events-lab/'+'a'*32+'"')
        else:
            html=html.replace('<html lang="es">','<html lang="es" data-lab-path="/organizer-lab/'+'a'*32+'/'+ 'b'*32+'">')
        page=browser.new_page()
        errors=[];requests=[]
        page.on('pageerror',lambda e:errors.append(str(e)))
        page.on('request',lambda r:requests.append(r.url))
        page.set_content(html.replace('<script>',fixture+'<script>',1))
        page.wait_for_function('pending.length===1')
        page.evaluate('leave()')
        assert page.locator('#content').is_hidden()
        page.evaluate('restore()')
        page.wait_for_function('pending.length===2')
        page.evaluate('data=>answer(1,data)',payload(kind,'Current private snapshot'))
        page.get_by_text('Current private snapshot',exact=True).wait_for()
        page.evaluate('data=>answer(0,data)',payload(kind,'STALE PRIVATE DATA'))
        settle(page)
        assert page.get_by_text('Current private snapshot',exact=True).is_visible()
        assert page.get_by_text('STALE PRIVATE DATA',exact=True).count()==0
        assert not page.locator('#reload').is_disabled()
        # Invalidate a POST whose eventual result must not trigger a reload.
        if kind=='owner':
            page.get_by_label('Nombre del borrador').fill('Unsaved private edit')
            page.get_by_role('button',name='Guardar borrador').click()
        else:
            page.get_by_role('button',name='Guardar',exact=True).click()
        page.wait_for_function("pending.length===3 && pending[2].method==='POST'")
        page.evaluate('leave()')
        assert page.locator('#content').is_hidden()
        assert page.get_by_text('Current private snapshot',exact=True).count()==0
        assert page.locator('#status').inner_text()==''
        page.evaluate("answer(2,{result:'UPDATED'})")
        settle(page)
        assert page.evaluate('pending.length')==3
        assert page.locator('#content').is_hidden()
        page.evaluate('restore()')
        page.wait_for_function('pending.length===4')
        page.evaluate('answer(3,{},404)')
        page.get_by_text('Acceso o servicio no disponible (404).',exact=True).wait_for()
        assert page.locator('#content').is_hidden()
        assert page.get_by_text('Current private snapshot',exact=True).count()==0
        assert not errors and not requests,(kind,errors,requests)
        page.close()
    browser.close()
print('Private panel lifecycle: stale GET/POST, pagehide clearing and denied restore passed for both panels')
