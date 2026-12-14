// Read only a server-projected published model, never the private editor JSON.
// Reconstruct only safe render fields and validate with the same Studio data boundary.
const publishedKeys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
function guestState(project){
 const hasMedia=Object.hasOwn(project,'media');projectRecord(project,[...publishedKeys,'art','blocks',...(hasMedia?['media']:[])]);
 const design=designs.find(d=>d[0]===project.id);if(!design)projectFail();
 projectRecord(project.art,['copies','overrides']);
 serial=0;const model=fresh(design);
 for(const key of publishedKeys)model[key]=project[key];
 if(!Array.isArray(project.blocks)||project.blocks.length>16)projectFail();
 model.blocks=project.blocks.map((b,i)=>{projectRecord(b,['type','title','body']);return {id:'b'+(i+1),type:b.type,title:b.title,body:b.body,image:''};});
 if(hasMedia){
  const media=project.media,keys=['image','cardPhoto','photoShape','photoFit','photoX','photoY','blocks'];projectRecord(media,keys);
  if(!Array.isArray(media.blocks)||media.blocks.length!==model.blocks.length)projectFail();
  for(const value of [media.image,...media.blocks])if(typeof value!=='string'||(value!==''&&!value.startsWith('data:image/png;base64,')))projectFail();
  for(const key of keys.slice(0,-1))model[key]=media[key];model.blocks.forEach((block,i)=>block.image=media.blocks[i]);
 }
 model.layerCopies={[model.style]:project.art.copies};if(model.style==='botanical')model.botanicalObjects=project.art.overrides;else model.plateObjects=project.art.overrides;
 return validateProject(model).state;
}
function render(){
 clearRsvp();clearInbox(true);const p=by('preview');if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}
 p.className='page '+state.style+' density-'+state.density+' motion-'+state.motion;p.replaceChildren();
 for(const [k,v] of Object.entries({bg:state.bg,ink:state.ink,accent:state.accent,paper:state.paper,head:Object.hasOwn(fonts,state.font)?fonts[state.font]:fonts.serif,body:Object.hasOwn(fonts,state.bodyFont)?fonts[state.bodyFont]:fonts.sans,space:state.space+'px',radius:state.radius+'px'}))p.style.setProperty('--'+k,v);
 if(showCard){p.append(cardPreview());applyTypography(p);if(privateArtwork&&endpoint)appendPrivateArtworkLinks(p);return;}
 const hero=el('div');hero.className='hero';if(state.style==='botanical')addBotanicalArt(hero);
 if(state.ornament==='on'&&state.style==='floral'){const art=ornament(state.style),mirror=art.cloneNode(true);mirror.classList.add('mirror');hero.append(art,mirror);}
 if(state.ornament==='on'&&state.density==='advanced'&&state.style!=='botanical')hero.append(detailLayer(state.style));
 const mark=el('span',state.mark);mark.className='mark';mark.setAttribute('aria-hidden','true');const eyebrow=el('span',state.kicker);eyebrow.className='eyebrow';appendInvitationPlate(hero);hero.append(mark,eyebrow,el('h1',state.title),el('p',state.intro),el('p',state.date+' · '+state.place));if(state.image)hero.append(invitationPhoto());p.append(hero);
 const sections=el('div');sections.className='sections';let rsvpAdded=false,inboxAdded=false;for(const block of state.blocks){const s=el('section');s.className='section';s.dataset.type=block.type;s.append(el('h2',block.title),el('p',block.body));if(block.image){const img=el('img');img.src=block.image;img.alt='Fotografía de sección';s.append(img);}if(block.type==='rsvp'&&!rsvpAdded){rsvpAdded=true;const button=el('button','Consultar asistencia');button.type='button';button.className='demo guest-rsvp-trigger';button.setAttribute('aria-controls','rsvp-panel');button.onclick=()=>rsvpAction();s.append(button);}if(block.type==='wishes'&&!inboxAdded){inboxAdded=true;const button=el('button','Mensajes y buenos deseos');button.type='button';button.className='demo guest-inbox-trigger';button.setAttribute('aria-controls','inbox-panel');button.onclick=()=>inboxAction();s.append(button);}if(block.type==='agenda'||block.type==='gifts'){const button=el('button',block.type==='agenda'?'Consultar cronograma':'Consultar lista de deseos');button.type='button';button.className='demo guest-details-trigger';const output=el('div');output.className='guest-details';output.setAttribute('aria-live','polite');button.onclick=()=>detailsAction(block.type,output);s.append(button,output);}sections.append(s);}
 p.append(sections,el('footer','Celebritte · Invitación'));applyTypography(p);watchSections(sections);
}
const path=/^\/guest-view-lab\/([0-9a-f]{32})\/([0-9a-f]{32})$/.exec(document.body.dataset.labPath||'');
const endpoint=path?'/guest-event-lab/'+path[1]+'/'+path[2]:null;
let privateArtwork=false,privateArtworkDownloads=false;
function appendPrivateArtworkLinks(p){
 const add=(suffix,label)=>{const link=el('a',label);link.className='guest-private-artwork';link.href=endpoint+'/card/artwork'+suffix;link.rel='noopener noreferrer';p.append(link);};
 add('','Ver tarjeta privada');add('-portrait','Tarjeta privada 9:16');add('-square','Tarjeta privada 1:1');
 if(privateArtworkDownloads){p.append(el('p','Los archivos descargados son copias privadas que no se pueden revocar. No los compartas.'));
  for(const [preset,label] of [['portrait','9:16'],['square','1:1']])for(const kind of ['pdf','png','jpg'])add('-'+preset+'/download.'+kind,'Descargar '+label+' '+kind.toUpperCase());}
}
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
 busy=true;const ticket=epoch;clearInbox(true);clearRsvp();controls();status('Consultando asistencia…');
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
// Inbox is a separate authorized, paginated view; pending text is tab-local; an explicitly saved non-secret request ID can be reused.
let inbox=null,pendingInbox=null;
function clearInbox(keepPending=false){
 inbox=null;if(!keepPending)pendingInbox=null;by('inbox-panel').hidden=true;by('inbox-send-panel').hidden=true;by('wish-list').replaceChildren();by('wish-page').textContent='';by('inbox-pending').textContent='';by('inbox-kind').value='message';by('inbox-body').value='';by('inbox-request-id').value='';
}
function inboxSnapshot(raw,page){
 projectRecord(raw,['canSend','wishes','page','hasMore','csrf']);
 if(typeof raw.canSend!=='boolean'||raw.page!==page||typeof raw.hasMore!=='boolean'||!Array.isArray(raw.wishes)||raw.wishes.length>100||(page===9&&raw.hasMore)||(raw.canSend?(typeof raw.csrf!=='string'||!/^[1-9][0-9]{0,18}\.[0-9a-f]{64}$/.test(raw.csrf)):raw.csrf!==null))throw Error('Invalid inbox snapshot');
 for(const row of raw.wishes){projectRecord(row,['body','createdAt']);if(typeof row.body!=='string'||new TextEncoder().encode(row.body).length>4000||!Number.isSafeInteger(row.createdAt)||row.createdAt<1||row.createdAt>253402300799)throw Error('Invalid wish');}
 return raw;
}
function inboxControls(){
 by('inbox-panel').disabled=busy||!inbox;by('inbox-prev').disabled=!inbox||inbox.page===0;by('inbox-next').disabled=!inbox?.hasMore;
 by('inbox-request-id').readOnly=!!pendingInbox;by('inbox-kind').disabled=!!pendingInbox;by('inbox-body').disabled=!!pendingInbox;by('inbox-discard').hidden=!pendingInbox;by('inbox-send').textContent=pendingInbox?'Reintentar el mismo envío':'Enviar';by('inbox-send').disabled=!inbox?.canSend;
 for(const button of by('preview').querySelectorAll('.guest-inbox-trigger'))button.disabled=busy;
}
function renderInbox(){
 const target=by('wish-list');target.replaceChildren();
 for(const row of inbox.wishes){const article=el('article');article.className='guest-wish';article.append(el('p',row.body));target.append(article);}
 if(!inbox.wishes.length)target.append(el('p','No hay deseos publicados en esta página.'));
 by('wish-page').textContent='Página '+(inbox.page+1);by('inbox-send-panel').hidden=!inbox.canSend;
 if(!inbox.canSend){pendingInbox=null;by('inbox-body').value='';by('inbox-request-id').value='';}
 if(inbox.canSend&&!pendingInbox&&!by('inbox-request-id').value)by('inbox-request-id').value=requestId();
 if(pendingInbox){by('inbox-kind').value=pendingInbox.kind;by('inbox-body').value=pendingInbox.body;by('inbox-request-id').value=pendingInbox.requestId;}
 by('inbox-pending').textContent=pendingInbox?'El envío anterior no quedó confirmado. Reintentá con el mismo identificador para evitar duplicados.':'';by('inbox-panel').hidden=false;
}
async function loadInbox(ticket,page){
 inbox=null;by('wish-list').replaceChildren();by('wish-page').textContent='';
 const response=await request('/inbox'+(page?'/page/'+page:''));if(ticket!==epoch)return false;
 if(response.status===404){clearInbox();return false;}
 if(!response.ok)throw Error('Inbox unavailable');
 const data=await response.json();if(ticket!==epoch)return false;inbox=inboxSnapshot(data,page);renderInbox();return true;
}
function validInboxText(value){return typeof value==='string'&&value.trim()!==''&&new TextEncoder().encode(value).length<=4000&&!/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/.test(value);}
function requestId(){return Array.from(crypto.getRandomValues(new Uint8Array(16)),v=>v.toString(16).padStart(2,'0')).join('');}
async function inboxAction(op='read',page=0){
 if(busy||!endpoint||!state||showCard||!Number.isInteger(page)||page<0||page>9||(op==='send'&&!inbox?.canSend))return;
 if(op==='send'&&!pendingInbox){const kind=by('inbox-kind').value,body=by('inbox-body').value;if(!['message','wish'].includes(kind)||!validInboxText(body)){status('Escribí un texto de hasta 4000 bytes.');return;}const id=by('inbox-request-id').value;if(!/^[0-9a-f]{32}$/.test(id)){status('Revisá el código de reintento: debe contener 32 caracteres hexadecimales en minúscula.');return;}pendingInbox={requestId:id,kind,body};}
 const previous=inbox;busy=true;const ticket=epoch;clearRsvp();by('inbox-panel').hidden=true;by('wish-list').replaceChildren();by('wish-page').textContent='';controls();status('Consultando mensajes…');let confirmed=false;
 try{
  let message='';if(op==='send'){
   // Always refresh authorization before an explicit retry, but never repeat a POST automatically.
   if(!await loadInbox(ticket,previous.page)){if(ticket===epoch){clearView();await read(ticket);}return;}
   if(ticket!==epoch)return;if(!inbox.canSend||!pendingInbox){status('El envío ya no está habilitado.');return;}
   const response=await request('/inbox',{method:'POST',headers:{'Content-Type':'application/json','X-Celebritte-CSRF':inbox.csrf},body:JSON.stringify(pendingInbox)});
   if(ticket!==epoch)return;
   if(response.status===404){clearView();await read(ticket);return;}
   if(response.status===409)message='Se alcanzó un límite o existe un conflicto. No se creó un nuevo envío confirmado.';
   else if(response.ok){const result=await response.json();if(ticket!==epoch)return;if(!['SUBMITTED','ALREADY_SUBMITTED'].includes(result.result))throw Error('Unexpected inbox result');confirmed=true;pendingInbox=null;by('inbox-body').value='';by('inbox-request-id').value='';message='Mensaje recibido. Los deseos requieren aprobación para aparecer.';}
   else throw Error('Inbox not confirmed');
  }
  if(!await loadInbox(ticket,page)){if(ticket===epoch){clearView();await read(ticket);}return;}
  if(ticket===epoch)status(message);
 }catch{if(ticket===epoch){if(inbox)renderInbox();else clearInbox(true);status(confirmed?'El envío fue confirmado, pero no se pudo recargar la lista.':'No se pudo confirmar la operación. Consultá el estado o reintentá el mismo envío.');}}
 finally{if(ticket===epoch){busy=false;controls();if(inbox&&!by('inbox-panel').hidden)by('inbox-panel').scrollIntoView({block:'nearest'});}}
}
function discardInbox(){
 if(!pendingInbox||busy)return;if(!confirm('El envío podría haber sido recibido. ¿Descartar este intento?'))return;
 pendingInbox=null;by('inbox-body').value='';by('inbox-request-id').value='';if(inbox)renderInbox();controls();status('Intento descartado.');
}
// Provider links contain only the explicitly shared activity title and UTC instants.
// Do not embed guest session, event IDs, source URLs or private fields.
function guestCalendarLinks(row){
 if(typeof row.title!=='string'||row.title.length<1||row.title.length>400||/[\x00-\x1f\x7f-\x9f]/.test(row.title)||!validGuestInstant(row.start)||!validGuestInstant(row.end)||row.start>=row.end)throw Error('Invalid activity');
 const query=values=>Object.entries(values).map(([key,value])=>encodeURIComponent(key)+'='+encodeURIComponent(value)).join('&');
 const dates=[row.start,row.end].map(v=>v.replace(/[-:]/g,'')).join('/');
 const google='https://calendar.google.com/calendar/render?'+query({action:'TEMPLATE',text:row.title,dates});
 const outlook=query({path:'/calendar/action/compose',rru:'addevent',subject:row.title,startdt:row.start,enddt:row.end});
 return {google,outlook:'https://outlook.live.com/calendar/0/deeplink/compose?'+outlook,outlook365:'https://outlook.office.com/calendar/0/deeplink/compose?'+outlook};
}
function guestCalendarActions(row,main=false){
 const urls=guestCalendarLinks(row),wrap=el('div');wrap.className='tools';
 for(const [key,label] of [['google','Google Calendar'],['outlook','Outlook.com'],['outlook365','Microsoft 365']]){
  const button=el('button',label);button.type='button';
  // Explicit user choice: a provider receives title/time only after confirmation.
  button.onclick=()=>{if(busy||!state||(!main&&showCard)||!confirm('Se compartirán el título y el horario '+(main?'del evento':'de esta actividad')+' con '+label+'. ¿Continuar?'))return;window.open(urls[key],'_blank','noopener,noreferrer');};
  wrap.append(button);
 }
 return wrap;
}
// Fetch current guest-visible rows on explicit request; never retain them across a render or access reload.
async function detailsAction(type,output){
 if(busy||!endpoint||!state||showCard||!['agenda','gifts'].includes(type))return;
 busy=true;const ticket=epoch;output.replaceChildren();controls();status('Consultando información del evento…');
 try{
  const response=await request('/details');if(ticket!==epoch)return;
  if(response.status===404){clearView();await read(ticket);return;}
  if(!response.ok)throw Error('Details unavailable');
  const data=await response.json();if(ticket!==epoch)return;
  projectRecord(data,['schedule','wishlist']);
  const rows=type==='agenda'?data.schedule:data.wishlist;
  if(!Array.isArray(rows)||rows.length>500)throw Error('Invalid details');
  const nodes=rows.map(row=>{
   const article=el('article');article.className='guest-wish';
   if(type==='agenda'){
    projectRecord(row,['title','start','end']);
    if(typeof row.title!=='string'||!validGuestInstant(row.start)||!validGuestInstant(row.end)||row.start>=row.end)throw Error('Invalid schedule');
    article.append(el('strong',row.title),el('p',row.start.slice(0,10)+' '+row.start.slice(11,16)+' – '+row.end.slice(0,10)+' '+row.end.slice(11,16)+' (UTC)'),guestCalendarActions(row));
   }else{
    projectRecord(row,['title','description','quantity','status','link']);
    if(typeof row.title!=='string'||typeof row.description!=='string'||!Number.isInteger(row.quantity)||row.quantity<1||row.quantity>10000||!['desired','reserved','received'].includes(row.status))throw Error('Invalid gift');
    const labels={desired:'Deseado',reserved:'Reservado',received:'Recibido'};
    article.append(el('strong',row.title),el('p',row.description),el('p','Cantidad: '+row.quantity+' · '+labels[row.status]));
    if(row.link!==null){
     if(typeof row.link!=='string'||row.link.length>2048)throw Error('Invalid gift link');
     const url=new URL(row.link);if(url.protocol!=='https:'||url.username||url.password)throw Error('Invalid gift link');
     const link=el('a','Ver enlace externo');link.href=url.href;link.target='_blank';link.rel='noopener noreferrer';article.append(link);
    }
   }
   return article;
  });
  if(type==='agenda'&&nodes.length){
   const download=el('a','Descargar cronograma (.ics) · Apple Calendar y otros');download.href=endpoint+'/agenda.ics';download.download='celebritte-agenda.ics';
   nodes.push(download,el('p','Es una copia del cronograma compartido, no una suscripción a cambios. No la compartas sin autorización.'));
  }
  output.replaceChildren(...(nodes.length?nodes:[el('p','No hay elementos compartidos por el anfitrión.')]));
  status('');
 }catch{if(ticket===epoch){output.replaceChildren();status('No se pudo consultar la información. Volvé a intentar.');}}
 finally{if(ticket===epoch){busy=false;controls();}}
}
function validGuestInstant(value){
 if(typeof value!=='string'||value.length!==20||!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/.test(value)||value.startsWith('0000'))return false;
 // Date.parse normalizes some invalid civil dates; require the same canonical UTC instant as PHP.
 const timestamp=Date.parse(value);return Number.isFinite(timestamp)&&new Date(timestamp).toISOString().replace('.000Z','Z')===value;
}
// Present the event's civil time, not the guest device's local time. UTC remains authoritative.
function mainCalendarTime(value){
 const utc=v=>v.slice(0,10)+' '+v.slice(11,19)+' +00:00';
 try{
  const format=new Intl.DateTimeFormat('en-GB',{timeZone:value.zone,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23',timeZoneName:'longOffset'});
  const display=v=>{const parts=Object.fromEntries(format.formatToParts(new Date(v)).map(x=>[x.type,x.value]));return parts.year+'-'+parts.month+'-'+parts.day+' '+parts.hour+':'+parts.minute+':'+parts.second+' '+(parts.timeZoneName==='GMT'?'+00:00':parts.timeZoneName.replace(/^GMT/,''));};
  return display(value.start)+' — '+display(value.end)+' · '+value.zone;
 }catch{return utc(value.start)+' — '+utc(value.end)+' · UTC (zona del evento: '+value.zone+')';}
}
function renderMainCalendar(value){
 const panel=by('main-calendar');panel.replaceChildren();panel.hidden=true;
 if(value===undefined)return;
 projectRecord(value,['title','start','end','zone']);
 if(typeof value.zone!=='string'||value.zone.length>80||!/^[A-Za-z0-9_+/-]+$/.test(value.zone))throw Error('Invalid calendar zone');
 const buttons=guestCalendarActions(value,true),link=el('a','Agregar evento al calendario (.ics) · Apple Calendar y otros');
 link.href=endpoint+'/calendar.ics';link.download='celebritte-event.ics';
 panel.append(el('h2','Fecha principal del evento'),el('p',mainCalendarTime(value)),buttons,link,el('p','El archivo es una copia, no una suscripción. No se actualiza ni revoca automáticamente.'));
 panel.hidden=false;
}
function status(message){by('status').textContent=message;}
// Optional recipient choice is distinct from a redeemed guest session. No automatic opt-in.
let mailChoice=null;
function clearMailConsent(){
 mailChoice=null;by('mail-preferences').hidden=true;by('mail-code').value='';by('mail-choice').textContent='';by('mail-status').textContent='';
}
function mailConsentControls(){
 by('mail-open').disabled=busy||!endpoint;
 by('mail-close').disabled=busy;
 by('mail-code').disabled=busy||!mailChoice;
 by('mail-enable').disabled=busy||!mailChoice||Number(mailChoice.version)>=2147483646||!/^[0-9a-f]{64}$/.test(by('mail-code').value)||by('mail-code').value.length!==64;
 by('mail-withdraw').disabled=busy||!mailChoice||mailChoice.version==='0';
}
function validMailChoice(value){
 return value&&typeof value==='object'&&!Array.isArray(value)&&Object.keys(value).length===4&&['version','enabled','expiresAt','csrf'].every(k=>Object.hasOwn(value,k))&&
  typeof value.version==='string'&&/^(0|[1-9][0-9]{0,9})$/.test(value.version)&&Number(value.version)<=2147483647&&
  typeof value.enabled==='boolean'&&typeof value.csrf==='string'&&/^[1-9][0-9]{0,18}\.[0-9a-f]{64}$/.test(value.csrf)&&
  (value.enabled?value.version!=='0'&&Number.isSafeInteger(value.expiresAt)&&value.expiresAt>0&&value.expiresAt<=253402300799:value.expiresAt===null);
}
async function mailConsentAction(op){
 if(busy||!endpoint||!['read','enable','withdraw'].includes(op))return;
 let token=null;
 if(op!=='read'){
  if(!mailChoice)return;
  if(op==='enable'){
   token=by('mail-code').value;if(token.length!==64||!/^[0-9a-f]{64}$/.test(token)||Number(mailChoice.version)>=2147483646)return;
  }else if(mailChoice.version==='0')return;
  if(!confirm(op==='enable'?'¿Autorizar correos de invitación para este evento a la dirección verificada de tu cuenta? El código no se canjeará.':'¿Retirar el permiso para futuros correos de invitación de este evento?'))return;
 }
 const ticket=epoch,choice=mailChoice;busy=true;mailChoice=null;by('mail-preferences').hidden=false;by('mail-status').textContent='Consultando preferencia…';controls();
 try{
  if(op!=='read'){
   const result=await request('/mail-consent',{method:'POST',headers:{'Content-Type':'application/json','X-Celebritte-CSRF':choice.csrf},body:JSON.stringify({version:choice.version,enabled:op==='enable',token})});token=null;
   if(ticket!==epoch)return;
   by('mail-code').value='';
   if(!result.ok)throw Error('Choice not confirmed');
   const data=await result.json();if(ticket!==epoch)return;
   if(!['ENABLED','WITHDRAWN','UNCHANGED'].includes(data.result))throw Error('Choice not confirmed');
  }
  const r=await request('/mail-consent');if(ticket!==epoch)return;
  if(r.status===403||r.status===404){by('mail-code').value='';by('mail-choice').textContent='';by('mail-status').textContent='Esta opción requiere una cuenta verificada y el servicio de correo habilitado. Iniciá sesión y volvé a consultar.';return;}
  if(!r.ok)throw Error('Choice unavailable');
  const data=await r.json();if(ticket!==epoch)return;
  if(!validMailChoice(data))throw Error('Choice invalid');
  mailChoice=data;by('mail-choice').textContent=data.enabled?'Permiso registrado hasta '+new Date(data.expiresAt*1000).toISOString().slice(0,10)+' (UTC), sujeto a la vigencia de la publicación.':'No hay un permiso vigente registrado.';
  if(op==='read'&&!by('mail-code').value&&/^[0-9a-f]{64}$/.test(by('token').value)&&by('token').value.length===64)by('mail-code').value=by('token').value;
  by('mail-status').textContent=op==='read'?'':op==='enable'?'Preferencia guardada. No se envió correo ni se consumió el código.':'Preferencia retirada. No se revocan correos ya entregados.';
 }catch{if(ticket===epoch){mailChoice=null;by('mail-code').value='';by('mail-choice').textContent='';by('mail-status').textContent='No se confirmó la preferencia. Consultá su estado antes de volver a modificarla.';}}
 finally{token=null;if(ticket===epoch){busy=false;controls();}}
}
function clearView(){clearMailConsent();clearInbox();clearRsvp();renderMainCalendar(undefined);if(sectionObserver){sectionObserver.disconnect();sectionObserver=null;}state=null;privateArtwork=false;privateArtworkDownloads=false;showCard=true;by('preview').replaceChildren();by('guest-content').hidden=true;by('access').hidden=false;by('token').value='';}
function controls(){for(const id of ['redeem','reload','card','refresh','leave'])by(id).disabled=!endpoint||busy;by('token').disabled=!endpoint||busy;rsvpControls();inboxControls();mailConsentControls();for(const button of by('preview').querySelectorAll('.guest-details-trigger'))button.disabled=busy;}
async function request(suffix='',options={}){return fetch(endpoint+suffix,{credentials:'same-origin',cache:'no-store',redirect:'error',...options});}
async function read(ticket){
 const r=await request();if(ticket!==epoch)return;
 if(r.status===404){status('La invitación no está disponible o requiere un código.');return;}
 if(!r.ok)throw Error('Consulta no confirmada');
 const data=await r.json();if(ticket!==epoch)return;
 state=guestState(data.project);privateArtwork=data.privateArtwork===true;privateArtworkDownloads=privateArtwork&&data.privateArtworkDownloads===true;showCard=true;renderMainCalendar(data.mainTiming);by('guest-content').hidden=false;by('access').hidden=true;render();status('');
}
async function action(op){
 if(busy||!endpoint)return;
 if(pendingInbox&&!confirm('Hay un envío incierto. Conservá el código de reintento y recordá el texto exacto si querés recuperarlo después. ¿Continuar?'))return;
 let code='';if(op==='redeem'){code=by('token').value;if(!/^[0-9a-f]{64}$/.test(code)){by('token').value='';status('Revisá el código de acceso.');return;}}
 busy=true;const ticket=epoch;clearView();controls();status('Consultando…');
 try{
  if(op==='redeem'){const r=await request('/redeem',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'token='+code});code='';if(ticket!==epoch)return;if(r.status!==204){status('Código no disponible. Solicitá otro al anfitrión si ya fue canjeado.');return;}}
  if(op==='leave'){const r=await request('/leave',{method:'POST'});if(ticket!==epoch)return;if(r.status!==204)throw Error('Cierre no confirmado');status('Acceso cerrado.');return;}
  await read(ticket);
 }catch{if(ticket===epoch){clearView();status('No se pudo confirmar el acceso. Volvé a consultar.');}}
 finally{code='';if(ticket===epoch){busy=false;controls();}}
}
// Consume only the URL fragment in memory, never the grant. A network POST requires a deliberate click.
function readSharedCode(location,history,expectedPath){
 const fragment=location.hash;if(!fragment)return {kind:'none'};
 try{history.replaceState(null,'',location.pathname+location.search);}catch{return {kind:'invalid'};}
 if(location.hash||location.pathname!==expectedPath||location.search!=='')return {kind:'invalid'};
 const match=/^#access=([0-9a-f]{64})$/.exec(fragment);
 return match?{kind:'code',code:match[1]}:{kind:'invalid'};
}
function initGuest(){
 by('mail-open').onclick=()=>mailConsentAction('read');by('mail-enable').onclick=()=>mailConsentAction('enable');by('mail-withdraw').onclick=()=>mailConsentAction('withdraw');by('mail-code').oninput=mailConsentControls;by('mail-close').onclick=()=>{if(!busy)clearMailConsent();};
 by('inbox-send').onclick=()=>inboxAction('send',inbox.page);by('inbox-prev').onclick=()=>inboxAction('read',inbox.page-1);by('inbox-next').onclick=()=>inboxAction('read',inbox.page+1);by('inbox-close').onclick=()=>clearInbox(true);by('inbox-discard').onclick=discardInbox;
 by('rsvp-status').onchange=rsvpControls;by('rsvp-save').onclick=()=>rsvpAction(true);by('rsvp-cancel').onclick=clearRsvp;
 by('redeem').onclick=()=>action('redeem');by('reload').onclick=()=>action('read');by('refresh').onclick=()=>action('read');by('leave').onclick=()=>action('leave');by('card').onclick=()=>{if(state){showCard=true;render();}};
 window.addEventListener('pagehide',()=>{epoch++;busy=false;clearView();controls();});window.addEventListener('pageshow',e=>{if(e.persisted&&endpoint)action('read');});
 controls();if(endpoint){
  const shared=readSharedCode(window.location,window.history,document.body.dataset.labPath);
  if(shared.kind==='code'){by('token').value=shared.code;status('Código privado recibido. Elegí Abrir con código para canjearlo.');}
  else if(shared.kind==='invalid')status('Enlace privado inválido. Pedí el código al anfitrión.');
  else action('read');
 }else status('Vista de laboratorio sin contexto autorizado.');
}
initGuest();
