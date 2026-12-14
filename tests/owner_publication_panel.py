"""Real DOM/Chromium, simulated owner API. Never contacts the network."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

html=(Path(__file__).resolve().parents[1]/'studio/publication.html').read_text(encoding='utf-8')
fixture=r'''<script>
const fake={calls:[],fail:null,version:'9007199254740993',revision:'a'.repeat(32),policy:'8',visibility:'PRIVATE',lifecycle:'PUBLISHED',indexOptIn:false,grants:[],mailAttempts:[]};
window.fetch=async (url,options={})=>{
 const op=url.split('/').pop();const method=options.method||'GET';const body=options.body?JSON.parse(options.body):null;fake.calls.push({op,method,body,headers:options.headers});
 if(fake.fail===op)return new Response('',{status:403});
 if(op==='grants')return Response.json({grants:fake.grants,canIssue:fake.lifecycle==='PUBLISHED'&&fake.visibility!=='PUBLIC',visibility:fake.visibility,lifecycle:fake.lifecycle,policyVersion:fake.policy,activeUntil:1800003600,indexOptIn:fake.indexOptIn,revisionId:fake.lifecycle==='PUBLISHED'?fake.revision:null,csrf:'grant',deliveryCsrf:'mail',mailRecoveryCsrf:'recover',mailAttempts:fake.mailAttempts});
 if(op==='draft'&&method==='GET')return Response.json({version:fake.version,revisionId:fake.revision,project:{title:'Demo'},csrf:'draft',publicationCsrf:'publish'});
 if(op==='draft'){fake.version=String(BigInt(fake.version)+1n);fake.revision='b'.repeat(32);return Response.json({result:'SAVED'});}
 if(op==='publish'){fake.visibility=body.visibility;fake.indexOptIn=body.indexOptIn;fake.policy=String(BigInt(fake.policy)+1n);fake.lifecycle='PUBLISHED';return Response.json({result:'PUBLISHED'});}
 if(op==='unpublish'){fake.lifecycle='UNPUBLISHED';fake.policy=String(BigInt(fake.policy)+1n);return Response.json({result:'UNPUBLISHED'});}
 if(op==='issue'){fake.grants.push({id:'c'.repeat(32),invitationId:body.invitationId,status:'PENDING',expiresAt:1800003500});return Response.json({id:'c'.repeat(32),token:'d'.repeat(64),expiresAt:1800003500});}
 if(op==='deliver'){if(body.token!=='d'.repeat(64)||body.consent!==true||options.headers['X-Celebritte-CSRF']!=='mail')throw Error('bad delivery');fake.mailAttempts.push({id:body.id,status:'SMTP_ACCEPTED',reservedAt:1800000000,finishedAt:1800000001});return Response.json({result:'SMTP_ACCEPTED'});}
 if(op==='recover-mail'){if(options.headers['X-Celebritte-CSRF']!=='recover'||Object.keys(body).join(',')!=='id,reservedAt')throw Error('bad recovery');const row=fake.mailAttempts.find(x=>x.id===body.id&&x.reservedAt===body.reservedAt);if(!row||row.status!=='RESERVED')return new Response('',{status:409});row.status='UNCERTAIN';row.finishedAt=row.reservedAt+900;return Response.json({result:'UNCERTAIN'});}
 if(op==='revoke'){fake.grants[0].status='REVOKED';return Response.json({result:'REVOKED'});}
 throw Error('unexpected API');
};
</script>'''
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--single-process'])
    page=browser.new_page(viewport={'width':320,'height':800})
    page.set_default_timeout(5000)
    errors=[];page.on('pageerror',lambda e:errors.append(str(e)));page.on('dialog',lambda d:d.accept())
    page.set_content(html.replace('data-lab-path=""','data-lab-path="/owner-publication-panel-lab/'+'a'*32+'/'+'b'*32+'"').replace('<script>',fixture+'<script>',1))
    page.get_by_text('Estado actualizado.',exact=True).wait_for();assert page.locator('#content').is_visible()
    assert page.evaluate('document.documentElement.scrollWidth')<=320
    page.locator('#file').set_input_files({'name':'sample.json','mimeType':'application/json','buffer':b'{"title":"Demo editada"}'})
    page.locator('#save').click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert '9007199254740994' in page.locator('#draft-info').inner_text()
    assert page.evaluate("fake.calls.find(x=>x.method==='POST'&&x.op==='draft').headers['X-Celebritte-Draft-Version']")=='9007199254740993'
    assert page.locator('#guest-link').get_attribute('href')=='/guest-view-lab/'+'a'*32+'/'+'b'*32
    page.locator('#visibility').select_option('PUBLIC');page.locator('#index').check();page.locator('#publish').click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert page.locator('#index').is_checked()
    page.locator('#visibility').select_option('INVITE_ONLY');assert page.locator('#index').is_disabled();page.locator('#publish').click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert page.locator('#invitation').is_visible()
    assert page.evaluate("fake.calls.find(x=>x.op==='publish').body.draftVersion")=='9007199254740994'
    page.locator('#issue').click();page.get_by_text('Ingresá el ID de una invitación del evento.',exact=True).wait_for()
    page.locator('#invitation').fill('e'*32);page.locator('#issue').click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert page.locator('#bearer').input_value()=='d'*64
    assert page.locator('#private-share').input_value()=='https://celebritte.com/guest-view-lab/'+'a'*32+'/'+ 'b'*32+'#access='+'d'*64
    assert page.locator('#private-share').get_attribute('readonly') is not None
    assert page.locator('#mail-panel').is_visible() and page.locator('#send-mail').is_disabled()
    page.locator('#mail-address').fill('guest@example.invalid');page.locator('#mail-consent').check();page.locator('#send-mail').click();page.get_by_text('Aceptado por SMTP. Revisá el historial antes de cualquier nueva acción.',exact=True).wait_for()
    assert page.locator('#secret').is_hidden() and page.locator('#bearer').input_value()=='' and page.locator('#private-share').input_value()=='' and page.locator('#mail-address').input_value()==''
    assert page.locator('#mail-history').get_by_text('Aceptado por SMTP',exact=True).is_visible() and 'guest@example.invalid' not in page.locator('#mail-history').inner_text()
    page.evaluate("fake.mailAttempts.push({id:'f'.repeat(32),status:'RESERVED',reservedAt:1800000002,finishedAt:null})")
    page.locator('#reload').click();page.get_by_text('Estado actualizado.',exact=True).wait_for()
    page.get_by_role('button',name='Marcar como incierto',exact=True).click();page.get_by_text('Resultado incierto. No reenvíes automáticamente.',exact=True).wait_for()
    assert page.locator('#mail-history').get_by_text('Resultado incierto',exact=True).is_visible()
    assert page.get_by_role('button',name='Marcar como incierto',exact=True).count()==0
    assert page.evaluate("fake.calls.filter(x=>x.op==='deliver').length")==1
    assert page.evaluate("fake.calls.find(x=>x.op==='recover-mail').body")=={'id':'f'*32,'reservedAt':1800000002}
    page.locator('#filter').select_option('PENDING');page.get_by_role('button',name='Revocar',exact=True).click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert page.locator('#grant-list').get_by_text('Sin credenciales para este filtro.').is_visible()
    page.locator('#filter').select_option('REVOKED');assert page.locator('#grant-list').get_by_text('Revocada',exact=True).is_visible()
    page.locator('#withdraw').click();page.get_by_text('Operación confirmada.',exact=True).wait_for();assert page.locator('#issue').is_disabled() and page.locator('#guest-link-row').is_hidden()
    page.evaluate("fake.fail='grants'");page.locator('#reload').click();page.get_by_text('No se pudo consultar el evento.',exact=True).wait_for();assert page.locator('#content').is_hidden() and page.locator('#bearer').input_value()=='' and page.locator('#grant-list').inner_text()=='' and page.locator('#draft-info').inner_text()=='' and page.locator('#guest-link').get_attribute('href') is None
    assert not errors,errors
    browser.close()
print('Owner publication panel: 320px, save CAS, publish, issue, revoke, withdraw, denied reload passed')
