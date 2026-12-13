"""Actual isolated Chromium canvas conversion and PHP codec handoff; no HTTP/SQL."""
import os, json, subprocess
from pathlib import Path
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1]
pilot=(root/'studio/pilot.html').read_text(encoding='utf-8')
source=pilot[pilot.index('// Encode a detached copy:'):pilot.index('async function serverDraftSave(){')]
image=pilot[pilot.index('function projectImage(value)'):pilot.index('async function decodeProjectImage(')]
prefix="const PROJECT_IMAGE_BYTES=524288,PROJECT_IMAGE_PIXELS=16000000;function projectFail(){throw Error('Invalid image')}function projectNumber(v,min,max){if(!Number.isInteger(v)||v<min||v>max)projectFail()}function projectImages(p){return [p.image,...p.blocks.map(x=>x.image)].filter(Boolean).map(v=>[v,projectImage(v)])}\n"
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--single-process'])
    page=browser.new_page();page.set_content('<html><body></body></html>');page.add_script_tag(content=prefix+image+source)
    result=page.evaluate('''async()=>{let n=0;const ck=v=>{if(!v)throw Error('assert '+(n+1));n++};const c=document.createElement('canvas');c.width=1800;c.height=900;const ctx=c.getContext('2d');ctx.fillStyle='#ff0000';ctx.fillRect(0,0,c.width,c.height);ctx.fillStyle='rgba(0,0,255,.4)';ctx.fillRect(50,50,200,200);const a=c.toDataURL('image/jpeg',.85),b=c.toDataURL('image/webp',.85),d=c.toDataURL('image/png');const original={image:a,blocks:[{image:b},{image:d},{image:''}]};const saved=JSON.parse(await serverDraftPrepare(original));ck(original.image===a&&original.blocks[0].image===b);ck(saved.blocks[2].image==='');const images=[saved.image,saved.blocks[0].image,saved.blocks[1].image];for(const img of images){ck(img.startsWith('data:image/png;base64,'));const dims=projectImage(img);ck(dims.w*dims.h<=1048576&&img.length<=650000);const im=new Image();im.src=img;await im.decode();ck(im.naturalWidth===dims.w&&im.naturalHeight===dims.h)}ck(await serverDraftPrepare({image:'',blocks:[]})==='{"image":"","blocks":[]}');return {n,images}}''')
    browser.close()
print(result['n'],'Chromium canvas conversion checks passed')
php=r'require "src/Studio/StudioPng.php"; $n=0; foreach(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR) as $v){$a=\Celebritte\Studio\StudioPng::inspect($v,true);if(\Celebritte\Studio\StudioPng::inspect($a["value"])!==$a)throw new RuntimeException("Mismatch");$n++;}echo "$n browser PNGs normalized and revalidated by PHP\n";'
subprocess.run([os.environ.get('PHP_BIN','php'),'-d','error_reporting=32767','-r',php],input=json.dumps(result['images']),text=True,cwd=root,check=True)
