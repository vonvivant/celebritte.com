"""Group layout arithmetic, isolated from DOM."""
import pathlib, subprocess
s=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
js=s[s.index("function planGroupLayout("):s.index("function groupLayoutPlan(")]+"""
const a=require('node:assert/strict');
const b={x:[-100,100],y:[-100,100]};
const o=[0,20,100].map((x,i)=>({id:String(i),x,y:x,start:{x:0,y:0}}));
a.deepEqual(planGroupLayout(o,'x','distribute',b).map(v=>v.next.x),[0,30,0]);
a.deepEqual(planGroupLayout(o,'y','align',b).map(v=>v.next.y),[40,20,-60]);
a.equal(planGroupLayout(o.slice(0,2),'x','distribute',b),null);
a.equal(planGroupLayout(o,'z','align',b),null);
a.equal(planGroupLayout(o,'x','align',{...b,x:[-10,10]}),null);
a.equal(planGroupLayout([{...o[0],locked:true},...o.slice(1)],'x','align',b),null);
a.equal(o[1].start.x,0);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
