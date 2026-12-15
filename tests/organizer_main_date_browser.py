"""Real DOM controls for the main private event date; network and SQL deliberately absent."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

source=(Path(__file__).resolve().parents[1]/'studio/organizer.html').read_text(encoding='utf-8')
editor=source[source.index('function renderEventTiming('):source.index('function renderRemember(')]
time=source[source.index('// Optional local-time editor.'):source.index('function contentForm(')]
fixture=r'''
const by=id=>document.getElementById(id),make=(tag,text)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;return e;};
const contentCsrf='fixture',path=['','a'.repeat(32),'b'.repeat(32)],endpoint='/fixture';
const status=text=>by('status').textContent=text;
window.calls=[];function editContent(...args){calls.push(args);}
'''
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage'])
    page=b.new_page(viewport={'width':360,'height':800},timezone_id='Asia/Tokyo')
    errors=[];requests=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.on('request',lambda r:requests.append(r.url))
    page.set_content('<div id="main"></div><p id="status"></p><script>'+fixture+time+editor+
        """renderEventTiming(by('main'),{version:'7',fields:{start:'2026-11-01T05:45:00Z',end:'2026-11-01T06:15:00Z',zone:'America/New_York'}});</script>""")
    page.get_by_text('Introducir inicio y fin en hora local',exact=True).click()
    page.get_by_role('button',name='Cargar fecha principal UTC en zona local').click()
    start=page.get_by_label('Inicio principal local',exact=True);end=page.get_by_label('Fin principal local',exact=True)
    sf=page.get_by_label('Inicio principal repetido',exact=True);ef=page.get_by_label('Fin principal repetido',exact=True)
    assert start.input_value().startswith('2026-11-01T01:45') and end.input_value().startswith('2026-11-01T01:15')
    assert sf.input_value()=='earlier' and ef.input_value()=='later'
    apply=page.get_by_role('button',name='Convertir fecha principal a UTC')
    apply.click()
    a=page.get_by_label('Inicio principal UTC (AAAA-MM-DDTHH:MM:SSZ)',exact=True)
    z=page.get_by_label('Fin principal UTC (AAAA-MM-DDTHH:MM:SSZ)',exact=True)
    assert a.input_value()=='2026-11-01T05:45:00Z' and z.input_value()=='2026-11-01T06:15:00Z'
    assert page.evaluate('calls.length')==0
    sf.select_option('later');apply.click()
    assert page.get_by_text('El fin debe ser posterior al inicio.',exact=True).is_visible()
    assert a.input_value()=='2026-11-01T05:45:00Z' and z.input_value()=='2026-11-01T06:15:00Z'
    sf.select_option('earlier');apply.click()
    page.get_by_role('button',name='Guardar fecha principal').click()
    assert page.evaluate('calls[0]')==['event-timing','b'*32,'update','7',{'start':'2026-11-01T05:45:00Z','end':'2026-11-01T06:15:00Z','zone':'America/New_York'}]
    page.get_by_role('button',name='Quitar fecha principal').click()
    assert page.evaluate('calls.length')==1
    page.get_by_role('button',name='Confirmar quitar fecha principal').click()
    assert page.evaluate('calls[1]')==['event-timing','b'*32,'update','7',{'start':'','end':'','zone':''}]
    assert not errors and not requests,(errors,requests)
    b.close()
print('Main date Chromium: independent fold controls, roundtrip, atomic conversion, CAS and clear confirmation')
