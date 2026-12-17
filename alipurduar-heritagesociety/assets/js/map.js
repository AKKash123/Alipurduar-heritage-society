const LF=window.LF;
let map=null,mk={},mfilter="all",base="street",fsOn=false,tl=null,tErr=0,tOk=0;
const DISTRICT=null;
const isDark=()=>document.documentElement.getAttribute("data-theme")==="dark"||(document.documentElement.getAttribute("data-theme")!=="light"&&window.matchMedia&&matchMedia("(prefers-color-scheme:dark)").matches);
const vis=()=>S.places.filter(p=>p.ll&&(mfilter=="all"||p.c==mfilter));
const GLY={
 h:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9h2V6h2v3h2V6h4v3h2V6h2v3h2v12h-6v-6a2 2 0 0 0-4 0v6z"/></svg>',
 n:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.05 8.05c-2.73 2.73-2.73 7.15-.02 9.88 1.47-3.4 4.09-6.24 7.36-7.93-2.77 2.34-4.71 5.61-5.39 9.32 2.6 1.23 5.8.78 7.95-1.37C19.9 14.9 21 5.5 21 5.5S11.6 6.6 6.05 8.05z"/></svg>',
 c:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l2.9 6.9L22 10l-5.5 4.7L18.2 22 12 18.3 5.8 22l1.7-7.3L2 10l7.1-1.1z"/></svg>'};
const pinIcon=(p,on)=>LF.divIcon({className:"mkw",html:`<div class="mkd"><div class="mk ${p.z}${on?" on":""}"><i>${GLY[p.c]||GLY.h}</i></div></div>`,iconSize:[34,34],iconAnchor:[17,17],popupAnchor:[0,-22],tooltipAnchor:[0,-22]});
const legendHtml=()=>`<div class="mleg"><b>${t("locs")}</b><div class="r"><span class="d al"></span>${AR.al[L]}</div><div class="r"><span class="d cb"></span>${AR.cb[L]}</div>${["h","n","c"].map(k=>`<div class="r">${GLY[k]}${GC[k][L]}</div>`).join("")}<div class="ap">${t("approx")}</div></div>`;
const noTiles=on=>{const e=document.getElementById("lmap");if(e)e.classList.toggle("notiles",on)};
const popHtml=p=>`<div class="pop">${(p.f||p.url)?`<div class="pthumb sk">${pimg(p,"260px")}</div>`:""}<div class="pb"><b>${esc(p.n[L]||p.n[0])}</b><span>${GC[p.c][L]} · ${AR[p.z][L]}</span><div class="pa"><button class="pbtn" data-p="${esc(p.id)}">${t("more")}</button>${p.a!==undefined&&S.articles[p.a]?`<button class="pbtn g" data-art="${p.a}">${t("read")}</button>`:""}</div></div></div>`;
const TP={
 street:()=>["https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}","https://tile.openstreetmap.de/{z}/{x}/{y}.png","https://tile.openstreetmap.org/{z}/{x}/{y}.png",isDark()?"https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png":"https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png"],
 terrain:()=>["https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png","https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}","https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png"],
 sat:()=>["https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}"]};
const ATTR='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a> | Esri | <a href="https://opentopomap.org">OpenTopoMap</a>';
function useLayer(k,i){
  if(tl&&map.hasLayer(tl))map.removeLayer(tl);
  const urls=TP[k]();if(i>=urls.length){noTiles(true);return}
  tErr=0;tOk=0;noTiles(false);
  const u=urls[i],l=LF.tileLayer(u,{maxZoom:u.includes("opentopomap")?17:18,subdomains:u.includes("cartocdn")?"abcd":"abc",crossOrigin:true,attribution:ATTR});
  l.on("tileerror",()=>{if(tl!==l)return;tErr++;if(tErr>=3&&!tOk)useLayer(k,i+1)});
  l.on("tileload",()=>{if(tl===l){tOk++;noTiles(false)}});
  tl=l;l.addTo(map);
}
function info(){
  const PM=getPM();let d=`<p style="color:var(--mut)">${t("pick")}</p>`;
  if(sel&&PM[sel]){const p=PM[sel];d=`${(p.f||p.url)?`<div class="dthumb sk">${scene(p.s)}${pimg(p,"(max-width:860px) 100vw, 360px")}</div>`:""}<h3>${esc(p.n[L]||p.n[0])}</h3><p style="color:var(--mut);font-size:12.5px;margin-bottom:6px">${AR[p.z][L]}</p><p>${esc(p.i[L]||p.i[0])}</p><p style="color:var(--mut);font-size:12px;margin-top:8px">${p.ll[0].toFixed(3)}°N, ${p.ll[1].toFixed(3)}°E</p><div class="acts"><button class="btn" data-p="${esc(p.id)}">${t("more")}</button>${p.a!==undefined&&S.articles[p.a]?`<button class="btn" data-art="${p.a}">${t("read")}</button>`:""}</div>`}
  return d+`<div class="plist"><h5>${t("locs")} (${vis().length})</h5>${vis().map(p=>`<button class="pi${sel===p.id?" on":""}" data-pi="${esc(p.id)}">${esc(p.n[L]||p.n[0])}</button>`).join("")}</div>`;
}
const refreshInfo=()=>{const i=document.getElementById("info");if(i)i.innerHTML=info()};
function fitAll(){const v=vis();if(map&&v.length)map.fitBounds(LF.latLngBounds(v.map(p=>p.ll)),{padding:[50,50],maxZoom:11,animate:true})}
function applyFilter(fit){const v=vis();S.places.filter(p=>p.ll).forEach(p=>{const m=mk[p.id],show=v.includes(p);if(m&&show&&!map.hasLayer(m))m.addTo(map);if(m&&!show&&map.hasLayer(m))map.removeLayer(m)});if(sel&&!v.some(p=>p.id==sel))sel=null;if(fit)fitAll();refreshInfo()}
function pick(id,fly){const PM=getPM();if(!map||!PM[id]||!PM[id].ll)return;if(!vis().some(p=>p.id==id)){mfilter="all";document.querySelectorAll("[data-mf]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.mf=="all"));applyFilter(false)}const old=sel;sel=id;[old,id].forEach(k=>{if(k&&mk[k]&&PM[k]){mk[k].setIcon(pinIcon(PM[k],k===sel));mk[k].setZIndexOffset(k===sel?1000:0)}});refreshInfo();if(fly){map.flyTo(PM[id].ll,Math.max(map.getZoom(),11),{duration:.8});setTimeout(()=>{if(sel===id&&map.hasLayer(mk[id]))mk[id].openPopup()},850)}}
function setBase(k){if(!map)return;base=k;useLayer(k,0);el_base();document.querySelectorAll("[data-mb]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.mb==k))}
const el_base=()=>{const m=document.querySelector(".map");if(m)m.dataset.base=base};
function resetView(){if(!map)return;map.closePopup();fitAll()}
function toggleFs(on){fsOn=on===undefined?!fsOn:on;const w=document.getElementById("mapwrap");if(!w)return;w.classList.toggle("fs",fsOn);document.body.style.overflow=fsOn?"hidden":"";setTimeout(()=>map&&map.invalidateSize(),60)}
const exitFs=()=>{if(fsOn)toggleFs(false)};
function initMap(){
  const el=document.getElementById("lmap");if(!el)return;fsOn=false;document.body.style.overflow="";if(map){map.remove();map=null}
  if(!LF){el.innerHTML=`<p class="mfail">${t("mapfail")}</p>`;return}
  map=LF.map(el,{zoomControl:false,attributionControl:false,scrollWheelZoom:false,minZoom:7,maxZoom:18,zoomSnap:.5});
  LF.control.attribution({prefix:false,position:"bottomright"}).addTo(map);
  LF.control.zoom({position:"topright"}).addTo(map);
  LF.control.scale({imperial:false,position:"bottomleft"}).addTo(map);
  tl=null;useLayer(base,0);el_base();mk={};
  S.places.filter(p=>p.ll).forEach(p=>{
    const m=LF.marker(p.ll,{icon:pinIcon(p,sel===p.id),title:p.n[L]||p.n[0],riseOnHover:true}).bindTooltip(p.n[L]||p.n[0],{direction:"top",className:"mtip",permanent:true}).bindPopup(popHtml(p),{maxWidth:260,minWidth:220,autoPanPadding:[30,30]});
    m.on("mouseover",()=>{const tp=m.getTooltip();tp&&tp.getElement()&&tp.getElement().classList.add("hv")});
    m.on("mouseout",()=>{const tp=m.getTooltip();tp&&tp.getElement()&&tp.getElement().classList.remove("hv")});
    m.on("click",()=>pick(p.id,false));mk[p.id]=m;if(sel===p.id)m.setZIndexOffset(1000);
  });
  map.on("popupopen",e=>{e.popup.getElement().onclick=ev=>{const b=ev.target.closest("[data-p],[data-art]");if(!b)return;if(b.dataset.art!==undefined)openArt(+b.dataset.art);else openPlace(b.dataset.p)}});
  if(window.matchMedia&&matchMedia("(pointer:coarse)").matches)map.dragging.disable();
  map.on("click",()=>{map.scrollWheelZoom.enable();map.dragging.enable()});el.addEventListener("mouseleave",()=>map.scrollWheelZoom.disable());
  const zl=()=>el.classList.toggle("zl",map.getZoom()>=11);map.on("zoomend",zl);zl();applyFilter(false);
  const PM=getPM();if(sel&&PM[sel]&&PM[sel].ll)map.setView(PM[sel].ll,11,{animate:false});else{const v=vis();if(v.length)map.fitBounds(LF.latLngBounds(v.map(p=>p.ll)),{padding:[50,50],maxZoom:11,animate:false})}zl();
}
