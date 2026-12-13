"""Group rotation arithmetic; no browser claim."""
import pathlib, subprocess
s=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
js=s[s.index("function planGroupRotation("):s.index("function groupRotationPlan(")]+"""
const a=require('node:assert/strict');
const b={x:[-100,100],y:[-100,100],rotation:[-180,180]};
const o=[{id:'a',x:0,y:0,start:{x:0,y:0,rotation:170}},{id:'b',x:100,y:0,start:{x:0,y:0,rotation:0}}];
let p=planGroupRotation(o,90,b);
a.deepEqual(p.map(v=>v.next),[{x:50,y:-50,rotation:-100},{x:-50,y:50,rotation:90}]);
a.equal(planGroupRotation(o,360,b),null);
a.equal(planGroupRotation([o[0]],15,b),null);
a.equal(planGroupRotation([{...o[0],locked:true},o[1]],15,b),null);
a.equal(planGroupRotation(o,90,{...b,x:[-10,10]}),null);
a.equal(o[0].start.rotation,170);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
