/* 99yatra CRM — Stays (hotels, hostels, dharamshalas, homestays): properties + room/bed types, bookings, 14-day occupancy; admin oversight.
   Loaded after tours.js and before admin2.js. */
(function(){
["owner","manager"].forEach(r=>{const L=TABS[r];if(!L)return;["stays","staybk"].forEach(t=>{if(!L.includes(t))L.push(t)})});
if(!TABS.admin.includes("staysadmin"))TABS.admin.push("staysadmin");
Object.assign(NAME,{stays:"My stays (listings)",staybk:"Stay bookings",staysadmin:"Stays",stayrev:"Guest reviews"});
["owner","manager"].forEach(r=>{if(TABS[r]&&!TABS[r].includes("stayrev"))TABS[r].push("stayrev")});
/* a host who only offers stays sees a short, stay-first menu (no cab tabs) */
const _st=start;window.start=start=function(u){_st(u);if(!["owner","manager"].includes(u.role))return;
 api("s4_types").then(r=>{const t=String(r.types||"").split(",").filter(Boolean);
  if(t.length&&t.every(x=>x==="stay")){const keep=["overview","stays","staybk","stayrev","ads","team","customers","settings","backup"],cur=TABS[u.role];TABS[u.role]=keep.filter(x=>cur.includes(x));tab="stays";go();setTimeout(()=>{if(tab==="stays")go()},800)}
  else if(t.includes("stay")){const L=TABS[u.role];["stayrev","staybk","stays"].forEach(x=>{const i=L.indexOf(x);if(i>0){L.splice(i,1);L.splice(1,0,x)}});go()}}).catch(()=>{})};
const g=id=>document.getElementById(id),gv=id=>(g(id)||{}).value||"";
const fd=v=>v?new Date(String(v).slice(0,10)+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short"}):"";
let SK={},SM={},SA={},SC={},SW=[];

V.stays=async()=>{const d=await api("stay_list");SK=d.kinds;SM=d.meals;SA=d.amen;SC=d.cancel;SW=d.whole;window._stays=d.list;
 return `<div class="card"><div class="row" style="justify-content:space-between;align-items:center"><div><h3 style="margin:0">🏨 Hotels, hostels &amp; homestays</h3><p class="mut" style="margin:2px 0 0">List your property with room types or dorm beds. Customers book directly on the Stays page; you confirm, check them in and check them out.</p></div>
 <div class="row" style="gap:8px"><a class="ghost" href="../stays.html" target="_blank" style="text-decoration:none;padding:8px 12px">Open public page ↗</a><button class="cta" onclick="s4Edit(0)">+ Add a property</button></div></div></div>
 <div id="s4form"></div>
 ${d.list.length?`<div class="t3-grid">${d.list.map(s=>`<div class="card t3-card">${s.photos.length?`<img class="s4-thumb" alt="" src="${/^gd:/.test(s.photos[0].file)?"https://lh3.googleusercontent.com/d/"+String(s.photos[0].file).slice(3)+"=w600":"../uploads/"+encodeURIComponent(s.photos[0].file)}">`:`<div class="t3-cov">${esc(s.cover)}</div>`}<div style="flex:1;min-width:0"><b>${esc(s.name)}</b> ${tag(s.status==="active"?"active":s.status==="suspended"?"suspended":"pending")}
  <div class="mut" style="font-size:14px">${esc(SK[s.kind]||s.kind)} · ${esc(s.city)}${s.area?", "+esc(s.area):""}</div>
  <div style="font-size:14px;margin:4px 0">${s.rooms.filter(r=>+r.active).map(r=>`${esc(r.name)} — <b>${inr(r.price)}</b> <span class="mut">x ${r.qty} ${r.unit==="bed"?"beds":"rooms"}</span>`).join("<br>")||'<span class="mut">No rooms yet</span>'}</div>
  <div class="mut" style="font-size:13px">${s.open_bk} open bookings · ${s.photos.length} photos${s.rating?" · ★ "+s.rating:""}${+s.instant?" · ⚡ instant":""}</div>
  <div class="row" style="gap:6px;margin-top:8px;justify-content:flex-start"><button class="ghost" onclick="s4Edit(${s.id})">Edit</button><button class="ghost" onclick="s4Photos(${s.id})">📷 Photos</button><button class="ghost" onclick="s4Blocks(${s.id})">📅 Block dates</button><button class="ghost" onclick="s4Del(${s.id})">Delete</button></div></div></div>`).join("")}</div>`
 :'<div class="card"><p class="mut" style="margin:0">No property yet. Click “Add a property” — a hotel, a backpacker hostel, a dharamshala or a homestay.</p></div>'}`};
const roomRow=r=>`<div class="s4-rr"><input type="hidden" class="r-id" value="${r.id||""}">
 <input class="r-n" placeholder="e.g. Deluxe AC double / 6-bed mixed dorm" value="${esc(r.name||"")}">
 <select class="r-u"><option value="room" ${r.unit!=="bed"?"selected":""}>Room</option><option value="bed" ${r.unit==="bed"?"selected":""}>Dorm bed</option></select>
 <input class="r-g" type="number" min="1" max="20" title="Guests per room" placeholder="Guests" value="${r.guests||2}">
 <input class="r-q" type="number" min="1" title="How many rooms / beds of this type" placeholder="How many" value="${r.qty||1}">
 <input class="r-p" type="number" min="1" placeholder="₹ / night" value="${r.price||""}">
 <input class="r-w" type="number" min="0" title="Fri & Sat price (optional)" placeholder="Fri/Sat ₹" value="${+r.weekend_price||""}">
 <input class="r-x" type="number" min="0" title="Extra guest per night (optional)" placeholder="Extra guest ₹" value="${+r.extra_guest||""}">
 <select class="r-m">${Object.entries(SM).map(([k,v])=>`<option value="${k}" ${k===(r.meals||"room_only")?"selected":""}>${v}</option>`).join("")}</select>
 <select class="r-gd"><option value="any">Any guest</option><option value="female" ${r.gender==="female"?"selected":""}>Female only</option><option value="male" ${r.gender==="male"?"selected":""}>Male only</option></select>
 <label class="a2-chk"><input type="checkbox" class="r-ac" ${+(r.ac??1)?"checked":""}> AC</label><button class="ghost" title="Remove" onclick="this.parentNode.remove()">✕</button></div>`;
window.s4RoomRow=()=>roomRow({});
window.s4Edit=id=>{const s=(window._stays||[]).find(x=>+x.id===id)||{kind:"hotel",cover:"🏨",checkin:"12:00",checkout:"11:00",status:"active",rooms:[],amenities:""};
 const am=String(s.amenities||"").split(","),covers=["🏨","🎒","🛕","🏡","🌴","🏰","⛺","🏞️"];
 g("s4form").innerHTML=`<div class="card a2-form t3-form"><h3 style="margin:0 0 8px">${id?"Edit":"Add"} property</h3><input type="hidden" id="s_id" value="${id||""}">
 <div class="a2-grid"><label><span>Property name</span><input id="s_n" maxlength="140" value="${esc(s.name||"")}" placeholder="Hotel Mahakal Residency"></label>
 <label><span>Type</span><select id="s_k" onchange="s4KindHint()">${Object.entries(SK).map(([k,v])=>`<option value="${k}" ${k===s.kind?"selected":""}>${v}</option>`).join("")}</select></label>
 <label><span>City</span><input id="s_c" maxlength="80" value="${esc(s.city||"")}"></label><label><span>Area</span><input id="s_a" maxlength="120" value="${esc(s.area||"")}"></label></div>
 <label><span>Full address</span><input id="s_ad" maxlength="250" value="${esc(s.address||"")}"></label>
 <label><span>Nearby (shown on the card)</span><input id="s_ne" maxlength="200" value="${esc(s.near||"")}" placeholder="5 min walk to Mahakal temple"></label>
 <label><span>About the property</span><textarea id="s_ab" rows="2" maxlength="800">${esc(s.about||"")}</textarea></label>
 <label><span>Icon</span></label><div class="t3-covers">${covers.map(c=>`<button type="button" class="${c===s.cover?"on":""}" onclick="document.querySelectorAll('#s4form .t3-covers button').forEach(b=>b.classList.remove('on'));this.classList.add('on');document.getElementById('s_cv').value='${c}'">${c}</button>`).join("")}<input type="hidden" id="s_cv" value="${esc(s.cover)}"></div>
 <p style="margin:6px 0 4px"><b>Facilities</b></p><div class="a2-perms">${Object.entries(SA).map(([k,v])=>`<label class="a2-chk"><input type="checkbox" name="s_am" value="${k}" ${am.includes(k)?"checked":""}> ${esc(v)}</label>`).join("")}</div>
 <div class="a2-grid" style="margin-top:8px"><label><span>Check-in time</span><input id="s_ci" type="time" value="${esc(s.checkin)}"></label><label><span>Check-out time</span><input id="s_co" type="time" value="${esc(s.checkout)}"></label><label><span>Phone for guests (optional)</span><input id="s_ph" inputmode="tel" maxlength="18" value="${esc(s.phone||"")}"></label>
 <label><span>Status</span><select id="s_st"><option value="active">Live</option><option value="paused">Paused</option><option value="draft">Draft</option></select></label></div>
 <label><span>House rules</span><input id="s_ru" maxlength="600" value="${esc(s.rules||"")}" placeholder="ID for every guest, no smoking, quiet after 11 PM"></label>
 <div class="a2-grid"><label><span>Booking</span><select id="s_in"><option value="0">I approve each request</option><option value="1" ${+s.instant?"selected":""}>⚡ Instant book (auto-confirm)</option></select></label>
 <label><span>Minimum nights</span><input id="s_mn" type="number" min="1" max="30" value="${s.min_nights||1}"></label>
 <label><span>Cleaning fee per stay (₹)</span><input id="s_cf" type="number" min="0" value="${+s.cleaning_fee||""}"></label>
 <label><span>Security deposit (₹, refundable)</span><input id="s_dp" type="number" min="0" value="${+s.deposit||""}"></label></div>
 <label><span>Cancellation policy</span><select id="s_cp">${Object.entries(SC).map(([k,v])=>`<option value="${k}" ${k===(s.cancel_policy||"moderate")?"selected":""}>${esc(v)}</option>`).join("")}</select></label>
 <div class="a2-grid" id="s_whole"><label><span>Bedrooms</span><input id="s_bd" type="number" min="0" value="${s.bedrooms||""}"></label><label><span>Beds</span><input id="s_bs" type="number" min="0" value="${s.beds||""}"></label><label><span>Bathrooms</span><input id="s_bt" type="number" min="0" value="${s.baths||""}"></label><label><span>Max guests</span><input id="s_mg" type="number" min="0" value="${s.max_guests||""}"></label></div>
 <label><span>Google Maps link (shown after booking is confirmed)</span><input id="s_mp" maxlength="300" value="${esc(s.map_url||"")}" placeholder="https://maps.app.goo.gl/…"></label>
 <label><span>A line about you as host (optional)</span><input id="s_hn" maxlength="400" value="${esc(s.host_note||"")}" placeholder="I live nearby and reply on WhatsApp within an hour."></label>
 <p style="margin:12px 0 4px"><b>Rooms and dorm beds</b> <span class="mut">(name, room or bed, guests per room, how many you have, price per night, optional Fri/Sat price and extra-guest charge)</span></p>
 <div id="s_rooms">${(s.rooms.filter(r=>+r.active!==0).length?s.rooms.filter(r=>+r.active!==0):[{}]).map(roomRow).join("")}</div><button class="ghost" type="button" onclick="document.getElementById('s_rooms').insertAdjacentHTML('beforeend',s4RoomRow())">+ Add room / bed type</button>
 <div class="row" style="justify-content:flex-start;gap:8px;margin-top:10px"><button class="cta" onclick="s4Save()">Save property</button><button class="ghost" onclick="document.getElementById('s4form').innerHTML=''">Cancel</button></div></div>`;
 g("s_st").value=s.status==="suspended"?"paused":s.status;g("s4form").scrollIntoView({behavior:"smooth"})};
window.s4KindHint=()=>{const k=gv("s_k"),rows=document.querySelectorAll("#s_rooms .s4-rr");if(SW.includes(k)&&rows.length===1&&!rows[0].querySelector(".r-n").value){rows[0].querySelector(".r-n").value=k==="villa"?"Entire villa":"Entire home";rows[0].querySelector(".r-q").value=1;rows[0].querySelector(".r-g").value=4}};
window.s4Save=async()=>{const rooms=[...document.querySelectorAll("#s_rooms .s4-rr")].map(r=>({id:+r.querySelector(".r-id").value||0,name:r.querySelector(".r-n").value,unit:r.querySelector(".r-u").value,guests:+r.querySelector(".r-g").value||1,qty:+r.querySelector(".r-q").value||1,price:+r.querySelector(".r-p").value||0,weekend_price:+r.querySelector(".r-w").value||0,extra_guest:+r.querySelector(".r-x").value||0,meals:r.querySelector(".r-m").value,gender:r.querySelector(".r-gd").value,ac:r.querySelector(".r-ac").checked?1:0}));
 const amenities=[...document.querySelectorAll('input[name="s_am"]:checked')].map(b=>b.value);
 try{await api("stay_save",{id:+gv("s_id")||0,name:gv("s_n"),kind:gv("s_k"),city:gv("s_c"),area:gv("s_a"),address:gv("s_ad"),near:gv("s_ne"),about:gv("s_ab"),cover:gv("s_cv"),amenities,checkin:gv("s_ci"),checkout:gv("s_co"),phone:gv("s_ph"),status:gv("s_st"),rules:gv("s_ru"),instant:+gv("s_in"),min_nights:+gv("s_mn"),cleaning_fee:+gv("s_cf"),deposit:+gv("s_dp"),cancel_policy:gv("s_cp"),bedrooms:+gv("s_bd"),beds:+gv("s_bs"),baths:+gv("s_bt"),max_guests:+gv("s_mg"),map_url:gv("s_mp"),host_note:gv("s_hn"),rooms});toast("Property saved.");go()}catch(e){toast(e.message)}};
window.s4Del=async id=>{if(!confirm("Delete this property?"))return;act("stay_del",{id},"Deleted.")};

window.s4Photos=id=>{const s=(window._stays||[]).find(x=>+x.id===id);if(!s)return;
 g("s4form").innerHTML=`<div class="card"><h3 style="margin:0 0 6px">📷 Photos — ${esc(s.name)}</h3><p class="mut" style="margin:0 0 10px">Up to 12 photos. The first one is the cover guests see. Good light, show the room, bathroom, view and outside.</p>
 <div class="s4-pgrid">${s.photos.map((p,i)=>`<div class="s4-pi"><img alt="" src="${/^gd:/.test(p.file)?"https://lh3.googleusercontent.com/d/"+String(p.file).slice(3)+"=w600":"../uploads/"+encodeURIComponent(p.file)}">${i===0?'<span class="tag ok">Cover</span>':`<button class="ghost" onclick="s4PhCover(${p.id})">Make cover</button>`}<button class="ghost" onclick="s4PhDel(${p.id})">Delete</button></div>`).join("")||'<p class="mut">No photos yet.</p>'}</div>
 <div class="row" style="justify-content:flex-start;gap:8px;margin-top:10px"><label class="cta" style="cursor:pointer;padding:9px 16px;border-radius:10px">+ Add photos<input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden onchange="s4PhUp(${s.id},this.files)"></label><span class="mut" id="s4pm"></span><button class="ghost" onclick="document.getElementById('s4form').innerHTML='';go()">Done</button></div></div>`;g("s4form").scrollIntoView({behavior:"smooth"})};
window.s4PhUp=async(id,files)=>{const m=g("s4pm");let n=0;for(const f of files){m.textContent=`Uploading ${++n} of ${files.length}…`;const fd=new FormData();fd.append("stay_id",id);fd.append("file",f);
  try{const r=await fetch("../api.php?a=stay_photo_up",{method:"POST",body:fd});const d=await r.json();if(!r.ok)throw new Error(d.error||"Upload failed")}catch(e){toast(e.message);break}}
 const d=await api("stay_list");window._stays=d.list;s4Photos(id)};
window.s4PhDel=async pid=>{if(!confirm("Delete this photo?"))return;try{await api("stay_photo_del",{id:pid});const d=await api("stay_list");window._stays=d.list;const s=d.list.find(x=>x.photos.some(p=>+p.id===pid))||d.list.find(x=>g("s4form").innerHTML.includes(esc(x.name)));s4Photos(s?s.id:d.list[0].id)}catch(e){toast(e.message)}};
window.s4PhCover=async pid=>{try{await api("stay_photo_cover",{id:pid});const d=await api("stay_list");window._stays=d.list;const s=d.list.find(x=>x.photos.some(p=>+p.id===pid));s4Photos(s.id)}catch(e){toast(e.message)}};
window.s4Blocks=id=>{const s=(window._stays||[]).find(x=>+x.id===id);if(!s)return;const t=new Date().toISOString().slice(0,10);
 g("s4form").innerHTML=`<div class="card a2-form"><h3 style="margin:0 0 6px">📅 Block dates — ${esc(s.name)}</h3><p class="mut" style="margin:0 0 10px">Not free on some days (family use, repairs, booked elsewhere)? Block them so guests cannot book.</p>
 <div class="a2-grid"><label><span>Room / bed type</span><select id="bk_r">${s.rooms.filter(r=>+r.active).map(r=>`<option value="${r.id}">${esc(r.name)}</option>`).join("")}</select></label><label><span>From</span><input id="bk_f" type="date" min="${t}" value="${t}"></label><label><span>To (including)</span><input id="bk_t" type="date" min="${t}" value="${t}"></label><label><span>Note</span><input id="bk_n" maxlength="120" placeholder="Family function"></label></div>
 <div class="row" style="justify-content:flex-start;gap:8px"><button class="cta" onclick="s4BlkAdd(${s.id})">Block these dates</button><button class="ghost" onclick="document.getElementById('s4form').innerHTML=''">Close</button></div>
 ${tbl(["Room","From","To","Note",""],s.blocks.map(b=>[esc(b.room),esc(fd(b.from_date)),esc(fd(b.to_date)),esc(b.note||""),`<button class="ghost" onclick="s4BlkDel(${b.id},${s.id})">Unblock</button>`]))}</div>`;g("s4form").scrollIntoView({behavior:"smooth"})};
window.s4BlkAdd=async sid=>{try{await api("stay_block_add",{room_id:+gv("bk_r"),from:gv("bk_f"),to:gv("bk_t"),note:gv("bk_n")});toast("Dates blocked.");const d=await api("stay_list");window._stays=d.list;s4Blocks(sid)}catch(e){toast(e.message)}};
window.s4BlkDel=async(id,sid)=>{try{await api("stay_block_del",{id});const d=await api("stay_list");window._stays=d.list;s4Blocks(sid)}catch(e){toast(e.message)}};
V.stayrev=async()=>{const l=await api("stay_host_reviews");
 return `<div class="card"><h3 style="margin:0">★ Guest reviews</h3><p class="mut" style="margin:2px 0 0">What guests said after their stay. A polite reply helps future guests trust you.</p></div>`+tbl(["Stay","Guest","Rating","Review","Your reply",""],l.map(r=>[esc(r.stay),esc(r.name),"★".repeat(r.rating),esc(r.comment||""),esc(r.reply||"—"),`<button class="ghost" onclick="s4Reply(${r.id})">${r.reply?"Edit reply":"Reply"}</button>`]))};
window.s4Reply=async id=>{const t=await ask("Your reply to the guest",{ok:"Post reply",min:2});if(t)act("stay_review_reply",{id,reply:t},"Reply posted.")};

V.staybk=async()=>{const [l,o]=await Promise.all([api("sbk_list"),api("stay_occ")]);
 const occ=o.rooms.length?`<div class="card"><h3 style="margin:0 0 8px">📊 Next 14 days — rooms / beds booked</h3><div style="overflow-x:auto"><table class="tbl s4-occ"><tr><th>Room type</th>${o.days.map(d=>`<th>${fd(d)}</th>`).join("")}</tr>${o.rooms.map(r=>`<tr><td><b>${esc(r.name)}</b><br><small class="mut">${esc(r.stay)} · ${r.qty} ${r.unit==="bed"?"beds":"rooms"}</small></td>${r.used.map(u=>{if(u<0)return '<td class="blk">Blocked</td>';const p=u/r.qty;return `<td class="${p>=1?"full":p>=.6?"mid":u?"low":""}">${u}/${r.qty}</td>`}).join("")}</tr>`).join("")}</table></div></div>`:"";
 return occ+`<div class="card"><h3 style="margin:0">🧾 Stay bookings</h3><p class="mut" style="margin:2px 0 0">Confirm requests, check guests in and out, and mark payment.</p></div>`+tbl(["#","Guest","Property · room","Dates","Units","Amount","Status","Payment",""],l.map(b=>{
  const acts=b.status==="requested"?`<button class="cta" onclick="s4Bk(${b.id},'confirmed')">Confirm</button> <button class="ghost" onclick="s4Bk(${b.id},'cancelled')">Decline</button>`:b.status==="confirmed"?`<button class="cta" onclick="s4Bk(${b.id},'checked_in')">Check in</button> <button class="ghost" onclick="s4Bk(${b.id},'cancelled')">Cancel</button>`:b.status==="checked_in"?`<button class="cta" onclick="s4Bk(${b.id},'completed')">Check out</button>`:"";
  return [b.id,esc(b.customer)+`<br><small class="mut"><a href="tel:${esc(b.cphone)}">${esc(b.cphone)}</a></small>`+(b.note?`<br><small class="mut">“${esc(b.note)}”</small>`:""),esc(b.stay)+`<br><small class="mut">${esc(b.room)}</small>`,esc(fd(b.checkin)+" → "+fd(b.checkout))+`<br><small class="mut">${b.nights} night(s)</small>`,`${b.units} ${b.unit==="bed"?"bed":"room"}${b.units>1?"s":""} · ${b.guests} guest${b.guests>1?"s":""}`,inr(b.amount),tag(b.status==="checked_in"?"ongoing":b.status),
   `<select onchange="s4Pay(${b.id},this.value,${b.amount})">${["unpaid","partly","paid"].map(p=>`<option ${p===b.pay_status?"selected":""}>${p}</option>`).join("")}</select>`,acts]}))};
window.s4Bk=async(id,st)=>{let note="";if(st==="cancelled"){note=await ask("Reason (the guest sees this)",{ok:"Send",min:3});if(!note)return}act("sbk_status",{id,status:st,note},st==="checked_in"?"Checked in.":st==="completed"?"Checked out.":"Updated.")};
window.s4Pay=async(id,ps,total)=>{let amt=ps==="paid"?total:0;if(ps==="partly"){const a=await ask("Amount received (₹)",{num:1,max:total});if(!a)return go();amt=a}act("sbk_pay",{id,pay_status:ps,paid_amt:amt},"Payment updated.")};

V.staysadmin=async()=>{const l=await api("stay_admin_list");
 return `<div class="card"><h3 style="margin:0">🏨 Stays on 99yatra</h3><p class="mut" style="margin:2px 0 0">All hotels, hostels, dharamshalas and homestays. Stop a listing if there is a complaint.</p></div>`+tbl(["#","Property","Type","City","Partner","Rooms","Bookings","Status",""],l.map(s=>[s.id,esc(s.name)+(+s.demo?' <span class="tag">demo</span>':""),esc(s.kind),esc(s.city),esc(s.partner),s.rooms,s.bookings,tag(s.status==="active"?"active":s.status==="suspended"?"suspended":"pending"),
  s.status==="suspended"?`<button class="cta" onclick="act('stay_admin_set',{id:${s.id},status:'active'},'Listing back on.')">Allow</button>`:`<button class="ghost" onclick="act('stay_admin_set',{id:${s.id},status:'suspended'},'Listing stopped.')">Stop listing</button>`]))};
})();
