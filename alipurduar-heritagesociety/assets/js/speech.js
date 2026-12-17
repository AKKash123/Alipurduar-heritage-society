let fs=18,shown=null;
function openArt(i,play){showArt(i);if(play)speak([i]);else stopSpeak()}
function showArt(i){shown=i;const a=S.articles[i];if(!a)return;document.getElementById("art").style.setProperty("--fs",fs+"px");const paras=a.p[L]||a.p[0]||[];
  document.getElementById("art").innerHTML=`<div class="bar"><span>${t("museum")}</span><span><button data-f="-1" aria-label="Smaller text">A−</button> <button data-f="1" aria-label="Larger text">A+</button> <button data-x>${t("close")}</button></span></div><h2>${esc(a.t[L]||a.t[0])}</h2><div class="pl"><button class="btn" id="ppb" data-pp></button><button class="btn" data-st>■ ${t("stop")}</button><label>${t("spd")} <select data-sp>${[0.8,1,1.25,1.5].map(r=>`<option value="${r}"${r==rate?" selected":""}>${r}×</option>`).join("")}</select></label>${vsHtml()}<span id="vn"></span></div><div class="body">${paras.map((x,k)=>`<p id="p${k}">${esc(x)}</p>`).join("")}</div>`;
  document.getElementById("mod").classList.add("on");setBtn()}
const closeArt=()=>{stopSpeak();document.getElementById("mod").classList.remove("on")};
const SS=window.speechSynthesis,LC=["en-IN","bn-IN","hi-IN"];let Q=[],qi=0,pi=0,paused=false,rate=1,tok=0;
const vsel={},nl=x=>x.lang.toLowerCase().replace("_","-"),nat=s=>L==1?s.replace(/(\d)–(\d)/g,"$1 থেকে $2").replace(/[0-9]/g,d=>"০১২৩৪৫৬৭৮৯"[d]):L==2?s.replace(/(\d)–(\d)/g,"$1 से $2").replace(/[0-9]/g,d=>"०१२३४५६७८९"[d]):s;
function vlist(){return SS?SS.getVoices().filter(x=>nl(x).startsWith(LC[L].slice(0,2))):[]}
function voice(){const ms=vlist(),lc=LC[L].toLowerCase();return ms.find(x=>x.voiceURI==vsel[L])||ms.find(x=>/natural|neural|online/i.test(x.name)&&nl(x)==lc)||ms.find(x=>nl(x)==lc)||ms.find(x=>/google/i.test(x.name))||ms[0]}
function vsHtml(){const ms=vlist(),c=voice();return ms.length>1?`<label id="vsb">${t("vc")} <select data-vc>${ms.map(x=>`<option value="${x.voiceURI}"${c&&c.voiceURI==x.voiceURI?" selected":""}>${x.name}</option>`).join("")}</select></label>`:`<span id="vsb"></span>`}
if(SS)SS.addEventListener("voiceschanged",()=>{const p=document.getElementById("vsb");if(p)p.outerHTML=vsHtml()});
document.addEventListener("change",e=>{if(e.target.matches("[data-vc]"))vsel[L]=e.target.value;if(e.target.matches("[data-sp]"))rate=+e.target.value});
function setBtn(){const b=document.getElementById("ppb");if(b)b.textContent=paused?"▶ "+t("resume"):(SS&&SS.speaking&&Q.length)?"⏸ "+t("pause"):"▶ "+t("listen")}
function speak(l){if(!SS){alert(t("nov"));return}stopSpeak();Q=l;qi=0;pi=0;if(SS.getVoices().length)next();else{const f=()=>{SS.removeEventListener("voiceschanged",f);if(Q===l)next()};SS.addEventListener("voiceschanged",f);setTimeout(()=>{if(Q===l&&pi==0&&!SS.speaking)f()},1500)}}
function next(){if(qi>=Q.length)return stopSpeak();if(shown!==Q[qi])showArt(Q[qi]);const a=S.articles[Q[qi]],u=[a.t[L]||a.t[0],...(a.p[L]||a.p[0]||[])];if(pi>=u.length){qi++;pi=0;return next()}
 document.querySelectorAll(".art .body p").forEach((p,k)=>p.classList.toggle("rd",k==pi-1));const el=document.getElementById("p"+(pi-1));if(el)el.scrollIntoView({block:"center",behavior:"smooth"});
 const s=new SpeechSynthesisUtterance(nat(u[pi])),v=voice(),my=tok;s.lang=v?v.lang:LC[L];if(v)s.voice=v;s.rate=L?rate*.9:rate;const vn=document.getElementById("vn");if(vn)vn.textContent=(v||!L)?"":t("nv2");
 s.onend=()=>{if(my===tok){pi++;next()}};if(L&&!v){stopSpeak();return}SS.speak(s);setTimeout(setBtn,120)}
function toggleSpeak(){if(!SS){alert(t("nov"));return}if(paused){SS.resume();paused=false}else if(SS.speaking&&Q.length){SS.pause();paused=true}else speak([shown]);setBtn()}
function stopSpeak(){tok++;if(SS)SS.cancel();paused=false;Q=[];document.querySelectorAll(".rd").forEach(p=>p.classList.remove("rd"));setBtn();setTimeout(setBtn,80)}
