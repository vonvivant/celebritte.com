'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),path=require('node:path');
const root=path.join(__dirname,'..');
let n=0;const check=(value)=>{assert.ok(value);n++};
const source=fs.readFileSync(path.join(root,'src/Http/OrganizerUnsubscribeLab.php'),'utf8');
const page=source.match(/<script>([\s\S]*?)<\/script>/)[1];
function fixture(hash,results=[]){
 const button={disabled:true,onclick:null},status={textContent:''},calls=[],historyCalls=[];
 const ctx={location:{hash,pathname:'/mail-preferences-lab'},history:{replaceState(...args){historyCalls.push(args)}},document:{getElementById(id){return id==='confirm'?button:status}},fetch:async(url,opts)=>{calls.push([url,opts]);const r=results.shift();if(r instanceof Error)throw r;return {ok:r===true,json:async()=>({processed:r===true})}}};
 vm.runInNewContext(page,ctx);return {button,status,calls,historyCalls};
}
(async()=>{
 const t='a'.repeat(64);
 for(const hash of ['', '#bad','#'+'A'.repeat(64)]){
  const f=fixture(hash);check(f.button.disabled&&f.button.onclick===null&&f.calls.length===0);check(f.historyCalls.length===1&&f.historyCalls[0][2]==='/mail-preferences-lab');
 }
 const f=fixture('#'+t,[new Error('offline'),true]);
 check(!f.button.disabled&&f.calls.length===0&&f.historyCalls[0][2]==='/mail-preferences-lab');
 await f.button.onclick();check(!f.button.disabled&&f.calls.length===1&&f.status.textContent.includes('Reintentá'));
 const [url,opts]=f.calls[0];check(url==='/mail-preferences-lab'&&opts.method==='POST'&&opts.credentials==='omit'&&opts.redirect==='error'&&opts.cache==='no-store');
 check(opts.body==='token='+t&&opts.headers['Content-Type']==='application/x-www-form-urlencoded');
 await f.button.onclick();check(f.button.disabled&&f.calls.length===2&&f.status.textContent.includes('Solicitud procesada'));
 await f.button.onclick();check(f.calls.length===2);
 const html=fs.readFileSync(path.join(root,'studio/organizer.html'),'utf8');
 const full=html.match(/<script>([\s\S]*?)<\/script>/)[1];new vm.Script(full);
 const code=full.slice(full.indexOf('function renderMailSuppression('),full.indexOf('function renderRememberHistory('));
 const make=(tag,text)=>({tag,textContent:text,setAttribute(k,v){this[k]=v}});
 const context={make};vm.runInNewContext(code,context);
 const nodes=[];const parent={append(x){nodes.push(x)}};
 for(const v of [undefined,false,1,'true',null])context.renderMailSuppression(parent,v);
 check(nodes.length===0);
 context.renderMailSuppression(parent,true);check(nodes.length===1&&nodes[0].role==='status'&&nodes[0].textContent.includes('bloqueo global'));
 console.log(n+' optional mail UI checks passed');
})().catch(e=>{console.error(e);process.exitCode=1});
