"""Real Chromium, exact guest calendar functions and generated panel. No provider or SQL."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
client = (root / 'studio/guest-client.js').read_text(encoding='utf-8')
source = client[client.index('// Provider links contain only'):client.index('function status(message)')]
html = (root / 'studio/guest-view.html').read_text(encoding='utf-8')
start = html.index('<section id="main-calendar"')
panel = html[start:html.index('</section>', start) + len('</section>')]
fixture = r'''
const by=id=>document.getElementById(id),el=(tag,text)=>{const node=document.createElement(tag);if(text!==undefined)node.textContent=text;return node;},endpoint='/fixture';
let state={},showCard=true,busy=false,opened=[];
const value={title:'Fiesta & té',start:'2027-06-15T21:30:00Z',end:'2027-06-16T01:00:00Z',zone:'America/Argentina/Buenos_Aires'};
window.open=(...args)=>opened.push(args);
function projectRecord(o,keys){if(!o||typeof o!=='object'||Array.isArray(o)||Object.keys(o).length!==keys.length||Object.keys(o).some(k=>!keys.includes(k)))throw Error('invalid');}
'''
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--single-process'])
    page = browser.new_page(viewport={'width':320,'height':800}, timezone_id='Asia/Tokyo')
    page.set_default_timeout(5000)
    errors = []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.set_content('<style>[hidden]{display:none!important}section{overflow-wrap:anywhere}button,a{max-width:100%}</style>'+panel+'<script>'+fixture+source+'</script>')
    main = page.locator('#main-calendar')
    assert main.is_hidden()
    page.evaluate('renderMainCalendar(value)')
    assert main.is_visible() and '2027-06-15 18:30:00 -03:00' in main.inner_text() and '2027-06-15 22:00:00 -03:00' in main.inner_text()
    assert main.locator('a').get_attribute('href') == '/fixture/calendar.ics'
    page.once('dialog', lambda d: d.dismiss())
    main.get_by_role('button', name='Google Calendar').click()
    assert page.evaluate('opened.length') == 0
    page.once('dialog', lambda d: d.accept())
    main.get_by_role('button', name='Google Calendar').click()
    url, target, features = page.evaluate('opened[0]')
    assert url.startswith('https://calendar.google.com/') and 'Fiesta%20%26%20t%C3%A9' in url and '/fixture' not in url
    assert target == '_blank' and features == 'noopener,noreferrer'
    page.evaluate("renderMainCalendar({...value,start:'2027-11-07T05:30:00Z',end:'2027-11-07T06:30:00Z',zone:'America/New_York'})")
    assert '01:30:00 -04:00' in main.inner_text() and '01:30:00 -05:00' in main.inner_text()
    page.evaluate('busy=true')
    main.get_by_role('button', name='Outlook.com').click()
    assert page.evaluate('opened.length') == 1
    page.evaluate('renderMainCalendar(undefined)')
    assert main.is_hidden() and main.inner_text() == ''
    for payload in ("{...value,secret:'x'}", "{...value,zone:'https://evil'}", "{...value,end:value.start}"):
        assert page.evaluate("()=>{try{renderMainCalendar("+payload+");return false}catch{return true}}")
        assert main.is_hidden()
    assert not errors,errors
    browser.close()
print('Guest main calendar UI: local zone, DST, explicit provider confirmation, removal and invalid data passed')
