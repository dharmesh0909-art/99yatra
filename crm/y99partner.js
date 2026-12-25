/* 99yatra.in v9.1 — partner tabs: Check my data, Photos/videos/catalogue (Google Drive), AI import kit, Payment reminders */
(function(){
const ADD=["check","media","importkit","payrem"];
["owner","manager"].forEach(r=>{if(TABS[r])ADD.slice().reverse().forEach(t=>{if(!TABS[r].includes(t))TABS[r].splice(1,0,t)})});
Object.assign(NAME,{check:"✅ Check my data",media:"📷 Photos, videos & catalogue",importkit:"🤖 Import with AI",payrem:"⏰ Payment reminders"});
const gimg=v=>/^gd:/.test(v||"")?"https://lh3.googleusercontent.com/d/"+v.slice(3)+"=w400":(v||"");
const gview=v=>/^gd:/.test(v||"")?"https://drive.google.com/file/d/"+v.slice(3)+"/view":(v||"");
const money=n=>"₹"+Number(n||0).toLocaleString("en-IN");

/* ---------- Check my data ---------- */
V.check=async()=>{const c=await api("y99_check");const ok=c.filter(x=>x.ok).length,p=c.length?Math.round(ok*100/c.length):100;let g="";
 return `<div class="card"><div class="row" style="justify-content:space-between"><b>Your data health</b><b style="font-size:24px;color:${p>=80?"#1f7a3a":p>=50?"#9a6b00":"#9b2c20"}">${p}%</b></div>
 <div style="height:8px;background:#e5e7eb;border-radius:6px;overflow:hidden;margin-top:6px"><div style="height:8px;width:${p}%;background:${p>=80?"#1f7a3a":p>=50?"#d19a00":"#c0392b"}"></div></div><p class="mut" style="margin:6px 0 0">${ok} of ${c.length} checks OK. Fixing these gets you more bookings.</p></div>
 ${c.map(x=>{const h=x.grp!==g?`<h3 style="margin:16px 0 6px">${esc(x.grp)}</h3>`:"";g=x.grp;
  return h+`<div class="card" style="border-left:4px solid ${x.ok?"#1f7a3a":"#d19a00"};margin:6px 0"><div class="row" style="justify-content:space-between;gap:8px"><div>${x.ok?"✅":"⚠️"} <b>${esc(x.ok?x.label.replace(/^0 /,"No "):x.label)}</b>${x.ok?"":`<div class="mut">${esc(x.fix)}</div>${x.items.length?`<div class="mut" style="font-size:12px">${x.items.map(esc).join(" · ")}</div>`:""}`}</div>
  ${!x.ok&&x.tab&&TABS[U.role].includes(x.tab)?`<button class="ghost" onclick="tab='${x.tab}';go()">Fix</button>`:""}</div></div>`}).join("")}`};

/* ---------- Photos, videos & catalogue (Google Drive) ---------- */
const slot=(kind,id,val,label,accept)=>`<div class="card" style="margin:6px 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
 ${val&&kind!=="catalogue"?`<img src="${esc(gimg(val))}" alt="" style="width:84px;height:60px;object-fit:cover;border-radius:10px">`:`<div style="width:84px;height:60px;border-radius:10px;background:#eef1f7;display:grid;place-items:center">${kind==="catalogue"?"📘":"📷"}</div>`}
 <div style="flex:1;min-width:180px"><b>${esc(label)}</b><br>${val?`<a href="${esc(gview(val))}" target="_blank" rel="noopener">Open</a>`:`<span class="mut">Not added</span>`}</div>
 <button class="cta" onclick="y99Up('${kind}',${id||0},'${accept}')">📁 ${val?"Change":"Upload"} from my Google Drive</button>
 <button class="ghost" onclick="y99Link('${kind}',${id||0})">Paste link</button>${kind==="stay"&&id?` <label class="ghost" style="cursor:pointer;display:inline-flex;align-items:center">📤 Direct upload<input type="file" accept="image/jpeg,image/png,image/webp" hidden onchange="y99DirectStayUp(${id},this.files[0])"></label>`:""}${val&&kind!=="stay"?` <button class="ghost" onclick="y99Clear('${kind}',${id||0})">Remove</button>`:""}</div>`;
V.media=async()=>{const d=await api("y99_media_list");
 return `<div class="card"><b>📷 Photos, videos &amp; catalogue go to your own Google Drive</b><p class="mut" style="margin:6px 0 0">Tap Upload: Google asks you to choose your account once, the file is saved in a "99yatra" folder in your Drive and shared as view-only, and your page shows it. Nothing is stored on our server. Private documents (licence, RC, ID) are NOT uploaded here — keep them in Documents.</p></div>
 <h3>Your business</h3>${slot("logo",0,d.agency.logo,"Logo","image/*")}${slot("catalogue",0,d.agency.catalogue,"Catalogue / rate card (PDF or photo)","application/pdf,image/*")}
 ${d.vehicles.length?`<h3>Vehicles</h3>${d.vehicles.map(v=>slot("vehicle",v.id,v.photo,v.name,"image/*")).join("")}`:""}
 ${d.stays.length?`<h3>Stays (adds one more photo each time)</h3>${d.stays.map(s=>slot("stay",s.id,"",s.name+" — "+s.photos+" photo(s)","image/*")).join("")}`:""}
 ${d.tours.length?`<h3>Tours</h3>${d.tours.map(t=>slot("tour",t.id,t.photo,t.title,"image/*,video/*")).join("")}`:""}`};
window.y99Up=async(kind,id,accept)=>{if(!window.yDrive)return toast("Google Drive script did not load. Reload the page.");
 try{toast("Opening Google…");const f=await yDrive.pick(accept);await api("y99_media_save",{kind,id,value:"gd:"+f.id});toast("Saved from your Google Drive.");go()}catch(e){toast(e.message)}};
window.y99Link=(kind,id)=>{const v=prompt("Paste the Google Drive share link (or an https:// link):");if(v)act("y99_media_save",{kind,id,value:v},"Saved.")};
window.y99Clear=(kind,id)=>{if(confirm("Remove it from your page? (The file stays in your Drive.)"))act("y99_media_save",{kind,id,value:""},"Removed.")};

/* ---------- Import with AI ---------- */
V.importkit=async()=>{const k=(key,title,where)=>`<div class="card" style="margin:8px 0"><b>${title}</b><p class="mut" style="margin:6px 0 10px">1) Download the sample file and the AI prompt. 2) Open ChatGPT / Gemini / any AI chat, paste the prompt and attach your own Excel, PDF or a photo of your register. 3) Answer its questions — it converts your data. 4) Upload the CSV it gives you ${where}.</p>
 <div class="row" style="justify-content:flex-start;gap:8px;flex-wrap:wrap"><a class="ghost" href="../api.php?a=y99_kit&k=${key}&f=csv">📄 Sample file</a><a class="ghost" href="../api.php?a=y99_kit&k=${key}&f=prompt">🤖 AI prompt (.txt)</a>${key==="tours"?`<label class="cta" style="cursor:pointer">📥 Upload tours CSV<input type="file" accept=".csv,text/csv" hidden onchange="y99ToursCsv(this)"></label>`:TABS[U.role].includes("import")?`<button class="cta" onclick="tab='import';go()">📥 Go to vehicle import</button>`:""}</div></div>`;
 return `<div class="card"><b>🤖 Old data in Excel, a register or another software?</b><p class="mut" style="margin:6px 0 0">Let any AI chat convert it into our format. The prompt makes the AI ask its questions first, show you a 5-row preview and never invent anything. Always look through the file once before uploading.</p></div>
 ${k("vehicles","🚖 Vehicles","in Vehicle import")}${k("tours","🧳 Tour packages","here")}<div id="y99imp"></div>`};
const csvParse=t=>{t=t.replace(/^﻿/,"");const rows=[];let r=[],c="",q=false;for(let i=0;i<t.length;i++){const ch=t[i];if(q){if(ch==='"'){if(t[i+1]==='"'){c+='"';i++}else q=false}else c+=ch}else if(ch==='"')q=true;else if(ch===","){r.push(c);c=""}else if(ch==="\n"||ch==="\r"){if(ch==="\r"&&t[i+1]==="\n")i++;r.push(c);rows.push(r);r=[];c=""}else c+=ch}if(c!==""||r.length){r.push(c);rows.push(r)}return rows.filter(x=>x.some(v=>v.trim()!==""))};
window.y99ToursCsv=async inp=>{const f=inp.files[0];if(!f)return;const rows=csvParse(await f.text());if(rows.length<2)return toast("The file has no rows.");
 const h=rows[0].map(x=>x.trim().toLowerCase());if(!h.includes("title"))return toast('First row must be the header from the sample file (title, dest, days, price_pp…).');
 const data=rows.slice(1).map(r=>Object.fromEntries(h.map((k,i)=>[k,r[i]||""])));
 try{const d=await api("y99_tours_import",{rows:data});document.getElementById("y99imp").innerHTML=`<div class="card"><b>${d.ok} tour(s) added.</b> They show on the website after admin approval.${d.errors.length?`<br><b>Left out:</b><br>${d.errors.map(e=>`Row ${e.row}: ${esc(e.msg)}`).join("<br>")}`:""}</div>`;toast(d.ok+" tour(s) added.")}catch(e){toast(e.message)}inp.value=""};

/* ---------- Payment reminders ---------- */
V.payrem=async()=>{const d=await api("y99_ar_get"),s=d.settings,sel=(id,o,c)=>`<select id="${id}">${o.map(([v,l])=>`<option value="${v}" ${+c===v?"selected":""}>${l}</option>`).join("")}</select>`;window._yar=d.list;
 return `<div class="card a2-form"><b>⏰ Automatic payment reminders</b> ${+s.enabled?tag("active"):tag("suspended")}
 <p class="mut" style="margin:6px 0 10px">For completed trips, stays and tours that are not fully paid. Polite, only between 9 am and 8 pm. ${d.wa_api?"Sent by WhatsApp automatically.":"WhatsApp API is not connected yet, so the list below gives you one-tap WhatsApp buttons."}</p>
 <label class="a2-chk"><input type="checkbox" id="ar_on" ${+s.enabled?"checked":""}> Remind my customers automatically</label>
 <div class="a2-grid"><label><span>Repeat every</span>${sel("ar_ev",[[2,"2 days"],[3,"3 days"],[7,"7 days"]],s.every_days)}</label><label><span>At most</span>${sel("ar_mx",[[1,"1 time"],[3,"3 times"],[5,"5 times"]],s.max_n)}</label></div>
 <button class="cta" onclick="y99ArSave()">Save</button></div>
 <h3>Money to receive (${d.list.length}) — ${money(d.list.reduce((a,r)=>a+(+r.due),0))}</h3>
 ${tbl(["Customer","Booking","Due","Reminded",""],d.list.map((r,i)=>[`<b>${esc(r.name)}</b><br><small class="mut">${esc(r.phone)}</small>`,`${esc(r.kind)} #${r.id}<br><small class="mut">${esc(r.d)}</small>`,`<b>${money(r.due)}</b>`,`${r.sent}×${r.last?`<br><small class="mut">${esc(String(r.last).slice(0,10))}</small>`:""}`,
  `<a class="cta" style="text-decoration:none" target="_blank" rel="noopener" href="https://wa.me/91${String(r.phone).replace(/\D/g,"").slice(-10)}?text=${encodeURIComponent(r.text)}" onclick="y99ArMark(${i})">WhatsApp</a>`]))}`};
window.y99ArSave=()=>act("y99_ar_save",{enabled:document.getElementById("ar_on").checked?1:0,every_days:+document.getElementById("ar_ev").value,max_n:+document.getElementById("ar_mx").value},"Saved.");
window.y99ArMark=i=>{const r=(window._yar||[])[i];if(r)api("y99_ar_mark",{kind:r.kind,id:r.id}).catch(()=>{})};

window.y99DirectStayUp=async(stayId,f)=>{if(!f)return;const fd=new FormData();fd.append('stay_id',stayId);fd.append('file',f);try{const r=await fetch('../api.php?a=stay_photo_up',{method:'POST',credentials:'same-origin',body:fd});const d=await r.json();if(!r.ok)throw new Error(d.error||'Upload failed');toast('Photo uploaded.');go()}catch(e){toast(e.message)}};
})();
