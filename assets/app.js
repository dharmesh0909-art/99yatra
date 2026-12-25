/* 99yatra customer site v7.
   Agency page (?a=slug), platform home, booking sheet with live estimate, my trips with final bill.
   Rule: the distance a customer types is only an idea. The final bill comes after the trip. */
(()=>{
"use strict";
const $=s=>document.querySelector(s);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const inr=n=>(n<0?"−":"")+"₹"+Math.abs(Math.round(+n||0)).toLocaleString("en-IN");
const pad=n=>String(n).padStart(2,"0");
const ymd=d=>d.getFullYear()+"-"+pad(d.getMonth()+1)+"-"+pad(d.getDate());
const hm=d=>pad(d.getHours())+":"+pad(d.getMinutes());
const QS=new URLSearchParams(location.search);
const SLUG=(QS.get("a")||"").toLowerCase().replace(/[^a-z0-9-]/g,"");
const REF=QS.get("ref")||"";
let S={user:null,otp:false,ag:null,list:[],deps:[],sort:"best",svc:"all",lang:"en",loading:true,failed:false};
try{S.lang=localStorage.getItem("my_lang")||"en"}catch(e){}

/* ---------- Hindi ---------- */
const HI={"Login":"लॉगिन","My trips":"मेरी यात्राएँ","Events":"मेले और इवेंट","Tour packages":"टूर पैकेज","Stays":"ठहरने की जगह","Social":"सोशल","For agencies":"एजेंसी के लिए","Book directly":"सीधे बुक करें","Book now":"बुक करें","Request booking":"बुकिंग भेजें","Estimate":"अनुमान","Final bill":"फ़ाइनल बिल","Total":"कुल",
"Cab with driver":"ड्राइवर के साथ टैक्सी","Self-drive car":"सेल्फ़-ड्राइव कार","Bike or scooter rental":"बाइक / स्कूटर किराये पर","Two-wheeler (without driver)":"दोपहिया (बिना ड्राइवर)","Bike ride":"बाइक राइड","Driver for your car":"आपकी कार के लिए ड्राइवर","Bus":"बस",
"All":"सभी","From":"कहाँ से","To":"कहाँ तक","Date":"तारीख","Pickup time":"पिकअप समय","Approx. distance (km)":"अंदाज़ा दूरी (किमी)","Check distance on Google Maps":"Google Maps पर दूरी देखें",
"Only an idea. Your final bill is made after the trip from the real distance.":"यह सिर्फ़ अंदाज़ा है। फ़ाइनल बिल यात्रा के बाद असली दूरी से बनेगा।","Estimate only. Final amount after the trip.":"यह अनुमान है। फ़ाइनल रकम यात्रा के बाद।",
"Your car model or number":"आपकी कार का मॉडल या नंबर","Pickup address":"पिकअप का पता","Last day":"आख़िरी दिन","Nights away":"रात बाहर","Hours":"घंटे","By the day":"दिन के हिसाब से","By the hour":"घंटे के हिसाब से",
"Name":"नाम","Mobile number":"मोबाइल नंबर","Password":"पासवर्ड","Register":"रजिस्टर","Pay":"भुगतान","Cancel trip":"यात्रा रद्द करें","Share trip":"यात्रा शेयर करें","Yatra pass":"यात्रा पास","Call driver":"ड्राइवर को कॉल","Call agency":"एजेंसी को कॉल",
"Trip PIN":"ट्रिप पिन","Waiting for the agency":"एजेंसी की पुष्टि का इंतज़ार","Confirmed":"पक्की","On the trip":"यात्रा जारी","Completed":"पूरी हुई","Cancelled":"रद्द","Rate this trip":"यात्रा को रेटिंग दें","Question this bill":"इस बिल पर सवाल","Choose an agency":"एजेंसी चुनें",
"Toll":"टोल","Real distance":"असली दूरी","Idea you gave":"आपका अंदाज़ा","Emergency":"आपातकाल","Close":"बंद करें","Back":"वापस"};
const t=s=>S.lang==="hi"&&HI[s]?HI[s]:s;

/* ---------- services ---------- */
const SV={
 cab:{ic:"🚕",n:"Cab with driver",d:"One way or round trip, with a driver"},
 self_drive:{ic:"🚗",n:"Self-drive car",d:"Rent a car by the day or hour"},
 bike_rent:{ic:"🛵",n:"Two-wheeler (without driver)",d:"Bike or scooter on rent, you ride it · deposit set by the agency"},
 bike_ride:{ic:"🏍️",n:"Bike ride",d:"A rider takes you, door to door"},
 driver_hire:{ic:"🧑‍✈️",n:"Driver for your car",d:"Your car, our trusted driver"},
 bus:{ic:"🚌",n:"Bus",d:"Tourist buses for groups"}};
const KM_SV=["cab","bus","bike_ride"],RENT=["self_drive","bike_rent"];
const UNIT={cab:"km",bus:"km",bike_ride:"km",self_drive:"day",bike_rent:"day",driver_hire:"day"};

/* ---------- api ---------- */
async function api(a,body,qs){
 const u="api.php?a="+a+(qs?"&"+new URLSearchParams(qs):"");
 let r;try{r=await fetch(u,{method:body?"POST":"GET",headers:{"Content-Type":"application/json"},body:body?JSON.stringify(body):undefined})}catch(e){throw new Error("No internet connection. Please try again.")}
 let d;try{d=await r.json()}catch(e){throw new Error("Server error. Please try again in a moment.")}
 if(!r.ok)throw Object.assign(new Error(d.error||"Something went wrong."),{status:r.status});return d}
function toast(m){const e=$("#toast");e.textContent=m;e.style.display="block";clearTimeout(e._t);e._t=setTimeout(()=>e.style.display="none",3200)}

/* ---------- sheet (bottom sheet on phones) ---------- */
const sh=$("#sheet")||$("#modal");
function sheet(title,body,foot){
 sh.innerHTML=`<div class="in"><header><h2 id="shT">${title}</h2><button class="xb" aria-label="${t("Close")}" data-close>×</button></header><div class="body">${body}</div>${foot?`<div class="ft">${foot}</div>`:""}</div>`;
 if(!sh.open)sh.showModal();}
const closeSheet=()=>{if(sh.open)sh.close()};
if(sh)sh.addEventListener("click",e=>{if(e.target===sh||e.target.closest("[data-close]"))closeSheet()});

/* ---------- start ---------- */
async function init(){
 $("#lang").onclick=()=>{S.lang=S.lang==="hi"?"en":"hi";try{localStorage.setItem("my_lang",S.lang)}catch(e){}if(window.MYHI)MYHI.set("en");paintChrome();render();if(window.MYHI)MYHI.set(S.lang)};
 $("#authBtn").onclick=()=>S.user?logout():authSheet();
 addEventListener("hashchange",render);
 try{const i=await api("info");S.otp=!!i.otp}catch(e){}
 try{S.user=await api("me",null,{portal:"customer"})}catch(e){}
 paintChrome();if(window.MYHI)MYHI.set(S.lang);
 try{
  if(SLUG){S.ag=await api("v7_agency",null,{slug:SLUG});S.list=S.ag.vehicles;document.title=S.ag.brand+" – Book directly";}
  else S.list=await api("v7_catalog");
 }catch(e){S.failed=e.message}
 try{S.deps=await api("dep_public",null,SLUG?{agency:SLUG}:undefined)}catch(e){}
 S.loading=false;paintChrome();render();
 const v=+QS.get("v");if(v&&S.list.find(x=>+x.id===v))openBook(v);
}
function paintChrome(){
 const a=$("#authBtn");if(a)a.textContent=S.user?(S.lang==="hi"?"लॉग आउट":"Log out"):t("Login");
 const nt=$("#navTrips");if(nt){nt.hidden=!S.user;nt.textContent=t("My trips");}
 const np=$("#navPartner");if(np)np.textContent=t("For agencies");
 const lg=$("#lang");if(lg)lg.textContent=S.lang==="hi"?"English":"हिन्दी";
 document.documentElement.lang=S.lang;
 if(S.ag){const br=$("#brand")?.querySelector("b");if(br)br.textContent=S.ag.brand;const bs=$("#brandSub");if(bs)bs.textContent=S.ag.city||"Travel agency";const f=$("#footAg");if(f){f.hidden=false;f.innerHTML=`<b>${esc(S.ag.brand)}</b>${S.ag.city?" · "+esc(S.ag.city):""}${S.ag.phone?` · <a href="tel:${esc(S.ag.phone)}">${esc(S.ag.phone)}</a>`:""}`}}
}
async function logout(){try{await api("logout",{})}catch(e){}S.user=null;paintChrome();location.hash="";render();toast("Logged out.")}

/* ---------- views ---------- */
function render(){
 const m=$("#main");
 if(SLUG&&!S.ag&&!S.loading&&location.hash!=="#trips"){m.innerHTML=`<div class="wrap"><div class="empty" style="padding:60px 10px"><h1 style="font-size:24px;color:var(--ink)">${S.failed&&!/valid/i.test(S.failed)?"We could not load this page":"This booking link is not valid"}</h1><p>${S.failed&&!/valid/i.test(S.failed)?esc(S.failed):"Please check the link you received, or ask your travel agency to send it again."}</p><a class="btn pri" href="./">Browse all agencies</a> <button class="btn" onclick="location.reload()">Try again</button></div></div>`;return}
 if(location.hash==="#trips"){if(!S.user){m.innerHTML=`<div class="wrap"><div class="empty"><p>Please log in to see your trips.</p><button class="btn pri" id="lg">${t("Login")}</button></div></div>`;$("#lg").onclick=()=>authSheet(render);{const q=new URLSearchParams(location.search);if(q.get("back"))setTimeout(()=>authSheet(render,q.get("mode")==="register"?"register":"login"),300)}return}return tripsView()}
 m.innerHTML=S.ag?agencyView():homeView();bindHome();
}
function counts(){const c={};S.list.forEach(v=>c[v.service]=(c[v.service]||0)+1);return c}
function tilesHtml(){
 const c=counts(),keys=SLUG?Object.keys(SV).filter(k=>c[k]&&k!=="bike_ride"):["cab","self_drive","bike_rent","driver_hire"];
 if(SLUG&&!keys.length)return "";
 return `<div class="wrap"><div class="tiles" role="group" aria-label="Services"><button class="tile" aria-pressed="${S.svc==="all"}" data-svc="all"><span class="ic">✨</span><b>${t("All")}</b><small>${S.list.length}</small></button>${keys.map(k=>`<button class="tile" aria-pressed="${S.svc===k}" data-svc="${k}"><span class="ic">${SV[k].ic}</span><b>${t(SV[k].n)}</b><small>${esc(SV[k].d)}</small></button>`).join("")}</div></div>`;
}
function promiseHtml(){return `<div class="wrap"><div class="promise"><div><b>🧾 Honest billing</b>Your estimate comes first. The final bill is made after the trip from the real distance.</div><div><b>🤝 Book direct</b>You book the agency itself. You know who is driving, and you can call them.</div><div><b>🔒 Safety</b>4-digit trip PIN, live trip sharing, SOS and the agency helpline.</div></div></div>`}
function agencyView(){
 const a=S.ag,star=a.rating?`<span class="pill"><span class="star">★</span> ${a.rating} (${a.reviews})</span>`:"";
 const wa=a.whatsapp?`https://wa.me/91${esc(a.whatsapp)}?text=${encodeURIComponent("Hello "+a.brand+", I want to book a ride.")}`:"";
 return `<section class="hero"><div class="wrap"><span class="pill">${t("Book directly")} · ${esc(a.city||"")}</span><h1>${esc(a.brand)}</h1><p>${esc(a.tagline||"Your trusted local travel agency. Book your ride directly with us.")}</p>
 <div class="meta">${star}${a.packages?`<a style="color:#fff" href="classic.html?a=${esc(a.slug)}">Packages &amp; airport transfers</a>`:""}</div>
 <div class="cta"><a class="btn pri" href="#book">${t("Book now")}</a>${a.phone?`<a class="btn" href="tel:${esc(a.phone)}">📞 ${t("Call agency")}</a>`:""}${wa?`<a class="btn" target="_blank" rel="noopener" href="${wa}">💬 WhatsApp</a>`:""}<button class="btn" id="shareAg">Share</button></div></div></section>
 ${tilesHtml()}${promiseHtml()}
 <div class="wrap"><section class="s" id="book"><div class="rowh"><h2>${t("Book now")}</h2>${sortHtml()}</div><div class="grid" id="vlist">${vlist()}</div></section>
 ${seatsHtml()}<section class="s"><h2>Our rules, in simple words</h2><div class="card"><ul class="terms" style="color:var(--ink);font-size:15px">${a.policy.map(x=>`<li>${esc(x)}</li>`).join("")}${a.toll_note?`<li>${esc(a.toll_note)}</li>`:""}<li>Distance you type is only for the estimate. The final bill uses the real distance (odometer) after the trip.</li><li>Cancel free until ${a.cancel.hours} hours before the trip. After that, ${a.cancel.pct}% (up to ${inr(a.cancel.cap)}).</li>${a.helpline?`<li>Our control room: <a href="tel:${esc(a.helpline)}">${esc(a.helpline)}</a></li>`:""}</ul></div></section>
 ${howHtml()}</div>${stick()}`;
}
function homeView(){
 return `<section class="hero"><div class="wrap"><span class="pill">Madhya Pradesh</span><h1>Book your travel agency directly</h1><p>Cabs, self-drive cars, bike rentals, bike rides and drivers for your own car. Pick a trusted local agency, see an honest estimate, pay the real bill after the trip.</p><div class="cta"><a class="btn pri" href="#book">Find a ride</a><a class="btn" href="#agencies">Choose an agency</a></div></div></section>
 ${tilesHtml()}${promiseHtml()}
 <div class="wrap"><section class="s" id="book"><div class="rowh"><h2>Available now</h2>${sortHtml()}</div><div class="grid" id="vlist">${vlist()}</div></section>
 ${seatsHtml()}
 <section class="s" id="agencies"><h2>${t("Choose an agency")}</h2><p class="mut">Open an agency's own page to see everything it offers.</p><div class="search"><input id="agq" type="search" placeholder="Agency name or city" maxlength="40" aria-label="Search agencies"></div><div class="grid" id="agList"><div class="skel"></div><div class="skel"></div></div></section>
 ${howHtml()}</div>`;
}
function howHtml(){return `<section class="s"><h2>How it works</h2><div class="how"><div><b>Choose</b><br>Pick the service and tell us where and when.</div><div><b>See the estimate</b><br>Distance is only an idea. Nothing is charged now.</div><div><b>Take the trip</b><br>Share the 4-digit PIN with the driver to start.</div><div><b>Pay the real bill</b><br>After the trip you see the final bill with every line.</div></div></section>`}
function stick(){return `<div class="stick"><a class="btn pri" href="#book">${t("Book now")}</a>${S.ag&&S.ag.phone?`<a class="btn" href="tel:${esc(S.ag.phone)}">📞</a>`:""}</div>`}
function vlist(){
 if(S.loading)return '<div class="skel"></div><div class="skel"></div><div class="skel"></div>';
 if(S.failed)return `<div class="card">Could not load. ${esc(S.failed)} <button class="btn sm" onclick="location.reload()">Retry</button></div>`;
 let l=(S.svc==="all"?S.list.slice():S.list.filter(v=>v.service===S.svc)).filter(v=>v.service!=="bike_ride");
 if(S.sort==="price")l.sort((a,b)=>a.service===b.service?a.rate-b.rate:a.service.localeCompare(b.service));
 else l.sort((a,b)=>(+b.rating||0)-(+a.rating||0));
 return l.length?l.map(vcard).join(""):'<div class="empty">Nothing here yet. Try another service.</div>';
}
function priceTxt(v){return `<span class="price">${inr(v.rate)}<small>/${UNIT[v.service]||"km"}</small></span>${+v.rate_hour?` <small class="mut">· ${inr(v.rate_hour)}/${v.service==="driver_hire"?"extra hr":"hr"}</small>`:""}`}
function vcard(v){
 const m=SV[v.service]||SV.cab,ch=[];
 if(v.seats>0&&v.service!=="bike_rent"&&v.service!=="bike_ride")ch.push(v.seats+" seats");
 if(v.service==="cab"||v.service==="self_drive"||v.service==="bus")ch.push(+v.ac?"AC":"Non-AC");
 if(v.fuel)ch.push(v.fuel);if(v.gear&&v.service!=="driver_hire")ch.push(v.gear);if(v.model_year)ch.push(v.service==="driver_hire"?"since "+v.model_year:v.model_year);
 const x=[];
 if(+v.min_km&&KM_SV.includes(v.service)&&v.service!=="bike_ride")x.push("min "+v.min_km+" km/day on round trips");
 if(+v.free_km_day)x.push(v.free_km_day+" km/day free");
 if(+v.deposit)x.push(inr(v.deposit)+" refundable deposit");
 (v.terms||[]).slice(0,2).forEach(s=>x.push(s));
 return `<article class="card vc"><div class="top"><div class="ic" aria-hidden="true">${m.ic}</div><div style="min-width:0"><h3>${esc(v.name)}</h3><div class="ag">${S.ag?esc(t(m.n)):`<a href="?a=${esc(v.slug)}">${esc(v.agency)}</a> · ${esc(t(m.n))}`}${+v.rating?` · <span class="star">★</span> ${v.rating}`:""}${+v.verified?` · <span class="vbadge" title="Documents checked by 99yatra">✓ Verified</span>`:""}</div></div></div>
 <div>${priceTxt(v)}</div><div class="chips">${ch.map(c=>`<span class="chip">${esc(c)}</span>`).join("")}${x.map(c=>`<span class="chip w">${esc(c)}</span>`).join("")}</div>
 <div class="foot"><button class="btn pri" data-book="${v.id}">${t("Book now")}</button><button class="btn" data-link="${v.id}" aria-label="Copy link to this vehicle">🔗</button></div></article>`;
}
function sortHtml(){return `<label class="sortl"><span class="mut">Sort</span><select id="sort" aria-label="Sort vehicles"><option value="best" ${S.sort==="best"?"selected":""}>Best rated</option><option value="price" ${S.sort==="price"?"selected":""}>Price: low to high</option></select></label>`}
const dfmt=d=>{try{return new Date(d+"T00:00:00").toLocaleDateString("en-IN",{weekday:"short",day:"numeric",month:"short"})}catch(e){return d}};
function seatsHtml(){
 if(!S.deps.length)return "";
 return `<section class="s" id="seats"><h2>Shared seats on scheduled trips</h2><p class="mut">Not travelling alone? Book one or more seats on a trip the agency is already running, and pay only for your seats.</p><div class="grid">${S.deps.map(d=>`<article class="card vc"><div class="top"><div class="ic" aria-hidden="true">💺</div><div style="min-width:0"><h3>${esc(d.from_city)} → ${esc(d.to_city)}</h3><div class="ag">${S.ag?"":esc(d.agency)+" · "}${esc(dfmt(d.depart_date))} · ${esc(String(d.depart_time||"").slice(0,5))}</div></div></div><div><span class="price">${inr(d.price)}<small>/seat</small></span></div><div class="chips"><span class="chip">${esc(d.vehicle)}</span>${+d.ac?'<span class="chip">AC</span>':""}<span class="chip ${+d.left_seats<=2?"w":""}">${+d.left_seats>0?d.left_seats+" seat(s) left":"Full"}</span></div><div class="foot"><button class="btn pri" data-seat="${d.id}" ${+d.left_seats>0?"":"disabled"}>Book seats</button></div></article>`).join("")}</div></section>`;
}
function seatSheet(id){
 const d=S.deps.find(x=>x.id==id);if(!d)return;let n=1;const max=Math.min(6,+d.left_seats);
 const draw=()=>{sheet("💺 "+esc(d.from_city)+" → "+esc(d.to_city),`<p class="mut">${esc(d.agency)} · ${esc(dfmt(d.depart_date))} · ${esc(String(d.depart_time||"").slice(0,5))} · ${esc(d.vehicle)}</p><label><span>Number of seats</span><div class="seg" id="sn">${Array.from({length:max},(_,i)=>`<button type="button" data-n="${i+1}" aria-pressed="${n===i+1}">${i+1}</button>`).join("")}</div></label><div class="est"><div class="tot"><span>Total</span><span>${inr(n*d.price)}</span></div><p style="margin:4px 0;font-size:14px">${n} seat(s) x ${inr(d.price)}. Fixed price, no distance billing. Pay by UPI or cash after the agency confirms.</p></div><div class="err" id="serr" role="alert"></div>`,`<button class="btn pri block" id="sgo">Reserve ${n} seat(s)</button>`);
  $("#sn").onclick=e=>{const b=e.target.closest("[data-n]");if(b){n=+b.dataset.n;draw()}};
  $("#sgo").onclick=async()=>{if(!S.user)return authSheet(draw);try{const r=await api("dep_book",{id:d.id,seats:n});sheet("Seats reserved ✅",`<p>${n} seat(s) reserved on ${esc(d.from_city)} → ${esc(d.to_city)}. Total <b>${inr(r.amount)}</b>.</p><p class="mut">Find it in <b>My trips</b> to pay or cancel.</p>`,`<button class="btn" data-close>${t("Close")}</button><a class="btn pri" href="#trips" data-close>${t("My trips")}</a>`);try{S.deps=await api("dep_public",null,SLUG?{agency:SLUG}:undefined)}catch(e){}}catch(x){if(x.status===401){S.user=null;paintChrome();return authSheet(draw)}$("#serr").textContent=x.message}};
 };draw();
}
function bindHome(){
 const m=$("#main");
 m.onclick=e=>{
  const s=e.target.closest("[data-svc]");if(s){S.svc=s.dataset.svc;m.querySelectorAll("[data-svc]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.svc===S.svc));$("#vlist").innerHTML=vlist();return}
  const b=e.target.closest("[data-book]");if(b)return openBook(+b.dataset.book);
  const sb=e.target.closest("[data-seat]");if(sb)return seatSheet(+sb.dataset.seat);
  const l=e.target.closest("[data-link]");if(l){const v=S.list.find(x=>x.id==l.dataset.link),u=location.origin+location.pathname+"?a="+v.slug+"&v="+v.id;
   if(navigator.share)navigator.share({title:v.name,url:u}).catch(()=>{});else if(navigator.clipboard)navigator.clipboard.writeText(u).then(()=>toast("Link copied."));return}
  if(e.target.id==="shareAg"){const u=location.origin+location.pathname+"?a="+SLUG;if(navigator.share)navigator.share({title:S.ag.brand,url:u}).catch(()=>{});else if(navigator.clipboard)navigator.clipboard.writeText(u).then(()=>toast("Link copied."))}
 };
 const so=$("#sort");if(so)so.onchange=()=>{S.sort=so.value;$("#vlist").innerHTML=vlist()};
 if(!SLUG)loadAgencies("");
 const q=$("#agq");if(q){let tm;q.oninput=()=>{clearTimeout(tm);tm=setTimeout(()=>loadAgencies(q.value.trim()),300)}}
}
async function loadAgencies(q){
 const g=$("#agList");if(!g)return;
 try{const l=await api("agency_dir",null,{q});g.innerHTML=l.length?l.map(a=>`<a class="card agcard" href="?a=${esc(a.slug)}"><h3>${esc(a.brand)}</h3><div class="mut">${esc(a.city||"")}${a.rating?` · <span class="star">★</span> ${a.rating} (${a.reviews})`:""}</div>${a.tagline?`<p style="margin:6px 0">${esc(a.tagline)}</p>`:""}<span class="chip">${a.vehicles} vehicle${a.vehicles==1?"":"s"}</span> <b style="float:right;color:var(--g2)">Open →</b></a>`).join(""):'<div class="empty">No agency found.</div>'}catch(e){g.innerHTML=`<div class="card">${esc(e.message)}</div>`}
}

/* ---------- booking sheet ---------- */
let B=null,estT=null;
/* Distance suggestion from OpenStreetMap (place search and road routing). It is only a suggestion for the estimate.
   The final bill always uses the real distance from the odometer after the trip. */
async function geo(q){const r=await fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=in&q="+encodeURIComponent(q));const d=await r.json();if(!d.length)throw new Error("nf");return[+d[0].lon,+d[0].lat]}
async function roadKm(a,b){
 const[p,q]=await Promise.all([geo(a),geo(b)]);
 const r=await fetch("https://router.project-osrm.org/route/v1/driving/"+p[0]+","+p[1]+";"+q[0]+","+q[1]+"?overview=false");const d=await r.json();
 if(!d.routes||!d.routes[0])throw new Error("nr");return Math.round(d.routes[0].distance/1000)}
async function suggestKm(){
 const out=$("#kmsug"),btn=$("#kmbtn");if(!B.from||!B.to){out.hidden=false;out.textContent="Type From and To first.";return}
 btn.disabled=true;out.hidden=false;out.textContent="Looking up the road distance…";
 try{
  const one=await roadKm(B.from,B.to);const both=(B.v.service==="cab"||B.v.service==="bus")&&B.multi;const km=both?one*2:one;
  B.km=String(km);const inp=document.querySelector('[data-k="km"]');if(inp)inp.value=B.km;saveDraft();scheduleEst();
  out.innerHTML=`Map suggests about ${one} km one way${both?" (${km} km both ways)".replace("${km}",km):""}. This is only a suggestion for your estimate. <b>Your final bill is made after the trip, from the actual distance travelled.</b> You can change the number. <span class="mut">Map data © OpenStreetMap contributors</span>`;
 }catch(e){out.textContent="Could not find these places on the map. Please type the approximate distance yourself."}
 btn.disabled=false;
}
function places(){try{return JSON.parse(localStorage.getItem("my_places")||"[]")}catch(e){return[]}}
function savePlaces(...p){try{const l=places();p.filter(x=>x&&x.length>2).forEach(x=>{const i=l.indexOf(x);if(i>-1)l.splice(i,1);l.unshift(x)});localStorage.setItem("my_places",JSON.stringify(l.slice(0,10)))}catch(e){}}
async function qr(el,text){
 const draw=()=>{el.innerHTML="";new QRCode(el,{text,width:170,height:170})};
 if(window.QRCode)return draw();
 const s=document.createElement("script");s.src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js";s.onload=draw;document.head.appendChild(s);
}
function defDT(){const d=new Date(Date.now()+90*60000);d.setMinutes(Math.ceil(d.getMinutes()/15)*15,0,0);return{date:ymd(d),time:hm(d)}}
function openBook(id,pre){
 const v=S.list.find(x=>+x.id===+id);if(!v)return;
 const d=defDT();
 B={v,coupon:"",date:d.date,time:d.time,end:"",multi:false,unit:"day",km:"",hours:"",nights:"",from:"",to:"",pickup:"",own:"",days:1,busy:false,step:1,estOk:false,estTotal:0};
 try{const dr=JSON.parse(sessionStorage.getItem("my_draft")||"null");if(dr&&dr.vid===id&&dr.f&&dr.f.date>=ymd(new Date())){Object.assign(B,dr.f,{v,step:1,estOk:false});toast("Your earlier details are filled in.")}}catch(e){}

 if(pre)Object.assign(B,pre);
 renderBook();
}
function saveDraft(){try{const f={...B};delete f.v;delete f.step;delete f.estOk;delete f.busy;sessionStorage.setItem("my_draft",JSON.stringify({vid:B.v.id,f}))}catch(e){}}
function renderBook(){
 if(B.step===2)return renderReview();
 const v=B.v,s=v.service,m=SV[s]||SV.cab,today=ymd(new Date());
 const f=[];
 f.push(`<p class="mut" style="margin:6px 0 0">${esc(v.agency)} · ${priceTxt(v)}</p>`);
 if(s==="driver_hire"){
  f.push(`<label><span>${t("Your car model or number")}</span><input data-k="own" maxlength="60" value="${esc(B.own)}" placeholder="e.g. Swift MP20 AB 1234"></label>`);
  f.push(`<label><span>${t("Pickup address")}</span><input data-k="pickup" list="places" maxlength="160" value="${esc(B.pickup)}" placeholder="Where should the driver come?"></label>`);
  f.push(`<label><span>Where are you going? (optional)</span><input data-k="to" list="places" maxlength="80" value="${esc(B.to)}"></label>`);
 }else if(RENT.includes(s)){
  if(+v.rate_hour>0)f.push(`<div class="seg" role="group"><button type="button" data-unit="day" aria-pressed="${B.unit==="day"}">${t("By the day")}</button><button type="button" data-unit="hour" aria-pressed="${B.unit==="hour"}">${t("By the hour")}</button></div>`);
 }else{
  f.push(`<div class="rowf"><label><span>${t("From")}</span><input data-k="from" list="places" maxlength="80" value="${esc(B.from)}" placeholder="e.g. Bhopal" autocomplete="off"></label><label><span>${t("To")}</span><input data-k="to" maxlength="80" value="${esc(B.to)}" placeholder="e.g. Indore" autocomplete="off"></label></div>`);
  f.push(`<p style="margin:6px 0 0"><a href="#" id="mapl">🗺️ ${t("Check distance on Google Maps")}</a></p>`);
  f.push(`<label><span>${t("Approx. distance (km)")} ${s==="cab"&&B.multi?"– whole trip":""}</span><input data-k="km" type="number" inputmode="numeric" min="1" value="${esc(B.km)}"></label><p class="mut" style="margin:2px 0 0;font-size:13px">${t("Only an idea. Your final bill is made after the trip from the real distance.")}</p><button type="button" class="btn sm" id="kmbtn" style="margin-top:8px">📍 Suggest distance from map</button><p class="note" id="kmsug" role="status" hidden></p>`);
 }
 f.push(`<div class="rowf"><label><span>${t("Date")}</span><input data-k="date" type="date" min="${today}" value="${B.date}"></label><label><span>${t("Pickup time")}</span><input data-k="time" type="time" value="${B.time}"></label></div>`);
 if(B.unit==="hour"&&RENT.includes(s))f.push(`<label><span>${t("Hours")}</span><input data-k="hours" type="number" inputmode="numeric" min="1" max="24" value="${esc(B.hours)}"></label>`);
 else if(s==="cab"||s==="bus"){
  f.push(`<label style="display:flex;gap:10px;align-items:center;font-weight:400"><input type="checkbox" id="multi" style="width:22px;min-height:22px" ${B.multi?"checked":""}> <span style="margin:0;color:var(--ink)">Round trip or more than one day</span></label>`);
 }
 if((B.multi&&(s==="cab"||s==="bus"))||s==="driver_hire"||(RENT.includes(s)&&B.unit==="day")){
  f.push(`<div class="rowf"><label><span>${t("Last day")}</span><input data-k="end" type="date" min="${B.date}" value="${B.end||B.date}"></label>${(s==="cab"||s==="bus"||s==="driver_hire")?`<label><span>${t("Nights away")}</span><input data-k="nights" type="number" min="0" inputmode="numeric" value="${esc(B.nights)}" placeholder="auto"></label>`:""}</div>`);
 }
 if(s==="driver_hire")f.push(`<label><span>Extra hours you may need (idea)</span><input data-k="hours" type="number" min="0" inputmode="numeric" value="${esc(B.hours)}" placeholder="0"></label>`);
 if(RENT.includes(s))f.push(`<label><span>About how many km will you ride or drive? (optional)</span><input data-k="km" type="number" min="0" inputmode="numeric" value="${esc(B.km)}"></label>${+v.free_km_day?`<p class="mut" style="margin:2px 0 0;font-size:13px">${v.free_km_day} km per day are free. Extra km: ${inr(v.extra_km_rate||0)}/km, counted from the real reading after the trip.</p>`:""}`);
 f.push(`<label><span>Coupon code (optional)</span><input data-k="coupon" maxlength="20" autocapitalize="characters" autocomplete="off" value="${esc(B.coupon||"")}"></label><datalist id="places">${places().map(x=>`<option value="${esc(x)}">`).join("")}</datalist>`);
 f.push(`<div id="est" class="est compact" aria-live="polite"><span class="mut">Fill in the details to see your estimate.</span></div><div class="err" id="berr" role="alert"></div>`);
 sheet(`<span class="stp">Step 1 of 2</span> ${m.ic} ${esc(v.name)}`,`<form id="bf" onsubmit="return false" novalidate>${f.join("")}</form>`,`<button class="btn pri block" id="bnext" disabled>Review and confirm →</button>`);
 const body=sh.querySelector(".body");
 body.oninput=e=>{const k=e.target.dataset.k;if(!k)return;B[k]=e.target.value;B.estOk=false;{const n=$("#bnext");if(n)n.disabled=true}saveDraft();if(k==="date"&&B.end&&B.end<B.date){B.end=B.date;const en=body.querySelector('[data-k="end"]');if(en)en.value=B.end;}if(k==="date"){const en=body.querySelector('[data-k="end"]');if(en)en.min=B.date}scheduleEst()};
 body.onclick=e=>{
  const u=e.target.closest("[data-unit]");if(u){B.unit=u.dataset.unit;renderBook();return}
  if(e.target.id==="multi"){B.multi=e.target.checked;if(!B.multi)B.end="";renderBook();return}
  if(e.target.id==="mapl"){e.preventDefault();const o=encodeURIComponent(B.from||""),d=encodeURIComponent(B.to||"");if(!B.from||!B.to){$("#berr").textContent="Type From and To first.";return}window.open("https://www.google.com/maps/dir/?api=1&origin="+o+"&destination="+d+"&travelmode=driving","_blank","noopener");}
 };
 $("#bnext").onclick=()=>{if(B.estOk){B.step=2;renderBook()}};const kb=$("#kmbtn");if(kb)kb.onclick=suggestKm;scheduleEst();
}
function renderReview(){
 const v=B.v,s=v.service,m=SV[s]||SV.cab,rows=[];
 rows.push(["Service",t(m.n)]);
 if(s==="driver_hire"){rows.push(["Your car",B.own]);rows.push(["Pickup",B.pickup]);if(B.to)rows.push(["Going to",B.to])}
 else if(!RENT.includes(s)){rows.push(["Route",B.from+" → "+B.to])}
 rows.push(["Pickup time",dfmt(B.date)+" · "+B.time]);
 const md=((s==="cab"||s==="bus")&&B.multi)||s==="driver_hire"||(RENT.includes(s)&&B.unit==="day");
 if(md&&B.end&&B.end!==B.date)rows.push(["Last day",dfmt(B.end)]);
 if(B.nights!=="")rows.push(["Nights away",B.nights]);
 if(B.unit==="hour"&&B.hours)rows.push(["Hours",B.hours]);
 if(B.km!=="")rows.push(["Distance idea",B.km+" km (only an idea)"]);
 if(B.coupon)rows.push(["Coupon",B.coupon.toUpperCase()]);
 sheet(`<span class="stp">Step 2 of 2</span> Review and confirm`,`<div class="card" style="box-shadow:none;margin-top:8px"><b>${esc(v.name)}</b> <span class="mut">· ${esc(v.agency)}</span><table class="rv">${rows.filter(r=>r[1]).map(r=>`<tr><td>${t(r[0])}</td><td>${esc(r[1])}</td></tr>`).join("")}</table></div><div id="est" class="est" aria-live="polite"></div><div class="err" id="berr" role="alert"></div>`,`<button class="btn" id="bback">← ${t("Back")}</button><button class="btn pri" style="flex:1" id="bgo">${t("Request booking")}</button>`);
 $("#bback").onclick=()=>{B.step=1;renderBook()};$("#bgo").onclick=submitBook;doEst();
}
function payload(){
 const v=B.v,s=v.service,p={vehicle_id:v.id,date:B.date,time:B.time,unit:B.unit,via:SLUG||undefined,ref:REF||undefined};
 if(B.coupon)p.coupon=B.coupon;if(B.km!=="")p.km=+B.km;if(B.hours!=="")p.hours=+B.hours;
 const multiDay=((s==="cab"||s==="bus")&&B.multi)||s==="driver_hire"||(RENT.includes(s)&&B.unit==="day");
 if(multiDay&&B.end)p.end=B.end;if(multiDay&&B.nights!=="")p.nights=+B.nights;
 if((s==="cab"||s==="bus")&&!B.multi){p.trip="oneway"}
 return p;
}
function scheduleEst(){clearTimeout(estT);estT=setTimeout(doEst,350)}
async function doEst(){
 const e=$("#est");if(!e||!B)return;e.style.opacity=".55";const go=$("#bgo");
 try{
  const r=await api("v7_estimate",payload());
  e.innerHTML=`<div class="tot"><span>${t("Estimate")} <span class="badge">${S.lang==="hi"?"अनुमान":"not final"}</span></span><span>${inr(r.total+Math.round(r.total*(r.fee_pct||0)/100))}</span></div>
  <div class="estd"><table>${r.lines.map(l=>`<tr><td>${esc(l.label)}</td><td>${inr(l.amt)}</td></tr>`).join("")}${r.fee_pct?`<tr><td>Service fee (${r.fee_pct}%)</td><td>${inr(Math.round(r.total*r.fee_pct/100))}</td></tr>`:""}</table></div>
  <p style="margin:4px 0;font-size:14px"><b>${t("Estimate only. Final amount after the trip.")}</b> ${B.v.service==="driver_hire"?"Fuel and toll for your own car are yours.":"It is made from the real distance, nights and extras."}</p>
  ${r.deposit?`<p class="mut" style="margin:2px 0;font-size:14px">Refundable security deposit: ${inr(r.deposit)} (not part of the bill).</p>`:""}
  <ul class="terms estd">${(r.terms||[]).map(x=>`<li>${esc(x)}</li>`).join("")}</ul>`;
  B.estOk=true;B.estTotal=r.total+Math.round(r.total*(r.fee_pct||0)/100);
  const nx=$("#bnext");if(nx){nx.disabled=false;nx.textContent="Review and confirm · ≈ "+inr(B.estTotal)+" →"}
  if(go&&!go.disabled)go.textContent=t("Request booking")+" · ≈ "+inr(B.estTotal);
 }catch(x){B.estOk=false;e.innerHTML=`<span class="mut">ℹ ${esc(x.message)}</span>`;const nx=$("#bnext");if(nx){nx.disabled=true;nx.textContent="Review and confirm →"}}
 e.style.opacity="1";
}
async function submitBook(){
 if(!S.user)return authSheet(()=>renderBook());
 const v=B.v,btn=$("#bgo"),err=$("#berr");err.textContent="";
 const p=payload();p.from=B.from;p.to=B.to;p.pickup_addr=B.pickup;p.own_car=B.own;
 btn.disabled=true;btn.textContent="Sending…";
 try{
  const r=await api("v7_book",p);try{sessionStorage.removeItem("my_draft")}catch(e){}savePlaces(B.from,B.to,B.pickup);
  sheet("Request sent ✅",`<p>${esc(v.agency)} will confirm your booking. You will see the driver and the trip PIN in <b>My trips</b>.</p><div class="est"><div class="tot"><span>${t("Estimate")}</span><span>${inr(r.estimate)}</span></div><p style="margin:4px 0">Nothing is charged now. After the trip you will see the <b>final bill</b> made from the real distance and extras.</p></div>`,`<button class="btn" data-close>${t("Close")}</button><a class="btn pri" href="#trips" data-close>${t("My trips")}</a>`);
 }catch(x){
  if(x.status===401){S.user=null;paintChrome();return authSheet(()=>renderBook())}
  err.textContent=x.message;btn.disabled=false;btn.textContent=t("Request booking")}
}

/* ---------- login and register ---------- */
function authSheet(after,mode){
 mode=mode||"login";const reg=mode==="register",rst=mode==="reset";
 sheet(rst?"Reset password":reg?t("Register"):t("Login"),`<div class="seg" role="group"><button type="button" data-m="login" aria-pressed="${mode==="login"}">${t("Login")}</button><button type="button" data-m="register" aria-pressed="${reg}">${t("Register")}</button></div>
 <form id="af" onsubmit="return false" novalidate>${reg?`<label><span>${t("Name")}</span><input id="an" autocomplete="name" maxlength="60"></label>`:""}
 <label><span>${t("Mobile number")}</span><input id="ap" inputmode="tel" maxlength="18" autocomplete="tel"></label>
 ${(reg||rst)&&S.otp?`<label><span>6-digit code sent on WhatsApp</span><div class="rowf" style="grid-template-columns:1fr auto"><input id="ao" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button type="button" class="btn" id="aso">Send code</button></div></label>`:""}
 <label><span>${rst?"New password":t("Password")}</span><input id="aw" type="password" autocomplete="${reg||rst?"new-password":"current-password"}"></label>
 <label style="font-weight:400"><input type="checkbox" id="asp" style="width:20px;min-height:20px;display:inline-block;vertical-align:middle"> Show password</label>
 <div class="err" id="aerr" role="alert"></div>${mode==="login"?(S.otp?`<p style="margin:0"><a href="#" id="afg">Forgot password?</a></p>`:`<p style="margin:0"><a href="reset.html">Forgot password?</a></p>`):""}<p class="mut" style="font-size:12.5px;margin:4px 0 0">Outside India? Type your number with the country code, like +44 7700 900123.</p>${reg?`<p class="mut" style="font-size:13px">By registering you accept our <a href="terms.html" target="_blank" rel="noopener">terms &amp; rules</a>, <a href="privacy.html" target="_blank" rel="noopener">privacy notice</a> and <a href="policies.html" target="_blank" rel="noopener">fare and cancellation policy</a>.</p>`:""}</form>`,
 `<button class="btn pri block" id="ago">${rst?"Save new password":reg?t("Register"):t("Login")}</button>`);
 const b=sh.querySelector(".body");
 b.onclick=e=>{const m=e.target.closest("[data-m]");if(m)return authSheet(after,m.dataset.m);if(e.target.id==="afg"){e.preventDefault();authSheet(after,"reset")}if(e.target.id==="asp")$("#aw").type=e.target.checked?"text":"password"};
 const so=$("#aso");if(so)so.onclick=async()=>{const er=$("#aerr");er.textContent="";try{await api("otp_send",{phone:$("#ap").value.trim(),purpose:rst?"reset":"register"});toast("Code sent on WhatsApp.");so.disabled=true;setTimeout(()=>so.disabled=false,30000)}catch(x){er.textContent=x.message}};
 $("#ago").onclick=async()=>{
  const er=$("#aerr");er.textContent="";const ph=$("#ap").value.trim(),pw=$("#aw").value,o=$("#ao")?$("#ao").value.trim():"";
  try{
   if(rst){await api("password_reset",{phone:ph,password:pw,otp:o});toast("Password changed. Please log in.");return authSheet(after,"login")}
   S.user=reg?await api("register",{name:$("#an").value,phone:ph,password:pw,otp:o}):await api("login",{phone:ph,password:pw,portal:"customer"});
   paintChrome();closeSheet();toast("Welcome, "+S.user.name.split(" ")[0]+"!");
   {const bk=new URLSearchParams(location.search).get("back");if(bk&&/^[a-z0-9_\-.\/]*(#[a-z0-9_\-]+)?$/i.test(bk)&&!/^\/\//.test(bk)){location.href=bk;return}}
   if(after)after();else render();
  }catch(x){er.textContent=x.message}};
}

/* ---------- my trips ---------- */
const STAGE={requested:0,confirmed:1,ongoing:2,completed:3};
const STATUS_TXT={requested:"Waiting for the agency",confirmed:"Confirmed",ongoing:"On the trip",completed:"Completed",cancelled:"Cancelled",rejected:"Declined by agency"};
let TRIPS=[],SEATS=[];
async function tripsView(){
 const m=$("#main");m.innerHTML=`<div class="wrap" style="padding-top:18px"><h1 style="font-size:26px;margin:0 0 12px">${t("My trips")}</h1><div id="tl"><div class="skel"></div></div></div>`;
 try{TRIPS=await api("v7_mytrips");$("#tl").innerHTML=TRIPS.length?TRIPS.map(tripCard).join(""):`<div class="empty"><p>No trips yet.</p><a class="btn pri" href="./">Book a ride</a></div>`}catch(e){$("#tl").innerHTML=`<div class="card">${esc(e.message)}</div>`}
 m.onclick=tripClick;
seatsTrips();khataTrips();
 clearInterval(tripsView._t);tripsView._t=setInterval(async()=>{if(location.hash!=="#trips"||document.hidden||sh.open){if(location.hash!=="#trips")clearInterval(tripsView._t);return}try{const n=await api("v7_mytrips");if(JSON.stringify(n)!==JSON.stringify(TRIPS)){TRIPS=n;$("#tl").innerHTML=n.map(tripCard).join("")}}catch(e){}},30000);
}
async function khataTrips(){
 let l=[];try{l=await api("v7_my_khata")}catch(e){return}
 if(!l.length)return;const w=$("#tl");if(!w)return;
 w.insertAdjacentHTML("beforebegin",l.map(k=>`<div class="note"><b>${k.bal>0?"Credit balance to pay to "+esc(k.agency)+": "+inr(k.bal):"Advance with "+esc(k.agency)+": "+inr(-k.bal)}</b><br><span class="mut">This is the account your agency keeps for you.</span></div>`).join(""));
}
async function seatsTrips(){
 let l=[];try{l=await api("my_seats")}catch(e){return}
 if(!l.length)return;const w=$("#tl");if(!w)return;
 w.insertAdjacentHTML("afterend",`<h2 style="font-size:22px;margin:22px 0 10px">Shared seats</h2><div id="sl">${l.map(s=>`<article class="card trip"><div class="hd"><div><b>💺 ${esc(s.from_city)} → ${esc(s.to_city)}</b><div class="mut">${esc(s.agency)} · ${esc(dfmt(s.depart_date))} · ${esc(String(s.depart_time||"").slice(0,5))}</div></div><span class="status ${s.status==="confirmed"?"good":"bad"}">${esc(t(STATUS_TXT[s.status]||s.status))}</span></div><p style="margin:6px 0">${s.seats} seat(s) · <b>${inr(s.amount)}</b> · ${s.pay_status==="verified"?"✔ Paid":s.pay_status==="claimed"?"Payment sent, waiting for the agency":"Not paid yet"}</p><div class="acts2">${s.status==="confirmed"&&s.pay_status==="unpaid"&&s.upi_id?`<button class="btn pri sm" data-sc="${s.id}">Pay ${inr(s.amount)} by UPI</button>`:""}${s.status==="confirmed"?`<button class="btn sm" data-sx="${s.id}">Cancel seats</button>`:""}${s.status==="confirmed"&&String(s.depart_date)<=new Date(Date.now()+19800000).toISOString().slice(0,10)?`<button class="btn sm" data-ssos="${s.id}" style="border-color:var(--bad);color:var(--bad)">🆘 SOS</button>`:""}</div></article>`).join("")}</div>`);
 SEATS=l;
}
function when(b){return esc(b.trip_date)+(b.end_date&&b.end_date!==b.trip_date?" to "+esc(b.end_date):"")+(b.pickup_time?" · "+esc(b.pickup_time):"")}
function billHtml(b){
 const fin=b.bill_status==="final"&&b.bill;
 const lines=fin?b.bill.lines:(b.lines||[]);
 let h=`<div class="bill"><b>${fin?t("Final bill"):t("Estimate")}</b><table>${lines.map(l=>`<tr><td>${esc(l.label)}</td><td>${inr(l.amt)}</td></tr>`).join("")}${+b.fee>0?`<tr><td>Service fee</td><td>${inr(b.fee)}</td></tr>`:""}</table><div class="big"><span>${t("Total")}</span><span>${inr(b.amount)}</span></div></div>`;
 if(fin){
  const diff=b.amount-b.est_amount;
  h=`<div class="cmp"><div><small>${t("Estimate")}</small><b>${inr(b.est_amount)}</b><small>${b.est_km?t("Idea you gave")+": "+b.est_km+" km":""}</small></div><div><small>${t("Final bill")}</small><b>${inr(b.amount)}</b><small>${b.act_km!=null?t("Real distance")+": "+b.act_km+" km":""}</small></div></div>`+h+
   (diff!==0?`<p class="mut" style="margin:0 0 6px">The final bill is ${inr(Math.abs(diff))} ${diff>0?"more":"less"} than the estimate because the real distance, nights or extras were different.</p>`:"")+
   (b.bill.refund_due>0?`<p class="note">You paid more than the final bill. The agency owes you ${inr(b.bill.refund_due)} back.</p>`:"")+(b.trip_note?`<p class="mut" style="margin:0">Note: ${esc(b.trip_note)}</p>`:"");
 }else if(["requested","confirmed","ongoing"].includes(b.status)){h+=`<p class="mut" style="margin:0 0 6px">${t("Estimate only. Final amount after the trip.")}</p>`}
 return h;
}
function tripCard(b){
 const live=["requested","confirmed","ongoing"].includes(b.status),good=["confirmed","ongoing","completed"].includes(b.status),m=SV[b.service]||SV.cab;
 const due=Math.max(0,b.amount-b.paid_amt),idx=STAGE[b.status];
 const route=b.service==="driver_hire"?esc(b.pickup_addr||b.from_city||"")+(b.own_car?` · your car: ${esc(b.own_car)}`:""):esc(b.from_city||"")+(b.to_city?" → "+esc(b.to_city):"");
 let a=[],a2=[];
 if(b.driver_phone)a.push(`<a class="btn sm" href="tel:${esc(b.driver_phone)}">📞 ${t("Call driver")}</a>`);
 if(b.pub_phone)a2.push(`<a class="btn sm" href="tel:${esc(b.pub_phone)}">☎ ${t("Call agency")}</a>`);
 if(["confirmed","ongoing"].includes(b.status)&&b.pay_status==="unpaid"&&due>0)a.push(`<button class="btn pri sm" data-pay="${b.id}">${b.bill_status==="final"?t("Pay")+" "+inr(due):"Pay in advance (optional)"}</button>`);
 if(b.pay_status==="claimed"&&b.status!=="completed")a.push(`<span class="badge">Payment sent. Waiting for the agency to confirm.</span>`);
 if(good){a2.push(`<button class="btn sm" data-share="${b.id}">${t("Share trip")}</button>`,`<button class="btn sm" data-pass="${b.id}">${t("Yatra pass")}</button>`)}
 if(b.status==="ongoing"||(b.status==="confirmed"&&String(b.trip_date)<=new Date(Date.now()+19800000).toISOString().slice(0,10)))a.push(`<button class="btn sm" data-sos="${b.id}" style="border-color:var(--bad);color:var(--bad)">🆘 SOS</button>`);
 if(["requested","confirmed"].includes(b.status))a2.push(`<button class="btn sm" data-cancel="${b.id}">${t("Cancel trip")}</button>`);
 if(b.status==="completed"&&!+b.reviewed)a.push(`<button class="btn pri sm" data-rate="${b.id}">${t("Rate this trip")}</button>`);
 if(b.bill_status==="final"&&good)a2.push(`<button class="btn sm" data-wa="${b.id}">Send bill</button>`);
 if(good)a2.push(`<button class="btn sm" data-bill="${b.id}">Download bill (PDF)</button>`);
 if(+b.photos)a2.push(`<button class="btn sm" data-ph="${b.id}">Proof photos (${b.photos})</button>`);
 if(["completed","cancelled"].includes(b.status))a2.push(`<button class="btn sm" data-again="${b.id}">Book again</button>`);
 if(b.bill_status==="final"&&good&&!+b.disputes)a2.push(`<button class="btn sm" data-q="${b.id}">${t("Question this bill")}</button>`);
 if(+b.disputes)a.push(`<a class="btn sm" href="classic.html#disp">Issue raised: follow it</a>`);
 return `<article class="card trip" id="t${b.id}"><div class="hd"><div><b>${m.ic} ${esc(b.vehicle)}</b><div class="mut">${esc(b.agency)} · #${b.id}</div></div><span class="status ${b.status==="completed"||b.status==="confirmed"||b.status==="ongoing"?"good":b.status==="requested"?"wait":"bad"}">${t(STATUS_TXT[b.status]||b.status)}</span></div>
 ${idx!=null?`<div class="steps" role="img" aria-label="Step ${idx+1} of 4: ${esc(STATUS_TXT[b.status]||b.status)}">${[0,1,2,3].map(i=>`<i class="${i<=idx?"on":""}"></i>`).join("")}</div>`:""}
 <div>${route}</div><div class="mut">${when(b)}</div>
 ${b.pin&&live?`<p style="margin:8px 0 0">${t("Trip PIN")}: <span class="pin">${esc(b.pin)}</span> <span class="mut">Tell it to the driver only when you board.</span></p>`:""}
 ${b.driver_name?`<p style="margin:6px 0 0">Driver: <b>${esc(b.driver_name)}</b>${b.plate?` · ${esc(b.plate)}`:""}</p>`:""}
 ${b.status==="cancelled"&&+b.cancel_fee?`<p class="note">Cancellation fee: ${inr(b.cancel_fee)}</p>`:""}
 ${["cancelled","rejected"].includes(b.status)?"":billHtml(b)}
 ${b.pay_status==="verified"&&b.status!=="requested"?`<p class="ok" style="margin:4px 0">✔ Paid</p>`:""}
 <div class="acts2">${a.join("")}</div>${a2.length?`<details class="more"><summary>More actions</summary><div class="acts2">${a2.join("")}</div></details>`:""}</article>`;
}
async function tripClick(e){
 const g=k=>{const x=e.target.closest("["+k+"]");return x?+x.getAttribute(k):0};
 let id;
 if(id=g("data-pay"))return paySheet(id);
 if(id=g("data-bill")){try{const r=await api("v7_bill_link",{id});window.open("bill.html?k="+r.token,"_blank","noopener")}catch(x){toast(x.message)}return}
 if(id=g("data-ph"))return photosSheet(id);
 if(id=g("data-again"))return rebook(id);
 if(id=g("data-sc"))return seatPay(id);
 if(id=g("data-sx"))return seatCancel(id);
 if(id=g("data-share")){try{const r=await api("trip_share",{id}),u=new URL("trip.html?k="+r.token,location.href).href;if(navigator.share)navigator.share({title:"Follow my trip",url:u}).catch(()=>{});else window.open("https://wa.me/?text="+encodeURIComponent("Follow my trip live: "+u),"_blank","noopener")}catch(x){toast(x.message)}return}
 if(id=g("data-pass")){try{const r=await api("pass_get",{id});window.open("doc.html?t=pass&k="+r.token,"_blank","noopener")}catch(x){toast(x.message)}return}
 if(id=g("data-cancel"))return cancelSheet(id);
 if(id=g("data-rate"))return rateSheet(id);
 if(id=g("data-q"))return questionSheet(id);
 if(id=g("data-sos"))return sosSheet(id);
 if(id=g("data-ssos"))return sosSheet(id,"seat");
 if(id=g("data-wa")){const b=TRIPS.find(x=>x.id===id);const tx="Trip #"+b.id+" bill from "+b.agency+": "+inr(b.amount)+"\n"+(b.bill?b.bill.lines.map(l=>l.label+": "+inr(l.amt)).join("\n"):"");window.open("https://wa.me/?text="+encodeURIComponent(tx),"_blank","noopener")}
}
async function paySheet(id){
 const b=TRIPS.find(x=>x.id===id),due=Math.max(0,b.amount-b.paid_amt);let info={};
 try{info=await api("payinfo",{id})}catch(e){return toast(e.message)}
 const upi=info.upi?`upi://pay?pa=${encodeURIComponent(info.upi)}&pn=${encodeURIComponent(info.agency||"")}&am=${due}&cu=INR&tn=${encodeURIComponent("Trip "+id)}`:"";
 sheet("Pay "+inr(due),`<p class="mut">${b.bill_status==="final"?"This is your final bill.":"This is only the estimate. You may pay in advance, or wait for the final bill."}</p>
 ${upi?`<a class="btn pri block" href="${upi}">Pay ${inr(due)} with any UPI app</a><div id="upiqr" style="text-align:center;margin:10px 0"></div><p class="mut">UPI ID: <b>${esc(info.upi)}</b><br>Scan with any UPI app. The money goes straight to the agency. No extra fee.</p><label><span>After paying, enter the 12-digit UPI reference number</span><input id="utr" inputmode="numeric" maxlength="12"></label><button class="btn dark block" id="pu" style="margin-top:8px">I have paid by UPI</button><p class="mut" style="text-align:center">or</p>`:""}
 <button class="btn block" id="pc">I will pay cash to the driver</button><div class="err" id="perr" role="alert"></div>`);
 if(upi)qr($("#upiqr"),upi);
 const go=async m=>{try{await api("pay",{id,mode:m,utr:m==="upi"?$("#utr").value:""});closeSheet();toast("Sent to the agency.");tripsView()}catch(x){$("#perr").textContent=x.message}};
 const pu=$("#pu");if(pu)pu.onclick=()=>go("upi");$("#pc").onclick=()=>go("cash");
}
const PK={odo_start:"Odometer at start",odo_end:"Odometer at end",toll:"Toll receipt",parking:"Parking receipt",other:"Other"};
async function photosSheet(id){
 try{const l=await api("v7_photo_list",{id});
  sheet("Proof photos",l.length?`<p class="mut">Photos taken by the driver or the agency during your trip.</p><div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">${l.map(p=>`<figure style="margin:0"><a href="api.php?a=v7_photo_get&id=${p.id}" target="_blank" rel="noopener"><img loading="lazy" alt="${esc(PK[p.kind]||p.kind)}" src="api.php?a=v7_photo_get&id=${p.id}" style="width:100%;border-radius:12px;border:1px solid var(--line)"></a><figcaption class="mut" style="font-size:13px">${esc(PK[p.kind]||p.kind)}</figcaption></figure>`).join("")}</div>`:'<p class="mut">No photos yet.</p>',`<button class="btn" data-close>${t("Close")}</button>`)
 }catch(x){toast(x.message)}
}
async function rebook(id){
 const b=TRIPS.find(x=>x.id===id);if(!b)return;
 if(!S.list.find(v=>v.id===b.vehicle_id)&&b.slug){try{const a=await api("v7_agency",null,{slug:b.slug});a.vehicles.forEach(v=>{if(!S.list.find(x=>x.id===v.id))S.list.push(v)})}catch(e){}}
 if(!S.list.find(v=>v.id===b.vehicle_id))return toast("This vehicle is not available now. Please choose another.");
 openBook(b.vehicle_id,{from:b.from_city||"",to:b.to_city||"",pickup:b.pickup_addr||"",own:b.own_car||"",km:b.est_km?String(b.est_km):""});
}
function seatPay(id){
 const s=SEATS.find(x=>x.id===id);if(!s)return;
 const upi=`upi://pay?pa=${encodeURIComponent(s.upi_id)}&pn=${encodeURIComponent(s.agency)}&am=${s.amount}&cu=INR&tn=${encodeURIComponent("Seats "+id)}`;
 sheet("Pay "+inr(s.amount),`<a class="btn pri block" href="${upi}">Pay ${inr(s.amount)} with any UPI app</a><p class="mut">UPI ID: <b>${esc(s.upi_id)}</b></p><label><span>After paying, enter the 12-digit UPI reference number</span><input id="utr2" inputmode="numeric" maxlength="12"></label><div class="err" id="perr2" role="alert"></div>`,`<button class="btn dark block" id="pu2">I have paid</button>`);
 $("#pu2").onclick=async()=>{try{await api("seat_claim",{id,utr:$("#utr2").value});closeSheet();toast("Sent to the agency.");tripsView()}catch(x){$("#perr2").textContent=x.message}};
}
function seatCancel(id){
 sheet("Cancel seats","<p>Cancel these seats?</p><div class=\"err\" id=\"xerr\"></div>",`<button class="btn" data-close>${t("Back")}</button><button class="btn dark" id="xy" style="background:var(--bad);border-color:var(--bad)">Yes, cancel</button>`);
 $("#xy").onclick=async()=>{try{await api("seat_cancel",{id});closeSheet();toast("Seats cancelled.");tripsView()}catch(x){$("#xerr").textContent=x.message}};
}
function cancelSheet(id){
 const b=TRIPS.find(x=>x.id===id);
 sheet(t("Cancel trip"),`<p>Cancel trip #${id}?</p><p class="mut">Free until ${b.cancel_hours} hours before pickup. After that a fee of ${b.cancel_pct}% (up to ${inr(b.cancel_cap)}) can apply.</p><div class="err" id="cerr"></div>`,`<button class="btn" data-close>${t("Back")}</button><button class="btn dark" id="cy" style="background:var(--bad);border-color:var(--bad)">Yes, cancel</button>`);
 $("#cy").onclick=async()=>{try{const r=await api("cancel",{id});closeSheet();toast(r.fee?"Cancelled. Fee "+inr(r.fee):"Cancelled.");tripsView()}catch(x){$("#cerr").textContent=x.message}};
}
function rateSheet(id){
 let r=0;sheet(t("Rate this trip"),`<div class="stars" id="stars" role="radiogroup" aria-label="Rating">${[1,2,3,4,5].map(i=>`<button type="button" data-s="${i}" role="radio" aria-checked="false" aria-label="${i} star">★</button>`).join("")}</div><label><span>Comment (optional)</span><textarea id="rc" maxlength="300" rows="3"></textarea></label><div class="err" id="rerr"></div>`,`<button class="btn pri block" id="rs">Submit</button>`);
 $("#stars").onclick=e=>{const b=e.target.closest("[data-s]");if(!b)return;r=+b.dataset.s;$("#stars").querySelectorAll("button").forEach(x=>{x.classList.toggle("on",+x.dataset.s<=r);x.setAttribute("aria-checked",String(+x.dataset.s===r))})};
 $("#rs").onclick=async()=>{try{await api("review",{id,rating:r,comment:$("#rc").value});closeSheet();toast("Thank you!");tripsView()}catch(x){$("#rerr").textContent=x.message}};
}
function questionSheet(id){
 sheet(t("Question this bill"),`<p class="mut">Tell the agency what looks wrong. Check the real distance (${TRIPS.find(x=>x.id===id).act_km??"?"} km) and each extra line first. The agency replies first. If you are not satisfied, you can escalate to 99yatra support.</p><label><span>What is wrong?</span><textarea id="qt" rows="4" maxlength="1000" placeholder="e.g. The toll amount is higher than my receipts."></textarea></label><div class="err" id="qerr"></div>`,`<button class="btn pri block" id="qs">Send to agency</button>`);
 $("#qs").onclick=async()=>{try{await api("dsp_create",{id,category:"overcharge",text:$("#qt").value});closeSheet();toast("Sent. The agency will reply.");tripsView()}catch(x){$("#qerr").textContent=x.message}};
}
function sosSheet(id,kind){
 kind=kind||"trip";
 sheet("🆘 "+t("Emergency"),`<p style="margin-top:0"><b>If you are in danger, call the police first.</b></p>
 <a class="btn block" style="background:var(--bad);border-color:var(--bad);color:#fff;margin-bottom:8px" href="tel:112">📞 Call 112 (police / ambulance)</a>
 <a class="btn block" href="tel:1091" style="margin-bottom:8px">Women helpline 1091</a>
 <button class="btn dark block" id="ss" style="margin-bottom:6px">🚨 Send SOS to the agency and 99yatra</button>
 <p class="mut" style="margin:0 0 10px">We share your current location with the agency's control room and 99yatra support, so they can call you right away.</p>
 <div id="sosr"></div><div class="err" id="serr" role="alert"></div>`,`<button class="btn" data-close>${t("Close")}</button>`);
 const send=async(pos)=>{const b=$("#ss");b.disabled=true;b.textContent="Sending…";
  try{const r=await api("sos_raise",{id,kind,lat:pos?pos.coords.latitude:null,lng:pos?pos.coords.longitude:null});
   b.textContent="✔ SOS sent. The agency has been alerted.";
   const live=r.token?new URL("trip.html?k="+r.token,location.href).href:"",mp=pos?`https://www.google.com/maps?q=${pos.coords.latitude},${pos.coords.longitude}`:"";
   const msg="🆘 I need help. "+(mp?"My location: "+mp+" ":"")+(live?"Follow my trip live: "+live:"");
   $("#sosr").innerHTML=(r.helpline?`<a class="btn block" style="margin-bottom:8px" href="tel:${esc(r.helpline)}">📞 Call ${esc(r.agency||"agency")} helpline</a>`:"")+
    `<a class="btn block" style="margin-bottom:8px" target="_blank" rel="noopener" href="https://wa.me/${r.emergency_phone?"91"+esc(r.emergency_phone):""}?text=${encodeURIComponent(msg)}">💬 Send location to ${r.emergency_phone?"my emergency contact":"family on WhatsApp"}</a>`+
    `<label><span>Emergency contact (family / friend) — saved for next time</span><input id="ecp" inputmode="tel" maxlength="13" value="${esc(r.emergency_phone||"")}" placeholder="10-digit mobile"></label><button class="btn sm" id="ecs">Save contact</button>`;
   $("#ecs").onclick=async()=>{try{await api("sos_contact",{phone:$("#ecp").value.trim()});toast("Emergency contact saved.");sosSheet(id,kind)}catch(x){$("#serr").textContent=x.message}};
  }catch(x){b.disabled=false;b.textContent="🚨 Try again";$("#serr").textContent=x.message}};
 $("#ss").onclick=()=>{if(!navigator.geolocation)return send(null);let done=false;const fin=p=>{if(!done){done=true;send(p)}};
  navigator.geolocation.getCurrentPosition(fin,()=>fin(null),{enableHighAccuracy:true,timeout:8000,maximumAge:60000});setTimeout(()=>fin(null),9000)};
}
/* 99yatra home v8.0 — travel search & book bar (Cab / Stay / Tour / Shared seat), travel tiles, stays and tour packages on the home page.
   Loaded after app.js; replaces homeView() and adds to bindHome(). Agency pages (?a=slug) are unchanged. */

const td=()=>new Date(Date.now()+19800000).toISOString().slice(0,10),addD=(d,n)=>{const x=new Date(d+"T00:00:00Z");x.setUTCDate(x.getUTCDate()+n);return x.toISOString().slice(0,10)};
let TAB=sessionStorage.getItem("my_tab")||"cab",HS=null,HT=null;
const KIND={hotel:"Hotel",hostel:"Hostel",homestay:"Homestay",home:"Entire home",villa:"Villa",private_room:"Private room",guesthouse:"Guest house",dharamshala:"Dharamshala",resort:"Resort",camp:"Camp"};
const KIC={hotel:"🏨",hostel:"🛏️",homestay:"🏡",home:"🏠",villa:"🏘️",private_room:"🚪",guesthouse:"🏠",dharamshala:"🛕",resort:"🌴",camp:"⛺"};

/* pass the search details into the booking form */
const _ob=openBook;openBook=function(id,pre){return _ob(id,Object.assign({},S.pref||{},pre||{}))};

/* v8.3: "Plan your whole trip" tiles sit at the top; tapping a tile opens its search form (no separate tab row) */
const PICKS=[["cab","cab","🚕","Cab with driver","One way or round trip"],["stay","","🏨","Hotels &amp; stays","Hotels, hostels, homestays, homes"],["tour","","🧳","Tour packages","Darshan, weekend and family trips"],["seat","","💺","Shared seats","Pay only for your seat"],
 ["cab","self_drive","🚗","Self-drive car","You drive · by the day or hour"],["cab","bike_rent","🛵","Two-wheeler","Bike or scooter, without driver"],["cab","driver_hire","🧑‍✈️","Driver for your car","Trusted local drivers"]];
let PICK=null;
function bar(){
 const t0=td(),P=S.pref||{};if(PICK===null)TAB="";
 const svc=Object.keys(SV).filter(k=>k!=="bus"&&k!=="bike_ride").map(k=>`<option value="${k}"${(S.svc===k||(!SV[S.svc]&&k==="cab"))?" selected":""}>${SV[k].ic} ${esc(SV[k].n)}</option>`).join("");
 const c=counts(),cnt=k=>k==="cab"&&c.cab?c.cab+(c.cab>1?" cabs":" cab")+" · ":"";
 return `<section class="hb" aria-label="Search and book"><div class="wrap"><div class="hb-card">
 <h2 class="hh hb-h">Plan your whole trip</h2><div class="ttg hb-picks" role="group" aria-label="Choose a service">${PICKS.map((p,i)=>`<button type="button" class="tt${PICK===i?" on":""}" aria-pressed="${PICK===i}" data-pick="${i}"><span class="tt-ic" aria-hidden="true">${p[2]}</span><b>${p[3]}</b><small>${cnt(p[1])}${p[4]}</small></button>`).join("")}</div>
 <p class="hb-hint" ${PICK!==null?"hidden":""}>Tap a service above to search.</p>
 <form class="hb-f" id="hbCab" ${TAB!=="cab"?"hidden":""}><label class="w2"><span>What do you need?</span><select id="hbSvc">${svc}</select></label>
  <label><span>From (city or pickup)</span><input id="hbFrom" value="${esc(P.from||"")}" placeholder="Indore, Ujjain…" autocomplete="off"></label>
  <label><span>To (optional)</span><input id="hbTo" value="${esc(P.to||"")}" placeholder="Omkareshwar, Airport…" autocomplete="off"></label>
  <label><span>Date</span><input id="hbDate" type="date" min="${t0}" value="${esc(P.date||t0)}"></label>
  <label><span>Time</span><input id="hbTime" type="time" value="${esc(P.time||"09:00")}"></label>
  <button class="btn pri hb-go">🔍 Search rides</button></form>
 <form class="hb-f" id="hbStay" ${TAB!=="stay"?"hidden":""}><label class="w2"><span>Where are you going?</span><input id="hsQ" placeholder="Ujjain, Indore, Omkareshwar, Mandu…" autocomplete="off"></label>
  <label><span>Check-in</span><input id="hsCi" type="date" min="${t0}" value="${addD(t0,1)}"></label><label><span>Check-out</span><input id="hsCo" type="date" min="${addD(t0,1)}" value="${addD(t0,2)}"></label>
  <label><span>Guests</span><input id="hsG" type="number" min="1" max="30" value="2"></label><button class="btn pri hb-go">🔍 Search stays</button></form>
 <form class="hb-f" id="hbTour" ${TAB!=="tour"?"hidden":""}><label class="w2"><span>Where do you want to go?</span><input id="htQ" placeholder="Omkareshwar, Mandu, Shirdi, Ujjain darshan…" autocomplete="off"></label>
  <label><span>Travel date</span><input id="htD" type="date" min="${t0}" value="${addD(t0,7)}"></label><label><span>People</span><input id="htP" type="number" min="1" max="60" value="2"></label>
  <button class="btn pri hb-go">🔍 Find packages</button></form>
 <form class="hb-f" id="hbSeat" ${TAB!=="seat"?"hidden":""}><label><span>From</span><input id="hpF" placeholder="Indore" autocomplete="off"></label><label><span>To</span><input id="hpT" placeholder="Ujjain" autocomplete="off"></label>
  <label><span>Date</span><input id="hpD" type="date" min="${t0}"></label><button class="btn pri hb-go">🔍 Find seats</button></form>
 <form class="hb-f hb-req" id="hbReq" hidden><p class="hb-rh"><b>Tell us what you need</b> — local agencies and hosts will call you with options. Free, no obligation.</p>
  <label><span>I need</span><select id="rqK"><option value="cab">🚖 A cab / vehicle</option><option value="stay">🏨 A stay</option><option value="tour">🧳 A tour package</option><option value="seat">💺 Seats on a shared trip</option><option value="other">📝 Something else</option></select></label>
  <label><span>From / where</span><input id="rqF" maxlength="80" placeholder="City or place"></label><label><span>To (optional)</span><input id="rqT" maxlength="80" placeholder="Destination"></label>
  <label><span>Date</span><input id="rqD" type="date" min="${t0}"></label><label><span>People</span><input id="rqP" type="number" min="1" max="500" value="2"></label>
  <label><span>Your name</span><input id="rqN" maxlength="80" autocomplete="name"></label><label><span>Mobile number</span><input id="rqM" inputmode="tel" maxlength="13" autocomplete="tel"></label>
  <label class="w2"><span>Anything else (optional)</span><input id="rqX" maxlength="500" placeholder="AC car, budget, timing, hotel type…"></label><input id="rqW" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-5000px" aria-hidden="true">
  <button class="btn pri hb-go">📨 Send request</button><button type="button" class="btn hb-go" id="rqCancel">Back to search</button></form>
 <p class="hb-note" id="hbNote" role="status"></p><p class="hb-ask">Can't find what you need? <a href="#" id="hbAsk">Send a request</a> and agencies will call you.</p></div></div></section>`;
}
function tiles(){
 const c=counts(),T=(href,ic,n,d,attr)=>`<a class="tt" href="${href}"${attr||""}><span class="tt-ic" aria-hidden="true">${ic}</span><b>${n}</b><small>${d}</small></a>`;
 return `<div class="wrap"><h2 class="hh">Plan your whole trip</h2><div class="ttg">
 ${T("#book","🚕","Cab with driver",(c.cab?c.cab+" cabs · ":"")+"one way or round trip",' data-svc="cab"')}
 ${T("stays.html","🏨","Hotels &amp; stays","Hotels, hostels, homestays, homes")}
 ${T("tours.html","🧳","Tour packages","Darshan, weekend and family trips")}
 ${T("#seats","💺","Shared seats","Pay only for your seat",' data-goseat="1"')}
 ${T("#book","🚗","Self-drive car","By the day or hour",' data-svc="self_drive"')}
 ${T("#book","🛵","Bike &amp; scooter","Rent a two-wheeler",' data-svc="bike_rent"')}
 ${T("#book","🏍️","Bike ride","A rider takes you",' data-svc="bike_ride"')}
 ${T("#book","🧑‍✈️","Driver for your car","Trusted local drivers",' data-svc="driver_hire"')}
 </div></div>`;
}
function stayCards(){
 if(HS===null)return '<div class="skel"></div><div class="skel"></div><div class="skel"></div>';
 if(!HS.length)return '<div class="card"><p class="mut" style="margin:0">Stays are being added. <a href="host.html">List your hotel, hostel or home →</a></p></div>';
 return HS.slice(0,8).map(s=>`<a class="hs" href="stays.html#s${s.id}"><div class="hs-ph">${s.photo?`<img src="${/^gd:/.test(s.photo)?"https://lh3.googleusercontent.com/d/"+s.photo.slice(3)+"=w900":"uploads/"+encodeURIComponent(s.photo)}" alt="" loading="lazy">`:`<span aria-hidden="true">${esc(s.cover||KIC[s.kind]||"🏨")}</span>`}${+s.instant?'<em>⚡ Instant</em>':""}</div>
  <div class="hs-b"><div class="row"><b>${esc(s.name)}</b>${+s.rating?`<span class="mut">★ ${s.rating}</span>`:""}</div><small class="mut">${esc(KIND[s.kind]||"Stay")} · ${esc(s.area?s.area+", ":"")}${esc(s.city||"")}${+s.verified?' · <span class="vbadge">✓</span>':""}</small>
  <div>${+s.from_price?`<b>${inr(s.from_price)}</b> <small class="mut">/ night</small>`:""}</div></div></a>`).join("");
}
function tourCards(){
 if(HT===null)return '<div class="skel"></div><div class="skel"></div>';
 if(!HT.length)return '<div class="card"><p class="mut" style="margin:0">Tour packages are being added.</p></div>';
 return HT.slice(0,6).map(t=>`<a class="ht" href="tour/${t.id}"><span class="ht-ic" aria-hidden="true">${esc(t.cover||"🧳")}</span><div><b>${esc(t.title)}</b><small class="mut">${esc(t.dest||"")} · ${+t.days} days${+t.nights?" / "+t.nights+" nights":""}</small><div><b>${inr(t.price_pp)}</b> <small class="mut">per person · by ${esc(t.agency)}${+t.verified?' <span class="vbadge">✓</span>':""}</small></div></div></a>`).join("");
}
homeView=function(){
 return `<section class="hero hero-travel"><div class="wrap"><span class="pill">Madhya Pradesh · Indore · Ujjain · Omkareshwar</span><h1>Cabs, stays &amp; tour packages</h1><p>Book a cab, a hotel or a complete trip with trusted, verified local agencies and hosts. Clear prices, and you pay them directly.</p></div></section>
 ${bar()}
 <div class="wrap"><section class="s" id="hstays"><div class="rowh"><h2>🏨 Stays you can book now</h2><a class="btn sm" href="stays.html">See all stays →</a></div><div class="hsg" id="hsList">${stayCards()}</div></section>
 <section class="s" id="book"><div class="rowh"><h2>🚖 ${S.pref&&S.pref.from?"Rides near "+esc(S.pref.from):"Rides available now"}</h2>${sortHtml()}</div>${S.pref&&S.pref.from?`<p class="mut" style="margin-top:-6px">Showing agencies in or around “${esc(S.pref.from)}”. <a href="#" id="hbClear">Show all</a></p>`:""}<div class="grid" id="vlist">${vlist()}</div></section>
 <section class="s" id="htours"><div class="rowh"><h2>🧳 Tour packages</h2><a class="btn sm" href="tours.html">All packages →</a></div><div class="htg" id="htList">${tourCards()}</div></section>
 ${seatsHtml()}
 ${promiseHtml()}
 <section class="s" id="agencies"><h2>${t("Choose an agency")}</h2><p class="mut">Open an agency's own page to see everything it offers.</p><div class="search"><input id="agq" type="search" placeholder="Agency name or city" maxlength="40" aria-label="Search agencies"></div><div class="grid" id="agList"><div class="skel"></div><div class="skel"></div></div></section>
 ${howHtml()}</div>`;
};
async function fillHome(){
 if(HS===null){try{HS=await api("stay_public")}catch(e){HS=[]}}
 if(HT===null){try{HT=await api("tour_public")}catch(e){HT=[]}}
 const a=$("#hsList"),b=$("#htList");if(a)a.innerHTML=stayCards();if(b)b.innerHTML=tourCards();
}
function note(m){const n=$("#hbNote");if(n)n.textContent=m||""}
function showReq(p){p=p||{};["cab","stay","tour","seat"].forEach(k=>{const f=$("#hb"+k[0].toUpperCase()+k.slice(1));if(f)f.hidden=true});const hh=document.querySelector(".hb-hint");if(hh)hh.hidden=true;const r=$("#hbReq");if(!r)return;r.hidden=false;
 if(p.kind)$("#rqK").value=p.kind;if(p.from)$("#rqF").value=p.from;if(p.to)$("#rqT").value=p.to;if(p.date)$("#rqD").value=p.date;if(p.people)$("#rqP").value=p.people;
 if(S.user){$("#rqN").value=S.user.name||"";$("#rqM").value=S.user.phone||""}note("");const a=document.querySelector(".hb-ask");if(a)a.hidden=true;setTimeout(()=>{r.scrollIntoView({behavior:"smooth",block:"center"});($("#rqN").value?$("#rqX"):$("#rqN")).focus()},80)}
function go(id){const el=document.getElementById(id);if(el)el.scrollIntoView({behavior:"smooth",block:"start"})}
const _bh=bindHome;bindHome=function(){
 _bh();if(S.ag)return;fillHome();
 const m=$("#main");
 m.querySelectorAll("[data-pick]").forEach(b=>b.onclick=()=>{const i=+b.dataset.pick,p=PICKS[i];PICK=i;TAB=p[0];
  m.querySelectorAll("[data-pick]").forEach(x=>{const on=x===b;x.classList.toggle("on",on);x.setAttribute("aria-pressed",on)});
  const h=m.querySelector(".hb-hint");if(h)h.hidden=true;const rq=$("#hbReq");if(rq)rq.hidden=true;const ak=document.querySelector(".hb-ask");if(ak)ak.hidden=false;
  ["cab","stay","tour","seat"].forEach(k=>{const f=$("#hb"+k[0].toUpperCase()+k.slice(1));if(f)f.hidden=k!==TAB});
  if(p[1]){const s=$("#hbSvc");if(s)s.value=p[1];S.svc=p[1];const vl=$("#vlist");if(vl)vl.innerHTML=vlist()}
  note("");const f=$("#hb"+TAB[0].toUpperCase()+TAB.slice(1));if(f){const x=f.querySelector("input:not([type=date]):not([type=time]):not([type=number])");if(x)setTimeout(()=>x.focus({preventScroll:true}),40)}});
 const co=$("#hsCo"),ci=$("#hsCi");if(ci)ci.onchange=()=>{co.min=addD(ci.value,1);if(co.value<=ci.value)co.value=addD(ci.value,1)};
 const fc=$("#hbCab");if(fc)fc.onsubmit=async e=>{e.preventDefault();const from=$("#hbFrom").value.trim(),svc=$("#hbSvc").value;
  S.pref={from:from,to:$("#hbTo").value.trim(),date:$("#hbDate").value,time:$("#hbTime").value,pickup:from};S.svc=svc;note("Searching…");
  try{S.list=from?await api("v7_catalog",null,{q:from}):await api("v7_catalog");}catch(x){note(x.message);return}
  const n=S.list.filter(v=>v.service===svc).length;
  if(!n){const pr={kind:"cab",from:from,to:S.pref.to,date:S.pref.date};if(from)S.list=await api("v7_catalog");render();setTimeout(()=>{showReq(pr);note(`No ${SV[svc].n.toLowerCase()} listed${from?" in “"+from+"”":""} yet. Send a request and local agencies will call you.`)},60);return}else note("");
  render();setTimeout(()=>{go("book");if(n)note(`${n} option${n>1?"s":""} found. Tap “Book now” on one.`)},60)};
 const fs=$("#hbStay");if(fs)fs.onsubmit=e=>{e.preventDefault();const p=new URLSearchParams({q:$("#hsQ").value.trim(),ci:$("#hsCi").value,co:$("#hsCo").value,g:$("#hsG").value||2});location.href="stays.html?"+p};
 const ft=$("#hbTour");if(ft)ft.onsubmit=e=>{e.preventDefault();const p=new URLSearchParams({q:$("#htQ").value.trim(),d:$("#htD").value,p:$("#htP").value||2});location.href="tours.html?"+p};
 const fp=$("#hbSeat");if(fp)fp.onsubmit=e=>{e.preventDefault();const f=$("#hpF").value.trim().toLowerCase(),to=$("#hpT").value.trim().toLowerCase(),d=$("#hpD").value;
  const hit=(S.deps||[]).filter(x=>(!f||String(x.from_city).toLowerCase().includes(f))&&(!to||String(x.to_city).toLowerCase().includes(to))&&(!d||x.depart_date===d));
  if(!hit.length){note("No shared trips match yet. Try another date, or book a cab instead.");return}
  const all=S.deps;S.deps=hit;render();S.deps=all;setTimeout(()=>{go("seats");note(`${hit.length} trip${hit.length>1?"s":""} found.`)},60)};
 const ak=$("#hbAsk");if(ak)ak.onclick=e=>{e.preventDefault();const P=S.pref||{};showReq({kind:TAB==="stay"?"stay":TAB==="tour"?"tour":TAB==="seat"?"seat":"cab",from:P.from,to:P.to,date:P.date})};
 const rc=$("#rqCancel");if(rc)rc.onclick=()=>{$("#hbReq").hidden=true;const f=TAB?$("#hb"+TAB[0].toUpperCase()+TAB.slice(1)):null;if(f)f.hidden=false;else{const h=m.querySelector(".hb-hint");if(h)h.hidden=false}const a=document.querySelector(".hb-ask");if(a)a.hidden=false;note("")};
 const rf=$("#hbReq");if(rf)rf.onsubmit=async e=>{e.preventDefault();const b=rf.querySelector("button.pri");b.disabled=true;
  try{await api("req_create",{kind:$("#rqK").value,from:$("#rqF").value.trim(),to:$("#rqT").value.trim(),date:$("#rqD").value,people:+$("#rqP").value||0,name:$("#rqN").value.trim(),phone:$("#rqM").value.trim(),note:$("#rqX").value.trim(),website:$("#rqW").value});
   rf.innerHTML='<div class="hb-done"><b>✅ Request sent.</b> Local agencies and hosts will call you on your number soon. You can keep browsing meanwhile.</div>';note("")}catch(x){b.disabled=false;note(x.message)}};
 const qq=new URLSearchParams(location.search);if(qq.get("req")&&!bindHome._rq){bindHome._rq=1;showReq({kind:qq.get("req"),from:qq.get("q")||"",date:qq.get("d")||""})}
 const cl=$("#hbClear");if(cl)cl.onclick=async e=>{e.preventDefault();S.pref=null;S.list=await api("v7_catalog");render()};
};
/* v8.3: lets the chat assistant (assets/bot.js) open the normal booking form with the details it collected */
window.MYBOOK=async(id,pre)=>{if(!S.list.find(x=>x.id===id)){try{S.list=await api("v7_catalog")}catch(e){}}S.pref=Object.assign({},S.pref||{},pre||{});openBook(id,pre)};
init();
})();
