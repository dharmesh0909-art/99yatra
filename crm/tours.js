/* 99yatra CRM — Tour packages with add-ons, tour bookings, Advertise manager (agency) and Ads approval (admin).
   Loaded after v7.js and before admin2.js. */
(function(){
const add=(role,tabs,before)=>{const L=TABS[role];if(!L)return;tabs.forEach(t=>{if(L.includes(t))return;const i=before?L.indexOf(before):-1;i>=0?L.splice(i,0,t):L.push(t)})};
add("owner",["tours","tourbk","ads"]);add("manager",["tours","tourbk"]);add("admin",["adsadmin"]);
Object.assign(NAME,{tours:"Tour packages",tourbk:"Tour bookings",ads:"Advertise",adsadmin:"Ads approval"});
const fd=v=>v?new Date(String(v).slice(0,10)+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short",year:"numeric"}):"";
const g=id=>document.getElementById(id);const gv=id=>(g(id)||{}).value||"";

/* ---------- tour packages ---------- */
let TK={},TP={};
V.tours=async()=>{const d=await api("tour_list");TK=d.kinds;TP=d.per;window._tours=d.list;
 return `<div class="card"><div class="row" style="justify-content:space-between;align-items:center"><div><h3 style="margin:0">🧳 Tour packages</h3><p class="mut" style="margin:2px 0 0">Multi-day tours with itinerary, price per person and add-ons like hotel upgrade, meals or a guide. Customers book them on the Tour packages page.</p></div>
 <div class="row" style="gap:8px"><a class="ghost" href="../tours.html" target="_blank" style="text-decoration:none;padding:8px 12px">Open public page ↗</a><button class="cta" onclick="t3Edit(0)">+ New tour package</button></div></div></div>
 <div id="t3form"></div>
 ${d.list.length?`<div class="t3-grid">${d.list.map(t=>`<div class="card t3-card"><div class="t3-cov">${esc(t.cover||"🛕")}</div><div style="flex:1;min-width:0"><b>${esc(t.title)}</b> ${tag(t.status==="active"?"active":t.status==="paused"?"suspended":"pending")}<div class="mut" style="font-size:14px">${esc(t.dest||"")} · ${t.days}D/${t.nights}N · from ${esc(t.start_city||"-")}</div>
  <div style="margin:4px 0"><b>${inr(t.price_pp)}</b> <span class="mut">/ adult</span>${+t.child_pp?` · ${inr(t.child_pp)} <span class="mut">/ child</span>`:""}</div>
  <div class="mut" style="font-size:13px">${t.addons.filter(a=>+a.active).length} add-ons · ${t.open_bk} open bookings</div>
  <div class="row" style="gap:6px;margin-top:8px;justify-content:flex-start"><button class="ghost" onclick="t3Edit(${t.id})">Edit</button>${t.status==="active"?`<button class="ghost" onclick="t3Status(${t.id},'paused')">Pause</button>`:`<button class="ghost" onclick="t3Status(${t.id},'active')">Make live</button>`}<button class="ghost" onclick="t3Del(${t.id})">Delete</button></div></div></div>`).join("")}</div>`
 :'<div class="card"><p class="mut" style="margin:0">No tour packages yet. Click “New tour package” to add your first one — for example Ujjain–Omkareshwar 2 days.</p></div>'}`};
const addonRow=a=>`<div class="t3-ad"><input type="hidden" class="ad-id" value="${a.id||""}"><select class="ad-k">${Object.entries(TK).map(([k,v])=>`<option value="${k}" ${k===(a.kind||"hotel")?"selected":""}>${v}</option>`).join("")}</select><input class="ad-n" placeholder="e.g. Upgrade to 3-star hotel" value="${esc(a.name||"")}"><input class="ad-p" type="number" min="1" placeholder="₹" value="${a.price||""}"><select class="ad-per">${Object.entries(TP).map(([k,v])=>`<option value="${k}" ${k===(a.per||"person")?"selected":""}>${v}</option>`).join("")}</select><button class="ghost" title="Remove" onclick="this.parentNode.remove()">✕</button></div>`;
window.t3Edit=id=>{const t=(window._tours||[]).find(x=>+x.id===id)||{days:2,nights:1,min_pax:1,max_pax:20,cover:"🛕",status:"active",itinerary:[],inclusions:[],exclusions:[],addons:[]};
 const covers=["🛕","🏰","🙏","🏞️","🏖️","⛰️","🌊","🐅","🕌","🎡"];
 g("t3form").innerHTML=`<div class="card a2-form t3-form"><h3 style="margin:0 0 8px">${id?"Edit":"New"} tour package</h3><input type="hidden" id="t_id" value="${id||""}">
 <label><span>Tour name</span><input id="t_ti" maxlength="160" value="${esc(t.title||"")}" placeholder="Ujjain Mahakal & Omkareshwar darshan"></label>
 <div class="a2-grid"><label><span>Destinations</span><input id="t_de" value="${esc(t.dest||"")}" placeholder="Ujjain · Omkareshwar"></label><label><span>Starts from (city)</span><input id="t_sc" value="${esc(t.start_city||"")}" placeholder="Indore"></label>
 <label><span>Days</span><input id="t_d" type="number" min="1" max="30" value="${t.days}"></label><label><span>Nights</span><input id="t_n" type="number" min="0" max="30" value="${t.nights}"></label></div>
 <div class="a2-grid"><label><span>Price per adult (₹)</span><input id="t_pp" type="number" min="1" value="${t.price_pp||""}"></label><label><span>Price per child (₹, optional)</span><input id="t_cp" type="number" min="0" value="${+t.child_pp||""}"></label>
 <label><span>Min travellers</span><input id="t_mi" type="number" min="1" value="${t.min_pax}"></label><label><span>Max travellers</span><input id="t_mx" type="number" min="1" value="${t.max_pax}"></label></div>
 <label><span>Icon</span></label><div class="t3-covers">${covers.map(c=>`<button type="button" class="${c===t.cover?"on":""}" onclick="document.querySelectorAll('.t3-covers button').forEach(b=>b.classList.remove('on'));this.classList.add('on');document.getElementById('t_cv').value='${c}'">${c}</button>`).join("")}<input type="hidden" id="t_cv" value="${esc(t.cover)}"></div>
 <label><span>Highlights (one line)</span><input id="t_hi" maxlength="400" value="${esc(t.highlights||"")}" placeholder="Bhasma Aarti help, boat ride, pickup from home"></label>
 <label><span>Day-wise plan (one day per line)</span><textarea id="t_it" rows="4" placeholder="Day 1: Indore pickup, Mahakal darshan, night stay Ujjain&#10;Day 2: Omkareshwar darshan, drop at Indore">${esc(t.itinerary.join("\n"))}</textarea></label>
 <div class="a2-grid"><label><span>Included (one per line)</span><textarea id="t_in" rows="3">${esc(t.inclusions.join("\n"))}</textarea></label><label><span>Not included (one per line)</span><textarea id="t_ex" rows="3">${esc(t.exclusions.join("\n"))}</textarea></label></div>
 <label><span>Fixed dates only (optional, comma separated, YYYY-MM-DD) — leave empty for any date</span><input id="t_fd" value="${esc(t.fixed_dates||"")}" placeholder="2027-01-26,2027-02-14"></label>
 <p style="margin:12px 0 4px"><b>Add-ons the customer can choose</b> <span class="mut">(hotel upgrade, meals, guide, bigger car, darshan pass…)</span></p>
 <div id="t_ads">${(t.addons||[]).filter(a=>+a.active!==0).map(addonRow).join("")}</div><button class="ghost" type="button" onclick="document.getElementById('t_ads').insertAdjacentHTML('beforeend',t3AddonRow())">+ Add an add-on</button>
 <div class="a2-grid" style="margin-top:10px"><label><span>Status</span><select id="t_st"><option value="active">Live (customers can book)</option><option value="paused">Paused</option><option value="draft">Draft</option></select></label></div>
 <div class="row" style="justify-content:flex-start;gap:8px;margin-top:8px"><button class="cta" onclick="t3Save()">Save tour package</button><button class="ghost" onclick="document.getElementById('t3form').innerHTML=''">Cancel</button></div></div>`;
 g("t_st").value=t.status||"active";g("t3form").scrollIntoView({behavior:"smooth"})};
window.t3AddonRow=()=>addonRow({});
window.t3Save=async()=>{const addons=[...document.querySelectorAll("#t_ads .t3-ad")].map(r=>({id:+r.querySelector(".ad-id").value||0,kind:r.querySelector(".ad-k").value,name:r.querySelector(".ad-n").value,price:+r.querySelector(".ad-p").value||0,per:r.querySelector(".ad-per").value}));
 try{await api("tour_save",{id:+gv("t_id")||0,title:gv("t_ti"),dest:gv("t_de"),start_city:gv("t_sc"),days:+gv("t_d"),nights:+gv("t_n"),price_pp:+gv("t_pp"),child_pp:+gv("t_cp"),min_pax:+gv("t_mi"),max_pax:+gv("t_mx"),cover:gv("t_cv"),highlights:gv("t_hi"),itinerary:gv("t_it"),inclusions:gv("t_in"),exclusions:gv("t_ex"),fixed_dates:gv("t_fd"),status:gv("t_st"),addons});toast("Tour package saved.");go()}catch(e){toast(e.message)}};
window.t3Status=async(id,st)=>{const t=(window._tours||[]).find(x=>+x.id===id);if(!t)return;try{await api("tour_save",Object.assign({},t,{status:st,itinerary:t.itinerary,inclusions:t.inclusions,exclusions:t.exclusions,addons:t.addons.filter(a=>+a.active)}));toast(st==="active"?"Tour is live.":"Tour paused.");go()}catch(e){toast(e.message)}};
window.t3Del=async id=>{if(!confirm("Delete this tour package?"))return;act("tour_del",{id},"Deleted.")};

/* ---------- tour bookings ---------- */
V.tourbk=async()=>{const l=await api("tbk_list");
 return `<div class="card"><h3 style="margin:0">🧾 Tour bookings</h3><p class="mut" style="margin:2px 0 0">Requests from customers for your tour packages. Confirm, then mark paid and completed.</p></div>`+tbl(["#","Tour","Customer","Date","Travellers","Add-ons","Total","Status","Payment",""],l.map(b=>{let ad=[];try{ad=JSON.parse(b.addons_json||"[]")}catch(e){}
  const acts=b.status==="requested"?`<button class="cta" onclick="t3Bk(${b.id},'confirmed')">Confirm</button> <button class="ghost" onclick="t3Bk(${b.id},'cancelled')">Decline</button>`:b.status==="confirmed"?`<button class="cta" onclick="t3Bk(${b.id},'completed')">Completed</button> <button class="ghost" onclick="t3Bk(${b.id},'cancelled')">Cancel</button>`:"";
  return [b.id,esc(b.title)+(b.note?`<br><small class="mut">“${esc(b.note)}”</small>`:""),esc(b.customer)+`<br><small class="mut"><a href="tel:${esc(b.cphone)}">${esc(b.cphone)}</a></small>`,esc(fd(b.travel_date)),`${b.adults} adult${+b.children?" + "+b.children+" child":""}`,ad.map(a=>esc(a.name)).join("<br>")||"—",inr(b.total),tag(b.status),
   `<select onchange="t3Pay(${b.id},this.value,${b.total})">${["unpaid","partly","paid"].map(p=>`<option ${p===b.pay_status?"selected":""}>${p}</option>`).join("")}</select>`,acts]}))};
window.t3Bk=async(id,st)=>{let note="";if(st==="cancelled"){note=await ask("Reason (the customer sees this)",{ok:"Send",min:3});if(!note)return}act("tbk_status",{id,status:st,note},"Updated.")};
window.t3Pay=async(id,ps,total)=>{let amt=ps==="paid"?total:0;if(ps==="partly"){const a=await ask("Amount received (₹)",{num:1,max:total});if(!a)return go();amt=a}act("tbk_pay",{id,pay_status:ps,paid_amt:amt},"Payment updated.")};

/* ---------- advertise manager (agency) ---------- */
V.ads=async()=>{const d=await api("ad_list");window._ads=d;const P=d.places,price=+d.day_price;
 const ctr=a=>+a.impressions?(a.clicks/a.impressions*100).toFixed(1)+"%":"—";
 return `<div class="card a2-form"><h3 style="margin:0 0 4px">📢 Advertise on 99yatra</h3><p class="mut" style="margin:0 0 10px">Show a “Sponsored” card to travellers on the home page, tour packages, social or events. The 99yatra team checks each ad before it goes live. ${price?`Price: ${inr(price)} per day.`:"<b>Free during launch.</b>"}</p>
 <input type="hidden" id="ad_id"><label><span>Headline (max 80)</span><input id="ad_t" maxlength="80" placeholder="Ujjain Mahakal 2-day tour from ₹3,499"></label>
 <label><span>Short line (max 160)</span><input id="ad_b" maxlength="160" placeholder="Pickup from Indore · hotel and cab included"></label>
 <div class="a2-grid"><label><span>Button text</span><input id="ad_c" maxlength="30" value="Book now"></label>
 <label><span>Opens</span><select id="ad_g" onchange="t3AdTarget()"><option value="agency">My agency page</option><option value="tour">One of my tour packages</option><option value="url">My website (https)</option></select></label>
 <label id="ad_tw" hidden><span>Tour package</span><select id="ad_tour">${d.tours.map(t=>`<option value="${t.id}">${esc(t.title)}</option>`).join("")||'<option value="">Add a tour package first</option>'}</select></label>
 <label id="ad_uw" hidden><span>Website link</span><input id="ad_u" placeholder="https://"></label></div>
 <div class="a2-grid"><label><span>Where</span><select id="ad_p">${Object.entries(P).map(([k,v])=>`<option value="${k}">${v}</option>`).join("")}</select></label>
 <label><span>Start date</span><input id="ad_s" type="date" value="${new Date().toISOString().slice(0,10)}"></label><label><span>Days</span><input id="ad_d" type="number" min="1" max="90" value="7" oninput="document.getElementById('ad_cost').textContent=${price}?'Cost: ₹'+(${price}*(+this.value||0)).toLocaleString('en-IN'):'Free'"></label>
 <div><span class="mut" style="font-size:13px">Cost</span><div id="ad_cost" style="font-weight:700;padding:10px 0">${price?inr(price*7):"Free"}</div></div></div>
 <div class="t3-adprev" id="ad_prev"><span class="t3-sp">Sponsored</span><b>Your headline</b><span>Your short line</span><em>Book now</em></div>
 <div class="row" style="justify-content:flex-start;gap:8px;margin-top:10px"><button class="cta" onclick="t3AdSave()">Send for approval</button><button class="ghost" onclick="go()">Clear</button></div></div>
 ${tbl(["Ad","Where","Dates","Status","Payment","Seen","Clicks","CTR",""],d.list.map(a=>{const end=new Date(new Date(a.start_date+"T00:00:00").getTime()+a.days*864e5-864e5);
  return [`<b>${esc(a.title)}</b><br><small class="mut">${esc(a.target==="tour"?"→ "+(a.tour||"tour"):a.target==="url"?"→ "+a.url:"→ agency page")}</small>${a.admin_note?`<br><small class="mut">Team: ${esc(a.admin_note)}</small>`:""}`,esc(P[a.placement]||a.placement),esc(fd(a.start_date)+" – "+fd(end.toISOString())),tag(a.status==="active"?"active":a.status==="rejected"?"rejected":a.status==="paused"?"suspended":"pending"),
   esc(a.pay_status)+(a.pay_status==="unpaid"?` <button class="ghost" onclick="t3AdUtr(${a.id})">I paid</button>`:""),a.impressions,a.clicks,ctr(a),
   a.status==="active"?`<button class="ghost" onclick="act('ad_pause',{id:${a.id},on:0},'Paused.')">Pause</button>`:a.status==="paused"?`<button class="ghost" onclick="act('ad_pause',{id:${a.id},on:1},'Running again.')">Resume</button>`:""]}))}`};
window.t3AdTarget=()=>{const v=gv("ad_g");g("ad_tw").hidden=v!=="tour";g("ad_uw").hidden=v!=="url"};
document.addEventListener("input",e=>{if(!["ad_t","ad_b","ad_c"].includes(e.target.id))return;const p=g("ad_prev");if(!p)return;p.querySelector("b").textContent=gv("ad_t")||"Your headline";p.querySelector("span:not(.t3-sp)").textContent=gv("ad_b")||"Your short line";p.querySelector("em").textContent=gv("ad_c")||"Book now"});
window.t3AdSave=async()=>{try{const r=await api("ad_save",{id:+gv("ad_id")||0,title:gv("ad_t"),body:gv("ad_b"),cta:gv("ad_c"),target:gv("ad_g"),tour_id:+gv("ad_tour")||0,url:gv("ad_u"),placement:gv("ad_p"),start_date:gv("ad_s"),days:+gv("ad_d")});toast(r.price?"Sent for approval. Pay ₹"+r.price+" and enter the UTR.":"Sent for approval.");go()}catch(e){toast(e.message)}};
window.t3AdUtr=async id=>{const u=await ask("UPI reference (UTR) number",{ok:"Save",min:6});if(u)act("ad_utr",{id,utr:u},"Saved. The team will check it.")};

/* ---------- ads approval (admin) ---------- */
V.adsadmin=async()=>{const l=await api("ad_admin_list");
 return `<div class="card"><h3 style="margin:0">📢 Ads approval</h3><p class="mut" style="margin:2px 0 0">Agencies send ads here. Approve to put them live in the chosen place, or reject with a reason.</p></div>`+tbl(["#","Agency","Ad","Where","Start · days","Status","Payment","Seen / clicks",""],l.map(a=>[a.id,esc(a.agency),`<b>${esc(a.title)}</b><br><small class="mut">${esc(a.body||"")}</small>`,esc(a.placement),esc(fd(a.start_date))+" · "+a.days,tag(a.status==="active"?"active":a.status==="rejected"?"rejected":a.status==="paused"?"suspended":"pending"),
  esc(a.pay_status)+(+a.price?" · "+inr(a.price):"")+(a.utr?`<br><small class="mut">UTR ${esc(a.utr)}</small>`:""),a.impressions+" / "+a.clicks,
  (a.status!=="active"?`<button class="cta" onclick="t3AdAdm(${a.id},'active')">Approve</button> `:"")+(a.status!=="rejected"?`<button class="ghost" onclick="t3AdAdm(${a.id},'rejected')">Reject</button> `:"")+(a.pay_status==="claimed"?`<button class="ghost" onclick="act('ad_admin_set',{id:${a.id},status:'${a.status}',pay_status:'paid'},'Marked paid.')">Mark paid</button>`:"")]))};
window.t3AdAdm=async(id,st)=>{let note="";if(st==="rejected"){note=await ask("Reason for the agency",{ok:"Reject",min:3});if(!note)return}act("ad_admin_set",{id,status:st,note},st==="active"?"Ad is live.":"Rejected.")};
})();
