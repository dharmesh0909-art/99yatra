/* 99yatra.in v9.5 — each partner sees the panel for their business: taxi, bus, two-wheeler/self-drive rental, hotel, hostel, homestay,
   tour operator, travel agency (B2B), restaurant. Plus restaurant menu & tables, rental handover, driver self-verification. */
(function(){
{const st=document.createElement("style");st.textContent=".fl{display:flex;flex-direction:column;gap:4px;font-size:13px}";document.head.appendChild(st)}
const M=n=>"₹"+Number(n||0).toLocaleString("en-IN"),$i=id=>document.getElementById(id),re=t=>{tab=t;go()};
const G={veh:["bookings","vehicles","service","fleet","rates","charges","departures","live","pnl","finalbills","packages","sos","verify","share","poster"],
 stay:["stays","staybk","stayrev"],tour:["tours","tourbk"],rest:["restinfo","rmenu","rtables"],rent:["rentals"],visa:["visaapps","visaserv"]};
const NEED={veh:["taxi","bus","bike","rent"],stay:["stay","hotel","hostel","homestay"],tour:["tour","agent"],rest:["restaurant"],rent:["bike","rent"],visa:["visa"]};
const MAIN={taxi:["bookings","vehicles"],bus:["departures","bookings","vehicles"],bike:["rentals","bookings","vehicles"],rent:["rentals","bookings","vehicles"],hotel:["staybk","stays"],hostel:["staybk","stays"],homestay:["staybk","stays"],stay:["staybk","stays"],tour:["tourbk","tours"],agent:["leads","quotes","tieups","tours"],restaurant:["rtables","rmenu","restinfo"],visa:["visaapps","visaserv"]};
Object.assign(NAME,{biztype:"🧭 Business type",restinfo:"🍽️ Restaurant page",rmenu:"📋 Menu",rtables:"🪑 Table bookings",rentals:"🛵 Rental handover",myverify:"🪪 My verification"});
["owner","manager"].forEach(r=>{if(TABS[r])["rentals","restinfo","rmenu","rtables"].forEach(t=>{if(!TABS[r].includes(t))TABS[r].push(t)})});
if(TABS.owner&&!TABS.owner.includes("biztype"))TABS.owner.splice(1,0,"biztype");
if(TABS.driver&&!TABS.driver.includes("myverify"))TABS.driver.push("myverify");
let BASE={owner:(TABS.owner||[]).slice(),manager:(TABS.manager||[]).slice()};let TY=null;
try{TY=JSON.parse(localStorage.getItem("y99_types")||"null")}catch(e){}
function apply(types){if(!Array.isArray(types))return;TY=types;["owner","manager"].forEach(r=>{if(!BASE[r].length)return;
  let l=BASE[r].slice();if(types.length){const hide=new Set();Object.keys(G).forEach(g=>{if(!NEED[g].some(t=>types.includes(t)))G[g].forEach(x=>hide.add(x))});
   /* a tab that belongs to a group the business has stays visible */
   Object.keys(G).forEach(g=>{if(NEED[g].some(t=>types.includes(t)))G[g].forEach(x=>hide.delete(x))});l=l.filter(t=>!hide.has(t));
   const main=[...new Set(types.flatMap(t=>MAIN[t]||[]))].filter(t=>l.includes(t));l=l.filter(t=>!main.includes(t));const at=Math.max(1,l.indexOf("overview")+1);l.splice(at,0,...main)}
  TABS[r].length=0;TABS[r].push(...l)})}
window.Y99_GROUPS={G,NEED,MAIN,reapply:()=>{["owner","manager"].forEach(r=>{(window.Y99_EXTRA||[]).forEach(t=>{if(!BASE[r].includes(t))BASE[r].push(t)})});apply(TY||[])}};
apply(TY||[]);
async function refresh(){try{const d=await api("y99_mytypes");window.Y99_ALLTYPES=d.all;localStorage.setItem("y99_types",JSON.stringify(d.types));const was=JSON.stringify(TY);apply(d.types);
 if(typeof U!=="undefined"&&U&&["owner","manager"].includes(U.role)&&was!==JSON.stringify(d.types)){if(!TABS[U.role].includes(tab))tab="overview";go()}}catch(e){}}
let tries=0;const wait=setInterval(()=>{if(typeof U!=="undefined"&&U){clearInterval(wait);if(["owner","manager"].includes(U.role))refresh()}else if(++tries>60)clearInterval(wait)},250);

/* ---- business type ---- */
V.biztype=async()=>{const d=await api("y99_mytypes");return `<div class="card"><h3 style="margin-top:0">What kind of business are you?</h3><p class="mut">Your panel changes to match. Choose everything you do — for example a hotel that also runs cabs.</p>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px">${Object.entries(d.all).map(([k,l])=>`<label class="card" style="margin:0;padding:12px;cursor:pointer"><input type="checkbox" class="bt" value="${k}" ${d.types.includes(k)?"checked":""}> ${esc(l)}</label>`).join("")}</div>
 <button class="cta" style="margin-top:10px" onclick="y99Bt()">Save and change my panel</button></div>`};
window.y99Bt=async()=>{try{const r=await api("y99_types_save",{types:[...document.querySelectorAll(".bt:checked")].map(x=>x.value)});localStorage.setItem("y99_types",JSON.stringify(r.types));apply(r.types);toast("Panel updated.");tab="overview";go()}catch(e){toast(e.message)}};

/* ---- restaurant ---- */
let R=null;const fl=(id,l,v,ph,t)=>`<label class="fl">${l}<input id="${id}" value="${esc(v??"")}" placeholder="${esc(ph||"")}" ${t?`type="${t}"`:""}></label>`;
V.restinfo=async()=>{R=await api("rest_me");const i=R.info||{active:1,takes_booking:1},url=new URL("../restaurant.html?r="+encodeURIComponent(R.slug||""),location.href).href;
 return `<div class="card"><h3 style="margin-top:0">Your restaurant page</h3>${R.slug?`<p>Public page: <a href="${url}" target="_blank">${esc(url)}</a> <a class="sm" target="_blank" rel="noopener" href="https://wa.me/?text=${encodeURIComponent(url)}">Share on WhatsApp</a></p>`:""}
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px">${fl("ri_c","Cuisine",i.cuisine,"North Indian, Chinese, Thali")}${fl("ri_p","Price for two (₹)",i.price2||"","500","number")}${fl("ri_h","Opening hours",i.hours,"11 am – 11 pm, all days")}${fl("ri_s","Seats",i.seats||"","40","number")}</div>
 ${fl("ri_a","Address",i.address,"Shop no., road, area")}${fl("ri_m","Google Maps link",i.maps,"https://maps.app.goo.gl/...")}${fl("ri_ph","Cover photo (Google Drive or https link)",i.photo,"")}
 <label class="fl">About<textarea id="ri_ab" rows="3" maxlength="1000">${esc(i.about||"")}</textarea></label>
 <label><input type="checkbox" id="ri_v" ${+i.veg?"checked":""}> Pure veg</label> <label><input type="checkbox" id="ri_tb" ${+i.takes_booking?"checked":""}> Take table bookings online</label> <label><input type="checkbox" id="ri_on" ${+i.active?"checked":""}> Show on 99yatra.in</label>
 <p><button class="cta" onclick="y99Ri()">Save</button></p></div>`};
window.y99Ri=async()=>{const v=x=>$i(x).value;try{await api("rest_save",{cuisine:v("ri_c"),price2:+v("ri_p")||0,hours:v("ri_h"),seats:+v("ri_s")||0,address:v("ri_a"),maps:v("ri_m"),photo:v("ri_ph"),about:v("ri_ab"),veg:$i("ri_v").checked?1:0,takes_booking:$i("ri_tb").checked?1:0,active:$i("ri_on").checked?1:0});toast("Saved.");re("restinfo")}catch(e){toast(e.message)}};
V.rmenu=async()=>{R=await api("rest_me");const cats=[...new Set(R.menu.map(m=>m.cat))];
 return `<div class="card"><h3 style="margin-top:0">Add a dish</h3><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px"><input type="hidden" id="mn_id" value="0">
 <label class="fl">Section<input id="mn_c" list="mn_cl" placeholder="Starters"><datalist id="mn_cl">${cats.map(c=>`<option value="${esc(c)}">`).join("")}</datalist></label>${fl("mn_n","Dish","","Paneer tikka")}${fl("mn_p","Price ₹","","220","number")}${fl("mn_d","Short description","","")}${fl("mn_ph","Photo link (optional)","","")}</div>
 <label><input type="checkbox" id="mn_v" checked> Veg</label> <button class="cta" onclick="y99Mn()">Save dish</button></div>
 <details class="card"><summary><b>Add many dishes at once</b></summary><p class="mut">One dish per line: <code>Section | Dish | Price | veg or nonveg | description</code></p><textarea id="mn_bulk" rows="6" style="width:100%" placeholder="Starters | Paneer tikka | 220 | veg&#10;Main course | Butter chicken | 320 | nonveg | Boneless"></textarea><button onclick="y99MnBulk()">Add all</button></details>
 ${cats.map(c=>`<h3>${esc(c)}</h3>${tbl(["Dish","Price","",""],R.menu.filter(m=>m.cat===c).map(m=>[`${+m.veg?"🟢":"🔴"} <b>${esc(m.name)}</b>${m.descr?`<br><small class="mut">${esc(m.descr)}</small>`:""}`,M(m.price),+m.avail?tag("available","ok"):tag("sold out","bad"),`<button class="sm" onclick="y99MnEd(${m.id})">Edit</button> <button class="sm" onclick="y99MnT(${m.id})">${+m.avail?"Sold out":"Available"}</button> <button class="sm" onclick="y99MnDel(${m.id})">Delete</button>`]))}`).join("")||"<p class='mut'>No dishes yet.</p>"}`};
window.y99Mn=async()=>{const v=x=>$i(x).value;try{await api("menu_save",{id:+v("mn_id"),cat:v("mn_c"),name:v("mn_n"),price:+v("mn_p")||0,descr:v("mn_d"),photo:v("mn_ph"),veg:$i("mn_v").checked?1:0});toast("Saved.");re("rmenu")}catch(e){toast(e.message)}};
window.y99MnEd=id=>{const m=R.menu.find(x=>+x.id===id);$i("mn_id").value=id;$i("mn_c").value=m.cat;$i("mn_n").value=m.name;$i("mn_p").value=m.price;$i("mn_d").value=m.descr||"";$i("mn_ph").value=m.photo||"";$i("mn_v").checked=!!+m.veg;scrollTo(0,0)};
window.y99MnT=async id=>{try{await api("menu_save",{toggle:id});re("rmenu")}catch(e){toast(e.message)}};
window.y99MnDel=async id=>{if(!confirm("Delete this dish?"))return;try{await api("menu_save",{del:id});re("rmenu")}catch(e){toast(e.message)}};
window.y99MnBulk=async()=>{try{const r=await api("menu_import",{text:$i("mn_bulk").value});toast(r.added+" dishes added"+(r.bad_lines.length?". Check lines: "+r.bad_lines.join(", "):""));re("rmenu")}catch(e){toast(e.message)}};
V.rtables=async()=>{const l=await api("rbook_list");return `<div class="card"><p class="mut" style="margin:0">Customers book a table from your restaurant page. Confirm or decline — they get an alert.</p></div>`+
 tbl(["Date & time","Guest","People","Note","Status",""],l.map(b=>[`<b>${esc(b.day)}</b> ${esc(b.tm)}`,`${esc(b.name)}<br><a href="tel:${esc(b.phone)}">${esc(b.phone)}</a>`,b.people,esc(b.note||""),tag(b.status,b.status==="confirmed"||b.status==="seated"?"ok":b.status==="requested"?"warn":"bad"),
 (b.status==="requested"?`<button class="sm" onclick="y99Rb(${b.id},'confirmed')">Confirm</button> <button class="sm" onclick="y99Rb(${b.id},'declined')">Decline</button>`:b.status==="confirmed"?`<button class="sm" onclick="y99Rb(${b.id},'seated')">Seated</button> <button class="sm" onclick="y99Rb(${b.id},'no_show')">No-show</button>`:"")+` <a class="sm" target="_blank" rel="noopener" href="https://wa.me/91${String(b.phone).replace(/\D/g,"").slice(-10)}">WhatsApp</a>`]))};
window.y99Rb=async(id,status)=>{try{await api("rbook_set",{id,status});re("rtables")}catch(e){toast(e.message)}};

/* ---- two-wheeler / self-drive rental handover ---- */
let RL=null;
V.rentals=async()=>{RL=await api("rent_list");return `<div class="card"><p class="mut" style="margin:0">For each rental: at handover check the rider's driving licence, note km, fuel, deposit and helmets; at return note km, fuel, damage and the deposit you give back. Only the last 4 digits of the ID are saved.</p></div>`+
 tbl(["Booking","Vehicle","Rider","Out","Back",""],RL.map((b,i)=>[`#${b.id}<br><small class="mut">${esc(b.trip_date)}${b.end_date?" → "+esc(b.end_date):""}</small>`,`${esc(b.vehicle)}<br><small class="mut">${esc(b.plate||"")}</small>`,`${esc(b.cust)}<br><a href="tel:${esc(b.phone)}">${esc(b.phone)}</a>`,
 b.out_at?`${esc(String(b.out_at).slice(5,16))}<br><small class="mut">${b.km_out??""} km · deposit ${M(b.deposit)}</small>`:"—",b.in_at?`${esc(String(b.in_at).slice(5,16))}<br><small class="mut">${b.km_in??""} km · back ${M(b.deposit_back)}${+b.extra?" · extra "+M(b.extra):""}</small>`:"—",
 !b.out_at?`<button class="sm" onclick="y99RO(${i})">Hand over</button>`:!b.in_at?`<button class="sm" onclick="y99RI(${i})">Return</button>`:tag("closed","ok")]))};
window.y99RO=i=>{const b=RL[i],d=$i("dlg");d.innerHTML=`<h3>Hand over ${esc(b.vehicle)}</h3><div style="display:grid;gap:8px">
 <label><input type="checkbox" id="ro_l"> I checked the rider's original driving licence</label>
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">${fl("ro_t","ID kept / seen","","Aadhaar, DL…")}${fl("ro_4","Last 4 digits of ID","","1234")}${fl("ro_k","Start km","","","number")}${fl("ro_f","Fuel","","Full / half")}${fl("ro_d","Deposit ₹",b.vdeposit||"","","number")}${fl("ro_h","Helmets",1,"","number")}</div>
 ${fl("ro_p","Photos link (Google Drive folder/photo)","","")}${fl("ro_n","Note","","Scratch on left mirror")}</div><p><button class="cta" onclick="y99ROs(${b.id})">Save handover</button> <button onclick="$i('dlg').close()">Cancel</button></p>`;d.showModal()};
window.y99ROs=async id=>{const v=x=>$i(x).value;try{await api("rent_out",{booking_id:id,licence_seen:$i("ro_l").checked?1:0,id_type:v("ro_t"),id_last4:v("ro_4"),km_out:+v("ro_k")||0,fuel_out:v("ro_f"),deposit:+v("ro_d")||0,helmets:+v("ro_h")||0,photos:v("ro_p"),note:v("ro_n")});$i("dlg").close();re("rentals")}catch(e){toast(e.message)}};
window.y99RI=i=>{const b=RL[i],d=$i("dlg");d.innerHTML=`<h3>Return of ${esc(b.vehicle)}</h3><p class="mut">Start km ${b.km_out??"—"} · deposit ${M(b.deposit)}</p><div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">${fl("ri_k","Return km","","","number")}${fl("ri_f","Fuel","","")}${fl("ri_x","Extra charge ₹ (damage, late, fuel)",0,"","number")}${fl("ri_b","Deposit given back ₹",b.deposit,"","number")}</div>${fl("ri_dm","Damage / note","","")}
 <p><button class="cta" onclick="y99RIs(${b.id})">Close rental</button> <button onclick="$i('dlg').close()">Cancel</button></p>`;d.showModal()};
window.y99RIs=async id=>{const v=x=>$i(x).value;try{const r=await api("rent_in",{booking_id:id,km_in:+v("ri_k")||0,fuel_in:v("ri_f"),extra:+v("ri_x")||0,deposit_back:+v("ri_b")||0,damage:v("ri_dm")});$i("dlg").close();toast("Closed. Deposit back: "+M(r.deposit_back));re("rentals")}catch(e){toast(e.message)}};

/* ---- driver: my verification ---- */
V.myverify=async()=>{const d=await api("drv_verify_me"),c=d.check;
 return `<div class="card"><h3 style="margin-top:0">🪪 Get your “Verified driver” badge</h3><p class="mut">Upload your <b>driving licence</b>, <b>police verification</b> and <b>Aadhaar / ID proof</b> (a clear photo or PDF, up to 3 MB). The 99yatra team checks them. Files stay private.</p>
 <p>Status: ${c?tag(c.status,c.status==="approved"?"ok":c.status==="rejected"?"bad":"warn"):tag("not sent","warn")} ${c&&c.note?"— "+esc(c.note):""}</p>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;align-items:end"><label class="fl">Document<select id="dv_k">${d.kinds.map(k=>`<option>${esc(k)}</option>`).join("")}</select></label><label class="fl">Valid till (if any)<input id="dv_e" type="date"></label><label class="fl">File<input id="dv_f" type="file" accept="image/jpeg,image/png,application/pdf" capture="environment"></label></div>
 <p><button class="cta" onclick="y99DvUp()">Upload</button> <button onclick="y99DvSub()">Send for verification</button></p></div>
 ${tbl(["Document","Valid till","Uploaded",""],d.docs.map(x=>[esc(x.kind),esc(x.expires_on||"—"),esc(String(x.created_at).slice(0,10)),`<a class="sm" target="_blank" href="../api.php?a=drv_doc_file&id=${x.id}">Open</a>`]))}`};
window.y99DvUp=async()=>{const f=$i("dv_f").files[0];if(!f){toast("Choose a file.");return}const fd=new FormData();fd.append("kind",$i("dv_k").value);fd.append("expires_on",$i("dv_e").value);fd.append("file",f);
 try{const r=await fetch("../api.php?a=drv_doc_up",{method:"POST",body:fd,credentials:"same-origin"}),j=await r.json();if(j.error)throw new Error(j.error);toast("Uploaded.");re("myverify")}catch(e){toast(e.message)}};
window.y99DvSub=async()=>{try{await api("drv_submit",{});toast("Sent. You will see the result here.");re("myverify")}catch(e){toast(e.message)}};
})();
