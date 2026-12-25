/* CRM v7 (loads after crm.js, ops.js, extra.js, share.js, ui.js).
   Adds: Trip sheet (driver), Final bills (owner/manager), Services and extra charges (owner), Poster and QR (owner/manager).
   The distance a customer types is only an idea. The final bill is made from the real kilometres, nights and extras. */
(function(){
const SV={cab:"Cab with driver",self_drive:"Self-drive car rental",bike_rent:"Two-wheeler rental (without driver)",bike_ride:"Bike ride (with a rider)",driver_hire:"Driver for customer's own car",bus:"Bus"};
const KM_SV=["cab","bus","bike_ride"];           // billed by real kilometres
const MULTI=["cab","driver_hire","bus"];         // can have nights away
const num=v=>Math.max(0,Math.round(+v||0));
const q=s=>document.querySelector(s);
{const st=document.createElement("style");st.textContent=".v7sw{display:grid!important;grid-template-columns:30px 1fr!important;gap:14px!important;align-items:start!important}.v7sw input{width:26px!important;min-height:26px!important;height:26px!important;margin:2px 0 0!important;padding:0!important}.v7sw label{display:block!important;font-weight:400!important;font-size:15px!important;margin:0!important;padding:0!important;cursor:pointer}.v7sw label b{font-size:16px}.v7sw .mut{font-weight:400}";document.head.appendChild(st)}

/* ----- tabs ----- */
TABS.owner.splice(TABS.owner.indexOf("bookings")+1,0,"finalbills");
TABS.owner.splice(TABS.owner.indexOf("vehicles")+1,0,"rates","poster");
TABS.owner.splice(TABS.owner.indexOf("settings"),0,"charges");
TABS.owner.splice(TABS.owner.indexOf("accounts")+1,0,"pnl","khata","coupons");
TABS.manager.splice(TABS.manager.indexOf("bookings")+1,0,"finalbills");
TABS.manager.splice(TABS.manager.indexOf("accounts")+1,0,"pnl","khata","coupons");
TABS.manager.splice(TABS.manager.indexOf("vehicles")+1,0,"rates","poster");
TABS.driver.splice(1,0,"sheet");
NAME.departures="Shared seats & buses";
TABS.admin.push("wa");
Object.assign(NAME,{wa:"WhatsApp setup",pnl:"Trip profit",khata:"Customer khata",coupons:"Coupons",finalbills:"Final bills",rates:"Services & rates",poster:"Share page & QR",charges:"Extra charges",sheet:"Trip sheet"});

/* ----- small dialog helper ----- */
function dlg(html){const d=q("#dlg");d.innerHTML=html;if(!d.open)d.showModal();return d}
function closeDlg(){const d=q("#dlg");if(d.open)d.close()}
window.v7close=closeDlg;
/* ----- photo proof: shrink on the phone, then upload ----- */
async function shrink(file){
 let bmp;try{bmp=await createImageBitmap(file)}catch(e){bmp=await new Promise((ok,no)=>{const i=new Image();i.onload=()=>ok(i);i.onerror=no;i.src=URL.createObjectURL(file)})}
 const w=bmp.width||bmp.naturalWidth,h=bmp.height||bmp.naturalHeight,s=Math.min(1,1280/Math.max(w,h));
 const c=document.createElement("canvas");c.width=Math.round(w*s);c.height=Math.round(h*s);c.getContext("2d").drawImage(bmp,0,0,c.width,c.height);
 return c.toDataURL("image/jpeg",0.7);
}
const photoRow=(id,kind,label)=>`<div class="row" style="align-items:center;gap:10px;margin:6px 0"><label style="cursor:pointer;padding:10px 14px;border:1px solid var(--line,#ccc);border-radius:10px;margin:0;display:inline-block;font-weight:600">📷 ${label}<input type="file" accept="image/*" capture="environment" hidden onchange="v7photo(this,${id},'${kind}')"></label><span id="ph_${kind}" class="mut"></span></div>`;
window.v7photo=async(inp,id,kind)=>{
 const f=inp.files&&inp.files[0];if(!f)return;const s=q("#ph_"+kind);s.textContent="Sending…";
 try{await api("v7_photo_add",{id,kind,data:await shrink(f)});s.textContent="✔ Photo saved"}
 catch(e){s.textContent=(e instanceof TypeError||navigator.onLine===false)?"No internet. Take the photo again when the signal is back.":e.message}
 inp.value="";
};
const R=n=>(n<0?"−":"")+inr(Math.abs(n));
const lines=L=>`<table class="tbl" style="margin:6px 0">${(L||[]).map(l=>`<tr><td>${esc(l.label)}</td><td style="text-align:right">${R(l.amt)}</td></tr>`).join("")}</table>`;
const money=(a,b)=>{const d=a-b;return d===0?"same as estimate":(d>0?"+":"−")+inr(Math.abs(d))+(d>0?" above":" below")+" estimate"};

/* ----- the trip sheet form. Used by drivers and by staff ----- */
function sheetHtml(b,pol,isDriver){
 const s=b.service,km=KM_SV.includes(s)||s==="self_drive"||s==="bike_rent";
 const tollOn=KM_SV.includes(s)&&+pol.b_toll===1&&+b.toll_incl===0;
 const f=[];
 f.push(`<h3 style="margin:0 0 4px">Trip #${b.id} · ${esc(SV[s]||s)}</h3><p class="mut" style="margin:0 0 8px">${esc(b.vehicle)} · estimate ${inr(b.est_amount||b.amount)}${b.est_km?` for about ${b.est_km} km (the customer's idea)`:""}</p>`);
 if(km){
  if(b.odo_start)f.push(`<label><span>Ending odometer (started at ${b.odo_start})</span><input id="s_oe" type="number" inputmode="numeric" min="${b.odo_start}" placeholder="e.g. ${+b.odo_start+(+b.est_km||50)}"></label><p class="mut" style="margin:-4px 0 6px">The real distance is the ending reading minus ${b.odo_start}.</p>`);
  else f.push(`<label><span>Real distance travelled (km)</span><input id="s_km" type="number" inputmode="numeric" min="0" placeholder="from the odometer or Google Maps"></label>`);
 }
 if(["cab","self_drive","bike_rent","driver_hire","bus"].includes(s))f.push(`<div class="row" style="gap:10px"><label style="flex:1"><span>Days</span><input id="s_days" type="number" min="1" value="${b.days_n||1}"></label>${MULTI.includes(s)?`<label style="flex:1"><span>Nights away</span><input id="s_nights" type="number" min="0" value="${b.nights_n||0}"></label>`:""}</div>`);
 if(s==="driver_hire"||(b.unit==="hour"))f.push(`<label><span>${s==="driver_hire"?"Extra hours beyond the day's duty":"Hours used"}</span><input id="s_hours" type="number" min="0" value="${b.hours_n||0}"></label>`);
 if(s!=="self_drive"&&s!=="bike_rent")f.push(`<label style="display:flex;gap:8px;align-items:center"><input id="s_night" type="checkbox" style="width:auto"> <span>Driven between 10 PM and 6 AM (night allowance)</span></label>`);
 if(tollOn)f.push(`<label><span>Toll paid (₹, as per receipts)</span><input id="s_toll" type="number" inputmode="numeric" min="0" placeholder="0"></label>`);
 else if(KM_SV.includes(s))f.push(`<p class="mut" style="margin:4px 0">Toll is ${+pol.b_toll===1?"included in this vehicle's fare":"switched off by the agency"}, so it is not added to the bill.</p>`);
 if(+pol.b_parking===1)f.push(`<label><span>Parking paid (₹, as per receipts)</span><input id="s_park" type="number" inputmode="numeric" min="0" placeholder="0"></label>`);
 if(+pol.b_wait===1)f.push(`<label><span>Waiting time (minutes)</span><input id="s_wait" type="number" inputmode="numeric" min="0" placeholder="0"></label>`);
 if(+pol.b_other===1)f.push(`<label><span>Other charge (₹)</span><input id="s_oth" type="number" min="0" placeholder="0"></label><label><span>Reason for the other charge</span><input id="s_why" maxlength="60" placeholder="e.g. state permit"></label>`);
 if(km)f.push(photoRow(b.id,"odo_end","Photo of the ending odometer"));
 if(tollOn)f.push(photoRow(b.id,"toll","Photo of the toll receipt"));
 if(+pol.b_parking===1)f.push(photoRow(b.id,"parking","Photo of the parking receipt"));
 f.push(`<label><span>Note for the customer (optional)</span><input id="s_note" maxlength="160"></label>`);
 f.push(`<div id="s_prev" class="card" style="margin:8px 0" hidden></div><div class="err" id="s_err" role="alert"></div>`);
 f.push(`<div class="row" style="position:sticky;bottom:-1px;background:var(--card,#fff);padding:10px 0;margin-top:6px;border-top:1px solid var(--line,#ddd);gap:8px"><button type="button" class="ghost" onclick="v7close()">Close</button><button type="button" class="ghost" onclick="sheetGo(${b.id},true)">Preview</button><button type="button" class="cta" style="flex:1" onclick="sheetGo(${b.id},false)">${isDriver?"Finish & make bill":"Save final bill"}</button></div>`);
 return `<form onsubmit="return false" novalidate>${f.join("")}</form>`;
}
function sheetBody(id,preview){
 const g=i=>q("#"+i),v=i=>g(i)?g(i).value:"";
 return {id,preview:preview?1:0,odo_end:num(v("s_oe")),km:num(v("s_km")),days:num(v("s_days")),nights:g("s_nights")?num(v("s_nights")):undefined,hours:g("s_hours")?num(v("s_hours")):undefined,night:g("s_night")&&g("s_night").checked?1:0,toll:num(v("s_toll")),parking:num(v("s_park")),wait_min:num(v("s_wait")),other:num(v("s_oth")),other_why:v("s_why"),note:v("s_note")};
}
/* ----- offline queue: a driver on a highway with no signal keeps the trip sheet on the phone and it is sent later ----- */
const QK="v7_sheet_q";
const qget=()=>{try{return JSON.parse(localStorage.getItem(QK)||"[]")}catch(e){return[]}};
const qset=l=>{try{localStorage.setItem(QK,JSON.stringify(l))}catch(e){}};
const isNet=x=>x instanceof TypeError||navigator.onLine===false;
let flushing=false;
async function flushQ(){
 if(flushing||navigator.onLine===false)return;const l=qget();if(!l.length)return;flushing=true;const keep=[];
 for(const it of l){
  try{await api("v7_finish",it.body);toast("Trip #"+it.body.id+" bill sent.")}
  catch(x){if(isNet(x))keep.push(it);else toast("Trip #"+it.body.id+" sheet was not accepted: "+x.message)}
 }
 qset(keep);flushing=false;if(keep.length<l.length&&typeof go==="function")go();
}
addEventListener("online",flushQ);setInterval(flushQ,60000);setTimeout(flushQ,3000);
window.sheetGo=async(id,preview)=>{
 const e=q("#s_err"),p=q("#s_prev");e.textContent="";
 try{const r=await api("v7_finish",sheetBody(id,preview));
  const html=`<b>${preview?"Preview":"Final bill"}: ${inr(r.total)}</b> <span class="mut">(${money(r.total,r.estimate)})</span>${lines(r.lines)}${(r.ignored||[]).map(x=>`<p class="mut" style="margin:2px 0">ℹ ${esc(x)}</p>`).join("")}<p style="margin:4px 0">${r.km?`Real distance: <b>${r.km} km</b>. `:""}${r.due>0?`Balance to collect: <b>${inr(r.due)}</b>.`:r.refund_due>0?`Refund due to customer: <b>${inr(r.refund_due)}</b>.`:"Fully paid."}</p>`;
  if(preview){p.hidden=false;p.innerHTML=html;return}
  p.hidden=false;p.innerHTML=html+`<p class="ok" style="margin:6px 0">Saved. The customer can now see this bill.</p>`;toast("Final bill saved.");go()
 }catch(x){
  if(!preview&&isNet(x)){const body=sheetBody(id,false),l=qget().filter(i=>i.body.id!==id);l.push({body,at:Date.now()});qset(l);
   p.hidden=false;p.innerHTML=`<p class="ok" style="margin:0"><b>No internet. Saved on this phone.</b><br>It will be sent by itself when the internet is back. You can close this screen.</p>`;toast("Saved on this phone.");return}
  e.textContent=isNet(x)?"No internet. You can still preview after the internet is back.":x.message}
};
window.openSheet=async(id,drv)=>{
 let b,pol;
 try{
  if(drv){let l;try{l=await api("v7_driver_trips")}catch(x){if(!isNet(x))throw x;try{l=JSON.parse(localStorage.getItem("v7_dt")||"[]")}catch(e){l=[]}}b=l.find(x=>x.id==id);pol=b;}
  else{b=(await api("v7_billing_list")).find(x=>x.id==id);pol=await api("v7_policy_get");}
  if(!b)return toast("Trip not found.");
  dlg(sheetHtml(b,pol,drv))
 }catch(x){toast(x.message)}
};

/* ----- driver: start with PIN and odometer, finish with the trip sheet ----- */
V.sheet=async()=>{
 flushQ();const pend=qget().length,pb=pend?`<div class="card" style="border-color:#F5B731"><b>${pend} trip sheet(s) waiting to send.</b> <span class="mut">They will go automatically when the internet is back.</span></div>`:"";
 let l;try{l=await api("v7_driver_trips")}catch(x){if(isNet(x))return pb+'<p class="mut">No internet. Your saved sheets will be sent when it is back.</p>';throw x}
 try{localStorage.setItem("v7_dt",JSON.stringify(l))}catch(e){}
 if(!l.length)return pb+'<p class="mut">No trips assigned right now.</p>';
 return pb+l.map(b=>`<div class="card"><div class="row"><b>#${b.id} · ${esc(SV[b.service]||b.service)}</b>${tag(b.status)}</div>
  <div>${esc(b.from_city||"")}${b.to_city?" → "+esc(b.to_city):""}${b.own_car?`<br><small class="mut">Customer's car: ${esc(b.own_car)}</small>`:""}</div>
  <div class="mut">${esc(b.trip_date)}${b.end_date&&b.end_date!==b.trip_date?" to "+esc(b.end_date):""} · ${esc(b.pickup_time||"")} · ${esc(b.vehicle)}${b.plate?" · "+esc(b.plate):""}</div>
  <div class="mut">Customer: ${esc(b.customer)} · <a href="tel:${esc(b.cphone)}">${esc(b.cphone)}</a></div>
  <div class="mut">Estimate ${inr(b.est_amount||b.amount)}${b.est_km?" for about "+b.est_km+" km (customer's idea only)":""}${b.odo_start?" · started at "+b.odo_start+" km":""}</div>
  ${b.bill_status==="final"&&b.bill?`<div class="card" style="margin:8px 0"><b>Bill: ${inr(b.amount)}</b>${lines(b.bill.lines)}${b.pay_status!=="verified"?`<p style="margin:4px 0">Balance to collect: <b>${inr(Math.max(0,b.amount-b.paid_amt))}</b>. Use <i>My trips</i> to collect cash, then end the trip.</p>`:'<p class="ok" style="margin:4px 0">Paid. You can end the trip in <i>My trips</i>.</p>'}</div>`:""}
  <div class="row" style="margin-top:8px">${b.status==="confirmed"?`<button class="cta" onclick="startTrip(${b.id})">Start trip (PIN + odometer)</button>`:`<button class="cta" onclick="openSheet(${b.id},true)">${b.bill_status==="final"?"Change bill":"Finish & make bill"}</button>`}</div></div>`).join("")
};
window.startTrip=id=>{
 dlg(`<form onsubmit="return false" novalidate><h3 style="margin:0 0 8px">Start trip #${id}</h3><label><span>Trip PIN from the customer</span><input id="st_pin" inputmode="numeric" maxlength="4" autocomplete="off"></label><label><span>Odometer now (km)</span><input id="st_odo" type="number" inputmode="numeric" min="0" placeholder="as shown on the dashboard"></label>${photoRow(id,"odo_start","Photo of the odometer now")}<p class="mut">The photo protects you and the customer. Without a reading, the bill needs the distance typed at the end.</p><div class="err" id="st_err" role="alert"></div><div class="row"><button type="button" class="ghost" onclick="v7close()">Cancel</button><button class="cta" onclick="startGo(${id})">Start</button></div></form>`);
};
window.startGo=async id=>{try{await api("v7_d_start",{id,pin:q("#st_pin").value,odo:num(q("#st_odo").value)});closeDlg();toast("Trip started.");go()}catch(e){q("#st_err").textContent=e.message}};

/* ----- owner and manager: final bills ----- */
V.finalbills=async()=>{
 const l=await api("v7_billing_list");
 const row=b=>{
  const st=b.bill_status==="final";
  const wa=b.cphone?"1":"";
  return `<div class="card"><div class="row"><b>#${b.id} · ${esc(SV[b.service]||b.service)}</b><span>${tag(b.status)} ${st?'<span class="tag ok">final bill</span>':'<span class="tag">estimate</span>'}</span></div>
  <div>${esc(b.customer)} · <a href="tel:${esc(b.cphone)}">${esc(b.cphone)}</a> · ${esc(b.vehicle)}${b.driver?" · driver "+esc(b.driver):""}</div>
  <div class="mut">${esc(b.from_city||"")}${b.to_city?" → "+esc(b.to_city):""} · ${esc(b.trip_date)}${b.end_date&&b.end_date!==b.trip_date?" to "+esc(b.end_date):""}</div>
  <div style="margin:6px 0">Estimate <b>${inr(b.est_amount||b.amount)}</b>${b.est_km?` <span class="mut">(idea: ${b.est_km} km)</span>`:""}${st?` → Final <b>${inr(b.amount)}</b> <span class="mut">(${money(b.amount,b.est_amount||b.amount)}${b.act_km!=null?" · real "+b.act_km+" km":""})</span>`:""}</div>
  ${st&&b.bill?lines(b.bill.lines):""}
  <div class="row" style="margin-top:6px"><button class="cta" onclick="openSheet(${b.id},false)">${st?"Change final bill":"Make final bill"}</button>${wa?`<button class="ghost" onclick="sendBill(${b.id},'${esc(b.cphone)}')">Send bill on WhatsApp</button>`:""}<button class="ghost" onclick="billLog(${b.id})">History</button><button class="ghost" onclick="billPhotos(${b.id})">Photos</button></div></div>`};
 return `<p class="mut">Make the final bill when the trip ends. The customer's estimate is replaced by the real kilometres, nights and extras. Only the extras you switched on in <b>Extra charges</b> can be added.</p>`+(l.length?l.map(row).join(""):'<p class="mut">No running or recently finished trips.</p>')
};

window.sendBill=async(id,ph)=>{try{const r=await api("v7_bill_link",{id}),u=new URL("../bill.html?k="+r.token,location.href).href;window.open("https://wa.me/91"+ph+"?text="+encodeURIComponent("Your trip #"+id+" bill (you can save it as PDF): "+u),"_blank","noopener")}catch(e){toast(e.message)}};
window.billLog=async id=>{try{const l=await api("v7_bill_log",{id});dlg(`<h3 style="margin:0 0 8px">Bill history, trip #${id}</h3><p class="mut" style="margin:0 0 8px">Every change is recorded with who made it. It cannot be edited.</p>${l.length?`<table class="tbl">${l.map(x=>`<tr><td>${esc(String(x.created_at).slice(0,16))}<br><small class="mut">${esc(x.name||"")} (${esc(x.role)})</small></td><td>${({final_bill:"Final bill made",bill_changed:"Bill changed",photo:"Photo added",cost:"Cost noted"})[x.action]||esc(x.action)}${x.new_total!=null?`<br><small>${x.old_total!=null?R(x.old_total)+" → ":""}${R(x.new_total)}</small>`:""}</td></tr>`).join("")}</table>`:'<p class="mut">No changes yet.</p>'}<div class="row" style="margin-top:10px"><button class="ghost" onclick="v7close()">Close</button></div>`)}catch(e){toast(e.message)}};
window.billPhotos=async id=>{try{const l=await api("v7_photo_list",{id});const K={odo_start:"Odometer start",odo_end:"Odometer end",toll:"Toll receipt",parking:"Parking receipt",other:"Other"};dlg(`<h3 style="margin:0 0 8px">Photos, trip #${id}</h3>${l.length?`<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:8px">${l.map(p=>`<figure style="margin:0"><a href="../api.php?a=v7_photo_get&id=${p.id}" target="_blank" rel="noopener"><img alt="${esc(K[p.kind]||p.kind)}" loading="lazy" src="../api.php?a=v7_photo_get&id=${p.id}" style="width:100%;border-radius:10px"></a><figcaption class="mut" style="font-size:12px">${K[p.kind]||esc(p.kind)}</figcaption></figure>`).join("")}</div>`:'<p class="mut">No photos yet.</p>'}<div class="row" style="margin-top:10px"><button class="ghost" onclick="v7close()">Close</button></div>`)}catch(e){toast(e.message)}};

/* ----- admin: is WhatsApp (and the other paid-hosting features) set up? ----- */
V.wa=async()=>{
 const s=await api("v7_wa_status"),row=(ok,l,h)=>`<tr><td>${ok?"✅":"⬜"}</td><td><b>${l}</b><br><small class="mut">${h}</small></td></tr>`;
 return `<p class="mut">What is switched on in <code>config.php</code>. Keys are never shown here, only whether they exist.</p><table class="tbl">${[
  row(s.token,"WA_TOKEN","The WhatsApp Cloud API access token"),row(s.phone_id,"WA_PHONE_ID","The phone number ID from Meta"),row(s.otp_template,"WA_TEMPLATE","Login code message (authentication template)"),row(s.update_template,"WA_TPL_UPDATE","Updates message (utility template with one variable)"),
  row(s.cron_key,"CRON_KEY","For reminders; call api.php?a=v7_cron&key=... every 15 minutes"),row(s.curl,"PHP cURL","Needed to send WhatsApp messages"),row(s.messages,"MSG_ENABLED","Private messages"),row(s.live_wait>0,"LIVE_WAIT","Live messages ("+s.live_wait+" seconds)"),row(s.video,"VIDEO_ENABLED","Video posts")].join("")}</table>
 <div class="card"><b>Send a test message</b><div class="form"><div><label>Mobile number (10 digits)</label><input id="wt_p" inputmode="tel" maxlength="18"></div><div><button class="cta" onclick="waTest()">Send test</button></div></div><div id="wt_r" class="mut" role="status"></div></div>
 <h3>Last 8 attempts</h3>`+tbl(["When","To","What","Result"],s.recent.map(x=>[esc(String(x.created_at).slice(5,16)),esc(String(x.phone).replace(/(\d{2})\d{6}(\d{2})/,"$1XXXXXX$2")),esc(x.event),+x.ok?"✅ sent":"❌ "+esc(x.info||"")]))};
window.waTest=async()=>{const r=q("#wt_r");r.textContent="Sending…";try{const d=await api("v7_wa_test",{phone:q("#wt_p").value});r.textContent=d.sent?"✅ Sent. Check the phone.":"❌ Not sent: "+d.info}catch(e){r.textContent=e.message}};

/* ----- trip profit ----- */
V.pnl=async()=>{
 const d=await api("v7_pnl");const t=d.total;
 return `<p class="mut">Completed trips of the last 60 days. Revenue is the bill minus the platform fee. Add what you paid the driver and the trip's costs (fuel, repair...) to see your real profit.</p>
 <div class="cmp" style="display:flex;gap:10px;flex-wrap:wrap;margin:8px 0">${[["Revenue",t.revenue],["Driver pay",t.driver],["Trip costs",t.cost],["Profit",t.net]].map(x=>`<div class="card" style="flex:1;min-width:110px;margin:0"><small class="mut">${x[0]}</small><div style="font-size:20px;font-weight:700;${x[0]==="Profit"&&x[1]<0?"color:#9B2C20":""}">${R(x[1])}</div></div>`).join("")}</div>`+
 tbl(["Trip","Vehicle","Revenue","Driver","Costs","Profit",""],d.trips.map(x=>[`#${x.id}<br><small class="mut">${esc(x.trip_date)}</small>`,esc(x.vehicle)+`<br><small class="mut">${esc(x.customer)}</small>`,inr(x.revenue),inr(x.driver_pay),inr(x.cost),`<b style="${x.net<0?"color:#9B2C20":""}">${R(x.net)}</b>`,`<button class="ghost" onclick="tripCost(${x.id},${x.driver_pay})">Add</button>`]))
};
window.tripCost=(id,dp)=>dlg(`<form onsubmit="return false" novalidate><h3 style="margin:0 0 8px">Costs of trip #${id}</h3>
 <label><span>Paid to the driver (₹)</span><input id="tc_dp" type="number" min="0" value="${dp||""}"></label>
 <label><span>Add a cost (₹)</span><input id="tc_a" type="number" min="0" placeholder="0"></label>
 <label><span>What was it?</span><select id="tc_c" style="width:100%"><option value="fuel">Fuel</option><option value="toll">Toll</option><option value="parking">Parking</option><option value="repair">Repair</option><option value="other">Other</option></select></label>
 <label><span>Note (optional)</span><input id="tc_n" maxlength="160"></label><div class="err" id="tc_e" role="alert"></div>
 <div class="row"><button type="button" class="ghost" onclick="v7close()">Cancel</button><button type="button" class="cta" onclick="tripCostGo(${id})">Save</button></div></form>`);
window.tripCostGo=async id=>{try{await api("v7_trip_cost",{id,driver_pay:q("#tc_dp").value,amount:num(q("#tc_a").value),category:q("#tc_c").value,note:q("#tc_n").value});closeDlg();toast("Saved.");go()}catch(e){q("#tc_e").textContent=e.message}};

/* ----- customer khata ----- */
V.khata=async()=>{
 const l=await api("v7_khata_list");
 return `<p class="mut">For regular customers who pay later. Credit given increases what they owe. Payment received reduces it. The customer can see their own balance in their app.</p>
 <div class="card"><b>Add an entry</b><div class="form">
 <div><label>Customer mobile (10 digits)</label><input id="kh_p" inputmode="tel" maxlength="18"></div>
 <div><label>Name (only for a new customer)</label><input id="kh_n" maxlength="60"></div>
 <div><label>Type</label><select id="kh_k" style="width:100%"><option value="credit">Credit given (they owe more)</option><option value="payment">Payment received</option></select></div>
 <div><label>Amount (₹)</label><input id="kh_a" type="number" min="1" inputmode="numeric"></div>
 <div><label>Note (optional)</label><input id="kh_o" maxlength="100"></div>
 <div><button class="cta" onclick="khataAdd()">Save entry</button></div></div><div class="err" id="kh_e" role="alert"></div></div>`+
 tbl(["Customer","Balance",""],l.map(x=>[esc(x.name)+`<br><small class="mut">${esc(x.phone)}</small>`,`<b style="${x.bal>0?"color:#9B2C20":""}">${x.bal>0?"owes "+inr(x.bal):"advance "+inr(-x.bal)}</b>`,`<button class="ghost" onclick="khataDetail(${x.customer_id})">History</button>`]))
};
window.khataAdd=async()=>{try{const r=await api("v7_khata_add",{phone:q("#kh_p").value,name:q("#kh_n").value,kind:q("#kh_k").value,amount:num(q("#kh_a").value),note:q("#kh_o").value});toast("Saved. Balance: "+(r.balance>0?"owes "+inr(r.balance):r.balance<0?"advance "+inr(-r.balance):"clear"));go()}catch(e){q("#kh_e").textContent=e.message}};
window.khataDetail=async id=>{const l=await api("v7_khata_detail",{customer_id:id});dlg(`<h3 style="margin:0 0 8px">Khata history</h3><table class="tbl">${l.map(x=>`<tr><td>${esc(String(x.created_at).slice(0,10))}<br><small class="mut">${esc(x.note||"")}</small></td><td style="text-align:right;color:${x.kind==="credit"?"#9B2C20":"#17623A"}">${x.kind==="credit"?"+":"−"}${inr(x.amount)}<br><small class="mut">${x.kind==="credit"?"credit":"payment"}</small></td></tr>`).join("")}</table><div class="row" style="margin-top:10px"><button class="ghost" onclick="v7close()">Close</button></div>`)};

/* ----- coupons ----- */
V.coupons=async()=>{
 const l=await api("v7_coupons"),O=U.role==="owner";
 return `<p class="mut">A coupon takes money off the fare only (not toll or parking). The discount comes out of your earnings, so set it carefully. Customers type the code when booking.</p>`+(O?`<div class="card"><b>New coupon</b><div class="form">
 <div><label>Code (letters and numbers)</label><input id="cp_c" maxlength="20" style="text-transform:uppercase" placeholder="DIWALI10"></div>
 <div><label>Type</label><select id="cp_k" style="width:100%"><option value="pct">Percent off</option><option value="flat">Flat ₹ off</option></select></div>
 <div><label>Value (% up to 50, or ₹)</label><input id="cp_v" type="number" min="1"></div>
 <div><label>Maximum discount in ₹ (for percent, 0 = no limit)</label><input id="cp_m" type="number" min="0" value="0"></div>
 <div><label>Minimum fare in ₹ (0 = none)</label><input id="cp_n" type="number" min="0" value="0"></div>
 <div><label>Last date (optional)</label><input id="cp_d" type="date"></div>
 <div><label>Total uses allowed (0 = unlimited)</label><input id="cp_u" type="number" min="0" value="0"></div>
 <div><button class="cta" onclick="couponSave()">Save coupon</button></div></div><div class="err" id="cp_e" role="alert"></div></div>`:"")+
 tbl(["Code","Discount","Rules","Used","",...(O?[""]:[])].slice(0,O?6:5),l.map(x=>[`<b>${esc(x.code)}</b>`,x.kind==="pct"?x.val+"%":inr(x.val),[+x.max_off?"max "+inr(x.max_off):"",+x.min_total?"min fare "+inr(x.min_total):"",x.valid_to?"till "+esc(x.valid_to):""].filter(Boolean).join(" · ")||"-",x.used+(+x.uses_max?" / "+x.uses_max:""),+x.active?'<span class="tag ok">on</span>':'<span class="tag">off</span>',...(O&&+x.active?[`<button class="ghost" onclick="couponOff(${x.id})">Stop</button>`]:O?[""]:[])]))
};
window.couponSave=async()=>{try{await api("v7_coupon_save",{code:q("#cp_c").value,kind:q("#cp_k").value,val:num(q("#cp_v").value),max_off:num(q("#cp_m").value),min_total:num(q("#cp_n").value),valid_to:q("#cp_d").value,uses_max:num(q("#cp_u").value)});toast("Coupon saved.");go()}catch(e){q("#cp_e").textContent=e.message}};
window.couponOff=async id=>{try{await api("v7_coupon_off",{id});toast("Coupon stopped.");go()}catch(e){toast(e.message)}};

/* ----- owner: which extras this agency bills ----- */
V.charges=async()=>{
 if(U.role!=="owner")return '<p class="mut">Only the owner can change these.</p>';
 const p=await api("v7_policy_get");
 const sw=(id,l,h,on)=>`<div class="card v7sw"><input id="${id}" type="checkbox" ${+on?"checked":""}><label for="${id}"><b>${l}</b><br><span class="mut">${h}</span></label></div>`;
 return `<h3 style="margin-top:0">Extra charges you bill</h3><p class="mut">Switch each one on or off. Customers see these rules on your booking page before they book. A switched-off charge can never be added to a bill, even by mistake.</p>
 ${sw("c_toll","Toll charges","ON: toll is added to the final bill as per receipts (for vehicles not marked toll-included). OFF: toll is included in your fare and you pay it.",p.b_toll)}
 ${sw("c_park","Parking charges","ON: parking is added as per receipts. OFF: you do not bill parking.",p.b_parking)}
 ${sw("c_halt","Night halt charges","ON: nights away are billed using each vehicle's 'night halt' amount (set in Services & rates).",p.b_halt)}
 ${sw("c_night","Night driving allowance (10 PM to 6 AM)","ON: the vehicle's night allowance is added for trips that run at night.",p.f_night)}
 ${sw("c_wait","Waiting charges","ON: waiting time is billed per hour at the rate below.",p.b_wait)}
 <div class="form"><div><label>Waiting rate (₹ per hour)</label><input id="c_wph" type="number" min="0" value="${+p.wait_per_hr||0}"></div></div>
 ${sw("c_photo","Require odometer photos","ON: the driver must take a photo of the odometer before starting and when finishing. Protects you in a bill dispute.",p.req_photo)}
 ${sw("c_gst","Add GST to the bill","Leave this OFF if you are below the GST limit or do not charge GST. It is your choice. ON: GST is added on the fare (not on toll or parking receipts).",p.bill_gst)}
 <div class="form"><div><label>GST percentage</label><input id="c_gstp" type="number" min="1" max="28" value="${+p.bill_gst_pct||5}"></div><div><label>Your GSTIN (15 characters, needed if GST is ON)</label><input id="c_gstin" maxlength="15" value="${esc(p.gstin||"")}" style="text-transform:uppercase"></div></div>
 ${sw("c_oth","Other charges (with a written reason)","ON: staff can add one extra charge, for example a permit or state entry fee, with a reason that the customer sees.",p.b_other)}
 <div class="form"><div><label>Toll note shown to customers (optional)</label><input id="c_note" maxlength="100" value="${esc(p.toll_note||"")}" placeholder="e.g. Toll is paid by the customer as per receipt"></div>
 <div><label>WhatsApp number for bookings (10 digits)</label><input id="c_wa" inputmode="tel" maxlength="18" value="${esc(p.wa_phone||"")}"></div></div>
 <button class="cta" onclick="saveCharges()">Save</button>`;
};
window.saveCharges=()=>{const c=i=>q("#"+i).checked?1:0;act("v7_policy_set",{b_toll:c("c_toll"),b_parking:c("c_park"),b_halt:c("c_halt"),f_night:c("c_night"),b_wait:c("c_wait"),b_other:c("c_oth"),req_photo:c("c_photo"),bill_gst:c("c_gst"),bill_gst_pct:num(q("#c_gstp").value),gstin:q("#c_gstin").value,wait_per_hr:num(q("#c_wph").value),toll_note:q("#c_note").value,wa_phone:q("#c_wa").value},"Charges saved.")};

/* ----- owner: services and rates ----- */
const FIELDS=[
 ["rate","Rate (₹)",{cab:"per km",bus:"per km",bike_ride:"per km",self_drive:"per day",bike_rent:"per day",driver_hire:"per day"}],
 ["rate_hour","Hourly rate (₹, optional)",{self_drive:"per hour",bike_rent:"per hour",driver_hire:"extra hour"}],
 ["min_km","Minimum km",{cab:"per day on round trips",bus:"per day on round trips",bike_ride:"minimum fare distance"}],
 ["free_km_day","Free km per day",{self_drive:"",bike_rent:""}],
 ["extra_km_rate","Extra km (₹ per km)",{self_drive:"",bike_rent:""}],
 ["driver_allow","Driver allowance (₹ per day)",{cab:"round trips",bus:"round trips",driver_hire:"food, multi-day"}],
 ["halt_charge","Night halt (₹ per night)",{cab:"",bus:"",driver_hire:""}],
 ["night_allow","Night driving allowance (₹)",{cab:"",bus:"",bike_ride:"",driver_hire:""}],
 ["deposit","Refundable deposit (₹)",{self_drive:"",bike_rent:""}]
];
const fid=k=>"vx_"+k;
V.rates=async()=>{
 const [l,pol]=await Promise.all([api("v7_vehicles_mine"),api("v7_policy_get")]),O=U.role==="owner";
 const form=O?`<div class="card"><b id="vx_title">Add a service</b> <span class="mut">Admin approves it before customers can see it.</span>
 <div class="form"><input type="hidden" id="vx_id" value="">
 <div><label>Service</label><select id="vx_service" onchange="svChange()" style="width:100%">${Object.entries(SV).filter(([k])=>k!=="bike_ride").map(([k,t])=>`<option value="${k}">${t}</option>`).join("")}</select></div>
 <div><label id="vx_nl">Vehicle name and model</label><input id="vx_name"></div>
 <div class="vx" data-s="cab,self_drive,bike_rent,bike_ride,bus"><label>Plate number</label><input id="vx_plate"></div>
 <div class="vx" data-s="cab,self_drive,bus"><label>Seats</label><input id="vx_seats" type="number" min="1" value="4"></div>
 <div><label>City</label><input id="vx_city" value="Bhopal"></div>
 ${FIELDS.map(f=>`<div class="vx" data-s="${Object.keys(f[2]).join(",")}"><label>${f[1]} <small class="mut" data-hint="${f[0]}"></small></label><input id="${fid(f[0])}" type="number" min="0" step="any"></div>`).join("")}
 <div class="vx" data-s="cab,self_drive,bike_rent,bike_ride,bus"><label>Fuel</label><select id="vx_fuel" style="width:100%"><option value="petrol">Petrol</option><option value="diesel">Diesel</option><option value="cng">CNG</option><option value="electric">Electric</option></select></div>
 <div class="vx" data-s="cab,self_drive,bike_rent,bike_ride,bus"><label>Gear</label><select id="vx_gear" style="width:100%"><option value="manual">Manual</option><option value="automatic">Automatic</option></select></div>
 <div class="vx" data-s="cab,self_drive,bus"><label>AC</label><select id="vx_ac" style="width:100%"><option value="1">AC</option><option value="0">Non-AC</option></select></div>
 <div class="vx" data-s="cab,self_drive,bike_rent,bike_ride,driver_hire,bus"><label>Model year / driver experience year</label><input id="vx_year" type="number" min="1995" max="2100"></div>
 <div class="vx" data-s="cab,self_drive,bus"><label>Luggage bags</label><input id="vx_bags" type="number" min="0" value="2"></div>
 <div class="vx" data-s="cab,bike_ride,bus"><label>Toll</label><select id="vx_toll" style="width:100%"><option value="0">Extra, as per receipts (if you switched toll on)</option><option value="1">Included in my fare</option></select></div>
 <div class="vx" data-s="cab,self_drive,bike_rent,bike_ride,bus"><label>Insurance expiry</label><input id="vx_ins" type="date"></div>
 <div><button class="cta" onclick="saveService()">Save for approval</button> <button class="ghost" onclick="V7.reset()">Clear</button></div></div>
 <div class="err" id="vx_err" role="alert"></div></div>`:"";
 const hint=`<p class="mut">Toll, parking and other extras follow your <b>Extra charges</b> settings: toll ${+pol.b_toll?"ON":"OFF"}, parking ${+pol.b_parking?"ON":"OFF"}.</p>`;
 window.V7={rows:l,reset(){["id","name","plate","city","year","ins"].forEach(k=>{const e=q("#vx_"+k);if(e)e.value=k==="city"?"Bhopal":""});FIELDS.forEach(f=>q("#"+fid(f[0])).value="");q("#vx_title").textContent="Add a service";svChange()},
  edit(id){const v=this.rows.find(x=>x.id==id);if(!v)return;q("#vx_id").value=v.id;q("#vx_service").value=v.service;q("#vx_name").value=v.name;q("#vx_plate").value=v.plate||"";q("#vx_seats").value=v.seats||4;q("#vx_city").value=v.city||"";
   FIELDS.forEach(f=>q("#"+fid(f[0])).value=v[f[0]]==null?"":v[f[0]]);q("#vx_fuel").value=v.fuel||"petrol";q("#vx_gear").value=v.gear||"manual";q("#vx_ac").value=v.ac;q("#vx_year").value=v.model_year||"";q("#vx_bags").value=v.bags||0;q("#vx_toll").value=v.toll_incl;q("#vx_ins").value=v.ins_expiry||"";
   q("#vx_title").textContent="Edit #"+v.id+" (it goes back for approval only if admin asks)";svChange();scrollTo({top:0,behavior:"smooth"})}};
 setTimeout(svChange,0);
 const unit=v=>({cab:"km",bus:"km",bike_ride:"km"}[v.service]||"day");
 return hint+form+tbl(["Service","Name","Rate","Extras","Status",...(O?[""]:[])],l.map(v=>[esc(SV[v.service]||v.service),esc(v.name)+(v.plate?`<br><small class="mut">${esc(v.plate)}</small>`:""),inr(v.rate)+"/"+unit(v)+(+v.rate_hour?`<br><small class="mut">${inr(v.rate_hour)}/hr</small>`:""),
  [+v.min_km?"min "+v.min_km+" km":"",+v.free_km_day?v.free_km_day+" free km/day":"",+v.driver_allow?"driver "+inr(v.driver_allow):"",+v.halt_charge?"halt "+inr(v.halt_charge):"",+v.night_allow?"night "+inr(v.night_allow):"",+v.deposit?"deposit "+inr(v.deposit):"",+v.toll_incl?"toll incl.":""].filter(Boolean).join(" · ")||"-",tag(v.status),...(O?[`<button class="ghost" onclick="V7.edit(${v.id})">Edit</button>`]:[])]))
};
window.svChange=()=>{
 const s=q("#vx_service");if(!s)return;const v=s.value;
 document.querySelectorAll(".vx").forEach(e=>e.style.display=e.dataset.s.split(",").includes(v)?"":"none");
 q("#vx_nl").textContent=v==="driver_hire"?"Driver name (shown to customers)":"Vehicle name and model";
 FIELDS.forEach(f=>{const h=document.querySelector('[data-hint="'+f[0]+'"]');if(h)h.textContent=f[2][v]?"("+f[2][v]+")":""});
};
window.saveService=async()=>{
 const g=i=>q("#"+i).value,e=q("#vx_err");e.textContent="";
 const b={id:+g("vx_id")||undefined,service:g("vx_service"),name:g("vx_name"),plate:g("vx_plate"),seats:+g("vx_seats"),city:g("vx_city"),fuel:g("vx_fuel"),gear:g("vx_gear"),ac:+g("vx_ac"),model_year:+g("vx_year")||0,bags:+g("vx_bags")||0,toll_incl:+g("vx_toll"),ins_expiry:g("vx_ins")};
 FIELDS.forEach(f=>b[f[0]]=+g(fid(f[0]))||0);
 try{await api(b.id?"v7_vehicle_update":"v7_vehicle_add",b);toast("Saved.");go()}catch(x){e.textContent=x.message}
};

/* ----- share page and QR poster ----- */
V.poster=async()=>{
 const d=await api("agency_link"),u=location.origin+location.pathname.replace(/crm\/?(index\.html)?$/,"")+"?a="+d.slug;
 window.V7P={u,brand:d.brand};
 return `<div class="card"><b>Your booking page</b><p class="mut" style="margin:4px 0">Share this link with your own travellers. They see only your vehicles and your rules. They book you directly.</p>
 <input readonly value="${esc(u)}" onclick="this.select()" style="width:100%">
 <div class="row" style="margin-top:8px"><button class="cta" onclick="navigator.clipboard&&navigator.clipboard.writeText(V7P.u).then(()=>toast('Link copied.'))">Copy link</button>
 <a class="ghost" target="_blank" rel="noopener" style="text-decoration:none;padding:9px 14px;border:1px solid var(--line);border-radius:9px" href="https://wa.me/?text=${encodeURIComponent("Book your ride directly with "+d.brand+": "+u)}">Share on WhatsApp</a>
 <button class="ghost" onclick="printPoster()">Print QR poster</button></div></div>
 <div class="card" style="text-align:center"><div id="qrbox" style="display:inline-block;padding:10px;background:#fff"></div><p class="mut">Scan to book ${esc(d.brand)}</p></div>
 <p class="mut">Tip: put the printed QR in your vehicles, at your office desk and on your visiting card.</p>`+qrLoader();
};
function qrLoader(){
 setTimeout(()=>{const draw=()=>{const b=q("#qrbox");if(b&&window.QRCode){b.innerHTML="";new QRCode(b,{text:V7P.u,width:200,height:200})}};
  if(window.QRCode)draw();else{const s=document.createElement("script");s.src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js";s.onload=draw;document.head.appendChild(s)}},50);
 return "";
}
window.printPoster=()=>{
 const b=q("#qrbox"),img=b&&(b.querySelector("canvas")||b.querySelector("img"));if(!img)return toast("QR is still loading. Try again.");
 const src=img.tagName==="CANVAS"?img.toDataURL():img.src,w=open("","_blank");if(!w)return toast("Allow pop-ups to print.");
 w.document.write(`<title>${esc(V7P.brand)} QR</title><body style="font-family:sans-serif;text-align:center;padding:40px"><h1 style="font-size:40px;margin:0">${esc(V7P.brand)}</h1><p style="font-size:22px">Book your ride directly with us</p><img src="${src}" style="width:340px;height:340px"><p style="font-size:20px">Scan with your phone camera</p><p style="color:#555">Cab · Self-drive · Bike rental · Bike ride · Driver for your own car</p><script>onload=()=>print()<\/script>`);w.document.close();
};
})();
