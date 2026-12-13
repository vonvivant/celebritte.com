"""Prepared pure regression for group snapping."""
import pathlib, subprocess
s=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
def extract(a,b): return s[s.index("function "+a+"("):s.index("function "+b+"(")]
js=extract("alignmentAxis","alignmentBounds")+extract("batchSnapOffsets","applyBatchDraft")+"""
const a=require('node:assert/strict');
const g={moving:{x:[0,10,20],y:[0,10,20]},targets:{x:[25],y:[35]},units:{x:1,y:1}};
const limits={x:[-100,100],y:[-100,100]};
a.deepEqual(batchSnapOffsets(g,3,13,limits,1),{dx:5,dy:15,x:25,y:35});
a.equal(batchSnapOffsets(g,-3,13,limits,-1).dx,-5);
a.equal(batchSnapOffsets(g,3,13,{...limits,x:[-3,3]},1).x,null);
a.equal(batchSnapOffsets({...g,units:{x:10,y:10}},3,13,limits,1).x,null);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
