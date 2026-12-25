/* 99yatra CRM — admin add-ons (Threadline style): announcements, travel events, sub-admins, view as member, demo data.
   Loaded after the other CRM scripts. Sub-admins only see the sections the main admin ticked for them. */
(function(){
const A2_TAB_PERM={agencies:"agencies",vehicles:"vehicles",users:"users",bookings:"bookings",disputes:"disputes",moderation:"moderation",bugs:"moderation",dues:"finance",announcements:"announcements",events:"events",adsadmin:"ads",staysadmin:"stays",visitors:"analytics",requests:"bookings",invites:"agencies",sos:"bookings",verify:"agencies",verifyq:"verify",kycadm:"kyc",drivers:"kyc",strikes:"trust",homepage:"content",promos:"content",sitetheme:"content",appspage:"content",approvals:"listings",news:"content",reels:"content"};
const A2_FULL_TABS=["otp","wa","subadmins","viewas","demo"];
["announcements","events","viewas","subadmins","demo"].forEach(t=>{if(!TABS.admin.includes(t))TABS.admin.push(t)});
Object.assign(NAME,{announcements:"Announcements",events:"Travel events",subadmins:"Sub-admins",viewas:"View as member",demo:"Demo data"});
window._A2_ALL=TABS.admin;
const ALL=TABS.admin;
Object.defineProperty(TABS,"admin",{configurable:true,get(){
  if(!U||!U.perms)return ALL;                      // main admin sees everything
  return ALL.filter(t=>t==="overview"||t==="twostep"||(!A2_FULL_TABS.includes(t)&&U.perms.includes(A2_TAB_PERM[t])));
}});
const fd=v=>v?new Date(v+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short",year:"numeric"}):"";
const val=id=>(document.getElementById(id)||{}).value||"";

/* ---------- announcements ---------- */
V.announcements=async()=>{const l=await api("ann_list");window._ann=l;
 return `<div class="card a2-form"><h3 style="margin:0 0 6px">📣 New announcement</h3><p class="mut" style="margin:0 0 10px">Shows as a bar at the top of the website, social and partner pages.</p>
 <input type="hidden" id="an_id"><label><span>Title</span><input id="an_t" maxlength="160" placeholder="e.g. Simhastha booking open — book early"></label>
 <label><span>Details (optional)</span><input id="an_b" maxlength="600"></label>
 <div class="a2-grid"><label><span>Who sees it</span><select id="an_a"><option value="all">Everyone</option><option value="customers">Customers only</option><option value="partners">Agencies / partners only</option></select></label>
 <label><span>Colour</span><select id="an_l"><option value="info">Blue (info)</option><option value="success">Green (good news)</option><option value="warning">Yellow (warning)</option></select></label>
 <label><span>From (optional)</span><input id="an_s" type="date"></label><label><span>Till (optional)</span><input id="an_e" type="date"></label></div>
 <label><span>Link (optional)</span><input id="an_k" maxlength="300" placeholder="https://… or events.html"></label>
 <label class="a2-chk" id="an_actw" hidden><input type="checkbox" id="an_act" checked> Active</label>
 <div class="row" style="justify-content:flex-start;gap:8px"><button class="cta" onclick="a2AnnSave()">Publish</button><button class="ghost" onclick="a2AnnReset()">Clear</button></div></div>
 ${tbl(["Title","Who","Dates","Status",""],l.map(a=>[`<b>${esc(a.title)}</b>${a.body?`<br><small class="mut">${esc(a.body)}</small>`:""}`,esc(a.audience),esc((a.starts?fd(a.starts):"now")+" → "+(a.ends?fd(a.ends):"until removed")),tag(+a.active?"active":"suspended"),
  `<button class="ghost" onclick="a2AnnEdit(${a.id})">Edit</button> <button class="ghost" onclick="a2AnnDel(${a.id})">Delete</button>`]))}`};
window.a2AnnReset=()=>{["an_id","an_t","an_b","an_s","an_e","an_k"].forEach(i=>document.getElementById(i).value="");document.getElementById("an_actw").hidden=true};
window.a2AnnEdit=id=>{const a=(window._ann||[]).find(x=>+x.id===id);if(!a)return;const s=(i,v)=>document.getElementById(i).value=v||"";
 s("an_id",a.id);s("an_t",a.title);s("an_b",a.body);s("an_a",a.audience);s("an_l",a.level);s("an_s",a.starts);s("an_e",a.ends);s("an_k",a.link);
 document.getElementById("an_actw").hidden=false;document.getElementById("an_act").checked=+a.active===1;scrollTo({top:0,behavior:"smooth"})};
window.a2AnnSave=async()=>{try{await api("ann_save",{id:+val("an_id")||0,title:val("an_t"),body:val("an_b"),audience:val("an_a"),level:val("an_l"),starts:val("an_s"),ends:val("an_e"),link:val("an_k"),active:document.getElementById("an_act").checked?1:0});toast("Announcement saved.");go()}catch(e){toast(e.message)}};
window.a2AnnDel=async id=>{if(!confirm("Delete this announcement?"))return;act("ann_del",{id},"Deleted.")};

/* ---------- travel events ---------- */
const KIND={festival:"🎉 Festival",mela:"🛕 Mela / Kumbh",expo:"🏛️ Travel expo",yatra:"🚩 Yatra",other:"📌 Other"};
V.events=async()=>{const l=await api("ev_list");window._ev=l;
 return `<div class="card a2-form"><h3 style="margin:0 0 6px">📅 Add a travel event</h3><p class="mut" style="margin:0 0 10px">Melas, festivals, yatras and travel expos. Customers see upcoming ones on the Events page.</p>
 <input type="hidden" id="ev_id"><label><span>Event name</span><input id="ev_t" maxlength="200"></label>
 <div class="a2-grid"><label><span>Type</span><select id="ev_k">${Object.entries(KIND).map(([k,v])=>`<option value="${k}">${v}</option>`).join("")}</select></label>
 <label><span>City</span><input id="ev_c" maxlength="80"></label><label><span>Starts</span><input id="ev_s" type="date"></label><label><span>Ends (optional)</span><input id="ev_e" type="date"></label></div>
 <label><span>Place / venue</span><input id="ev_p" maxlength="200"></label><label><span>Details</span><input id="ev_b" maxlength="800"></label>
 <label><span>Official website (optional)</span><input id="ev_w" maxlength="300" placeholder="https://"></label>
 <label class="a2-chk" id="ev_actw" hidden><input type="checkbox" id="ev_act" checked> Show on website</label>
 <div class="row" style="justify-content:flex-start;gap:8px"><button class="cta" onclick="a2EvSave()">Save event</button><button class="ghost" onclick="a2EvReset()">Clear</button> <a class="ghost" href="../events.html" target="_blank" style="text-decoration:none;padding:8px 12px">Open Events page ↗</a></div></div>
 ${tbl(["Event","Type","City","Dates","",""],l.map(e=>[`<b>${esc(e.title)}</b>${e.place?`<br><small class="mut">${esc(e.place)}</small>`:""}`,esc(KIND[e.kind]||e.kind),esc(e.city||""),esc(fd(e.starts)+(e.ends&&e.ends!==e.starts?" – "+fd(e.ends):"")),tag(+e.active?"active":"suspended"),
  `<button class="ghost" onclick="a2EvEdit(${e.id})">Edit</button> <button class="ghost" onclick="a2EvDel(${e.id})">Delete</button>`]))}`};
window.a2EvReset=()=>{["ev_id","ev_t","ev_c","ev_s","ev_e","ev_p","ev_b","ev_w"].forEach(i=>document.getElementById(i).value="");document.getElementById("ev_actw").hidden=true};
window.a2EvEdit=id=>{const e=(window._ev||[]).find(x=>+x.id===id);if(!e)return;const s=(i,v)=>document.getElementById(i).value=v||"";
 s("ev_id",e.id);s("ev_t",e.title);s("ev_k",e.kind);s("ev_c",e.city);s("ev_s",e.starts);s("ev_e",e.ends);s("ev_p",e.place);s("ev_b",e.body);s("ev_w",e.link);
 document.getElementById("ev_actw").hidden=false;document.getElementById("ev_act").checked=+e.active===1;scrollTo({top:0,behavior:"smooth"})};
window.a2EvSave=async()=>{try{await api("ev_save",{id:+val("ev_id")||0,title:val("ev_t"),kind:val("ev_k"),city:val("ev_c"),starts:val("ev_s"),ends:val("ev_e"),place:val("ev_p"),body:val("ev_b"),link:val("ev_w"),active:document.getElementById("ev_act").checked?1:0});toast("Event saved.");go()}catch(e){toast(e.message)}};
window.a2EvDel=async id=>{if(!confirm("Delete this event?"))return;act("ev_del",{id},"Deleted.")};

/* ---------- sub-admins ---------- */
V.subadmins=async()=>{const d=await api("sa_list");window._sa=d;const P=d.perms;
 const boxes=pre=>Object.entries(P).map(([k,v])=>`<label class="a2-chk"><input type="checkbox" name="sa_p" value="${k}" ${pre&&pre.includes(k)?"checked":""}> ${esc(v)}</label>`).join("");
 return `<div class="card a2-form"><h3 style="margin:0 0 6px">🛡️ Add a sub-admin</h3><p class="mut" style="margin:0 0 10px">A sub-admin logs in here with their mobile and password, and sees only the sections you tick. Only you (main admin) can add sub-admins, use demo data or view as a member.</p>
 <input type="hidden" id="sa_id"><div class="a2-grid"><label><span>Name</span><input id="sa_n" maxlength="100"></label><label><span>Mobile</span><input id="sa_m" inputmode="tel" maxlength="18"></label>
 <label><span>Password <small class="mut" id="sa_pwh"></small></span><input id="sa_w" type="password" autocomplete="new-password"></label>
 <label id="sa_stw" hidden><span>Status</span><select id="sa_st"><option value="active">Active</option><option value="suspended">Suspended</option></select></label></div>
 <p style="margin:10px 0 4px"><b>Quick roles:</b> <button type="button" class="ghost" onclick="a2Preset('verify,kyc,agencies,users')">🪪 Verification officer</button> <button type="button" class="ghost" onclick="a2Preset('disputes,bookings,trust,moderation,verify')">🎧 Support &amp; complaints</button> <button type="button" class="ghost" onclick="a2Preset('content,listings,events,announcements,ads,stays')">📣 Content &amp; listings</button></p><p class="mut" style="margin:0 0 6px">A role ticks the boxes below — change them as you like. Each sub-admin should turn on 🔐 2-step login.</p><p style="margin:10px 0 4px"><b>Can manage:</b></p><div class="a2-perms" id="sa_boxes">${boxes()}</div>
 <div class="row" style="justify-content:flex-start;gap:8px;margin-top:10px"><button class="cta" onclick="a2SaSave()">Save sub-admin</button><button class="ghost" onclick="go()">Clear</button></div></div>
 ${tbl(["Name","Mobile","Can manage","Status",""],d.list.map(s=>[esc(s.name),esc(s.phone),String(s.perms||"").split(",").map(p=>`<span class="tag">${esc(P[p]||p)}</span>`).join(" "),tag(s.status),
  `<button class="ghost" onclick="a2SaEdit(${s.id})">Edit</button> <button class="ghost" onclick="a2SaDel(${s.id})">Remove</button>`]))}`};
window.a2SaEdit=id=>{const s=(window._sa.list||[]).find(x=>+x.id===id);if(!s)return;const pre=String(s.perms||"").split(",");
 document.getElementById("sa_id").value=s.id;document.getElementById("sa_n").value=s.name;document.getElementById("sa_n").disabled=true;document.getElementById("sa_m").value=s.phone;document.getElementById("sa_m").disabled=true;
 document.getElementById("sa_pwh").textContent="(leave empty to keep)";document.getElementById("sa_stw").hidden=false;document.getElementById("sa_st").value=s.status;
 document.querySelectorAll('input[name="sa_p"]').forEach(b=>b.checked=pre.includes(b.value));scrollTo({top:0,behavior:"smooth"})};
window.a2Preset=l=>{const w=l.split(",");document.querySelectorAll('input[name="sa_p"]').forEach(b=>b.checked=w.includes(b.value))};
window.a2SaSave=async()=>{const perms=[...document.querySelectorAll('input[name="sa_p"]:checked')].map(b=>b.value);
 try{await api("sa_save",{id:+val("sa_id")||0,name:val("sa_n"),phone:val("sa_m"),password:val("sa_w"),status:val("sa_st"),perms});toast("Sub-admin saved.");go()}catch(e){toast(e.message)}};
window.a2SaDel=async id=>{if(!confirm("Remove this sub-admin? They will not be able to log in."))return;act("sa_del",{id},"Removed.")};

/* ---------- view as member ---------- */
V.viewas=async()=>{const q=window._vaq||"",r=window._var||"",mode=window._vam||"members";
 const sw=`<div class="yx-filter" style="margin:0 0 10px"><button class="${mode==="members"?"on":""}" onclick="window._vam='members';go()">👤 Members</button><button class="${mode==="agencies"?"on":""}" onclick="window._vam='agencies';go()">🏢 Agencies</button></div>`;
 if(mode==="agencies"){const al=await api("va_agencies",{q});
  return `<div class="card"><h3 style="margin:0 0 6px">👁 See the portal as an agency</h3><p class="mut" style="margin:0 0 10px">Opens that agency's CRM exactly as its owner sees it, or its public booking page.</p>${sw}
  <div class="a2-grid"><input id="va_q" placeholder="Search agency name, city or owner" value="${esc(q)}" onkeydown="if(event.key==='Enter')a2VaFind()"><button class="cta" onclick="a2VaFind()">Search</button></div></div>
  ${tbl(["Agency","City","Owner","Vehicles · tours","Status",""],al.map(a=>[esc(a.name)+(+a.demo?' <span class="tag">demo</span>':""),esc(a.city||""),esc(a.owner||"—")+(a.phone?`<br><small class="mut">${esc(a.phone)}</small>`:""),a.vehicles+" · "+a.tours,tag(a.status),
   (a.owner_id&&a.status==="active"?`<button class="cta" onclick="a2ViewAs(${a.owner_id})">👁 Open CRM as agency</button> `:"")+(a.slug?`<a class="ghost" style="text-decoration:none;padding:8px 10px" target="_blank" href="../index.html?a=${encodeURIComponent(a.slug)}">Public page ↗</a>`:"")]))}`}
 const l=await api("va_list",{q,role:r});
 const R={"":"All members",owner:"Agency owners",manager:"Managers",driver:"Drivers",customer:"Customers"};
 return `<div class="card"><h3 style="margin:0 0 6px">👁 See the portal as a member</h3><p class="mut" style="margin:0 0 10px">Opens the site exactly as that member sees it after logging in. A yellow bar lets you come back to admin.</p>${sw}
 <div class="a2-grid"><input id="va_q" placeholder="Search name, mobile or agency" value="${esc(q)}" onkeydown="if(event.key==='Enter')a2VaFind()"><select id="va_r" onchange="a2VaFind()">${Object.entries(R).map(([k,v])=>`<option value="${k}" ${k===r?"selected":""}>${v}</option>`).join("")}</select><button class="cta" onclick="a2VaFind()">Search</button></div></div>
 ${tbl(["Member","Role","Agency","",""],l.map(m=>[esc(m.name)+`<br><small class="mut">${esc(m.phone)}</small>`,esc(m.role)+(+m.demo?' <span class="tag">demo</span>':""),esc(m.agency||"—"),tag(m.status),
  m.status==="active"?`<button class="cta" onclick="a2ViewAs(${m.id})">👁 View as</button>`:""]))}`};
window.a2VaFind=()=>{window._vaq=val("va_q");if(document.getElementById("va_r"))window._var=val("va_r");go()};
window.a2ViewAs=async id=>{try{const r=await api("viewas",{id});location.href=r.go}catch(e){toast(e.message)}};

/* ---------- demo data ---------- */
V.demo=async()=>{const c=await api("demo_status");const full=c.agencies>=60;
 return `<div class="card"><h3 style="margin:0 0 6px">🧪 Demo data</h3><p class="mut" style="margin:0 0 12px">Fills the whole portal with sample agencies, drivers, vehicles, customers, bookings, reviews and social posts so you can see how everything works. Demo accounts use mobile numbers starting with 5, so they never clash with real people. Remove it all with one click before launch.</p>
 <div class="kpis">${[["Agencies",c.agencies],["Members",c.users],["Vehicles",c.vehicles],["Bookings",c.bookings],["Social posts",c.posts]].map(k=>`<div class="kpi">${k[0]}<b>${k[1]}</b></div>`).join("")}</div>
 <div class="a2-bar"><i style="width:${Math.min(100,c.agencies/60*100)}%"></i></div><p class="mut" id="dm_msg" style="margin:6px 0 12px">${full?"Full: 60 agencies and 1,000 customers loaded.":"Loads in 10 steps (6 agencies + 100 customers each) so free hosting does not time out."}</p>
 <div class="row" style="justify-content:flex-start;gap:8px">${full?"":`<button class="cta" id="dm_go" onclick="a2DemoLoad()">Load demo data (up to 1,000 customers)</button>`}${c.users?`<button class="ghost" onclick="a2DemoRemove()">Remove all demo data</button>`:""}</div></div>`};
window.a2DemoLoad=async()=>{const b=document.getElementById("dm_go"),m=document.getElementById("dm_msg");if(b)b.disabled=true;
 try{for(;;){const r=await api("demo_load",{});m.textContent=`Loading… step ${r.batch} of ${r.of} (${r.counts.users} members, ${r.counts.bookings} bookings)`;if(r.batch>=r.of)break}toast("Demo data loaded.")}
 catch(e){if(!/already full/.test(e.message))toast(e.message)}go()};
window.a2DemoRemove=async()=>{if(!confirm("Remove ALL demo agencies, members, vehicles, bookings and posts? Real data is not touched."))return;try{await api("demo_remove",{});toast("Demo data removed.")}catch(e){toast(e.message)}go()};

/* ---------- yellow bar while viewing as a member ---------- */
const _start=start;window.start=start=function(u){_start(u);a2Bar(u)};
})();
function a2Bar(u){if(!u||!u.viewas||document.getElementById("a2va"))return;const b=document.createElement("div");b.id="a2va";b.className="a2-va";
 b.innerHTML=`👁 Admin view: you are seeing the portal as <b>${esc(u.name)}</b> (${esc(u.role)}). <button onclick="a2Unview()">← Back to admin</button>`;document.body.prepend(b)}
async function a2Unview(){try{await api("unview",{});location.href="index.html"}catch(e){toast(e.message)}}
