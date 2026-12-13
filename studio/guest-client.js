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
 clearRsvp();const p=by('preview');if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}
 p.className='page '+state.style+' density-'+state.density+' motion-'+state.motion;p.replaceChildren();
 for(const [k,v] of Object.entries({bg:state.bg,ink:state.ink,accent:state.accent,paper:state.paper,head:Object.hasOwn(fonts,state.font)?fonts[state.font]:fonts.serif,body:Object.hasOwn(fonts,state.bodyFont)?fonts[state.bodyFont]:fonts.sans,space:state.space+'px',radius:state.radius+'px'}))p.style.setProperty('--'+k,v);
 if(showCard){p.append(cardPreview());applyTypography(p);return;}
 const hero=el('div');hero.className='hero';if(state.style==='botanical')addBotanicalArt(hero);
 if(state.ornament==='on'&&state.style==='floral'){const art=ornament(state.style),mirror=art.cloneNode(true);mirror.classList.add('mirror');hero.append(art,mirror);}
 if(state.ornament==='on'&&state.density==='advanced'&&state.style!=='botanical')hero.append(detailLayer(state.style));
 const mark=el('span',state.mark);mark.className='mark';mark.setAttribute('aria-hidden','true');const eyebrow=el('span',state.kicker);eyebrow.className='eyebrow';appendInvitationPlate(hero);hero.append(mark,eyebrow,el('h1',state.title),el('p',state.intro),el('p',state.date+' · '+state.place));p.append(hero);
 const sections=el('div');sections.className='sections';let rsvpAdded=false;for(const block of state.blocks){const s=el('section');s.className='section';s.dataset.type=block.type;s.append(el('h2',block.title),el('p',block.body));if(block.type==='rsvp'&&!rsvpAdded){rsvpAdded=true;const button=el('button','Consultar asistencia');button.type='button';button.className='demo guest-rsvp-trigger';button.setAttribute('aria-controls','rsvp-panel');button.onclick=()=>rsvpAction();s.append(button);}sections.append(s);}
 p.append(sections,el('footer','Celebritte · Invitación'));applyTypography(p);watchSections(sections);
}
const path=/^\/guest-view-lab\/([0-9a-f]{32})\/([0-9a-f]{32})$/.exec(document.body.dataset.labPath||'');
const endpoint=path?'/guest-event-lab/'+path[1]+'/'+path[2]:null;
let busy=false,epoch=0;

