'use strict';
const fs=require('node:fs');
const path=require('node:path');
const html=fs.readFileSync(path.join(__dirname,'../studio/organizer.html'),'utf8');
const js=html.match(/<script>([\s\S]*?)<\/script>/)[1];
new Function(js);
const make=js.match(/^const by=id=>document\.getElementById\(id\),make=.*$/m)[0];
const item=js.match(/^function item\(parent,title,body\).*$/m)[0];
const history=js.slice(js.indexOf('function renderRememberHistory('),js.indexOf('// The settings resource',js.indexOf('function renderRememberHistory(')));
if(!history.startsWith('function renderRememberHistory('))throw Error('Missing history renderer');
class Node{
 constructor(tag){this.tag=tag;this.children=[];this.textContent='';this.className=''}
 append(...nodes){this.children.push(...nodes)}
 set innerHTML(_){throw Error('Unsafe HTML rendering')}
 text(){return [this.textContent,...this.children.map(x=>x.text())].join(' ')}
}
const doc={createElement:tag=>new Node(tag)};
const render=new Function('document',make+'\n'+item+'\n'+history+'\nreturn renderRememberHistory;')(doc);
let n=0;const ck=ok=>{if(!ok)throw Error('Assertion '+(n+1));n++};
let parent=new Node('section');render(parent,null);ck(parent.children.length===0);
render(parent,{items:[],hasMore:'false'});ck(parent.children.length===0);
render(parent,{items:Array(101).fill({}),hasMore:true});ck(parent.children.length===0);
render(parent,{items:[],hasMore:false});ck(parent.text().includes('Todavía no hay ocurrencias'));
ck(parent.text().includes('Aceptado por SMTP no significa recibido'));
const states=['MATERIALIZED','PENDING','LEASED','SMTP_ACCEPTED','FAILED','AMBIGUOUS','SUPPRESSED'];
const labels=['Registrado, no encolado','En espera','En procesamiento','Aceptado por SMTP','Fallo definitivo','Resultado incierto','Suprimido'];
parent=new Node('section');
render(parent,{items:states.map((state,i)=>({label:i===0?'<img src=x onerror=alert(1)>':'Regla '+i,plannedAt:'2027-01-01T10:00:00Z',state,attempts:i})),hasMore:true});
for(const label of labels)ck(parent.text().includes(label));
ck(parent.text().includes('<img src=x onerror=alert(1)>'));
ck(parent.text().includes('Se muestran las últimas 100'));
ck(parent.text().includes('Intentos: 6'));
ck(parent.children[0].children.filter(x=>x.tag==='div').length===7);
parent=new Node('section');render(parent,{items:[{label:'NO_VISIBLE',plannedAt:'bad',state:'__proto__',attempts:1},{label:'NO_VISIBLE',plannedAt:'bad',state:'SENT',attempts:1},{label:'NO_VISIBLE',plannedAt:'bad',state:'PENDING',attempts:'1'}],hasMore:false});
ck(!parent.text().includes('NO_VISIBLE'));
console.log(n+' Remember history UI checks passed');
