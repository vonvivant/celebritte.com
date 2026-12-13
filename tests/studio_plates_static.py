"""Execute the exact SVG factory in Node with a minimal DOM, no browser dependency."""
import subprocess
from catalog_fixture import PLATE_COUNT
from pathlib import Path

root = Path(__file__).resolve().parents[1]
html = (root/'studio/pilot.html').read_text(encoding='utf-8')
start = html.index('const plateObjectDefaults=')
end = html.index('let selectedPlateObject',start)
copy_start = html.index('const COPY_LIMIT=')
copy_end = html.index('function botanicalInventory(', copy_start)
transform_start = html.index('function plateCanvasTransform(')
transform_end = html.index('function plateHandleDraft(', transform_start)
# The factory references both helpers; extract the real declarations, not stubs.
factory = html[copy_start:copy_end] + html[start:end] + html[transform_start:transform_end]
script = r"""
const assert = require('node:assert/strict');
// DOM append moves an existing child; methods share a prototype for deep equality.
const parents=new WeakMap();
class MockStyle {setProperty(k,v){this[k]=v}}
class MockNode{
 constructor(tag){this.tag=tag;this.attrs={};this.children=[];this.style=new MockStyle()}
 setAttribute(k,v){this.attrs[k]=v}
 getAttribute(k){return this.attrs[k]??null}
 append(n){const prior=parents.get(n);if(prior){const index=prior.children.indexOf(n);if(index>=0)prior.children.splice(index,1)}this.children.push(n);parents.set(n,this)}
 cloneNode(deep=false){const n=new MockNode(this.tag);n.attrs={...this.attrs};Object.assign(n.style,this.style);if(deep)this.children.forEach(c=>n.append(c.cloneNode(true)));return n}
}
const document={createElementNS:(ns,tag)=>new MockNode(tag)};
""" + factory + r"""
const count=n=>1+n.children.reduce((s,c)=>s+count(c),0);
assert.equal(plateStyles.length,Number(process.argv[2]));
const signatures = new Set();
for(const style of plateStyles){
 const p=invitationPlate(style,'125','70');
 assert.equal(p.attrs['data-plate'],style);
 assert.equal(p.attrs['viewBox'],'0 0 320 180');
 assert.equal(p.style.opacity,'0.7');
 assert.equal(p.style['--plate-scale'],'1.25');
 assert.ok(count(p)>=2&&count(p)<=450,style);
 assert.deepEqual(p,invitationPlate(style,'125','70'));
 signatures.add(JSON.stringify(p.children));
 const validate=n=>{
   assert.ok(['svg','g','path','circle','rect','ellipse'].includes(n.tag),n.tag);
   for(const [k,v] of Object.entries(n.attrs)){
    assert.ok(!/^on/i.test(k)&&!/(href|src)$/i.test(k),k);
    assert.ok(!/NaN|Infinity/.test(v),v);
   }
   n.children.forEach(validate);
 };
 validate(p);
 console.log(style,count(p));
}
assert.equal(signatures.size,Number(process.argv[2]));
for(const style of plateStyles){
 const base=invitationPlate(style,'100','100');
 const id=base.children[0].attrs['data-art-object'];
 const edited=invitationPlate(style,'100','100',{[id]:{x:999,y:-999,rotation:30,scale:125,opacity:40,visible:'off',order:100,color:'#123abc'}});
 const group=edited.children.find(n=>n.attrs['data-art-object']===id);
 assert.equal(group.style.transform,'translate(100px,-100px) rotate(30deg) scale(1.25)');
 assert.equal(group.style.color,'#123ABC');
 assert.equal(group.style.display,'none');
 assert.equal(group.style.opacity,'0.4');
 assert.equal(edited.children.at(-1),group);
 assert.deepEqual(base,invitationPlate(style,'100','100',{'unknown:0':{visible:'off'}}));
}
console.log('PASS: object overrides isolated, bounded and ordered');
assert.equal(invitationPlate('botanical','100','100'),null);
assert.equal(invitationPlate('unknown','100','100'),null);
console.log('PASS: '+plateStyles.length+' deterministic distinct SVG plates; bounded nodes and fixed DOM');
"""
subprocess.run(['node','-',str(PLATE_COUNT)],input=script,text=True,encoding='utf-8',check=True)
