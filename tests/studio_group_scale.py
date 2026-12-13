"""Group scale arithmetic regression; requires Node."""
import pathlib, subprocess
s=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
js=s[s.index("function planGroupScale("):s.index("function groupScalePlan(")]+"""
const a=require('node:assert/strict');
const b={x:[-100,100],y:[-100,100],scale:[25,200]};
const o=[{id:'a',x:0,y:0,start:{x:0,y:0,scale:100}},{id:'b',x:100,y:40,start:{x:0,y:0,scale:100}}];
let p=planGroupScale(o,1.1,b);
a.deepEqual(p.map(v=>v.next),[{x:-5,y:-2,scale:110},{x:5,y:2,scale:110}]);
a.deepEqual(planGroupScale(o,.9,b).map(v=>v.next),[{x:5,y:2,scale:90},{x:-5,y:-2,scale:90}]);
a.equal(planGroupScale(o,3,b),null);
a.equal(planGroupScale(o,1,b),null);
a.equal(planGroupScale([o[0]],1.1,b),null);
a.equal(planGroupScale([{...o[0],locked:true},o[1]],1.1,b),null);
a.equal(o[0].start.scale,100);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
