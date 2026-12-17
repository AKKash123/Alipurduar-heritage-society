let admAuthed=sessionStorage.getItem("ahs_adm_ok")==="1",admTab="dashboard";
let admMembers=[],editingMember=null;
function openAdmin(){document.getElementById("adminOv").classList.add("on");document.body.style.overflow="hidden";if(admAuthed&&admTab==="members")loadAdminMembers();else renderAdmin()}
function closeAdmin(){document.getElementById("adminOv").classList.remove("on");document.body.style.overflow=""}
function setAdmTab(id){admTab=id;if(id==="members")loadAdminMembers();else renderAdmin()}
function admLogout(){admAuthed=false;sessionStorage.removeItem("ahs_adm_ok");renderAdmin()}

async function loadAdminMembers(){
  try{
    const res=await fetch("api/admin/members.php");
    const data=await res.json();
    if(data.ok)admMembers=data.members;
  }catch(e){}
  renderAdmin();
}
function editMember(obj){editingMember=obj;renderAdmin()}
async function deleteMember(id){
  if(!confirm("Delete this member?"))return;
  const res=await fetch("api/admin/members.php",{method:"DELETE",headers:{"Content-Type":"application/json"},body:JSON.stringify({id})});
  const data=await res.json();
  if(data.ok){toast("Member deleted");loadAdminMembers()}
}
async function deleteNotice(id){
  if(!confirm("Delete this notice?"))return;
  const res=await fetch("api/admin/notices.php",{method:"DELETE",headers:{"Content-Type":"application/json"},body:JSON.stringify({id})});
  const data=await res.json();
  if(data.ok){toast("Notice deleted");await bootstrapFromServer();renderAdmin()}
}

function renderAdmin(){
  const ov=document.getElementById("adminOv");
  if(!admAuthed){
    ov.innerHTML=`<div class="adm-login">
      <h3>Admin Panel</h3>
      <p style="font-size:13px;color:var(--mut);margin-bottom:16px">Alipurduar Heritage Society CMS</p>
      <form id="admLoginForm" style="gap:12px">
        <input type="password" id="admPassIn" required placeholder="Enter admin password" autofocus>
        <button class="btn" style="width:100%;margin:0">Unlock Admin Panel</button>
        <p id="admErr" style="color:var(--err);font-size:12.5px"></p>
      </form>
      <p style="font-size:11.5px;color:var(--mut);margin-top:12px">Restricted to authorized society administrators.</p>
      <button class="abtn" style="margin-top:12px" onclick="closeAdmin()">Cancel</button>
    </div>`;
    return;
  }
  const pendCount=S.reviews.filter(r=>r.status==="pending").length;
  const tabs=[
    ["dashboard","📊 Overview & Settings"],
    ["members","👥 Members (CRUD)",admMembers.length||null],
    ["notices","📢 Notices & PDFs",liveNotices.length||null],
    ["reviews","⭐ Reviews & Inquiries",pendCount?pendCount:null],
    ["gallery","🖼️ Gallery & Places",S.places.length],
    ["chronology","🕰️ Chronology & Style",S.timeline.length],
    ["content","📰 News, Articles & Sections"],
    ["backup","💾 Backup & Download"]
  ];
  ov.innerHTML=`<div class="adm-shell">
    <div class="adm-top">
      <h2>⚙ AHS Control Center</h2>
      <div style="display:flex;gap:8px;align-items:center">
        <button class="abtn gold" onclick="downloadJsonBackup()">⬇ Quick Backup</button>
        <button class="abtn" onclick="admLogout()">Lock</button>
        <button class="abtn" onclick="closeAdmin()">✕ Close</button>
      </div>
    </div>
    <div class="adm-body">
      <nav class="adm-nav">${tabs.map(([id,lbl,badge])=>`<button class="${admTab===id?"on":""}" onclick="setAdmTab('${id}')"><span>${lbl}</span>${badge!==null&&badge!==undefined?`<span class="pill">${badge}</span>`:""}</button>`).join("")}</nav>
      <div class="adm-main" id="admMain">${renderAdmTab()}</div>
    </div>
  </div>`;
}

