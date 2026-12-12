"""Isolated Chromium checks of the exact organizer filter helper; no HTTP or external data."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

source=(Path(__file__).resolve().parents[1]/'studio/organizer.html').read_text(encoding='utf-8')
s=source[source.index('// Filters operate on the current authorized snapshot only.'):source.index('function render(data){')]
with sync_playwright() as p:
    args=['--no-sandbox','--disable-gpu','--disable-dev-shm-usage']
    if os.environ.get('CELEBRITTE_BROWSER_SINGLE_PROCESS')=='1': args.append('--single-process')
    b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=args,timeout=8000)
    page=b.new_page(viewport={'width':320,'height':600})
    errors=[]; requests=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.on('request',lambda r:requests.append(r.url))
    page.set_content('<div id="inbox"></div><div id="invites"></div>')
    page.evaluate('()=>{const make=(tag,text)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=String(text);return e};'+s+'''
    const fixtures=[['¡Feliz día!','wish','approved','unread','active'],['<script>texto literal</script>','message','pending','read','archived'],['Otra felicitación','wish','rejected','read','active']];
    const inbox=document.querySelector('#inbox');const records=fixtures.map(([body,kind,moderation,read,archive])=>{const node=make('div');node.className='record';node.append(make('p',body),make('input'));inbox.append(node);return{node,search:organizerSearchKey(body),kind,moderation,read,archive}});organizerFilters(inbox,records,'inbox');
    const invites=document.querySelector('#invites');organizerFilters(invites,['pending','confirmed','declined'].map((status,i)=>{const node=make('div',status);node.className='record';invites.append(node);return{node,search:'abc'+i,status}}),'invitation');
    window.formatDate=organizerInboxDate;
    }''')
    n=0
    def ck(ok):
        global n
        assert ok,n+1
        n+=1
    search=page.get_by_role('searchbox',name='Buscar en mensajes');nodes=page.locator('#inbox .record')
    ck(nodes.filter(visible=True).count()==3)
    nodes.nth(0).locator('input').fill('edición sin guardar');search.fill('FELIZ DIA');ck(nodes.filter(visible=True).count()==1);ck(nodes.nth(0).is_visible())
    search.fill('<script>');ck(nodes.nth(1).is_visible());ck(page.locator('#inbox script').count()==0)
    search.fill('');page.locator('#inbox').get_by_label('Tipo',exact=True).select_option('wish');ck(nodes.filter(visible=True).count()==2)
    page.locator('#inbox').get_by_label('Moderación',exact=True).select_option('approved');ck(nodes.filter(visible=True).count()==1)
    page.locator('#inbox').get_by_label('Lectura',exact=True).select_option('read');ck(nodes.filter(visible=True).count()==0);ck('Sin resultados' in page.locator('#inbox [role=status]').inner_text())
    page.locator('#inbox').get_by_role('button',name='Limpiar filtros').click();ck(nodes.filter(visible=True).count()==3);ck(nodes.nth(0).locator('input').input_value()=='edición sin guardar')
    page.locator('#inbox').get_by_label('Archivo',exact=True).select_option('archived');ck(nodes.nth(1).is_visible() and nodes.filter(visible=True).count()==1)
    page.locator('#invites').get_by_label('Estado de asistencia').select_option('confirmed');ck(page.locator('#invites .record').filter(visible=True).count()==1);ck(page.locator('#invites .record').nth(1).is_visible())
    page.get_by_role('searchbox',name='Buscar por ID de invitación').fill('ABC0');ck(page.locator('#invites .record').filter(visible=True).count()==0)
    ck(page.evaluate('formatDate(0)')=='1970-01-01 00:00:00 UTC');ck(page.evaluate('formatDate(-1)')=='');ck(page.evaluate('formatDate(253402300799)')=='9999-12-31 23:59:59 UTC')
    assert not errors and not requests, (errors,requests)
    print(n,'Chromium filter checks passed');b.close()
