'use strict';
// Build a guest lab view from shared Studio art; no editor mutations or private draft data.
// Exact extraction boundaries are deliberately fail-closed; review any drift.
function sharedStudio(pilot){
 const js=pilot.match(/<script>([\s\S]*?)<\/script>/),style=pilot.match(/<style>([\s\S]*?)<\/style>/);
 if(!js||!style||/<\/?style|@import|url\s*\(/i.test(style[1]))throw Error('Unsafe or missing Studio source');
 const source=js[1],cut=(a,b)=>{const i=source.indexOf(a);const j=source.indexOf(b,i+1);if(i<0||j<=i)throw Error('Studio renderer boundary: '+a);return source.slice(i,j);};
 const shared=[
 cut('const designs=','const localFontOptions='),
 cut('const fontCatalog=','const installedFonts='),
 cut('const by=id=>','const clone='),
 'let state,serial=0,showCard=true;',
 cut('function fresh(','function change('),
 cut('const PROJECT_MAX_BYTES=','let projectRevision='),
 cut('function projectFail(','async function decodeProjectImage('),
 cut('function projectImages(','function canDuplicateBlock('),
 cut('function validateProject(','async function importProject('),
 cut('function normalizeColor(','function cleanColors('),
 cut('function ornament(','// Card preview is transient'),
 cut('function invitationPhoto(','// Herbario:'),
 cut('const BOTANICAL_LEAVES=','let selectedBotanicalObject='),
 cut('const objectDefaults=','function setBotanicalOverride('),
 cut('function botanicalGeometry(','function botanicalDraft('),
 cut('function botanicalAtlas(','let selectedPlateObject='),
 cut('function plateCanvasTransform(','function plateHandleDraft('),
 cut('function appendInvitationPlate(','// Offline exports contain')
 ].join('\n');
 return {shared,style:style[1]};
}
function buildGuestView(pilot,client){
 const {shared,style}=sharedStudio(pilot);
 const script="'use strict';\n"+shared+'\n'+client;
 if(/<\/script/i.test(script)||/\b(?:localStorage|indexedDB|eval|innerHTML)\b/.test(script))throw Error('Unexpected editor capability in guest renderer');
 const css=style+"\nmain.guest-main{display:block;min-height:0}.guest-access{max-width:520px;margin:20px auto;padding:20px;background:white;border-radius:12px}.guest-access .tools{margin:10px 0}.guest-controls{max-width:1100px;margin:10px auto;padding:0 10px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}.guest-main .canvas{width:min(100%,1100px)}.guest-wish{border-top:1px solid #d8d5cf;padding:12px 0;overflow-wrap:anywhere}.guest-wish p{white-space:pre-wrap;margin:0}.guest-rsvp{max-width:520px;margin:20px auto;padding:20px;border:1px solid #d8d5cf;border-radius:12px;background:white;color:#242322;min-width:0}[hidden]{display:none!important}";
 const csp="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; connect-src 'self'; form-action 'none'; base-uri 'none'; object-src 'none'";
 return '<!doctype html>\n<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><meta http-equiv="Content-Security-Policy" content="'+csp+'"><title>Celebritte · Invitación</title><style>'+css+'</style></head><body data-lab-path=""><main class="guest-main"><section class="guest-access" id="access"><h1>Tu invitación</h1><p>Ingresá el código si el evento requiere invitación. Es de un solo uso.</p><label>Código de acceso<input id="token" type="password" maxlength="64" autocomplete="off" spellcheck="false"></label><div class="tools"><button type="button" id="redeem">Abrir con código</button><button type="button" id="reload">Consultar invitación</button></div></section><p id="status" role="status" aria-live="polite" style="text-align:center"></p><div id="guest-content" hidden><div class="guest-controls"><button id="card" type="button">Ver tarjeta</button><button id="refresh" type="button">Actualizar</button><button id="leave" type="button">Cerrar acceso</button></div><div class="canvas"><article id="preview" class="page"></article></div><fieldset id="rsvp-panel" class="guest-rsvp" hidden><legend>Confirmación de asistencia</legend><p id="rsvp-summary"></p><label>Tu respuesta<select id="rsvp-status"><option value="pending">Todavía no sé</option><option value="confirmed">Voy a asistir</option><option value="declined">No voy a asistir</option></select></label><label>Personas que asistirán<input id="rsvp-count" type="number" min="1" step="1" inputmode="numeric"></label><div class="tools"><button type="button" id="rsvp-save">Guardar respuesta</button><button type="button" id="rsvp-cancel">Cerrar formulario</button></div></fieldset><fieldset id="inbox-panel" class="guest-rsvp" hidden><legend>Mensajes y buenos deseos</legend><div id="inbox-send-panel" hidden><p>Los mensajes son privados. Los deseos sólo aparecen si el anfitrión permite compartirlos y los aprueba.</p><label>Tipo de envío<select id="inbox-kind"><option value="message">Mensaje privado</option><option value="wish">Buen deseo</option></select></label><label>Tu mensaje<textarea id="inbox-body" maxlength="4000" rows="5" autocomplete="off"></textarea></label><label>Código de reintento<input id="inbox-request-id" type="text" maxlength="32" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="inbox-retry-help"></label><p id="inbox-retry-help">Guardá este código antes de enviar si necesitás recuperar un intento. Con la misma invitación, ingresá el mismo código, tipo y texto exacto. No es un código de acceso.</p><p id="inbox-pending" role="status"></p><div class="tools"><button id="inbox-send" type="button">Enviar</button><button id="inbox-discard" type="button" hidden>Descartar intento</button></div></div><h2>Deseos publicados</h2><div id="wish-list"></div><div class="tools"><button id="inbox-prev" type="button">Anteriores</button><span id="wish-page"></span><button id="inbox-next" type="button">Siguientes</button></div><button id="inbox-close" type="button">Cerrar mensajes</button></fieldset></div></main><script>'+script+'</script></body></html>\n';
}
// Same data validator and art factories, but no guest networking, session or editor UI.
function buildArtworkCard(pilot,guest,client){
 const {shared,style}=sharedStudio(pilot);
 const end=guest.indexOf('function render(){');
 if(end<0||!guest.includes('function guestState(project)'))throw Error('Published projection boundary drift');
 const script="'use strict';\n"+shared+'\n'+guest.slice(0,end)+'\n'+client;
 if(/<\/script/i.test(script)||/\b(?:localStorage|indexedDB|eval|innerHTML|fetch|XMLHttpRequest|WebSocket)\b/.test(script))throw Error('Unexpected capability in artwork card');
 const css=style+"\nbody.artwork-body{margin:0;background:#eae8e4}main.artwork-main{display:block;min-height:0;width:min(100%,640px);margin:auto;padding:12px;box-sizing:border-box}.artwork-main .canvas{width:100%;max-width:100%;margin:0;box-shadow:none}.artwork-main .page{width:100%;max-width:100%;min-width:0}.artwork-main .invite-card{overflow:hidden;animation:none!important}.artwork-main .invite-card *{animation:none!important;transition:none!important}.artwork-note{font:14px/1.5 system-ui,sans-serif;color:#302d2b;background:#fff;padding:12px;text-align:center;overflow-wrap:anywhere}.artwork-main .open-invite{display:inline-block;text-decoration:none}.artwork-main a:focus-visible{outline:3px solid currentColor;outline-offset:4px}@media print{body.artwork-body{background:white}main.artwork-main{padding:0;width:100%;max-width:none}.artwork-main .page,.artwork-main .page *{print-color-adjust:exact;-webkit-print-color-adjust:exact}.artwork-main .invite-card{break-inside:avoid}}";
 return '<!doctype html>\n<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; script-src \'unsafe-inline\'; style-src \'unsafe-inline\'; img-src data:; connect-src \'none\'; form-action \'none\'; base-uri \'none\'; object-src \'none\'; frame-src \'none\'"><title>Celebritte · Tarjeta</title><style>'+css+'</style></head><body class="artwork-body"><main class="artwork-main"><p class="artwork-note" id="notice">Vista de laboratorio / Laboratory preview / Prévia de laboratório</p><div class="canvas"><article id="preview" class="page"></article></div><p id="status" class="artwork-note" role="status">No se pudo cargar la tarjeta / Card unavailable / Cartão indisponível</p><noscript><p class="artwork-note">Esta vista artística requiere JavaScript.</p></noscript></main><script type="application/json" id="artwork-data">__CELEBRITTE_ARTWORK_PAYLOAD__</script><script>'+script+'</script></body></html>\n';
}
if(typeof module!=='undefined')module.exports={buildGuestView,buildArtworkCard};
if(typeof require!=='undefined'&&require.main===module){
 const fs=require('node:fs'),path=require('node:path'),root=path.resolve(__dirname,'..'),read=p=>fs.readFileSync(path.join(root,p),'utf8');
 const pilot=read('studio/pilot.html'),guest=read('studio/guest-client.js');
 for(const [name,result] of [['guest-view.html',buildGuestView(pilot,guest)],['artwork-card.html',buildArtworkCard(pilot,guest,read('studio/artwork-client.js'))]]){
  const target=path.join(root,'studio',name);
  if(process.argv[2]==='--write')fs.writeFileSync(target,result);
  else if(read('studio/'+name)!==result)throw Error(name+' drift: review and regenerate with --write');
  else console.log(name+' matches Studio renderer source');
 }
}
