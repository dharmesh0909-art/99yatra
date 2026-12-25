/* 99yatra CRM v7.8 — Safety: SOS alerts (agency owner/manager and admin) and the Verified badge (admin).
   Loaded after stays.js and before admin2.js. */
(function(){
["owner","manager"].forEach(r=>{const L=TABS[r];if(L&&!L.includes("sos"))L.splice(1,0,"sos")});
["sos","verify"].forEach(t=>{if(!TABS.admin.includes(t))TABS.admin.push(t)});
Object.assign(NAME,{sos:"🆘 SOS alerts",verify:"✓ Verify"});
const ago=t=>{const s=Math.max(0,(Date.now()-new Date(String(t).replace(" ","T")+"+05:30"))/1000);return s<60?"just now":s<3600?Math.round(s/60)+" min ago":s<86400?Math.round(s/3600)+" h ago":Math.round(s/86400)+" d ago"};
const map=(la,ln)=>la!=null&&la!==""?`<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=${la},${ln}">Open map</a>`:'<span class="mut">no location</span>';
const st=s=>s==="open"?'<span class="tag bad">OPEN</span>':s==="ack"?'<span class="tag">Being handled</span>':'<span class="tag ok">Resolved</span>';

V.sos=async()=>{const l=await api("sos_list");
 const open=l.filter(x=>x.status!=="resolved"),done=l.filter(x=>x.status==="resolved");
 const card=x=>`<div class="card" style="${x.status==="open"?"border:2px solid #d33;background:#fff5f5":""}">
  <div class="row"><b>🆘 ${esc(x.customer)} · <a href="tel:${esc(x.cphone)}">${esc(x.cphone)}</a></b>${st(x.status)}</div>
  <p style="margin:6px 0">${x.kind==="trip"?`Trip #${x.booking_id}: ${esc(x.from_city||"")}${x.to_city?" → "+esc(x.to_city):""} · ${esc(x.trip_date||"")} ${esc(x.pickup_time||"")}<br>${esc(x.vehicle||"")} ${esc(x.plate||"")} · Driver: ${x.driver?esc(x.driver)+` (<a href="tel:${esc(x.dphone)}">${esc(x.dphone)}</a>)`:"not assigned"}`:`Shared seat booking #${x.booking_id}`}
  ${U.role==="admin"?`<br>Agency: <b>${esc(x.agency)}</b>${x.control_phone?` · helpline <a href="tel:${esc(x.control_phone)}">${esc(x.control_phone)}</a>`:""}`:""}</p>
  <p class="mut" style="margin:4px 0">Raised ${ago(x.created_at)} · Customer location: ${map(x.lat,x.lng)}${x.dlat!=null?" · Driver location: "+map(x.dlat,x.dlng):""}${x.emergency_phone?` · Family contact: <a href="tel:${esc(x.emergency_phone)}">${esc(x.emergency_phone)}</a>`:""}</p>
  ${x.note?`<p style="margin:4px 0">“${esc(x.note)}”</p>`:""}${x.resolve_note?`<p class="mut" style="margin:4px 0">Handled: ${esc(x.resolve_note)}</p>`:""}
  ${x.status!=="resolved"?`<div class="row" style="justify-content:flex-start;gap:8px;flex-wrap:wrap"><a class="cta" href="tel:${esc(x.cphone)}" style="text-decoration:none">📞 Call customer</a>${x.dphone?`<a class="ghost" href="tel:${esc(x.dphone)}">Call driver</a>`:""}${x.status==="open"?`<button class="ghost" onclick="act('sos_ack',{id:${x.id}},'Marked as being handled.')">I'm handling it</button>`:""}<button class="ghost" onclick="sfResolve(${x.id})">Mark resolved</button></div>`:""}</div>`;
 return `<div class="card"><h3 style="margin:0">🆘 SOS alerts</h3><p class="mut" style="margin:2px 0 0">When a customer presses SOS during a trip, it shows here at once with their location. Call them first. If anyone is in danger, tell them to call 112.</p></div>`+
  (open.length?open.map(card).join(""):'<div class="card"><p class="mut" style="margin:0">No open alerts. 👍</p></div>')+
  (done.length?`<h3>Resolved</h3>`+done.slice(0,30).map(card).join(""):"")};
window.sfResolve=async id=>{const n=await ask("What happened and how was it handled?",{multiline:true});if(n)act("sos_resolve",{id,note:n},"Alert resolved.")};

V.verify=async()=>{const q=(document.getElementById("vfq")||{}).value||"";const d=await api("vf_list",{q});
 const sw=(type,x)=>+x.verified?`<button class="ghost" onclick="act('vf_set',{type:'${type}',id:${x.id},on:0},'Badge removed.')">Remove badge</button>`:`<button class="cta" onclick="act('vf_set',{type:'${type}',id:${x.id},on:1},'Verified.')">Verify</button>`;
 return `<div class="card"><h3 style="margin:0">✓ Verified badge</h3><p class="mut" style="margin:2px 0 0">Give the badge only after you have checked the documents: for agencies the owner's ID, business proof (GST or shop licence) and vehicle papers; for drivers the driving licence, ID and police verification. Customers see “✓ Verified” on listings and trips.</p>
  <div class="row" style="margin-top:8px"><input id="vfq" placeholder="Search name or city" value="${esc(q)}" style="flex:1"><button class="ghost" onclick="go()">Search</button></div></div>
  <h3>Agencies and hosts</h3>`+tbl(["#","Name","City","GSTIN","Drivers","Badge",""],d.agencies.map(x=>[x.id,esc(x.name)+(+x.demo?' <span class="tag">demo</span>':""),esc(x.city||""),esc(x.gstin||"—"),x.drivers,+x.verified?'<span class="tag ok">✓ Verified</span>':'<span class="mut">—</span>',sw("agency",x)]))+
  `<h3>Drivers</h3>`+tbl(["#","Driver","Phone","Agency","Badge",""],d.drivers.map(x=>[x.id,esc(x.name),esc(x.phone),esc(x.agency),+x.verified?'<span class="tag ok">✓ Verified</span>':'<span class="mut">—</span>',sw("driver",x)]))};

/* red banner + sound-free alert when a new SOS arrives (owner, manager, admin) */
let last=-1;
async function poll(){if(!U||!["owner","manager","admin"].includes(U.role)||document.hidden)return;
 try{const r=await api("sos_count");let b=document.getElementById("sosbar");
  if(r.open>0){if(!b){b=document.createElement("div");b.id="sosbar";b.style.cssText="position:sticky;top:0;z-index:50;background:#d33;color:#fff;padding:10px 14px;font-weight:700;cursor:pointer;text-align:center";b.onclick=()=>{tab="sos";go()};document.body.prepend(b)}
   b.textContent=`🆘 ${r.open} open SOS alert${r.open>1?"s":""} — tap to view`;if(last>=0&&r.open>last&&navigator.vibrate)navigator.vibrate([300,150,300]);if(last>=0&&r.open>last&&tab==="sos")go()}
  else if(b)b.remove();last=r.open}catch(e){}}
const _s=start;window.start=start=function(u){_s(u);setTimeout(poll,1500);clearInterval(poll._t);poll._t=setInterval(poll,20000)};
})();
