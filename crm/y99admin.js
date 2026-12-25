/* 99yatra.in v9.0 — admin: Home page editor, Listing approval, Paid / free features. Loaded after admin2.js. */
(function(){
["approvals","homepage","features"].forEach(t=>{if(!TABS.admin.includes(t))TABS.admin.splice(1,0,t)});
Object.assign(NAME,{approvals:"✅ Approve listings",homepage:"🏠 Home page",features:"💰 Paid / free features"});
const v=id=>(document.getElementById(id)||{}).value||"";
const ck=id=>(document.getElementById(id)||{}).checked?1:0;
const money=n=>"₹"+Number(n||0).toLocaleString("en-IN");

/* ---------- approve listings ---------- */
V.approvals=async()=>{const d=await api("y99_pending");
 const b=(t,id)=>`<button class="cta" onclick="y99Ok('${t}',${id},1)">Approve</button> <button class="ghost" onclick="y99Ok('${t}',${id},0)">Reject</button>`;
 const n=d.vehicles.length+d.stays.length+d.tours.length+(d.jobs||[]).length;
 return `<div class="card"><h3 style="margin:0 0 4px">✅ Waiting for your approval (${n})</h3><p class="mut" style="margin:0">Nothing new shows on the website until you approve it. Rejected stays are suspended and rejected tours paused; the partner can fix and ask again.</p></div>
 <h3>🚖 Vehicles (${d.vehicles.length})</h3>${tbl(["Vehicle","Partner","Rate","City",""],d.vehicles.map(x=>[`<b>${esc(x.name)}</b><br><small class="mut">${esc(x.type)} · ${esc(x.seats||"")} seats</small>`,esc(x.agency),money(x.rate),esc(x.city||""),b("vehicle",x.id)]))}
 <h3>🏨 Stays (${d.stays.length})</h3>${tbl(["Stay","Partner","From","City",""],d.stays.map(x=>[`<b>${esc(x.name)}</b><br><small class="mut">${esc(x.kind)}</small> <a href="../stays.html#s${x.id}" target="_blank" rel="noopener">view</a>`,esc(x.agency),x.from_price?money(x.from_price):"—",esc(x.city||""),b("stay",x.id)]))}
 <h3>🧳 Tours (${d.tours.length})</h3>${tbl(["Tour","Partner","Price / person","Days",""],d.tours.map(x=>[`<b>${esc(x.title)}</b><br><small class="mut">${esc(x.dest||"")}</small>`,esc(x.agency),money(x.price_pp),esc(x.days||""),b("tour",x.id)]))}
 <h3>💼 Jobs (${(d.jobs||[]).length})</h3>${tbl(["Job","Partner","Salary","City",""],(d.jobs||[]).map(x=>[`<b>${esc(x.title)}</b><br><small class="mut">${esc(x.role)}</small>`,esc(x.agency),x.sal_min||x.sal_max?money(x.sal_min)+(x.sal_max?"–"+money(x.sal_max):"")+" / "+esc(x.sal_per):"—",esc(x.city),b("job",x.id)]))}`};
window.y99Ok=(type,id,ok)=>{if(!ok&&!confirm("Reject this listing?"))return;act("y99_approve",{type,id,ok},ok?"Approved — it is live now.":"Rejected.")};

/* ---------- home page editor ---------- */
const SEC={cats:"12 categories strip",featured:"Live listings (cards)",agencies:"Verified partners",social:"Travel feed, reels & chat",events:"Events",apps:"App & CRM download"};
V.homepage=async()=>{const r=await api("y99_home"),h=r.home;window._yh=h;
 const st=(i)=>`<div class="a2-grid"><label><span>Number ${i+1}</span><input id="hs${i}a" maxlength="10" value="${esc((h.stats[i]||[])[0]||"")}"></label><label><span>Label ${i+1}</span><input id="hs${i}b" maxlength="40" value="${esc((h.stats[i]||[])[1]||"")}"></label></div>`;
 return `<div class="card a2-form"><h3 style="margin:0 0 6px">🏠 Home page of 99yatra.in</h3><p class="mut" style="margin:0 0 10px">Leave a box empty to keep the built-in text. Listings on the page always come live from approved partners.</p>
 <label class="a2-chk"><input type="checkbox" id="h_ann" ${+h.ann_on?"checked":""}> Show the top announcement bar</label>
 <label><span>Announcement text</span><input id="h_annt" maxlength="300" value="${esc(h.ann_text)}"></label>
 <label><span>Small badge above the heading</span><input id="h_badge" maxlength="120" value="${esc(h.badge)}" placeholder="99yatra.in · Global Direct Travel & Hospitality Network"></label>
 <div class="a2-grid"><label><span>Heading (English)</span><input id="h_title" maxlength="160" value="${esc(h.title)}"></label><label><span>Heading (हिन्दी)</span><input id="h_title_hi" maxlength="160" value="${esc(h.title_hi)}"></label></div>
 <div class="a2-grid"><label><span>Line under heading (English)</span><input id="h_lead" maxlength="400" value="${esc(h.lead)}"></label><label><span>Line under heading (हिन्दी)</span><input id="h_lead_hi" maxlength="400" value="${esc(h.lead_hi)}"></label></div>
 <h4 style="margin:14px 0 6px">Three numbers in the hero</h4>${[0,1,2].map(st).join("")}
 <h4 style="margin:14px 0 6px">Three hero photos (link starting https://, a Google Drive share link, or empty for the built-in photo)</h4>
 ${[0,1,2].map(i=>`<label><span>Photo ${i+1}</span><input id="hi${i}" maxlength="400" value="${esc(h.imgs[i]||"")}" placeholder="https://…"></label>`).join("")}
 <h4 style="margin:14px 0 6px">Sections on the page</h4><div class="a2-grid">${Object.entries(SEC).map(([k,l])=>`<label class="a2-chk"><input type="checkbox" id="hsec_${k}" ${+h.sec[k]?"checked":""}> ${l}</label>`).join("")}</div>
 <div class="a2-grid"><label><span>Pinned first (listing codes like v12, s3, t5 — comma separated)</span><input id="h_pins" value="${esc((h.pins||[]).join(", "))}" placeholder="v12, s3"></label><label><span>How many cards on the home page</span><input id="h_count" type="number" min="6" max="60" value="${+h.count||24}"></label></div>
 <p class="mut" style="margin:4px 0 10px">The code of each listing is shown on its card on the home page when you are logged in as admin.</p>
 <div class="row" style="justify-content:flex-start;gap:8px"><button class="cta" onclick="y99HomeSave()">Save home page</button><a class="ghost" href="../" target="_blank" rel="noopener" style="text-decoration:none">Open home page ↗</a></div></div>`};
window.y99HomeSave=async()=>{const gd=s=>{const m=String(s).match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:export=\w+&)?id=)([\w-]{20,})/);return m?"https://lh3.googleusercontent.com/d/"+m[1]+"=w1200":s.trim()};
 try{await api("y99_home_save",{ann_on:ck("h_ann"),ann_text:v("h_annt"),badge:v("h_badge"),title:v("h_title"),title_hi:v("h_title_hi"),lead:v("h_lead"),lead_hi:v("h_lead_hi"),
  stats:[0,1,2].map(i=>[v("hs"+i+"a"),v("hs"+i+"b")]),imgs:[0,1,2].map(i=>gd(v("hi"+i))),sec:Object.fromEntries(Object.keys(SEC).map(k=>[k,ck("hsec_"+k)])),
  pins:v("h_pins").split(/[\s,]+/).filter(Boolean),count:+v("h_count")||24});toast("Home page saved — it is live now.");go()}catch(e){toast(e.message)}};

