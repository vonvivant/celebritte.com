// Read only a server-projected published model, never the private editor JSON.
// Reconstruct only safe render fields and validate with the same Studio data boundary.
const publishedKeys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
function guestState(project){
 projectRecord(project,[...publishedKeys,'art','blocks']);
 const design=designs.find(d=>d[0]===project.id);if(!design)projectFail();
 projectRecord(project.art,['copies','overrides']);
 serial=0;const model=fresh(design);
 for(const key of publishedKeys)model[key]=project[key];
 if(!Array.isArray(project.blocks)||project.blocks.length>16)projectFail();
 model.blocks=project.blocks.map((b,i)=>{projectRecord(b,['type','title','body']);return {id:'b'+(i+1),type:b.type,title:b.title,body:b.body,image:''};});
 model.layerCopies={[model.style]:project.art.copies};if(model.style==='botanical')model.botanicalObjects=project.art.overrides;else model.plateObjects=project.art.overrides;
 return validateProject(model).state;
}
function render(){
 const p=by('preview');if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}
 p.className='page '+state.style+' density-'+state.density+' motion-'+state.motion;p.replaceChildren();
 for(const [k,v] of Object.entries({bg:state.bg,ink:state.ink,accent:state.accent,paper:state.paper,head:Object.hasOwn(fonts,state.font)?fonts[state.font]:fonts.serif,body:Object.hasOwn(fonts,state.bodyFont)?fonts[state.bodyFont]:fonts.sans,space:state.space+'px',radius:state.radius+'px'}))p.style.setProperty('--'+k,v);
 if(showCard){p.append(cardPreview());applyTypography(p);return;}
 const hero=el('div');hero.className='hero';if(state.style==='botanical')addBotanicalArt(hero);
 if(state.ornament==='on'&&state.style==='floral'){const art=ornament(state.style),mirror=art.cloneNode(true);mirror.classList.add('mirror');hero.append(art,mirror);}
 if(state.ornament==='on'&&state.density==='advanced'&&state.style!=='botanical')hero.append(detailLayer(state.style));
 const mark=el('span',state.mark);mark.className='mark';mark.setAttribute('aria-hidden','true');const eyebrow=el('span',state.kicker);eyebrow.className='eyebrow';appendInvitationPlate(hero);hero.append(mark,eyebrow,el('h1',state.title),el('p',state.intro),el('p',state.date+' · '+state.place));p.append(hero);
 const sections=el('div');sections.className='sections';for(const block of state.blocks){const s=el('section');s.className='section';s.dataset.type=block.type;s.append(el('h2',block.title),el('p',block.body));sections.append(s);}
 p.append(sections,el('footer','Celebritte · Invitación'));applyTypography(p);watchSections(sections);
}
const path=/^\/guest-view-lab\/([0-9a-f]{32})\/([0-9a-f]{32})$/.exec(document.body.dataset.labPath||'');
const endpoint=path?'/guest-event-lab/'+path[1]+'/'+path[2]:null;
let busy=false,epoch=0;
function status(message){by('status').textContent=message;}
function clearView(){if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}state=null;showCard=true;by('preview').replaceChildren();by('guest-content').hidden=true;by('access').hidden=false;by('token').value='';}
function controls(){for(const id of ['redeem','reload','card','refresh','leave'])by(id).disabled=!endpoint||busy;by('token').disabled=!endpoint||busy;}
async function request(suffix='',options={}){return fetch(endpoint+suffix,{credentials:'same-origin',cache:'no-store',redirect:'error',...options});}
async function read(ticket){
 const r=await request();if(ticket!==epoch)return;
 if(r.status===404){status('La invitación no está disponible o requiere un código.');return;}
 if(!r.ok)throw Error('Consulta no confirmada');
 const data=await r.json();if(ticket!==epoch)return;
 state=guestState(data.project);showCard=true;by('guest-content').hidden=false;by('access').hidden=true;render();status('');
}
async function action(op){
 if(busy||!endpoint)return;
 let code='';if(op==='redeem'){code=by('token').value;if(!/^[0-9a-f]{64}$/.test(code)){by('token').value='';status('Revisá el código de acceso.');return;}}
 busy=true;const ticket=epoch;clearView();controls();status('Consultando…');
 try{
  if(op==='redeem'){const r=await request('/redeem',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'token='+code});code='';if(ticket!==epoch)return;if(r.status!==204){status('Código no disponible. Solicitá otro al anfitrión si ya fue canjeado.');return;}}
  if(op==='leave'){const r=await request('/leave',{method:'POST'});if(ticket!==epoch)return;if(r.status!==204)throw Error('Cierre no confirmado');status('Acceso cerrado.');return;}
  await read(ticket);
 }catch{if(ticket===epoch){clearView();status('No se pudo confirmar el acceso. Volvé a consultar.');}}
 finally{code='';if(ticket===epoch){busy=false;controls();}}
}
function initGuest(){
 by('redeem').onclick=()=>action('redeem');by('reload').onclick=()=>action('read');by('refresh').onclick=()=>action('read');by('leave').onclick=()=>action('leave');by('card').onclick=()=>{if(state){showCard=true;render();}};
 window.addEventListener('pagehide',()=>{epoch++;busy=false;clearView();controls();});window.addEventListener('pageshow',e=>{if(e.persisted&&endpoint)action('read');});
 controls();if(endpoint)action('read');else status('Vista de laboratorio sin contexto autorizado.');
}
initGuest();
