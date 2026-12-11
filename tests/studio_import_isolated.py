"""Isolated Chromium regressions for image and transaction boundaries; Pillow generates synthetic images."""
from pathlib import Path
from PIL import Image
from io import BytesIO
import base64
import os
from playwright.sync_api import sync_playwright

html = (Path(__file__).resolve().parents[1] / 'studio/pilot.html').read_text(encoding='utf-8')
start = html.index('// Import is a strict local data boundary.')
fragment = html[start:html.index('// Shared RGB history:', start)]

def image(fmt, size=(32,23), animated=False):
    f=BytesIO()
    a=Image.new('RGB',size,'red')
    if animated:
        a.save(f,format=fmt,save_all=True,append_images=[Image.new('RGB',size,'blue')],duration=100,loop=0)
    else:
        a.save(f,format=fmt)
    return 'data:image/'+fmt.lower()+';base64,'+base64.b64encode(f.getvalue()).decode()

with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    page=b.new_page()
    page.set_content('<body></body>')
    page.add_script_tag(content=fragment)
    count=0
    images=[image(fmt) for fmt in ('PNG','JPEG','WEBP')]
    for img in images:
        assert page.evaluate('async v=>{const info=projectImage(v);await decodeProjectImage(v,info);return info}',img)=={'w':32,'h':23}
        count+=1
    invalid=['https://example.invalid/x.png','data:image/svg+xml;base64,PHN2Zy8+','data:image/png;base64,AAAA',images[0]+'\n',images[0].replace('image/png','image/jpeg'),image('PNG',(4097,1)),image('PNG',animated=True),image('WEBP',animated=True)]
    for img in invalid:
        assert page.evaluate('v=>{try{projectImage(v);return false}catch{return true}}',img)
        count+=1
    assert page.evaluate('v=>{try{projectImages({image:v,blocks:[{image:v},{image:v}]});return false}catch{return true}}',image('PNG',(4000,3000)))
    count+=1
    assert count==12
    # Duplication is rejected before edit history or serial counters can change.
    page.add_script_tag(content="let state;")
    result=page.evaluate("""v=>{let checks=0;const check=x=>{if(!x)throw Error('duplication '+checks);checks++},block={image:v.big};state={image:v.big,blocks:[block]};const before=JSON.stringify(state);check(!canDuplicateBlock(block));check(JSON.stringify(state)===before);state.image='';check(canDuplicateBlock(block));state.image=v.small;check(canDuplicateBlock(block));check(!canDuplicateBlock({image:v.big}));state.blocks=Array.from({length:16},()=>({image:''}));check(!canDuplicateBlock(state.blocks[0]));state={image:'',blocks:[{image:'invalid'}]};check(!canDuplicateBlock(state.blocks[0]));state={image:'',blocks:[{image:''}]};check(canDuplicateBlock(state.blocks[0]));return checks}""",{'big':image('PNG',(4000,3000)),'small':image('PNG',(2000,2000))})
    assert result==8
    page.close()
    page=b.new_page()
    page.set_content('<body></body>')
    mock="""let state={id:'before',image:'',blocks:[]},history=[],future=[],serial=1,showCard=false,botanicalCanvasMode=false,selectedPlateObject='',selectedBotanicalObject='left-leaf-0',canvasLayerSelection=new Set(),failRender=false; const clone=x=>JSON.parse(JSON.stringify(x)),cancelBotanicalGesture=()=>{},cancelPlateGesture=()=>{},by=()=>document.body,render=()=>{if(failRender){failRender=false;throw Error('render')}},editor=()=>{};"""
    page.add_script_tag(content=mock+fragment+"""validateProject=x=>{if(!x.id)projectFail();return {state:{...x,image:'',blocks:[]},maxSerial:9}};""")
    result=page.evaluate("""async()=>{let checks=0;const check=x=>{if(!x)throw Error('check '+checks);checks++},file=id=>new File([JSON.stringify({id})],'project.json');await importProject(file('after'));check(state.id==='after');check(history.length===1&&history[0].id==='before');check(serial===9);await importProject(new File(['{}'],'bad.json'));check(state.id==='after'&&history.length===1);await importProject(new File(['{'],'bad.json'));check(state.id==='after');failRender=true;await importProject(file('rollback'));check(state.id==='after'&&history.length===1);let resolve;const pending=importProject({size:10,arrayBuffer:()=>new Promise(r=>resolve=r)});projectRevision++;resolve(await file('stale').arrayBuffer());await pending;check(state.id==='after');let release;const first=importProject({size:10,arrayBuffer:()=>new Promise(r=>release=r)});await importProject(file('newest'));release(await file('older').arrayBuffer());await first;check(state.id==='newest');return checks}""")
    assert result==8
    b.close()
print('Chromium isolated import: 12 image + 8 duplication + 8 transaction assertions passed')
