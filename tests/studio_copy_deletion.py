"""Isolated deletion logic regression; requires Node."""
import pathlib, subprocess
s=(pathlib.Path(__file__).resolve().parents[1]/"studio/pilot.html").read_text()
assert 'id="layersDeleteCopies"' in s
js=s[s.index("function planCopyDeletion("):s.index("function deletionPlan(")]+"""
const a=require('node:assert/strict');
const records=[{id:'a-copy-1',source:'a'},{id:'a-copy-2',source:'a'}];
const groups=[{id:'g',ids:['a','a-copy-1']},{id:'h',ids:['b','c','a-copy-2']}];
const overrides={'a':{x:1},'a-copy-1':{x:2},'a-copy-2':{x:3}};
let p=planCopyDeletion(records,groups,[],overrides,[{id:'a'},{id:'a-copy-1'}]);
a.deepEqual(p.ids,['a-copy-1']);
a.deepEqual(p.records,[records[1]]);
a.deepEqual(p.groups,[groups[1]]);
a.deepEqual(p.overrides,{'a':{x:1},'a-copy-2':{x:3}});
a.equal(records.length,2);a.equal(groups[0].ids.length,2);
a.equal(planCopyDeletion(records,groups,['a-copy-1'],overrides,[{id:'a-copy-1'}]),null);
a.equal(planCopyDeletion(records,groups,[],overrides,[{id:'a-copy-1',locked:true}]),null);
a.equal(planCopyDeletion(records,groups,[],overrides,[{id:'a'}]),null);
p=planCopyDeletion(records,groups,[],overrides,[{id:'a-copy-2'}]);
a.deepEqual(p.groups[1].ids,['b','c']);
"""
subprocess.run(['node','-'],input=js,text=True,encoding='utf-8',check=True)
