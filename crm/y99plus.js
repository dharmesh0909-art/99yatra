/* 99yatra.in v9.3 — CRM tabs: online payment, staff attendance & salary, tie-up commission (partners); dashboard + encrypted backup (admin) */
(function(){
const M=n=>"₹"+Number(n||0).toLocaleString("en-IN"),$i=id=>document.getElementById(id),re=t=>{tab=t;go()};
["owner","manager"].forEach(r=>{if(TABS[r])["payon","staff","tieups"].forEach(t=>{if(!TABS[r].includes(t))TABS[r].splice(Math.min(6,TABS[r].length),0,t)})});
if(TABS.admin&&!TABS.admin.includes("dash99"))TABS.admin.splice(1,0,"dash99");
Object.assign(NAME,{payon:"💳 Online payment",staff:"🗓️ Staff attendance & salary",tieups:"🤝 Tie-ups & commission",dash99:"📈 99yatra dashboard"});
{const s=document.createElement("style");s.textContent=".att td,.att th{padding:2px!important;text-align:center;font-size:11px;min-width:22px}.att .P{background:#c8f0d2}.att .A{background:#f8c9c9}.att .H{background:#fde8b0}.att .L{background:#cfe0ff}.att td.c{cursor:pointer}.fl{display:flex;flex-direction:column;gap:4px;font-size:13px}.bars{display:flex;align-items:flex-end;gap:2px;height:70px}.bars i{flex:1;background:#f5b400;border-radius:2px 2px 0 0;min-height:1px}";document.head.appendChild(s)}

/* ---- online payment: partner's own Razorpay ---- */
V.payon=async()=>{const d=await api("pay_keys_get");
 return `<div class="card"><h3 style="margin-top:0">Take online payments (UPI, cards, net banking)</h3>
 <p class="mut">Money goes straight into <b>your own Razorpay account</b> — 99yatra never holds it. Customers see a "💳 Pay online" button on their booking.</p>
 <ol class="mut" style="margin:6px 0 12px"><li>Make a free account at razorpay.com and finish KYC.</li><li>Razorpay Dashboard → Account &amp; Settings → API Keys → Generate key.</li><li>Paste the Key ID and Key Secret here. The secret is stored encrypted and never shown again.</li></ol>
 ${d.key?`<p>Now: <b>${esc(d.key)}</b> ${tag(+d.on?"on":"off",+d.on?"ok":"bad")}</p>`:""}
 ${U.role==="owner"?`<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px"><label class="fl">Key ID<input id="rk_i" placeholder="rzp_live_..." value=""></label><label class="fl">Key Secret<input id="rk_s" type="password" autocomplete="off"></label></div>
 <button class="cta" style="margin-top:8px" onclick="y99Rk()">Save keys</button> ${+d.on?`<button onclick="y99RkOff()">Turn off online payment</button>`:""}`:`<p class="mut">Only the owner can change payment keys.</p>`}</div>
 <h3>Online payments received</h3>${tbl(["Date","Customer","Booking","Amount","Razorpay ID"],d.paid.map(p=>[esc(String(p.created).slice(0,16)),esc(p.name),esc(p.kind+" #"+p.bid),M(p.amount),esc(p.pay_id||"")]))}`};
window.y99Rk=async()=>{try{const r=await api("pay_keys_save",{key_id:$i("rk_i").value.trim(),secret:$i("rk_s").value.trim()});toast(r.note||"Saved.");re("payon")}catch(e){toast(e.message)}};
window.y99RkOff=async()=>{try{await api("pay_keys_save",{off:1});re("payon")}catch(e){toast(e.message)}};

/* ---- staff attendance & salary ---- */
let SM=new Date().toISOString().slice(0,7),SD=null;
V.staff=async()=>{SD=await api("staff_month&m="+SM);const today=new Date().toISOString().slice(0,10),own=U.role==="owner";
 const head=`<tr><th style="text-align:left">Name</th>${Array.from({length:SD.days},(_,i)=>`<th>${i+1}</th>`).join("")}<th>P</th><th>H</th><th>A</th></tr>`;
 const rows=SD.staff.map(s=>`<tr><td style="text-align:left;white-space:nowrap">${esc(s.name)}<br><small class="mut">${esc(s.role)}</small></td>${Array.from({length:SD.days},(_,i)=>{const d=SM+"-"+String(i+1).padStart(2,"0"),v=s.att[i+1]||"";return d>today?"<td></td>":`<td class="c ${v}" title="Tap: P → H → A → L → blank" onclick="y99Att(${s.id},'${d}','${v}')">${v}</td>`}).join("")}<td>${s.P}</td><td>${s.H}</td><td>${s.A}</td></tr>`).join("");
 return `<div class="card"><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b>Month</b><input type="month" value="${SM}" onchange="y99Sm(this.value)"><span class="mut">Tap a box: P present · H half day · A absent · L paid leave</span></div>
 ${SD.staff.length?`<div style="overflow:auto;margin-top:8px"><table class="att">${head}${rows}</table></div>`:`<p class="mut">No drivers or managers on this account yet. Add them in Team.</p>`}</div>
 <h3>Salary for ${SM}</h3>${tbl(["Name","Monthly / per day","Earned","Advance","Bonus","Deduction","Paid","Balance",""],SD.staff.map(s=>[esc(s.name),own?`<input style="width:90px" type="number" min="0" id="sm_${s.id}" value="${s.monthly||""}" placeholder="monthly"> <input style="width:70px" type="number" min="0" id="sd_${s.id}" value="${s.day_rate||""}" placeholder="per day"> <button class="sm" onclick="y99Sal(${s.id})">Save</button>`:`${M(s.monthly)} / ${M(s.day_rate)}`,M(s.earned),M(s.pay.advance),M(s.pay.bonus),M(s.pay.deduct),M(s.pay.salary),`<b>${M(s.balance)}</b>`,own?`<button class="sm" onclick="y99Sp(${s.id},'${esc(s.name).replace(/'/g,"")}')">+ Entry</button>`:""]))}
 <p class="mut">Earned = monthly salary ÷ days in month × (present + paid leave + ½ half days), plus per-day rate × the same days. Balance = earned + bonus − deduction − advance − paid.</p>
 <h3>Entries</h3>${tbl(["Date","Name","Type","Amount","Note",""],SD.entries.map(e=>[esc(e.day),esc(e.name),esc(e.kind),M(e.amount),esc(e.note||""),own?`<button class="sm" onclick="y99SpDel(${e.id})">Delete</button>`:""]))}`};
window.y99Sm=m=>{SM=m;re("staff")};
window.y99Att=async(uid,day,v)=>{const n={"":"P",P:"H",H:"A",A:"L",L:""}[v];try{await api("staff_att",{user_id:uid,day,st:n});re("staff")}catch(e){toast(e.message)}};
window.y99Sal=async uid=>{try{await api("staff_sal",{user_id:uid,monthly:+$i("sm_"+uid).value||0,day_rate:+$i("sd_"+uid).value||0});toast("Saved.");re("staff")}catch(e){toast(e.message)}};
window.y99Sp=(uid,name)=>{const d=$i("dlg");d.innerHTML=`<h3>Entry for ${esc(name)}</h3><label class="fl">Type<select id="sp_k"><option value="advance">Advance</option><option value="salary">Salary paid</option><option value="bonus">Bonus</option><option value="deduct">Deduction</option></select></label><label class="fl">Amount (₹)<input id="sp_a" type="number" min="1"></label><label class="fl">Date<input id="sp_d" type="date" value="${new Date().toISOString().slice(0,10)}"></label><label class="fl">Note<input id="sp_n" maxlength="200"></label><p><button class="cta" onclick="y99SpSave(${uid})">Save</button> <button onclick="this.closest('dialog').close()">Cancel</button></p>`;d.showModal()};
window.y99SpSave=async uid=>{try{await api("staff_pay",{user_id:uid,kind:$i("sp_k").value,amount:+$i("sp_a").value,day:$i("sp_d").value,note:$i("sp_n").value});$i("dlg").close();re("staff")}catch(e){toast(e.message)}};
window.y99SpDel=async id=>{if(!confirm("Delete this entry?"))return;try{await api("staff_pay",{del:id});re("staff")}catch(e){toast(e.message)}};

/* ---- tie-ups & commission ---- */
V.tieups=async()=>{const d=await api("tie_list");
 return `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px"><div class="card"><small class="mut">Commission owed to you</small><h2 style="margin:4px 0">${M(d.owed_to_me)}</h2></div><div class="card"><small class="mut">Commission you owe</small><h2 style="margin:4px 0">${M(d.i_owe)}</h2></div></div>
 ${d.deals.length?`<div class="card"><h3 style="margin-top:0">Add a referred booking</h3><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px">
 <label class="fl">Tie-up partner<select id="tr_c">${d.deals.map(x=>`<option value="${x.id}">${esc(x.org)}</option>`).join("")}</select></label>
 <label class="fl">Who sent the customer?<select id="tr_d"><option value="i_sent">I sent the customer to them</option><option value="i_served">They sent the customer to me</option></select></label>
 <label class="fl">Customer name<input id="tr_n" maxlength="80"></label><label class="fl">Booking no. (optional)<input id="tr_b" maxlength="60"></label>
 <label class="fl">Booking amount (₹)<input id="tr_a" type="number" min="1"></label><label class="fl">Commission %<input id="tr_p" type="number" min="0.5" max="50" step="0.5" value="10"></label></div>
 <button class="cta" style="margin-top:8px" onclick="y99Tr()">Add</button><p class="mut" style="margin:6px 0 0">The other partner confirms each entry. The partner who served the customer pays the commission and marks it paid.</p></div>`
 :`<div class="card"><p>No business tie-up yet. Go to <a href="../#network" target="_blank">99yatra.in → Network</a>, find a partner and send a 🤝 Tie-up request.</p></div>`}
 <h3>Commission ledger</h3>${tbl(["Date","Sent by → Served by","Customer","Amount","Commission","Status",""],d.refs.map(r=>{const mine=+r.by_agency===+d.me,payer=+r.srv_agency===+d.me;
  return [esc(String(r.created).slice(0,10)),`${esc(r.ref_org)} → ${esc(r.srv_org)}`,esc(r.cust)+(r.bk_ref?`<br><small class="mut">${esc(r.bk_ref)}</small>`:""),M(r.amount),`${M(r.comm)} <small class="mut">(${+r.pct}%)</small>`,+r.paid?tag("paid","ok"):+r.confirmed?tag("confirmed","warn"):tag("waiting to confirm","warn"),
  (!+r.confirmed&&!mine?`<button class="sm" onclick="y99TrSet(${r.id},'confirm')">Confirm</button> `:"")+(payer&&!+r.paid&&+r.confirmed?`<button class="sm" onclick="y99TrSet(${r.id},'paid')">Mark paid</button> `:"")+(mine&&!+r.confirmed?`<button class="sm" onclick="y99TrSet(${r.id},'del')">Delete</button>`:"")]}))}`};
window.y99Tr=async()=>{try{await api("tie_ref_add",{conn_id:+$i("tr_c").value,dir:$i("tr_d").value,cust:$i("tr_n").value,bk_ref:$i("tr_b").value,amount:+$i("tr_a").value,pct:+$i("tr_p").value});toast("Added. Waiting for the partner to confirm.");re("tieups")}catch(e){toast(e.message)}};
window.y99TrSet=async(id,d)=>{try{await api("tie_ref_set",{id,do:d});re("tieups")}catch(e){toast(e.message)}};

/* ---- admin dashboard + backup ---- */
V.dash99=async()=>{const d=await api("y99_dash"),t=d.totals,old=!d.last_backup||(Date.now()-new Date(d.last_backup.replace(" ","T")))>7*864e5;
 const card=(l,v)=>`<div class="card"><small class="mut">${l}</small><h2 style="margin:4px 0">${v}</h2></div>`;
 const chart=(name,arr)=>{const mx=Math.max(1,...arr),sum=arr.reduce((a,b)=>a+b,0);return `<div class="card"><b>${esc(name)}</b> <span class="mut">· ${sum} in 30 days</span><div class="bars" title="last 30 days">${arr.map((v,i)=>`<i style="height:${v/mx*100}%" title="${d.days[i]}: ${v}"></i>`).join("")}</div><small class="mut">${d.days[0]} → today</small></div>`};
 return `${old?`<div class="card" style="border-left:4px solid #e0a000"><b>⚠️ ${d.last_backup?"Last backup was "+esc(d.last_backup):"No backup yet"}.</b> Make one below — it takes a minute.</div>`:""}
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px">${card("Active partners",t.partners)}${card("Partners waiting",t.partners_pending)}${card("Customers",t.customers)}${card("Live jobs",t.jobs_live)}${card("Connections",t.connections)}${card("Online paid (30 days)",M(t.online_paid_30d))}${card("Partners taking online pay",t.partners_online)}</div>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px;margin-top:10px">${Object.entries(d.series).map(([k,v])=>chart(k,v)).join("")}</div>
 <div class="card" style="margin-top:12px"><h3 style="margin-top:0">🔐 Encrypted database backup</h3><p class="mut">The whole database is packed and locked with your password (AES-256) on the server. Only someone with the password can open it — keep it safe, it cannot be recovered. Uploaded photos and private documents stay on the server and are not in this file.</p>
 <label class="fl" style="max-width:340px">Backup password (10+ characters)<input id="bk_p" type="password" autocomplete="new-password"></label>
 <p><button class="cta" onclick="y99Bk(0)">⬇️ Download backup</button> <button onclick="y99Bk(1)">☁️ Save to my Google Drive (private)</button></p><p class="mut" id="bk_m">Last backup: ${esc(d.last_backup||"never")}</p></div>
 ${d.storage?`<div class="card"><h3 style="margin-top:0">💾 Server storage</h3><p>Database <b>${d.storage.db_mb} MB</b> · photos & uploads <b>${d.storage.uploads_mb} MB</b> · private documents <b>${d.storage.private_mb} MB</b> · backups <b>${d.storage.backups_mb} MB</b> · free disk <b>${d.storage.disk_free_gb} GB</b></p><p class="mut">Automatic server backup (every night 3 am, last 7 kept): ${d.storage.auto_backup?esc(d.storage.auto_backup):"none found yet"}. Keep a copy off the server too — use the encrypted download above once a week.</p></div>`:""}
 ${d.wa_bot?`<div class="card"><h3 style="margin-top:0">🤖 WhatsApp auto-reply bot</h3><p class="mut">Meta → your app → WhatsApp → Configuration → Webhook. Subscribe to <b>messages</b>. People who message your WhatsApp number get cab rates, stays, tours and jobs links.</p><p>Callback URL: <code>${esc(d.wa_bot.url)}</code><br>Verify token: <code>${esc(d.wa_bot.token)}</code></p><p class="mut">${d.wa_bot.ready?"WhatsApp key is set.":"Add WA_TOKEN and WA_PHONE_ID in config.php first."} People who chatted in 7 days: ${d.wa_bot.chats_7d}</p></div>`:""}`};
window.y99Bk=async drive=>{const p=$i("bk_p").value,m=$i("bk_m");if(p.length<10){toast("Use a password of at least 10 characters.");return}
 m.textContent="Making the backup…";
 try{const r=await fetch("../api.php?a=y99_backup",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({pass:p})});
  if(!r.ok){let e="Backup failed.";try{e=(await r.json()).error||e}catch(x){}throw new Error(e)}
  const blob=await r.blob(),name=(r.headers.get("Content-Disposition")||"").match(/filename="([^"]+)"/)?.[1]||"99yatra-backup.y99bak";
  if(drive){if(!window.yDrive||!yDrive.savePrivate)throw new Error("Google Drive is not set up on this page.");m.textContent="Uploading to your Google Drive…";await yDrive.savePrivate(blob,name);m.textContent="✅ Saved privately in Google Drive → 99yatra folder: "+name;toast("Backup saved to Drive.")}
  else{const a=document.createElement("a");a.href=URL.createObjectURL(blob);a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),5000);m.textContent="✅ Downloaded "+name}
  $i("bk_p").value="";
 }catch(e){m.textContent=e.message;toast(e.message)}};
})();
