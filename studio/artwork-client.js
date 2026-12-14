// Public, single-card renderer. The server supplies only the authorized card projection.
// No remote assets, editor state persistence or guest requests.
function renderArtwork(payload){
 projectRecord(payload,['project','url','locale']);
 if(!['es','en','pt'].includes(payload.locale)||typeof payload.url!=='string'||!/^https:\/\/celebritte\.com\/[a-z0-9-]{3,30}\/[a-z0-9-]{1,80}$/.test(payload.url))projectFail();
 state=guestState(payload.project);state.motion='off';state.scrollEffects='off';
 const labels={es:['Vista de laboratorio. La dirección canónica aún no está activa.','Abrir invitación','Tarjeta de invitación'],en:['Laboratory preview. The canonical invitation address is not active yet.','Open invitation','Invitation card'],pt:['Prévia de laboratório. O endereço canônico ainda não está ativo.','Abrir convite','Cartão de convite']}[payload.locale];
 const p=by('preview');p.className='page '+state.style+' density-'+state.density+' motion-off';p.replaceChildren();
 for(const [k,v] of Object.entries({bg:state.bg,ink:state.ink,accent:state.accent,paper:state.paper,head:Object.hasOwn(fonts,state.font)?fonts[state.font]:fonts.serif,body:Object.hasOwn(fonts,state.bodyFont)?fonts[state.bodyFont]:fonts.sans,space:state.space+'px',radius:state.radius+'px'}))p.style.setProperty('--'+k,v);
 const card=cardPreview();card.setAttribute('aria-label',labels[2]);
 // Replace the transient editor/guest button with an ordinary canonical link.
 const button=card.querySelector('button.open-invite');if(!button)projectFail();
 const link=el('a',labels[1]);link.className='open-invite';link.href=payload.url;link.rel='noopener noreferrer';button.replaceWith(link);
 const photo=card.querySelector('img');if(photo)photo.alt={es:'Fotografía de portada',en:'Cover photograph',pt:'Foto de capa'}[payload.locale];
 p.append(card);applyTypography(p);
 document.documentElement.lang=payload.locale;document.title='Celebritte · '+state.title;by('notice').textContent=labels[0];by('status').hidden=true;
}
function initArtwork(){
 const data=by('artwork-data');
 try{const payload=JSON.parse(data.textContent);data.textContent='';renderArtwork(payload);}
 catch{data.textContent='';by('preview').replaceChildren();by('status').hidden=false;}
}
initArtwork();