/* ---------- paid / free features ---------- */
V.features=async()=>{const d=await api("y99_feat_list");window._yf=d;
 const opts=d.agencies.map(a=>`<option value="${a.id}">${esc(a.name)}${a.city?" — "+esc(a.city):""}</option>`).join("");
 return `<div class="card"><h3 style="margin:0 0 4px">💰 Paid / free features</h3><p class="mut" style="margin:0">Switch any partner feature off, keep it free, or make it paid. A paid feature works only for partners you unlock below — the partner sees your phone number to call you. Customers are never charged by these switches.</p></div>
 ${tbl(["Feature","On","Paid","Price","Per","",""],d.features.map(f=>[
  `<input id="fl_${f.fkey}" value="${esc(f.label)}" maxlength="80" style="min-width:200px"><br><small class="mut">${esc(f.note)}</small>`,
  `<input type="checkbox" id="fo_${f.fkey}" ${+f.on_?"checked":""} aria-label="On">`,`<input type="checkbox" id="fp_${f.fkey}" ${+f.paid?"checked":""} aria-label="Paid">`,
  `<input id="fr_${f.fkey}" type="number" min="0" value="${+f.price}" style="width:90px" aria-label="Price">`,
  `<select id="fu_${f.fkey}" aria-label="Per">${["month","year","listing","one-time"].map(u=>`<option ${u===f.unit?"selected":""}>${u}</option>`).join("")}</select>`,
  `<button class="cta" onclick="y99FeatSave('${f.fkey}')">Save</button>`,+f.on_?(+f.paid?tag("paid"):tag("active")):tag("suspended")]))}
 <div class="card a2-form" style="margin-top:14px"><h3 style="margin:0 0 6px">🔓 Unlock a paid feature for a partner</h3>
 <div class="a2-grid"><label><span>Partner</span><select id="ul_ag">${opts}</select></label><label><span>Feature</span><select id="ul_f">${d.features.map(f=>`<option value="${f.fkey}">${esc(f.label)}</option>`).join("")}</select></label>
 <label><span>Valid till (empty = no end)</span><input id="ul_u" type="date"></label><label><span>Note (payment ref)</span><input id="ul_n" maxlength="120" placeholder="UPI ref / cash"></label></div>
 <div class="row" style="justify-content:flex-start"><button class="cta" onclick="y99Unlock()">Unlock</button></div></div>
 ${tbl(["Partner","Feature","Till","Note",""],d.unlocks.map(u=>[esc(u.agency||("#"+u.agency_id)),esc((d.features.find(f=>f.fkey===u.fkey)||{}).label||u.fkey),u.until?esc(u.until):"No end",esc(u.note||""),`<button class="ghost" onclick="y99Lock(${u.agency_id},'${u.fkey}')">Remove</button>`]))}`};
window.y99FeatSave=k=>act("y99_feat_save",{fkey:k,label:v("fl_"+k),on:ck("fo_"+k),paid:ck("fp_"+k),price:+v("fr_"+k)||0,unit:v("fu_"+k)},"Feature saved.");
window.y99Unlock=()=>act("y99_unlock_save",{agency_id:+v("ul_ag"),fkey:v("ul_f"),until:v("ul_u"),note:v("ul_n")},"Unlocked for this partner.");
window.y99Lock=(agency_id,fkey)=>{if(confirm("Remove this unlock?"))act("y99_unlock_del",{agency_id,fkey},"Removed.")};
})();
