"""Regression for independent copies and shared bounded translation; requires Node."""
import pathlib, subprocess
source=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
assert 'id="layersDuplicate"' in source
def extract(a,b):
    return source[source.index("function "+a+"("):source.index("function "+b+"(")]
js="const COPY_LIMIT=54; const plateObjectBounds={x:[-100,100],y:[-100,100]},objectBounds={x:[-120,120],y:[-240,240]};\n"+extract("copyRecords","botanicalInventory")+extract("planLayerCopies","duplicateCandidates")+"""
const assert=require('node:assert/strict');
const o={id:'floral:0',plate:true,start:{x:100,y:0,scale:100}};
let p=planLayerCopies([],[o]);
assert.equal(p.values[0].value.x,92);
assert.equal(p.values[0].value.y,8);
assert.equal(o.start.y,0);
let q=planLayerCopies(p.records,[{...o,id:p.records[0].id}]);
assert.equal(q.records[1].source,o.id);
assert.notEqual(q.records[0].id,q.records[1].id);
assert.equal(planLayerCopies(Array(54).fill({}),[o]),null);
assert.equal(planLayerCopies([],[]),null);
assert.equal(copyRecords([{id:o.id}],[...q.records,{id:'bad',source:o.id}]).length,2);
assert.equal(copyRecords([{id:o.id}],[q.records[0],q.records[0]]).length,1);
const peer={id:'floral:1',plate:true,start:{x:0,y:92,scale:100}};
let group=planLayerCopies([],[o,peer]);
assert.deepEqual(group.values.map(v=>v.value.x),[92,-8]);
assert.deepEqual(group.values.map(v=>v.value.y),[8,100]);
const mirrored={id:'right-leaf-0',mirrored:true,start:{x:0,y:0}};
const left={id:'left-leaf-0',start:{x:120,y:0}};
let pair=planLayerCopies([],[left,mirrored]);
assert.deepEqual(pair.values.map(v=>v.value.x),[112,8]);
const opposite={...peer,start:{x:-100,y:0}};
assert.deepEqual(planLayerCopies([],[o,opposite]).values.map(v=>v.value.x),[100,-100]);
assert.equal(planLayerCopies([],[{...o,locked:true}]),null);
assert.equal(planLayerCopies([],[{...o,start:{x:101,y:0}}]),null);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
print("15 duplicate logic checks passed")
