"""Chromium smoke of thirty-eight exact authored art branches; not the complete Studio renderer."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
source = (root / 'studio/pilot.html').read_text(encoding='utf-8')
start = source.index(" }else if(style==='limone'){")
end = source.index(" }else if(style==='travel'){", start)
art = source[start:end]
# Minimal isolated SVG factory uses the same wrapper conventions; no editor or external assets.
factory = """function draw(style){
const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg');
svg.setAttribute('viewBox','0 0 320 180');const layers=[];
const add=(tag,attrs,parent=svg)=>{const n=document.createElementNS(ns,tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));if(parent===svg){const g=document.createElementNS(ns,'g'),id=style+':'+layers.length;g.setAttribute('data-art-object',id);g.append(n);layers.push(g);svg.append(g);}else parent.append(n);return n;};
const path=(d,attrs={},parent=svg)=>add('path',{d,fill:'none',stroke:'currentColor','stroke-width':1.25,'stroke-linecap':'round','stroke-linejoin':'round',...attrs},parent);
const circle=(cx,cy,r,attrs={},parent=svg)=>add('circle',{cx,cy,r,fill:'none',stroke:'currentColor','stroke-width':1,...attrs},parent);
if(style==='never'){
""" + art + "\n }document.body.replaceChildren(svg);return layers.length;}"
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width': 320, 'height': 600})
    errors, external = [], []
    page.on('pageerror', lambda error: errors.append(str(error)))
    page.on('request', lambda request: external.append(request.url) if request.url.startswith(('http:', 'https:')) else None)
    page.set_content('<style>body{margin:0;background:#fff9e9;color:#9f6526;--paper:#fffefb}svg{display:block;width:min(100%,620px);height:auto;margin:auto}</style>')
    page.evaluate('()=>{' + factory + ';window.draw=draw;}')
    bounds_failures = []
    for style, count in [('limone', 32), ('atelier', 23), ('origami', 22), ('estancia', 29), ('obsidian', 20), ('meridian', 43), ('pearlsea', 28), ('vinyl', 27), ('pocketwoods', 22), ('firstdrop', 18), ('terracotta', 22), ('papercircus', 18), ('reef', 23), ('olivecourt', 20), ('crown', 30), ('dovewater', 17), ('memoryalbum', 14), ('secretgarden', 21), ('opaljewel', 25), ('fossilmap', 25), ('futureplan', 32), ('provence', 20), ('cloudballet', 21), ('candyrail', 31), ('linennest', 25), ('wheatfrieze', 28), ('inkdream', 28), ('electricdisco', 29), ('gothicdawn', 25), ('haremeadow', 22), ('littlesun', 27), ('linenchapel', 26), ('faithgarden', 25), ('twinrings', 18), ('lastfolio', 28), ('materialforms', 21), ('solsticeorbit', 23), ('venetianmask', 25)]:
        assert page.evaluate('(style)=>draw(style)', style) == count
        for width in (320, 1100):
            page.set_viewport_size({'width': width, 'height': 650})
            result = page.evaluate('''()=>{const svg=document.querySelector('svg'),b=svg.getBBox(),nodes=[...svg.children];return {bounds:[b.x,b.y,b.x+b.width,b.y+b.height],ids:nodes.map(n=>n.getAttribute('data-art-object')),finite:nodes.every(n=>{const a=n.getBBox();return [a.x,a.y,a.width,a.height].every(Number.isFinite)&&a.width>0&&a.height>=0}),overflow:document.documentElement.scrollWidth>innerWidth};}''')
            assert len(set(result['ids'])) == count and result['finite'] and not result['overflow'], (style, result)
            x,y,r,b = result['bounds']
            if not (x>=-1 and y>=-1 and r<=321 and b<=181):
                bounds_failures.append((style, width, result['bounds']))
        print(f'OK {style}: {count} original SVG wrappers, 320/1100px')
    assert not bounds_failures, bounds_failures
    assert not errors and not external, (errors, external)
    browser.close()
