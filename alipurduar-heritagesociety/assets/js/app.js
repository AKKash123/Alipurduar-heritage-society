const STORAGE_KEY="ahs_cms_v1";
function clone(x){return JSON.parse(JSON.stringify(x))}
function loadState(){
  const base=clone(DEFAULT_STATE);let saved=null;
  try{const raw=localStorage.getItem(STORAGE_KEY);if(raw)saved=JSON.parse(raw)}catch{}
  if(!saved)return base;
  return {...base,...saved,settings:{...base.settings,...(saved.settings||{})},sections:{...base.sections,...(saved.sections||{})}};
}
let S=loadState();
function saveState(){try{localStorage.setItem(STORAGE_KEY,JSON.stringify(S))}catch(e){}}

let L=S.settings.defaultLang||0,cur=0,sel=null,timer,gf="all",gSearch="",revRating=5;
let liveNotices=[],noticeIdx=0,noticeTimer=null,liveViews={today:1,total:1};
const t=k=>(k==="tag"?S.settings.tag[L]:k==="aboutT"?S.settings.about[L]:(T[k]?T[k][L]:k));

function applyTheme(mode){
  const root=document.documentElement;
  if(mode==="dark"||mode==="light")root.setAttribute("data-theme",mode);else root.removeAttribute("data-theme");
  const btn=document.getElementById("themeBtn");
  if(btn){const isD=mode==="dark"||(mode==="auto"&&window.matchMedia&&matchMedia("(prefers-color-scheme:dark)").matches);btn.textContent=isD?"🌙":"☀";btn.title="Theme: "+mode}
}
applyTheme(S.settings.theme||"auto");

function toast(msg,err){
  const el=document.getElementById("toast");if(!el)return;
  el.textContent=msg;el.style.borderColor=err?"#e06c5c":"var(--gold)";
  el.classList.add("on");clearTimeout(toast._t);toast._t=setTimeout(()=>el.classList.remove("on"),2800);
}

async function bootstrapFromServer(){
  try{
    const res=await fetch("api/bootstrap.php");
    const data=await res.json();
    if(!data.ok)return;
    if(data.settings)Object.assign(S.settings,data.settings);
    liveNotices=data.notices||[];
    liveViews=data.views||liveViews;
    render();
    startNoticeCarousel();
  }catch(e){}
}

function noticePanelHtml(){
  const cards=liveNotices.length
    ?liveNotices.map((n,i)=>`<article class="notice-card${i===noticeIdx?" on":""}" data-nidx="${i}">
        <span class="notice-date">📅 ${esc(n.notice_date)}</span>
        <h4 class="notice-title">${esc(n.title)}</h4>
        ${n.summary?`<p class="notice-sum">${esc(n.summary)}</p>`:""}
        <div class="notice-acts">
          ${n.pdf_filename?`<button class="abtn pri" onclick="openNoticePdf(${n.id}, '${esc(n.title)}', 'uploads/notices/${esc(n.pdf_filename)}')">👁 Read PDF</button><a class="abtn gold" href="api/download_notice.php?id=${n.id}">⬇ Download PDF</a>`:`<span style="font-size:11.5px;color:var(--mut)">Text Notice</span>`}
        </div>
      </article>`).join("")
    :`<p class="notice-sum" style="padding:12px">No active notices posted yet. Admins can upload PDF notices from the Admin Panel.</p>`;
  return `<aside class="notice-panel" aria-label="Notice Board">
    <div class="notice-head"><span>📢 NOTICE BOARD</span><span class="notice-badge">${liveNotices.length} LIVE</span></div>
    <div class="notice-body">${cards}</div>
    <div class="notice-foot">
      <span style="font-size:12px;color:var(--mut)">${liveNotices.length?`${noticeIdx+1} / ${liveNotices.length}`:"0 / 0"}</span>
      <div class="notice-nav"><button type="button" onclick="shiftNotice(-1)" aria-label="Previous notice">‹</button><button type="button" onclick="shiftNotice(1)" aria-label="Next notice">›</button></div>
    </div>
  </aside>`;
}
function shiftNotice(step){if(!liveNotices.length)return;noticeIdx=(noticeIdx+step+liveNotices.length)%liveNotices.length;document.querySelectorAll(".notice-card").forEach((el,i)=>el.classList.toggle("on",i===noticeIdx));const f=document.querySelector(".notice-foot span");if(f)f.textContent=`${noticeIdx+1} / ${liveNotices.length}`}
function startNoticeCarousel(){clearInterval(noticeTimer);if(liveNotices.length>1)noticeTimer=setInterval(()=>shiftNotice(1),5000)}
function openNoticePdf(id,title,pdfUrl){
  document.getElementById("art").innerHTML=`<div class="bar"><span>Official Notice (PDF)</span><span style="display:flex;gap:8px;align-items:center"><a class="abtn gold" href="api/download_notice.php?id=${id}">⬇ Download PDF</a><button data-x>${t("close")}</button></span></div><h2>${esc(title)}</h2><iframe class="pdf-frame" src="${esc(pdfUrl)}#toolbar=1" title="${esc(title)}"></iframe>`;
  document.getElementById("mod").classList.add("on");
}