function renderAdmTab(){
  if(admTab==="dashboard")return `
    <div class="adm-card"><h3>Live Archive Summary</h3>
      <div class="adm-grid">
        <div class="adm-stat"><b>${S.places.length}</b><span>Places &amp; Gallery Items</span></div>
        <div class="adm-stat"><b>${S.reviews.filter(r=>r.status==="approved").length} / ${S.reviews.length}</b><span>Approved / Total Reviews</span></div>
        <div class="adm-stat"><b>${S.timeline.length}</b><span>Chronology Events (${S.settings.chronologyStyle})</span></div>
        <div class="adm-stat"><b>${liveViews.today}</b><span>Today's Page Viewers</span></div>
      </div>
    </div>
    <div class="adm-card"><h3>Site Branding, Social Links &amp; Settings</h3>
      <form id="admSettingsForm" style="max-width:100%">
        <div class="adm-row">
          <div class="fld"><label>Brand Title (HTML allowed)</label><input name="brandTitle" value="${esc(S.settings.brandTitle)}"></div>
          <div class="fld"><label>Footer Motto</label><input name="footerMotto" value="${esc(S.settings.footerMotto)}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Tagline (EN)</label><input name="tag0" value="${esc(S.settings.tag[0])}"></div>
          <div class="fld"><label>Tagline (BN)</label><input name="tag1" value="${esc(S.settings.tag[1])}"></div>
          <div class="fld"><label>Tagline (HI)</label><input name="tag2" value="${esc(S.settings.tag[2])}"></div>
        </div>
        <div class="fld"><label>About Us (EN)</label><textarea name="about0" rows="2">${esc(S.settings.about[0])}</textarea></div>
        <div class="adm-row3">
          <div class="fld"><label>Contact Email</label><input name="contactEmail" value="${esc(S.settings.contactEmail)}"></div>
          <div class="fld"><label>Contact Phone</label><input name="contactPhone" value="${esc(S.settings.contactPhone)}"></div>
          <div class="fld"><label>Theme Mode</label><select name="theme"><option value="auto"${S.settings.theme==="auto"?" selected":""}>System Auto</option><option value="light"${S.settings.theme==="light"?" selected":""}>Light</option><option value="dark"${S.settings.theme==="dark"?" selected":""}>Dark</option></select></div>
        </div>
        <div class="fld"><label>Contact Address</label><input name="contactAddress" value="${esc(S.settings.contactAddress)}"></div>
        <div class="adm-row">
          <div class="fld"><label>Facebook URL</label><input name="socialFacebook" value="${esc(S.settings.socialFacebook||"")}"></div>
          <div class="fld"><label>Instagram URL</label><input name="socialInstagram" value="${esc(S.settings.socialInstagram||"")}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>YouTube URL</label><input name="socialYouTube" value="${esc(S.settings.socialYouTube||"")}"></div>
          <div class="fld"><label>X (Twitter) URL</label><input name="socialX" value="${esc(S.settings.socialX||"")}"></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button class="abtn pri" type="submit">Save Settings</button>
          <button class="abtn dan" type="button" onclick="resetFactory()">Reset All to Defaults</button>
        </div>
      </form>
    </div>`;

  if(admTab==="members"){
    const m=editingMember||{};
    return `<div class="adm-card"><h3>${editingMember?"Edit Member":"Add New Member"}</h3>
      <form id="admMemberForm" style="max-width:100%">
        <input type="hidden" name="id" value="${m.id||""}">
        <div class="adm-row">
          <div class="fld"><label>Full Name</label><input name="full_name" required value="${esc(m.full_name||"")}"></div>
          <div class="fld"><label>Designation</label><input name="designation" required value="${esc(m.designation||"")}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Email</label><input type="email" name="email" value="${esc(m.email||"")}"></div>
          <div class="fld"><label>Phone</label><input name="phone" value="${esc(m.phone||"")}"></div>
          <div class="fld"><label>Role</label><select name="role_type">${["executive","researcher","volunteer","patron"].map(r=>`<option value="${r}"${m.role_type===r?" selected":""}>${r}</option>`).join("")}</select></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Joined Date</label><input type="date" name="joined_date" value="${esc(m.joined_date||"")}"></div>
          <div class="fld"><label>Status</label><select name="status"><option value="active"${m.status!=="inactive"?" selected":""}>Active</option><option value="inactive"${m.status==="inactive"?" selected":""}>Inactive</option></select></div>
        </div>
        <div style="display:flex;gap:8px">
          <button class="abtn pri" type="submit">${editingMember?"Update Member":"Add Member"}</button>
          ${editingMember?`<button class="abtn" type="button" onclick="editingMember=null;renderAdmin()">Cancel Edit</button>`:""}
        </div>
      </form>
    </div>
    <div class="adm-card"><h3>Society Members (${admMembers.length})</h3>
      <div class="adm-list">${admMembers.map(x=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(x.full_name)}</b> — <span style="font-size:12px;color:var(--mut)">${esc(x.designation)} · ${esc(x.role_type)} · ${esc(x.status)}</span><p style="font-size:12px;color:var(--mut)">${esc(x.email||"")} ${x.phone?"· "+esc(x.phone):""}</p></div>
        <div class="adm-item-acts"><button class="abtn" onclick='editMember(${JSON.stringify(x).replace(/'/g,"&#39;")})'>Edit</button><button class="abtn dan" onclick="deleteMember(${x.id})">Delete</button></div>
      </div>`).join("")||'<p style="color:var(--mut)">No members found.</p>'}</div>
    </div>`;
  }

  if(admTab==="notices")return `
    <div class="adm-card"><h3>Publish Notice (PDF Upload Supported)</h3>
      <form id="admNoticeForm" enctype="multipart/form-data" style="max-width:100%">
        <div class="adm-row">
          <div class="fld"><label>Notice Title</label><input name="title" required placeholder="e.g. Annual General Meeting 2027"></div>
          <div class="fld"><label>Notice Date</label><input type="date" name="notice_date" required value="${new Date().toISOString().slice(0,10)}"></div>
        </div>
        <div class="fld"><label>Short Summary</label><textarea name="summary" rows="2" placeholder="Brief summary shown on the right notice carousel..."></textarea></div>
        <div class="fld"><label>Attach PDF File (.pdf)</label><input type="file" name="pdf_file" accept="application/pdf"></div>
        <button class="abtn pri" type="submit" style="width:fit-content">Publish Notice</button>
      </form>
    </div>
    <div class="adm-card"><h3>Published Notices (${liveNotices.length})</h3>
      <div class="adm-list">${liveNotices.map(n=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(n.title)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(n.notice_date)})</span><p style="font-size:12px;color:var(--mut)">${esc(n.summary||"")}</p></div>
        <div class="adm-item-acts">${n.pdf_filename?`<a class="abtn gold" href="api/download_notice.php?id=${n.id}">⬇ PDF</a>`:""}<button class="abtn dan" onclick="deleteNotice(${n.id})">Delete</button></div>
      </div>`).join("")||'<p style="color:var(--mut)">No notices published.</p>'}</div>
    </div>`;

  if(admTab==="reviews")return `
    <div class="adm-card"><h3>Visitor Reviews Moderation</h3>
      <div class="adm-list">${S.reviews.map(r=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(r.name)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(r.role||"Visitor")}) · ${"★".repeat(r.rating)} · <b>${r.status.toUpperCase()}</b>${r.featured?" · ★ FEATURED":""}</span><p style="font-size:13px;margin-top:4px">${esc(r.text)}</p></div>
        <div class="adm-item-acts">
          ${r.status!=="approved"?`<button class="abtn ok" onclick="revAction('${r.id}','approve')">Approve</button>`:""}
          ${r.status!=="hidden"?`<button class="abtn" onclick="revAction('${r.id}','hide')">Hide</button>`:""}
          <button class="abtn gold" onclick="revAction('${r.id}','feat')">${r.featured?"Unfeature":"Feature"}</button>
          <button class="abtn dan" onclick="revAction('${r.id}','del')">Delete</button>
        </div>
      </div>`).join("")||'<p style="color:var(--mut)">No reviews yet.</p>'}</div>
    </div>`;

  if(admTab==="gallery")return `
    <div class="adm-card"><h3>Manage Gallery &amp; Places (${S.places.length})</h3>
      <div class="adm-list">${S.places.map((p,i)=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(p.n[0])}</b> <span style="font-size:12px;color:var(--mut)">(${GC[p.c][0]} · ${AR[p.z][0]})</span></div>
        <div class="adm-item-acts"><button class="abtn" onclick="togglePlaceProp(${i},'gal')">${p.gal===false?"Show":"Hide"}</button><button class="abtn dan" onclick="delPlace(${i})">Delete</button></div>
      </div>`).join("")}</div>
    </div>`;

  if (admTab === "chronology") return `
  <div class="adm-card">
    <h3>Select Chronology Display Style</h3>
    <div class="style-pick">
      ${[
        ["vertical", "Classic Vertical", "Left heritage rail with gold nodes and clean cards."],
        ["zigzag", "Alternating Editorial", "Center spine with alternating left & right cards."],
        ["horizontal", "Horizontal Exhibition", "Scrollable museum timeline track."],
        ["grid", "Archival Grid", "Structured multi-column historical ledger."]
      ].map(([k, title, desc]) => `
        <button type="button" class="style-opt${S.settings.chronologyStyle === k ? " on" : ""}" onclick="setChronoStyle('${k}')">
          <b>${title}</b>
          <span>${desc}</span>
        </button>
      `).join("")}
    </div>
  </div>

  <div class="adm-card">
    <h3>Add Chronology Milestone</h3>
    <form id="admAddChronoForm" style="max-width:100%">
      <div class="adm-row3">
        <div class="fld">
          <label>Year / Period *</label>
          <input name="year" required placeholder="e.g. 1901 or 1930s–40s">
        </div>
        <div class="fld">
          <label>Era Tag</label>
          <input name="era" placeholder="e.g. Railway, Colonial, Freedom">
        </div>
        <div class="fld">
          <label>Milestone Title (EN) *</label>
          <input name="t0" required placeholder="e.g. Dooars Railway Expansion">
        </div>
      </div>
      <div class="fld">
        <label>Description (EN) *</label>
        <textarea name="d0" rows="2" required placeholder="Short historical description..."></textarea>
      </div>
      <button class="abtn pri" type="submit" style="width:fit-content">+ Add Milestone</button>
    </form>
  </div>

  <div class="adm-card">
    <h3>Chronology Events (${S.timeline.length})</h3>
    <div class="adm-list">
      ${S.timeline.map((x, i) => `
        <div class="adm-item">
          <div class="adm-item-info">
            <b>${esc(x.year)}</b>
            ${x.era ? `<span class="ch-era">${esc(x.era)}</span>` : ""}
            — <b>${esc(x.t ? x.t[0] : "")}</b>
            <p style="font-size:12.5px;color:var(--mut);margin-top:4px">${esc(x.d[0])}</p>
          </div>
          <div class="adm-item-acts">
            ${i > 0 ? `<button class="abtn" type="button" onclick="moveChrono(${i}, -1)" title="Move Up">↑</button>` : ""}
            ${i < S.timeline.length - 1 ? `<button class="abtn" type="button" onclick="moveChrono(${i}, 1)" title="Move Down">↓</button>` : ""}
            <button class="abtn dan" type="button" onclick="delChrono(${i})">Delete</button>
          </div>
        </div>
      `).join("") || `<p style="color:var(--mut)">No chronology milestones added yet.</p>`}
    </div>
  </div>`;


  if(admTab==="content")return `
    <div class="adm-card"><h3>Section Visibility Control</h3>
      <div class="adm-grid">${Object.keys(S.sections).map(k=>`<label class="adm-item" style="cursor:pointer"><span><b>${k.toUpperCase()}</b></span><input type="checkbox" ${S.sections[k]?"checked":""} onchange="toggleSection('${k}',this.checked)"></label>`).join("")}</div>
    </div>`;

  if(admTab==="backup")return `
    <div class="adm-card"><h3>Download Backups</h3>
      <div style="display:flex;flex-wrap:wrap;gap:10px">
        <button class="abtn pri" onclick="downloadJsonBackup()">⬇ Download JSON Backup</button>
        <button class="abtn" onclick="exportCsv('reviews')">⬇ Export Reviews (.csv)</button>
      </div>
    </div>`;
}

