"""Regenerate/check the trusted server manifest from the actual image-free Studio data factories."""
import argparse
import json
import subprocess
from pathlib import Path

root = Path(__file__).resolve().parents[1]
html = (root / 'studio/pilot.html').read_text(encoding='utf-8')
def cut(a, b):
    i = html.index(a)
    return html[i:html.index(b, i + 1)]

mock = "class Node {constructor(tag){this.tag=tag;this.children=[];this.attrs={};this.style={setProperty(){}};}setAttribute(k,v){this.attrs[k]=String(v)}getAttribute(k){return this.attrs[k]??null}append(...items){for(const x of items){const i=this.children.indexOf(x);if(i>=0)this.children.splice(i,1);this.children.push(x);}}cloneNode(deep){const n=new Node(this.tag);n.attrs={...this.attrs};if(deep)n.children=this.children.map(c=>c.cloneNode(true));return n;}} const document={createElementNS:(_,tag)=>new Node(tag),createElement:tag=>new Node(tag)};let serial=0;"
parts = [mock, cut("const designs=", "const by=id=>"), cut("function fresh(", "function change("), cut("const BOTANICAL_LEAVES=", "function botanicalInventory("), cut("const objectDefaults=", "function boundedObjectNumber("), cut("const plateObjectDefaults=", "let selectedPlateObject"), cut("function plateCanvasTransform(", "function plateHandleDraft("), cut(" const textKeys=", " projectRecord(raw,keys);")]
parts.append("""const manifest={schemaVersion:1,designs:Object.fromEntries(designs.map(d=>[d[0],{name:d[1],family:d[2]}])),fonts:[...Object.keys(fonts),...fontCatalog.map(x=>'lib:'+x)],blockTypes:Object.keys(blockTypes),textKeys,colorKeys,choices,keys,copyLimit:COPY_LIMIT,originals:Object.fromEntries(styles.map(s=>[s,s==='botanical'?botanicalObjects.map(o=>o.id):Array.from(invitationPlate(s,'100','100').children,g=>g.getAttribute('data-art-object'))])),botanical:{defaults:objectDefaults,bounds:objectBounds},plate:{defaults:plateObjectDefaults,bounds:plateObjectBounds}};
console.log(JSON.stringify(manifest));console.log(JSON.stringify(designs.map(d=>fresh(d))));""")
# Use stdin, not a large argv element: the complete vector factory can exceed OS argument limits.
generated = subprocess.run(['node','-'],input='\n'.join(parts),text=True,encoding='utf-8',capture_output=True,check=True).stdout.splitlines()
if len(generated)!=2:
    raise RuntimeError('Unexpected Studio factory output')
manifest=json.loads(generated[0])
if len(manifest['designs'])!=len(manifest['originals']):
    raise RuntimeError('Studio design/original inventory mismatch')
if len({id_ for ids in manifest['originals'].values() for id_ in ids})!=sum(map(len,manifest['originals'].values())):
    raise RuntimeError('Duplicate Studio object identifiers')
if len(set(manifest['fonts']))!=len(manifest['fonts']):
    raise RuntimeError('Duplicate Studio font identifiers')
parser=argparse.ArgumentParser()
parser.add_argument('--write',action='store_true')
parser.add_argument('--projects',action='store_true')
args=parser.parse_args()
target=root/'studio/server-manifest.json'
canonical=(generated[0]+'\n').encode('utf-8')
if args.write:
    target.write_bytes(canonical)
else:
    if target.read_bytes()!=canonical:
        raise RuntimeError('Studio manifest drift: review and run --write')
if args.projects:
    print(generated[1])
else:
    print('Studio server manifest matches factories:',len(manifest['designs']),'designs')