function getPM(){return Object.fromEntries(S.places.map(p=>[p.id,p]))}
function getHP(){return S.places.filter(p=>(p.f||p.url)&&p.gal!==false)}
function getHeroPlaces(){const h=S.places.filter(p=>(p.f||p.url)&&p.hero!==false);return h.length?h:getHP()}
const psrc=(p,w)=>p.url?p.url:(CM+p.f+"?width="+w);
const pset=(p)=>p.url?"":([640,1024,1600].map(w=>psrc(p,w)+" "+w+"w").join(", "));
const palt=p=>(p.n[L]||p.n[0])+", "+(AR[p.z]?AR[p.z][L]:"");
const pimg=(p,sizes,w)=>{if(!p||(!p.f&&!p.url))return "";const ss=pset(p);return `<img src="${psrc(p,w||640)}"${ss?` srcset="${ss}" sizes="${sizes}"`:""} alt="${esc(palt(p))}" loading="lazy" decoding="async">`};
function esc(s){return String(s||"").replace(/[&<>"']/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[m]))}
function scene(k){const idx=(k||0)%8;const c=SC[idx].split(",");return `<svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" style="position:absolute;inset:0;width:100%;height:100%" aria-hidden="true"><defs><linearGradient id="sg${idx}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${c[0]}"/><stop offset="1" stop-color="${c[1]}"/></linearGradient></defs><rect width="400" height="200" fill="url(#sg${idx})"/><path d="M0 200V150L90 100 170 140 260 80 340 130 400 100V200Z" fill="#1f4a3c" opacity=".8"/><path d="M0 200V170C130 150 260 185 400 165V200Z" fill="#0d2d24"/></svg>`}
document.addEventListener("load",e=>{if(e.target.tagName=="IMG"&&!e.target.classList.contains("leaflet-tile")){e.target.classList.add("l");e.target.parentElement&&e.target.parentElement.classList.add("ok")}},true);
document.addEventListener("error",e=>{if(e.target.tagName=="IMG"&&!e.target.classList.contains("leaflet-tile")){e.target.parentElement&&e.target.parentElement.classList.add("ok");e.target.remove()}},true);

const tile=(i,p)=>`<div class="im${p&&(p.f||p.url)?" sk":""}" style="background:linear-gradient(135deg,${GT[i%6]})">${pimg(p,"(max-width:640px) 50vw, 25vw")}</div>`;
const card=(ti,i,sub,p)=>{const b=`${tile(i,p)}<div class="bd"><h4>${esc(ti)}</h4>${sub?`<p>${esc(sub)}</p>`:""}</div>`;return p?`<button class="c k" data-p="${esc(p.id)}">${b}</button>`:`<div class="c">${b}</div>`};
const ph=p=>`<div class="ph sk">${scene(p.s)}${pimg(p,"(max-width:640px) 50vw, 25vw")}</div>`;
function galleryInner(){const q=gSearch.trim().toLowerCase();const list=getHP().filter(p=>(gf=="all"||p.c==gf)&&(!q||(p.n[L]||p.n[0]).toLowerCase().includes(q)||(p.i[L]||"").toLowerCase().includes(q)));if(!list.length)return `<p class="lead">No matching gallery items found.</p>`;return list.map(p=>`<button class="gi" data-p="${esc(p.id)}">${ph(p)}<span>${esc(p.n[L]||p.n[0])}</span></button>`).join("")}
function galleryHtml(){return `<div class="gal-bar"><div class="chips" role="group">${Object.keys(GC).map(k=>`<button data-gf="${k}" aria-pressed="${gf==k}">${GC[k][L]}</button>`).join("")}</div><input type="search" class="search-in" id="galSearch" placeholder="${t("searchGal")}" value="${esc(gSearch)}"></div><div class="grid" id="gal">${galleryInner()}</div><p class="lead" style="margin-top:14px">${t("cred")}</p>`}
function chronologyHtml(){const st=S.settings.chronologyStyle||"vertical";const items=S.timeline.map(x=>`<article class="ch-item"><div><span class="ch-yr">${esc(x.year)}</span>${x.era?`<span class="ch-era">${esc(x.era)}</span>`:""}</div>${x.t?`<h4 class="ch-title">${esc(x.t[L]||x.t[0])}</h4>`:""}<p class="ch-desc">${esc(x.d[L]||x.d[0])}</p></article>`).join("");return `<div class="chrono-wrap" id="chronology"><div class="chrono-head"><h3>${t("chronoTitle")}</h3><span class="chrono-tag">${st}</span></div><div class="chrono-${st}">${items}</div></div>`}
function reviewsHtml(){
  const approved=S.reviews.filter(r=>r.status==="approved");
  const avg=approved.length?(approved.reduce((a,b)=>a+Number(b.rating||5),0)/approved.length).toFixed(1):"5.0";
  const stars=n=>"★".repeat(n)+"☆".repeat(Math.max(0,5-n));
  return `<div class="rev-summary"><div class="rev-score"><span class="rev-big">${avg}</span><div><div class="stars">${stars(Math.round(Number(avg)))}</div><span style="font-size:13px;color:var(--mut)">${approved.length} verified reviews</span></div></div><button class="btn" style="margin:0" id="toggleRevForm">✍ ${t("revWrite")}</button></div>
  <div class="rev-grid">${approved.map(r=>`<article class="rev-card${r.featured?" feat":""}"><div class="stars">${stars(r.rating)}</div><p class="rev-text">“${esc(r.text)}”</p><div class="rev-meta"><div><div class="rev-author">${esc(r.name)}</div><div class="rev-role">${esc(r.role||"Visitor")}</div></div><span class="rev-role">${esc(r.date||"")}</span></div></article>`).join("")}</div>
  <div class="rev-form-box" id="revFormBox" style="display:none"><form id="revForm"><input name="rname" required placeholder="${t("nm")}"><input name="rrole" placeholder="Role / City"><div class="star-pick">${[1,2,3,4,5].map(n=>`<button type="button" data-star="${n}" class="${n<=revRating?"on":""}">★</button>`).join("")}</div><textarea name="rtext" rows="3" required placeholder="Share your experience..."></textarea><button class="btn" style="width:fit-content;margin:0">${t("send")}</button><p id="revOk" style="color:var(--ok);font-weight:600;font-size:13px"></p></form></div>`;
}
function openPlace(id){const p=getPM()[id];if(!p)return;document.getElementById("art").innerHTML=`<div class="bar"><span>${AR[p.z]?AR[p.z][L]:""}</span><button data-x>${t("close")}</button></div><div class="big${(p.f||p.url)?" sk":""}">${scene(p.s)}${pimg(p,"(max-width:760px) 100vw, 720px",1024)}</div><h2>${esc(p.n[L]||p.n[0])}</h2><p>${esc(p.i[L]||p.i[0])}</p><div class="acts">${p.a!==undefined&&S.articles[p.a]?`<button class="btn" data-art="${p.a}">${t("read")}</button>`:""}${p.ll?`<button class="btn" data-map="${esc(p.id)}">${t("showmap")}</button>`:""}</div>`;document.getElementById("mod").classList.add("on")}

function render(){
  const PM=getPM(),HERO=getHeroPlaces();if(cur>=HERO.length)cur=0;
  document.documentElement.lang=["en","bn","hi"][L];
  document.getElementById("brandTitle").innerHTML=S.settings.brandTitle;
  document.getElementById("tag").textContent=t("tag");
  document.querySelectorAll("#lang button").forEach(b=>b.setAttribute("aria-pressed",+b.dataset.l===L));
  const navKeys=["home","about","work","museum","news","pubs","gallery","reviews","contact"].filter(k=>k==="home"||S.sections[k]!==false);
  document.getElementById("mnav").innerHTML=navKeys.map(k=>`<a href="#${k}" data-m="${k}">${t(k)}</a>`).join("");
  document.getElementById("sub").innerHTML=`<b>${t("museum")}</b>`+MS.map(m=>`<a href="#${m[0]}" data-s="${m[0]}">${t(m[0])}</a>`).join("");
  const n=HERO.length;
  const hero=S.sections.hero!==false?`<div class="hero-layout"><section class="hero" aria-roledescription="carousel">${HERO.map((p,i)=>`<div class="sl${i===cur?" on":""}" role="group"><div class="bg sk" style="background:${SB[i%4]}"><img data-src="${psrc(p,1600)}" data-srcset="${pset(p)}" sizes="100vw" alt="${esc(palt(p))}" decoding="async"></div><div class="tx"><span class="chipa">${AR[p.z][L]}</span><h2>${esc(p.n[L]||p.n[0])}</h2><p>${esc(p.i[L]||p.i[0])}</p><button class="cta" data-p="${esc(p.id)}">${t("more")}</button><a class="cta g" href="#gallery">${t("explore")}</a></div></div>`).join("")}<button class="arr" style="left:16px" data-d="-1">‹</button><button class="arr" style="right:16px" data-d="1">›</button><div class="dots">${HERO.map((p,i)=>`<button class="${i===cur?"on":""}" data-g="${i}"></button>`).join("")}</div><div class="cnt"><b id="cn">${String(cur+1).padStart(2,"0")}</b> / ${String(n).padStart(2,"0")}</div></section>${noticePanelHtml()}</div>`:"";
  const stats=S.sections.stats!==false?`<div class="stats-bar"><div class="stats-in"><div class="stat-it"><span class="stat-num">${S.places.length}</span><span class="stat-lbl">Heritage Sites</span></div><div class="stat-it"><span class="stat-num">${S.timeline.length}</span><span class="stat-lbl">Milestones</span></div><div class="stat-it"><span class="stat-num">${S.articles.length}</span><span class="stat-lbl">Publications</span></div><div class="stat-it"><span class="stat-num">${S.reviews.filter(r=>r.status==="approved").length}</span><span class="stat-lbl">Reviews</span></div></div></div>`:"";
  const sec=(id,ti,body,lead)=>`<section id="${id}"><div class="wrap"><h2 class="st">${ti}</h2>${lead?`<p class="lead">${lead}</p>`:""}${body}</div></section>`;
  const ms=S.sections.museum!==false?MS.map((m,mi)=>{
    if(m[0]=="maps")return sec("maps",t("maps"),`<div class="mapbox"><div id="mapwrap" class="mwrap"><div class="mtools"><div class="chips">${Object.keys(GC).map(k=>`<button data-mf="${k}" aria-pressed="${mfilter==k}">${GC[k][L]}</button>`).join("")}</div><div class="seg">${[["street","mst"],["terrain","mte"],["sat","msa"]].map(([k,l])=>`<button data-mb="${k}" aria-pressed="${base==k}">${t(l)}</button>`).join("")}</div></div><div class="map"><div id="lmap"></div><div class="mctl"><button data-reset>⌖</button><button data-fs>⛶</button></div>${legendHtml()}<div class="mnote">${t("mapnotile")}</div></div></div><aside class="info" id="info">${info()}</aside></div>${chronologyHtml()}`);
    const items=m[2].length?m[2].map((x,i)=>({name:x[L],p:PM[m[3][i]]})):m[3].map(id=>PM[id]).filter(Boolean).map(p=>({name:p.n[L]||p.n[0],p}));
    return sec(m[0],t(m[0]),`<div class="grid">${items.map((x,i)=>card(x.name,i+mi,"",x.p)).join("")}</div>`,m[1][L]);
  }).join(""):"";
  document.getElementById("app").innerHTML=hero+stats+
    (S.sections.about!==false?sec("about",t("about"),"",esc(t("aboutT"))):"")+
    (S.sections.work!==false?sec("work",t("work"),`<div class="grid">${WORK.map((w,i)=>card(w[L],i)).join("")}</div>`):"")+
    (S.sections.museum!==false?`<section id="museum"><div class="wrap" style="padding-bottom:0"><h2 class="st">${t("museum")}</h2><p class="lead">${t("note")}</p></div></section>`+ms:"")+
    (S.sections.news!==false?sec("news",t("news"),`<div class="cols">${S.news.map((x,i)=>`<div class="c">${tile(i+2)}<div class="bd"><span class="badge">${esc(x.d)}</span><h4>${esc(x.t[L]||x.t[0])}</h4><p>${esc(x.s[L]||x.s[0])}</p><a class="btn" href="#contact">${t("contact")}</a></div></div>`).join("")}</div>`):"")+
    (S.sections.pubs!==false?sec("pubs",t("pubs"),`<div class="grid">${PUB.map((x,i)=>`<div class="c">${tile(i+1,PM[PUB_PH[i]])}<div class="bd"><h4>${x[L]}</h4><button class="btn" data-art="${PUB_ART[i]}">${t("read")}</button></div></div>`).join("")}${S.articles.map((a,i)=>`<div class="c"><div class="bd"><h4>${esc(a.t[L]||a.t[0])}</h4><button class="btn" data-art="${i}">${t("read")}</button> <button class="btn" data-art="${i}" data-play="1">▶ ${t("listen")}</button></div></div>`).join("")}</div><button class="btn" data-bull>▶ ${t("bull")}</button>`):"")+
    (S.sections.gallery!==false?sec("gallery",t("gallery"),galleryHtml()):"")+
    (S.sections.reviews!==false?sec("reviews",t("reviews"),reviewsHtml(),t("revLead")):"")+
    (S.sections.contact!==false?sec("contact",t("contact"),`<div class="cols"><div><form id="cf"><input name="cname" required placeholder="${t("nm")}"><input name="cemail" type="email" required placeholder="${t("em")}"><textarea name="cmsg" rows="4" required placeholder="${t("ms")}"></textarea><button class="btn" style="width:fit-content;margin:0">${t("send")}</button><p id="ok" style="color:var(--ok);font-weight:600"></p></form></div><div class="adm-card" style="height:fit-content"><h3>Society Office</h3><p>${esc(S.settings.contactAddress)}</p><p><b>Email:</b> ${esc(S.settings.contactEmail)}</p><p><b>Phone:</b> ${esc(S.settings.contactPhone)}</p></div></div>`):"");
  document.getElementById("siteFooter").innerHTML=`<div class="ft-grid">
    <div><h4>ALIPURDUAR HERITAGE SOCIETY</h4><p>${esc(t("aboutT"))}</p><p style="margin-top:8px;color:var(--gold);font-style:italic">${esc(S.settings.footerMotto)}</p>
      <div class="social-links" aria-label="Social Media">
        ${S.settings.socialFacebook?`<a href="${esc(S.settings.socialFacebook)}" target="_blank" rel="noopener" title="Facebook">f</a>`:""}
        ${S.settings.socialInstagram?`<a href="${esc(S.settings.socialInstagram)}" target="_blank" rel="noopener" title="Instagram">IG</a>`:""}
        ${S.settings.socialYouTube?`<a href="${esc(S.settings.socialYouTube)}" target="_blank" rel="noopener" title="YouTube">▶</a>`:""}
        ${S.settings.socialX?`<a href="${esc(S.settings.socialX)}" target="_blank" rel="noopener" title="X">X</a>`:""}
      </div>
    </div>
    <div><h4>NAVIGATION</h4><ul>${navKeys.map(k=>`<li><a href="#${k}">${t(k)}</a></li>`).join("")}</ul></div>
    <div><h4>DIGITAL MUSEUM</h4><ul>${MS.slice(0,5).map(m=>`<li><a href="#${m[0]}">${t(m[0])}</a></li>`).join("")}</ul></div>
    <div><h4>ADMIN &amp; ARCHIVE</h4><p>${esc(S.settings.contactEmail)}</p><p style="margin-top:8px"><button class="abtn gold" onclick="openAdmin()">⚙ Open Admin Panel</button></p></div>
  </div><div class="ft-bot"><div class="viewer-box"><span>👁 Daily Viewers: <b>${liveViews.today.toLocaleString()}</b></span><span>|</span><span>Total: <b>${liveViews.total.toLocaleString()}</b></span></div><span>${esc(S.settings.copyright)}</span></div>`;
  loadSlide(cur);loadSlide(cur+1);if(S.sections.museum!==false)initMap();
}
function loadSlide(i){const s=document.querySelectorAll(".sl");if(!s.length)return;const im=s[(i+s.length)%s.length].querySelector("img[data-src]");if(im){im.srcset=im.dataset.srcset||"";im.src=im.dataset.src;im.removeAttribute("data-src")}}
function go(i){const HERO=getHeroPlaces(),n=HERO.length;if(!n)return;cur=(i+n)%n;document.querySelectorAll(".sl").forEach((s,k)=>s.classList.toggle("on",k===cur));document.querySelectorAll(".dots button").forEach((d,k)=>{d.classList.remove("on");if(k===cur){void d.offsetWidth;d.classList.add("on")}});const c=document.getElementById("cn");if(c)c.textContent=String(cur+1).padStart(2,"0");loadSlide(cur);loadSlide(cur+1);clearInterval(timer);timer=setInterval(()=>go(cur+1),6000)}

document.addEventListener("click",e=>{const q=s=>e.target.closest(s);let x;
  if(q("#themeBtn")){const curT=S.settings.theme||"auto";S.settings.theme=curT==="dark"?"light":curT==="light"?"auto":"dark";saveState();applyTheme(S.settings.theme);toast("Theme: "+S.settings.theme)}
  else if(x=q("#lang button")){L=+x.dataset.l;render()}
  else if(x=q("[data-d]"))go(cur+ +x.dataset.d);
  else if(x=q("[data-g]"))go(+x.dataset.g);
  else if(x=q("[data-pi]"))pick(x.dataset.pi,true);
  else if(x=q("[data-mf]")){mfilter=x.dataset.mf;document.querySelectorAll("[data-mf]").forEach(b=>b.setAttribute("aria-pressed",b===x));applyFilter(true)}
  else if(x=q("[data-mb]"))setBase(x.dataset.mb);
  else if(q("[data-reset]"))resetView();
  else if(q("[data-fs]"))toggleFs();
  else if(x=q("[data-map]")){closeArt();exitFs();document.getElementById("maps").scrollIntoView();pick(x.dataset.map,true)}
  else if(x=q("[data-art]"))openArt(+x.dataset.art,x.dataset.play);
  else if(x=q("[data-gf]")){gf=x.dataset.gf;document.querySelectorAll("[data-gf]").forEach(b=>b.setAttribute("aria-pressed",b===x));document.getElementById("gal").innerHTML=galleryInner()}
  else if(x=q("[data-p]"))openPlace(x.dataset.p);
  else if(q("[data-pp]"))toggleSpeak();
  else if(q("[data-st]"))stopSpeak();
  else if(q("[data-bull]"))speak(S.articles.map((_,i)=>i));
  else if(x=q("[data-f]")){fs=Math.max(14,Math.min(28,fs+2*x.dataset.f));document.getElementById("art").style.setProperty("--fs",fs+"px")}
  else if(q("[data-x]")||e.target.id=="mod")closeArt();
  else if(q("#toggleRevForm")){const b=document.getElementById("revFormBox");b.style.display=b.style.display==="none"?"block":"none"}
  else if(x=q("[data-star]")){revRating=+x.dataset.star;document.querySelectorAll("[data-star]").forEach(b=>b.classList.toggle("on",+b.dataset.star<=revRating))}
});
document.addEventListener("input",e=>{if(e.target.id==="galSearch"){gSearch=e.target.value;const g=document.getElementById("gal");if(g)g.innerHTML=galleryInner()}});
document.addEventListener("submit",async e=>{
  e.preventDefault();const f=e.target;
  if(f.id==="cf"){S.contacts.unshift({name:f.cname.value.trim(),email:f.cemail.value.trim(),msg:f.cmsg.value.trim(),date:new Date().toISOString().slice(0,10)});saveState();document.getElementById("ok").textContent=t("sent");f.reset();toast("Message sent")}
  else if(f.id==="revForm"){S.reviews.unshift({id:"r"+Date.now(),name:f.rname.value.trim(),role:f.rrole.value.trim()||"Visitor",rating:revRating,status:"pending",featured:false,date:new Date().toISOString().slice(0,10),text:f.rtext.value.trim()});saveState();document.getElementById("revOk").textContent=t("revThanks");f.reset();toast("Review submitted")}
  else if(f.id==="admLoginForm"){if(document.getElementById("admPassIn").value===S.settings.adminPass){admAuthed=true;sessionStorage.setItem("ahs_adm_ok","1");renderAdmin()}else document.getElementById("admErr").textContent="Incorrect password"}
  else if(f.id==="admSettingsForm"){
    S.settings.brandTitle=f.brandTitle.value;S.settings.footerMotto=f.footerMotto.value;
    S.settings.tag=[f.tag0.value,f.tag1.value,f.tag2.value];S.settings.about=[f.about0.value,S.settings.about[1],S.settings.about[2]];
    S.settings.contactEmail=f.contactEmail.value;S.settings.contactPhone=f.contactPhone.value;S.settings.contactAddress=f.contactAddress.value;
    S.settings.theme=f.theme.value;S.settings.socialFacebook=f.socialFacebook.value;S.settings.socialInstagram=f.socialInstagram.value;
    S.settings.socialYouTube=f.socialYouTube.value;S.settings.socialX=f.socialX.value;
    saveState();applyTheme(S.settings.theme);render();renderAdmin();toast("Settings saved");
    try{await fetch("api/admin/settings.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({socialFacebook:f.socialFacebook.value,socialInstagram:f.socialInstagram.value,socialYouTube:f.socialYouTube.value,socialX:f.socialX.value,contactEmail:f.contactEmail.value,footerMotto:f.footerMotto.value})})}catch(err){}
  }else if(f.id==="admMemberForm"){
    const payload=Object.fromEntries(new FormData(f).entries());const isEdit=!!payload.id;
    const res=await fetch("api/admin/members.php",{method:isEdit?"PUT":"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});
    const data=await res.json();if(data.ok){editingMember=null;toast(isEdit?"Member updated":"Member added");loadAdminMembers()}
  }else if(f.id==="admNoticeForm"){
    const res=await fetch("api/admin/notices.php",{method:"POST",body:new FormData(f)});
    const data=await res.json();if(data.ok){toast("Notice published");f.reset();await bootstrapFromServer();renderAdmin()}else toast(data.error||"Upload failed",true)
  }
    else if (f.id === "admAddChronoForm") {
    S.timeline.push({
      year: f.year.value.trim(),
      era: f.era.value.trim(),
      t: [f.t0.value.trim(), f.t0.value.trim(), f.t0.value.trim()],
      d: [f.d0.value.trim(), f.d0.value.trim(), f.d0.value.trim()]
    });
    saveState();
    render();
    renderAdmin();
    f.reset();
    toast("Milestone added");
  }

});
document.addEventListener("keydown",e=>{if(e.key=="Escape"){closeArt();exitFs();closeAdmin()}if(e.ctrlKey&&e.shiftKey&&(e.key==="A"||e.key==="a")){e.preventDefault();openAdmin()}});
render();go(0);bootstrapFromServer();if(location.hash==="#admin")openAdmin();