// Family RSVP is loaded on demand, not included in the public render model.
let rsvp=null;
function clearRsvp(){
 rsvp=null;by('rsvp-panel').hidden=true;by('rsvp-summary').textContent='';by('rsvp-status').value='pending';by('rsvp-count').value='';by('rsvp-count').removeAttribute('max');
}
function rsvpSnapshot(raw){
 projectRecord(raw,['capacity','confirmed','status','version','csrf']);
 if(!Number.isInteger(raw.capacity)||raw.capacity<1||raw.capacity>1000000||!Number.isInteger(raw.confirmed)||raw.confirmed<0||raw.confirmed>raw.capacity||!['pending','confirmed','declined'].includes(raw.status)||(raw.status==='confirmed'?raw.confirmed<1:raw.confirmed!==0)||typeof raw.version!=='string'||!/^[1-9][0-9]{0,17}$/.test(raw.version)||typeof raw.csrf!=='string'||!/^[1-9][0-9]{0,18}\.[0-9a-f]{64}$/.test(raw.csrf))throw Error('Invalid RSVP snapshot');
 return raw;
}
function rsvpControls(){
 by('rsvp-panel').disabled=busy||!rsvp;by('rsvp-count').disabled=by('rsvp-status').value!=='confirmed';
 by('rsvp-save').disabled=!rsvp||rsvp.version==='999999999999999999';
 for(const button of by('preview').querySelectorAll('.guest-rsvp-trigger'))button.disabled=busy;
}
async function loadRsvp(ticket){
 const response=await request('/rsvp');if(ticket!==epoch)return false;
 if(response.status===404){clearRsvp();return false;}
 if(!response.ok)throw Error('RSVP unavailable');
 const data=await response.json();if(ticket!==epoch)return false;
 rsvp=rsvpSnapshot(data);by('rsvp-summary').textContent='Tu invitación incluye hasta '+rsvp.capacity+' '+(rsvp.capacity===1?'persona.':'personas.');by('rsvp-status').value=rsvp.status;by('rsvp-count').max=String(rsvp.capacity);by('rsvp-count').value=String(rsvp.confirmed||1);by('rsvp-panel').hidden=false;return true;
}
async function rsvpAction(save=false){
 if(busy||!endpoint||!state||showCard||(save&&!rsvp))return;
 const previous=rsvp;let payload=null;
 if(save){
  const selected=by('rsvp-status').value,value=by('rsvp-count').value;
  const confirmed=selected==='confirmed'&&/^[1-9][0-9]{0,6}$/.test(value)?Number(value):0;
  if(previous.version==='999999999999999999'||!['pending','confirmed','declined'].includes(selected)||(selected==='confirmed'&&(confirmed<1||confirmed>previous.capacity))){status('Revisá el cupo de tu invitación.');return;}
  payload={version:previous.version,status:selected,confirmed};
 }
 busy=true;const ticket=epoch;clearRsvp();controls();status('Consultando asistencia…');
 try{
  let message='';if(save){
   const response=await request('/rsvp',{method:'POST',headers:{'Content-Type':'application/json','X-Celebritte-CSRF':previous.csrf},body:JSON.stringify(payload)});
   if(ticket!==epoch)return;
   if(response.status===404){clearView();await read(ticket);if(ticket===epoch&&state)status('No hay una invitación familiar habilitada.');return;}
   if(response.status===409||response.status===403)message='El estado cambió o venció la autorización. Revisá los datos antes de volver a guardar.';
   else if(response.ok){const result=await response.json();if(ticket!==epoch)return;if(!['UPDATED','UNCHANGED'].includes(result.result))throw Error('Unexpected RSVP result');message='Tu respuesta quedó confirmada.';}
   else throw Error('RSVP not confirmed');
  }
  const available=await loadRsvp(ticket);if(ticket!==epoch)return;
  if(!available){clearView();await read(ticket);if(ticket===epoch&&state)status('No hay una invitación familiar habilitada.');return;}
  status(message);
 }catch{if(ticket===epoch){clearRsvp();status('No se pudo confirmar la asistencia. Consultá el estado antes de reintentar.');}}
 finally{if(ticket===epoch){busy=false;controls();if(rsvp){by('rsvp-panel').scrollIntoView({block:'nearest'});by('rsvp-status').focus();}}}
}
function status(message){by('status').textContent=message;}
function clearView(){clearRsvp();if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}state=null;showCard=true;by('preview').replaceChildren();by('guest-content').hidden=true;by('access').hidden=false;by('token').value='';}
function controls(){for(const id of ['redeem','reload','card','refresh','leave'])by(id).disabled=!endpoint||busy;by('token').disabled=!endpoint||busy;rsvpControls();}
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
 by('rsvp-status').onchange=rsvpControls;by('rsvp-save').onclick=()=>rsvpAction(true);by('rsvp-cancel').onclick=clearRsvp;
 by('redeem').onclick=()=>action('redeem');by('reload').onclick=()=>action('read');by('refresh').onclick=()=>action('read');by('leave').onclick=()=>action('leave');by('card').onclick=()=>{if(state){showCard=true;render();}};
 window.addEventListener('pagehide',()=>{epoch++;busy=false;clearView();controls();});window.addEventListener('pageshow',e=>{if(e.persisted&&endpoint)action('read');});
 controls();if(endpoint)action('read');else status('Vista de laboratorio sin contexto autorizado.');
}
initGuest();