function revAction(id,act){const i=S.reviews.findIndex(r=>r.id===id);if(i<0)return;if(act==="approve")S.reviews[i].status="approved";else if(act==="hide")S.reviews[i].status="hidden";else if(act==="feat")S.reviews[i].featured=!S.reviews[i].featured;else if(act==="del")S.reviews.splice(i,1);saveState();render();renderAdmin();toast("Reviews updated")}
function togglePlaceProp(i,prop){S.places[i][prop]=S.places[i][prop]===false?true:false;saveState();render();renderAdmin();toast("Gallery updated")}
function delPlace(i){if(confirm("Delete this item?")){S.places.splice(i,1);saveState();render();renderAdmin();toast("Item deleted")}}
function setChronoStyle(k){S.settings.chronologyStyle=k;saveState();render();renderAdmin();toast("Chronology style: "+k)}
function toggleSection(k,v){S.sections[k]=v;saveState();render();toast(k+" "+(v?"shown":"hidden"))}
function resetFactory(){if(confirm("Reset all content to defaults?")){localStorage.removeItem(STORAGE_KEY);S=clone(DEFAULT_STATE);applyTheme(S.settings.theme);render();renderAdmin();toast("Reset to defaults")}}
function triggerDownload(filename,content,mime){const blob=new Blob([content],{type:mime});const a=document.createElement("a");a.href=URL.createObjectURL(blob);a.download=filename;document.body.appendChild(a);a.click();setTimeout(()=>{URL.revokeObjectURL(a.href);a.remove()},500)}
function downloadJsonBackup(){triggerDownload(`ahs-backup-${new Date().toISOString().slice(0,10)}.json`,JSON.stringify(S,null,2),"application/json");toast("JSON backup downloaded")}
function exportCsv(kind){const rows=[["ID","Name","Role","Rating","Status","Date","Text"],...S.reviews.map(r=>[r.id,r.name,r.role,r.rating,r.status,r.date,r.text])];triggerDownload(`ahs-${kind}.csv`,rows.map(r=>r.map(v=>'"'+String(v||"").replace(/"/g,'""')+'"').join(",")).join("\n"),"text/csv");toast("CSV exported")}
