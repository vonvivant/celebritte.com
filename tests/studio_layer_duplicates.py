"""Prepared regression for independent copies; requires Node."""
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
"""
subprocess.run(["node","-e",js],check=True)
print("Duplicate logic checks passed")
