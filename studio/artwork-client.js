// Single-card renderer. The server supplies only the authorized card projection.
// No remote assets, editor state persistence or guest requests.
function renderArtwork(payload){
 const printing=Object.hasOwn(payload,'print'),digital=Object.hasOwn(payload,'digital'),guest=Object.hasOwn(payload,'guest');
 projectRecord(payload,['project','url','locale',...(printing?['print']:[]),...(digital?['digital']:[]),...(guest?['guest']:[])]);
 if((printing&&digital)||(guest&&(payload.guest!==true||printing)))projectFail();
 if(printing)validatePrint(payload.print);
 if(digital)validateDigital(payload.digital);
 if(!['es','en','pt'].includes(payload.locale)||typeof payload.url!=='string')projectFail();
 if(!(guest?/^\/guest-view-lab\/[0-9a-f]{32}\/[0-9a-f]{32}$/:/^https:\/\/celebritte\.com\/[a-z0-9-]{3,30}\/[a-z0-9-]{1,80}$/).test(payload.url))projectFail();
 state=guestState(payload.project);state.motion='off';state.scrollEffects='off';
 const labels={es:['Vista de laboratorio. La dirección canónica aún no está activa.','Abrir invitación','Tarjeta de invitación'],en:['Laboratory preview. The canonical invitation address is not active yet.','Open invitation','Invitation card'],pt:['Prévia de laboratório. O endereço canônico ainda não está ativo.','Abrir convite','Cartão de convite']}[payload.locale];
 if(guest){const privateLabels={es:['Vista privada de laboratorio. El enlace no concede acceso. No compartas esta copia.','Volver a la invitación'],en:['Private laboratory view. The link grants no access. Do not share this copy.','Return to invitation'],pt:['Prévia privada de laboratório. O link não concede acesso. Não compartilhe esta cópia.','Voltar ao convite']}[payload.locale];labels[0]=privateLabels[0];labels[1]=privateLabels[1];}
 const p=by('preview');p.className='page '+state.style+' density-'+state.density+' motion-off';p.replaceChildren();
 for(const [k,v] of Object.entries({bg:state.bg,ink:state.ink,accent:state.accent,paper:state.paper,head:Object.hasOwn(fonts,state.font)?fonts[state.font]:fonts.serif,body:Object.hasOwn(fonts,state.bodyFont)?fonts[state.bodyFont]:fonts.sans,space:state.space+'px',radius:state.radius+'px'}))p.style.setProperty('--'+k,v);
 const card=cardPreview();card.setAttribute('aria-label',labels[2]);
 // Replace the transient editor/guest button with an ordinary canonical link.
 const button=card.querySelector('button.open-invite');if(!button)projectFail();
 const link=el('a',labels[1]);link.className='open-invite';link.href=payload.url;link.rel='noopener noreferrer';button.replaceWith(link);
 const photo=card.querySelector('img');if(photo)photo.alt={es:'Fotografía de portada',en:'Cover photograph',pt:'Foto de capa'}[payload.locale];
 p.append(card);if(printing)setupPostcard(p,card,payload.print,payload.locale);
 if(digital)setupDigital(p,card,payload.digital,payload.locale,guest);
 applyTypography(p);if(printing||digital)refreshPrintFit();
 document.documentElement.lang=payload.locale;document.title=guest?'Celebritte':'Celebritte · '+state.title;by('notice').textContent=labels[0];by('status').hidden=true;
 // Do not restore a stale private composition from the back/forward cache.
 if(guest){window.addEventListener('pagehide',()=>{state=null;printCheck=null;p.replaceChildren();by('status').hidden=false;by('print-action').hidden=true;by('print-action').disabled=true;});window.addEventListener('pageshow',e=>{if(e.persisted)window.location.reload();});}
}
// Print layout is intentionally separate from digital preview. QR is produced locally by the trusted server.
function validatePrint(raw){
 projectRecord(raw,['format','qr']);
 if(!['postcard','landscape','portrait'].includes(raw.format)||typeof raw.qr!=='string'||raw.qr.length>1400000||!/^data:image\/png;base64,[A-Za-z0-9+/]+={0,2}$/.test(raw.qr))projectFail();
 const info=projectImage(raw.qr);if(!info||info.w!==info.h||info.w<444||info.w>684)projectFail();
}
let printCheck=null;
function postcardFits(page,card,qr,horizontal=false){
 if(!page||!card||!qr||!page.clientWidth||!page.clientHeight)return false;
 const outer=page.getBoundingClientRect(),inside=card.getBoundingClientRect(),code=qr.getBoundingClientRect();
 if(![outer,inside,code].every(r=>[r.top,r.bottom,r.left,r.right].every(Number.isFinite)))return false;
 const within=(r,b)=>r.top>=b.top-1&&r.left>=b.left-1&&r.bottom<=b.bottom+1&&r.right<=b.right+1;
 if(!within(inside,outer)||!within(code,outer)||(horizontal?inside.right>code.left+1:inside.bottom>code.top+1)||page.scrollWidth>page.clientWidth+1||page.scrollHeight>page.clientHeight+1)return false;
 // Authored background art may intentionally extend beyond the card. Foreground content may not.
 return Array.from(card.children).filter(n=>['H1','P','SPAN','FIGURE','A'].includes(n.tagName)).every(n=>within(n.getBoundingClientRect(),inside)&&n.scrollWidth<=n.clientWidth+1&&n.scrollHeight<=n.clientHeight+1);
}
function refreshPrintFit(){if(printCheck)printCheck();}
function setupPostcard(page,card,print,locale){
 document.body.classList.add('print-postcard','physical-'+print.format);
 const compact=print.format!=='postcard',horizontal=print.format==='landscape';
 const size=horizontal?'90 × 50 mm':compact?'50 × 90 mm':'100 × 150 mm';
 const box=el('div');box.className='artwork-qr';
 const img=el('img');img.src=print.qr;img.alt='QR';img.width=114;img.height=114;
 const labels={es:['Postal de laboratorio · URL aún no activa','El contenido no cabe en 100 × 150 mm. Acortá los textos o usá la tarjeta digital. No se imprimirá una postal recortada.','Postal 100 × 150 mm: lista para vista previa de impresión. Verificá escala 100 % y escaneá el QR.'],en:['Laboratory postcard · URL not active','Content does not fit 100 × 150 mm. Shorten the text or use the digital card. The postcard will not be printed cropped.','100 × 150 mm postcard: print preview ready. Verify 100% scale and scan the QR.'],pt:['Postal de laboratório · URL não ativa','O conteúdo não cabe em 100 × 150 mm. Reduza os textos ou use o cartão digital. O postal não será impresso cortado.','Postal 100 × 150 mm: pronto para prévia de impressão. Verifique a escala de 100% e leia o QR.']}[locale];
 const shortLabels={es:'Laboratorio · URL inactiva',en:'Lab · URL inactive',pt:'Laboratório · URL inativo'};
 box.append(img,el('p',compact?shortLabels[locale]:labels[0]));page.append(box);
 const status=by('print-fit'),button=by('print-action');status.hidden=false;button.hidden=false;
 printCheck=()=>{
  const photo=card.querySelector('img');
  const qrRect=img.getBoundingClientRect(),boxRect=box.getBoundingClientRect(),mm=compact?20:30;
  const qrFits=Math.abs(qrRect.width-mm*96/25.4)<1&&Math.abs(qrRect.height-mm*96/25.4)<1&&qrRect.left>=boxRect.left-1&&qrRect.right<=boxRect.right+1&&qrRect.top>=boxRect.top-1&&qrRect.bottom<=boxRect.bottom+1;
  const ready=img.complete&&img.naturalWidth>0&&(!photo||(photo.complete&&photo.naturalWidth>0))&&qrFits&&box.scrollWidth<=box.clientWidth+1&&box.scrollHeight<=box.clientHeight+1&&postcardFits(page,card,box,horizontal);
  page.classList.toggle('print-fit-ok',ready);document.body.classList.toggle('print-ready',ready);button.disabled=!ready;status.textContent=(ready?labels[2]:labels[1]).replace('100 × 150 mm',size);
 };
 img.addEventListener('load',refreshPrintFit);img.addEventListener('error',refreshPrintFit);
 const photo=card.querySelector('img');if(photo){photo.addEventListener('load',refreshPrintFit);photo.addEventListener('error',refreshPrintFit);}
 window.addEventListener('resize',refreshPrintFit);window.addEventListener('beforeprint',refreshPrintFit);window.addEventListener('afterprint',refreshPrintFit);
 if(document.fonts)document.fonts.ready.then(refreshPrintFit);
 button.onclick=()=>{refreshPrintFit();if(!button.disabled)window.print();};
}
// Fixed digital sheets reuse the authored renderer and foreground-fit gate.
function validateDigital(format){if(!['portrait','square'].includes(format))projectFail();}
function setupDigital(page,card,format,locale,guest=false){
 document.body.classList.add('digital-artwork','digital-'+format);
 const ratio=format==='portrait'?'9:16':'1:1';
 const labels={es:['Tarjeta de laboratorio · URL aún no activa','El contenido no cabe en este formato. Acortá los textos o usá la tarjeta artística sin proporción fija.','Formato '+ratio+' listo. Elegí guardar como PDF y verificá una sola página sin márgenes.','Guardar PDF'],en:['Laboratory card · URL not active','Content does not fit this format. Shorten the text or use the flexible artwork card.','Format '+ratio+' ready. Choose Save as PDF and verify one page without margins.','Save PDF'],pt:['Cartão de laboratório · URL não ativa','O conteúdo não cabe neste formato. Reduza os textos ou use o cartão artístico sem proporção fixa.','Formato '+ratio+' pronto. Escolha salvar como PDF e confira uma página sem margens.','Salvar PDF']}[locale];
 if(guest){const copyLabels={es:'Copia privada · requiere sesión · no se puede revocar el archivo',en:'Private copy · session required · downloaded file cannot be revoked',pt:'Cópia privada · requer sessão · arquivo baixado não pode ser revogado'};labels[0]=copyLabels[locale];}
 const note=el('div',labels[0]);note.className='artwork-digital-label';page.append(note);
 const status=by('print-fit'),button=by('print-action');status.hidden=false;button.hidden=false;button.textContent=labels[3];
 printCheck=()=>{
  // Reset only the computed size before reapplying the authored percentage.
  for(const e of card.querySelectorAll('h1,h2,p'))e.style.removeProperty('font-size');
  applyTypography(card);
  const photo=card.querySelector('img');
  const ready=(!photo||(photo.complete&&photo.naturalWidth>0))&&postcardFits(page,card,note)&&note.scrollWidth<=note.clientWidth+1&&note.scrollHeight<=note.clientHeight+1;
  page.classList.toggle('print-fit-ok',ready);document.body.classList.toggle('print-ready',ready);button.disabled=!ready;status.textContent=ready?labels[2]:labels[1];
 };
 const photo=card.querySelector('img');if(photo){photo.addEventListener('load',refreshPrintFit);photo.addEventListener('error',refreshPrintFit);}
 window.addEventListener('resize',refreshPrintFit);window.addEventListener('beforeprint',refreshPrintFit);window.addEventListener('afterprint',refreshPrintFit);
 if(document.fonts)document.fonts.ready.then(refreshPrintFit);
 button.onclick=()=>{refreshPrintFit();if(!button.disabled)window.print();};
}
function initArtwork(){
 const data=by('artwork-data');
 try{const payload=JSON.parse(data.textContent);data.textContent='';renderArtwork(payload);}
 catch{printCheck=null;data.textContent='';by('preview').replaceChildren();by('status').hidden=false;by('print-action').hidden=true;by('print-action').disabled=true;}
}
initArtwork();
