'use strict';
// Exact client function, no network or DOM; real browser acceptance is separate.
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../studio/guest-client.js'),'utf8');
const start=source.indexOf('function readSharedCode('),end=source.indexOf('function initGuest(){',start);
assert.ok(start>=0&&end>start);
const parse=new Function(source.slice(start,end)+'\nreturn readSharedCode;')();
const p='/guest-view-lab/'+'a'.repeat(32)+'/'+'b'.repeat(32),token='c'.repeat(64);
let count=0;
function check(fragment,expected,opts={}){
 const loc={hash:fragment,pathname:opts.path??p,search:opts.search??''};
 let calls=0;const history={replaceState(state,title,url){calls++;assert.equal(state,null);assert.equal(url,loc.pathname+loc.search);if(opts.throw)throw Error('history unavailable');if(!opts.stale)loc.hash='';}};
 assert.equal(parse(loc,history,p).kind,expected);assert.equal(calls,fragment?1:0);count+=2;
}
check('','none');check('#access='+token,'code');
for(const bad of ['#access=','#access='+token+'x','#access='+token.toUpperCase(),'#token='+token,'#access='+token+'&x=1','#access=%63'+token.slice(1),'#access='+token+'#extra'])check(bad,'invalid');
check('#access='+token,'invalid',{path:'/other'});check('#access='+token,'invalid',{search:'?x=1'});check('#access='+token,'invalid',{throw:true});check('#access='+token,'invalid',{stale:true});
const location={hash:'#access='+token,pathname:p,search:''};const result=parse(location,{replaceState(){location.hash='';}},p);
assert.deepEqual(result,{kind:'code',code:token});count++;
console.log(count+' private shared-code checks passed');
