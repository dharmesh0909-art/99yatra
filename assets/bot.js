/* 99yatra chat assistant (v8.3) — runs in the browser, no outside AI service.
   - Answers only 99yatra questions, from assets/bot-kb.js
   - Books: finds cabs / self-drive / two-wheelers / drivers, stays and tour packages with the site's own API,
     opens the normal booking form, or sends a travel request for the visitor.
   Load after bot-kb.js:  <script src="assets/bot-kb.js"></script><script src="assets/bot.js"></script> */
(()=>{
if(window.__myBot)return;window.__myBot=1;
const KB=window.BOT_KB||[],CITIES=window.BOT_CITIES||[];
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const inr=n=>"₹"+Math.round(+n||0).toLocaleString("en-IN");
const ymd=d=>new Date(d.getTime()-d.getTimezoneOffset()*60000).toISOString().slice(0,10);
const addDays=(s,n)=>{const d=new Date(s+"T00:00:00");d.setDate(d.getDate()+n);return ymd(d)};
const HOME=/\/(index\.html)?$/.test(location.pathname);
async function api(a,qs,body){const r=await fetch("api.php?a="+a+(qs?"&"+new URLSearchParams(qs):""),{method:body?"POST":"GET",headers:{"Content-Type":"application/json"},body:body?JSON.stringify(body):undefined,credentials:"same-origin"});let d;try{d=await r.json()}catch(e){throw new Error("Server error, please try again.")}if(!r.ok)throw new Error(d.error||"Something went wrong.");return d}

/* ---------- styles ---------- */
const st=document.createElement("style");st.textContent=`
.mb-fab{position:fixed;right:16px;bottom:18px;z-index:9998;width:60px;height:60px;border-radius:50%;border:0;cursor:pointer;background:linear-gradient(135deg,#1A2550,#3B4D9A);color:#fff;font-size:28px;box-shadow:0 10px 26px -8px rgba(17,26,59,.6),0 0 0 3px #F5B731}
.mb-fab:hover{transform:scale(1.05)}
.mb-win{position:fixed;right:16px;bottom:88px;z-index:9999;width:min(380px,calc(100vw - 24px));height:min(560px,calc(100dvh - 110px));background:#fff;border-radius:18px;box-shadow:0 24px 60px -18px rgba(17,26,59,.55),0 0 0 1px rgba(17,26,59,.08);display:flex;flex-direction:column;overflow:hidden;font-family:inherit}
.mb-win[hidden]{display:none}
.mb-hd{background:linear-gradient(135deg,#111A3B,#1A2550);color:#fff;padding:12px 14px;display:flex;align-items:center;gap:10px}
.mb-hd b{display:block;font-size:16px}.mb-hd small{opacity:.8;font-size:12px}
.mb-hd button{margin-left:auto;background:none;border:0;color:#fff;font-size:24px;cursor:pointer;line-height:1}
.mb-log{flex:1;overflow-y:auto;padding:12px;background:#f6f7fb;display:flex;flex-direction:column;gap:8px}
.mb-m{max-width:88%;padding:9px 12px;border-radius:14px;font-size:14.5px;line-height:1.4;white-space:pre-wrap;word-wrap:break-word}
.mb-b{background:#fff;color:#1d2433;border:1px solid #eceef5;align-self:flex-start;border-bottom-left-radius:4px}
.mb-u{background:#1A2550;color:#fff;align-self:flex-end;border-bottom-right-radius:4px}
.mb-ch{display:flex;flex-wrap:wrap;gap:6px;align-self:flex-start;max-width:100%}
.mb-ch button,.mb-ch a{border:1.5px solid #dfe3ee;background:#fff;color:#1A2550;border-radius:999px;padding:6px 12px;font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none}
.mb-ch button:hover,.mb-ch a:hover{border-color:#F5B731}
.mb-card{background:#fff;border:1px solid #eceef5;border-radius:12px;padding:9px 11px;align-self:stretch;display:flex;gap:10px;align-items:center;font-size:14px}
.mb-card div{flex:1;min-width:0}.mb-card small{color:#6b7280;display:block}
.mb-card button,.mb-card a{flex:none;background:#F5B731;color:#111A3B;border:0;border-radius:10px;padding:7px 12px;font:inherit;font-weight:700;font-size:13px;cursor:pointer;text-decoration:none}
.mb-f{display:flex;gap:6px;padding:10px;border-top:1px solid #eceef5;background:#fff}
.mb-f input{flex:1;min-width:0;font:inherit;font-size:15px;border:1.5px solid #dfe3ee;border-radius:12px;padding:10px 12px}
.mb-f input:focus{outline:none;border-color:#F5B731}
.mb-f button{border:0;border-radius:12px;background:#1A2550;color:#fff;font-size:18px;padding:0 14px;cursor:pointer}
.mb-typ{color:#6b7280;font-size:13px;align-self:flex-start}
@media(max-width:600px){.mb-fab{bottom:76px}.mb-win{bottom:146px}}`;
document.head.appendChild(st);

/* ---------- widget ---------- */
const fab=document.createElement("button");fab.className="mb-fab";fab.type="button";fab.setAttribute("aria-label","Chat with 99yatra assistant");fab.textContent="💬";
const win=document.createElement("section");win.className="mb-win";win.hidden=true;win.setAttribute("aria-label","99yatra assistant");
win.innerHTML=`<div class="mb-hd"><span style="font-size:26px">🙏</span><div><b>99yatra Sahayak</b><small>Booking aur portal se jude sawal</small></div><button type="button" aria-label="Close">×</button></div><div class="mb-log" role="log" aria-live="polite"></div><form class="mb-f"><input maxlength="300" placeholder="Likhiye… e.g. Indore se Ujjain cab kal" aria-label="Your message" autocomplete="off"><button aria-label="Send">➤</button></form>`;
document.body.append(fab,win);
const log=win.querySelector(".mb-log"),form=win.querySelector("form"),inp=form.querySelector("input");
let opened=false,HG=true;
fab.onclick=()=>{win.hidden=!win.hidden;if(!win.hidden){if(!opened){opened=true;greet()}setTimeout(()=>inp.focus(),50)}};
win.querySelector(".mb-hd button").onclick=()=>{win.hidden=true};
function add(cls,html){const d=document.createElement("div");d.className=cls;d.innerHTML=html;log.appendChild(d);log.scrollTop=log.scrollHeight;return d}
const say=t=>add("mb-m mb-b",esc(t));
const L=(en,hg)=>HG?hg:en;
function chips(list){const d=add("mb-ch","");list.forEach(c=>{let el;if(c.href){el=document.createElement("a");el.href=c.href}else{el=document.createElement("button");el.type="button";el.onclick=()=>{d.remove();if(c.say!==false)add("mb-m mb-u",esc(c.label));c.fn?c.fn():handle(c.text||c.label,true)}}el.textContent=c.label;d.appendChild(el)});return d}
function greet(){say(L("Namaste! I am the 99yatra assistant. I can book a cab, self-drive car, two-wheeler, driver, hotel or tour, and answer questions about the portal.","Namaste! Main 99yatra Sahayak hoon. Cab, self-drive car, two-wheeler, driver, hotel ya tour book kar sakta hoon, aur portal se jude sawalon ke jawab deta hoon."));menu()}
function menu(){chips([{label:"🚕 Cab",fn:()=>start("cab")},{label:"🚗 Self-drive",fn:()=>start("self_drive")},{label:"🛵 Two-wheeler",fn:()=>start("bike_rent")},{label:"🧑‍✈️ Driver",fn:()=>start("driver_hire")},{label:"🏨 Hotel / stay",fn:()=>start("stay")},{label:"🧳 Tour package",fn:()=>start("tour")},{label:"🧾 My bookings",href:"bookings.html"},{label:"❓ "+L("Other question","Aur sawal"),fn:()=>say(L("Type your question about 99yatra.","99yatra ke baare mein apna sawal likhiye."))}])}

/* ---------- understanding ---------- */
const HGW=/\b(kya|kaise|kaisa|hai|hain|ho|karna|karo|kare|karu|karun|chahiye|chaiye|mujhe|muje|mera|meri|kitna|kitne|mein|me|se|ka|ki|ke|kal|aaj|parso|nahi|haan|ji|bhai|gaadi|gadi|kiraya|wala|wali|bata|batao|dikhao)\b/i;
const ENW=/\b(i|i'm|i am|is|are|the|what|how|want|need|please|my|can|do|does|where|when|which|tomorrow|today|book a|for)\b/i;
const norm=s=>s.toLowerCase().replace(/[^\p{L}\p{N}\s\-\/]/gu," ").replace(/\s+/g," ").trim();
const SVCW=[["bike_rent",/\b(two[ -]?wheeler|bike|scooty|scooter|activa|dopahiya|motorcycle|bullet)\b/i],["self_drive",/\b(self[ -]?drive|khud chala|selfdrive|zoomcar|rent a car|car rent|car on rent)\b/i],["driver_hire",/\b(driver chahiye|driver hire|only driver|sirf driver|driver for|apni car|own car)\b/i],["stay",/\b(hotel|stay|room|hostel|dharamshala|dharmshala|homestay|villa|flat|resort|lodge|rukna|thaharna|kamra)\b/i],["tour",/\b(tour|package|packages|trip plan|darshan yatra)\b/i],["cab",/\b(cab|taxi|car|gaadi|gadi|innova|ertiga|dzire|tempo|traveller|ride|drop|pickup|airport)\b/i]];
const BOOKW=/\b(book|booking|chahiye|chaiye|chaahiye|karwa|karna|need|want|reserve|dhundo|find|search|dikhao|available)\b/i;
function svcOf(t){for(const[k,re]of SVCW)if(re.test(t))return k;return null}
function cityList(t){const low=" "+t.toLowerCase()+" ",hits=[];CITIES.forEach(c=>{const i=low.indexOf(c.toLowerCase());if(i>=0)hits.push([i,c])});hits.sort((a,b)=>a[0]-b[0]);return hits.map(h=>h[1])}
function places(t){
 let m=t.match(/from\s+([a-zऀ-ॿ .]+?)\s+to\s+([a-zऀ-ॿ .]+?)(?:\s+(?:on|kal|aaj|tomorrow|today|parso|\d)|$)/i);if(m)return{from:cap(m[1]),to:cap(m[2])};
 m=t.match(/([a-zऀ-ॿ]+)\s+se\s+([a-zऀ-ॿ]+)/i);if(m&&!/^(kal|aaj|mujhe|main|hum)$/i.test(m[1]))return{from:cap(m[1]),to:cap(m[2].replace(/(tak|ke|ka)$/i,""))};
 const c=cityList(t);return{from:c[0]||"",to:c[1]||""}}
const cap=s=>s.trim().replace(/\b(tak|ke liye|jana|jaana|hai)\b/gi,"").trim().replace(/\b\w/g,x=>x.toUpperCase());
function dateOf(t){const today=ymd(new Date());
 if(/\b(day after tomorrow|parso|parson)\b/i.test(t))return addDays(today,2);if(/\b(tomorrow|kal)\b/i.test(t))return addDays(today,1);if(/\b(today|aaj|abhi)\b/i.test(t))return today;
 let m=t.match(/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/);if(m)return`${m[1]}-${m[2].padStart(2,"0")}-${m[3].padStart(2,"0")}`;
 m=t.match(/\b(\d{1,2})[\/.\-](\d{1,2})(?:[\/.\-](\d{2,4}))?\b/);if(m){const y=m[3]?(m[3].length===2?"20"+m[3]:m[3]):today.slice(0,4);let d=`${y}-${m[2].padStart(2,"0")}-${m[1].padStart(2,"0")}`;if(!m[3]&&d<today)d=(+y+1)+d.slice(4);return d}
 return""}
function timeOf(t){const m=t.match(/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm|baje|bje)\b/i);if(!m)return"";let h=+m[1];const ap=m[3].toLowerCase();if(ap==="pm"&&h<12)h+=12;if(ap==="am"&&h===12)h=0;if(h>23)return"";return String(h).padStart(2,"0")+":"+(m[2]||"00")}
function kbAnswer(t){const n=" "+norm(t)+" ";let best=null,score=0;
 KB.forEach(e=>{let s=0;e.k.forEach(k=>{const kk=norm(k);if(!kk)return;if(n.includes(" "+kk+" ")||(kk.length>4&&n.includes(kk)))s+=kk.split(" ").length*2;else{const w=kk.split(" ");const part=w.filter(x=>x.length>2&&n.includes(" "+x+" ")).length;if(part)s+=part*.6}});if(s>score){score=s;best=e}});
 return score>=1.2?best:null}

/* ---------- booking flow ---------- */
let F=null;   // current booking form being filled in by chat
const NAMES={cab:["cab","cab"],self_drive:["self-drive car","self-drive car"],bike_rent:["two-wheeler (without driver)","two-wheeler (bina driver)"],driver_hire:["driver for your car","aapki car ke liye driver"],stay:["stay","stay/hotel"],tour:["tour package","tour package"]};
function start(k,pre){F=Object.assign({k},pre||{});ask()}
function ask(){
 const k=F.k;
 if(k==="tour"){if(!F.to&&!F.from){F.need="to";return say(L("Where do you want to go? (e.g. Omkareshwar, Shirdi, Mandu)","Kahan jaana hai? (jaise Omkareshwar, Shirdi, Mandu)"))}return findTours()}
 if(!F.from){F.need="from";return say(k==="stay"?L("Which city or place do you want to stay in?","Kis shehar ya jagah par rukna hai?"):k==="cab"?L("Where should the cab pick you up? (city or place)","Cab kahan se chahiye? (shehar ya jagah)"):L("In which city do you need it?","Kis shehar mein chahiye?"))}
 if(k==="cab"&&!F.to&&!F.skipTo){F.need="to";say(L("Where do you want to go?","Kahan tak jaana hai?"));return chips([{label:L("Local / not sure","Local / pata nahi"),fn:()=>{F.skipTo=1;ask()}}])}
 if(!F.date){F.need="date";say(k==="stay"?L("Check-in date?","Check-in kab hai?"):L("Which date?","Kis din chahiye?"));const t=ymd(new Date());return chips([{label:L("Today","Aaj"),text:t},{label:L("Tomorrow","Kal"),text:addDays(t,1)},{label:L("Day after","Parso"),text:addDays(t,2)}])}
 if(k==="stay"){if(!F.nights){F.need="nights";say(L("How many nights?","Kitni raat rukna hai?"));return chips(["1","2","3","4"].map(x=>({label:x,text:x})))}return findStays()}
 return findVehicles()}
function fill(t){
 const n=F.need;F.need=null;
 if(n==="from"||n==="to"){const c=cityList(t);F[n]=c[0]||cap(t);if(n==="from"&&c[1]&&F.k==="cab")F.to=c[1];const d=dateOf(t);if(d)F.date=d}
 else if(n==="date"){const d=dateOf(t)||(/^\d{4}-\d{2}-\d{2}$/.test(t.trim())?t.trim():"");if(!d){F.need="date";return say(L("Please give a date like 25/12 or say today / tomorrow.","Tareekh aise likhiye: 25/12, ya aaj / kal."))}if(d<ymd(new Date())){F.need="date";return say(L("That date has passed. Please choose a date from today.","Ye tareekh nikal chuki hai. Aaj ya aage ki tareekh chuniye."))}F.date=d;const tm=timeOf(t);if(tm)F.time=tm}
 else if(n==="nights"){const x=parseInt(t,10);if(!(x>0&&x<31)){F.need="nights";return say(L("Please type a number of nights, e.g. 2.","Kitni raat — number likhiye, jaise 2."))}F.nights=x}
 else if(n==="name"){if(t.trim().length<2){F.need="name";return say(L("Please write your name.","Apna naam likhiye."))}F.name=t.trim();F.need="phone";return say(L("Your 10-digit mobile number?","Aapka 10 ank ka mobile number?"))}
 else if(n==="phone"){const p=t.replace(/\D/g,"").replace(/^91(?=\d{10}$)/,"");if(!/^[6-9]\d{9}$/.test(p)){F.need="phone";return say(L("Please enter a valid 10-digit mobile number.","Sahi 10 ank ka mobile number likhiye."))}F.phone=p;return sendReq()}
 ask()}
async function findVehicles(){
 F.done=1;const k=F.k,typ=add("mb-typ",L("Searching…","Dhoondh raha hoon…"));
 let l=[];try{l=await api("v7_catalog",{service:k,q:F.from});if(!l.length)l=(await api("v7_catalog",{service:k})).filter(v=>!F.from||String(v.city||"").toLowerCase().includes(F.from.toLowerCase()))}catch(e){typ.remove();return say(e.message)}
 typ.remove();
 if(!l.length){say(L(`No ${NAMES[k][0]} is listed in ${F.from} yet. I can send your request to local agencies — they will call you.`,`${F.from} mein abhi koi ${NAMES[k][1]} listed nahi hai. Main aapki request local agencies ko bhej sakta hoon — wo aapko call karenge.`));return offerReq()}
 const unit={cab:"km",self_drive:"day",bike_rent:"day",driver_hire:"day"}[k]||"km";
 say(L(`Found ${l.length} option${l.length>1?"s":""} in ${F.from}${F.to?" → "+F.to:""} for ${fmtD(F.date)}. Tap “Book” to open the booking form with your details filled in.`,`${F.from}${F.to?" → "+F.to:""} ke liye ${fmtD(F.date)} ko ${l.length} option mile. “Book” dabaiye, booking form aapki details ke saath khulega.`));
 l.slice(0,5).forEach(v=>{const c=add("mb-card",`<div><b>${esc(v.name)}</b><small>${esc(v.agency||"")}${+v.rating?" · ★ "+v.rating:""}${+v.verified?" · ✓ Verified":""}</small><small><b>${inr(v.rate)}</b>/${unit}${+v.deposit?" · "+inr(v.deposit)+" "+L("refundable deposit","refundable deposit"):""}</small></div><button type="button">Book</button>`);c.querySelector("button").onclick=()=>book(v)});
 if(l.length>5)chips([{label:L("See all on the page","Page par sab dekhiye"),href:"./#book"}]);
 chips([{label:L("Send a request instead","Request bhejiye"),fn:offerReq},{label:L("Start again","Naya search"),fn:()=>{F=null;menu()}}])}
function book(v){
 const pre={from:F.from,to:F.to||"",pickup:F.from,date:F.date};if(F.time)pre.time=F.time;
 if(HOME&&typeof window.MYBOOK==="function"){win.hidden=true;window.MYBOOK(v.id,pre);return}
 try{sessionStorage.setItem("my_draft",JSON.stringify({vid:v.id,f:pre}))}catch(e){}
 location.href="./?v="+v.id}
async function findStays(){
 F.done=1; const typ=add("mb-typ",L("Searching stays…","Stay dhoondh raha hoon…"));let l=[];
 try{l=await api("stay_public",{q:F.from})}catch(e){typ.remove();return say(e.message)}typ.remove();
 const co=addDays(F.date,F.nights||1),qs=new URLSearchParams({q:F.from,ci:F.date,co,g:F.guests||2});
 if(!l.length){say(L(`No stay is listed in ${F.from} yet. I can send your request to local hosts.`,`${F.from} mein abhi koi stay listed nahi hai. Main aapki request local hosts ko bhej sakta hoon.`));return offerReq()}
 say(L(`Stays in ${F.from}, ${fmtD(F.date)} to ${fmtD(co)}:`,`${F.from} mein stay, ${fmtD(F.date)} se ${fmtD(co)}:`));
 l.slice(0,5).forEach(s=>add("mb-card",`<div><b>${esc(s.name)}</b><small>${esc(s.area?s.area+", ":"")}${esc(s.city||"")}${+s.instant?" · ⚡ Instant":""}</small>${+s.from_price?`<small><b>${inr(s.from_price)}</b> / night</small>`:""}</div><a href="stays.html?${qs}#s${s.id}">${L("Open","Kholiye")}</a>`));
 chips([{label:L("All stays here","Yahan ke sab stay"),href:"stays.html?"+qs},{label:L("Start again","Naya search"),fn:()=>{F=null;menu()}}])}
async function findTours(){
 F.done=1; const q=F.to||F.from,typ=add("mb-typ",L("Searching packages…","Package dhoondh raha hoon…"));let l=[];
 try{l=await api("tour_public",{q})}catch(e){typ.remove();return say(e.message)}typ.remove();
 if(!l.length){say(L(`No tour package for “${q}” yet. I can send your request to agencies.`,`“${q}” ke liye abhi koi package nahi hai. Main aapki request agencies ko bhej sakta hoon.`));return offerReq()}
 say(L(`Tour packages for “${q}”:`,`“${q}” ke tour package:`));
 l.slice(0,5).forEach(t=>add("mb-card",`<div><b>${esc(t.title)}</b><small>${+t.days} days${+t.nights?" / "+t.nights+" nights":""} · ${esc(t.agency||"")}</small><small><b>${inr(t.price_pp)}</b> ${L("per person","prati vyakti")}</small></div><a href="tour/${+t.id}">${L("View","Dekhiye")}</a>`));
 chips([{label:L("All packages","Sab package"),href:"tours.html?"+new URLSearchParams({q})},{label:L("Start again","Naya search"),fn:()=>{F=null;menu()}}])}
function offerReq(){chips([{label:L("Yes, send request","Haan, request bhejo"),fn:()=>{F.need="name";say(L("Your name?","Aapka naam?"))}},{label:L("No","Nahi"),fn:()=>{F=null;menu()}}])}
async function sendReq(){
 const kind=F.k==="stay"?"stay":F.k==="tour"?"tour":"cab";
 const note=[F.k&&NAMES[F.k]?NAMES[F.k][0]:"",F.nights?F.nights+" night(s)":"",F.time?"time "+F.time:"","(sent from chat)"].filter(Boolean).join(", ");
 try{await api("req_create",null,{kind,from:F.from||F.to||"",to:(F.k==="stay"||F.k==="tour")?"":(F.to||""),date:F.date||"",people:F.guests||2,name:F.name,phone:F.phone,note,website:""});
  say(L("✅ Request sent. Local agencies and hosts will call you on "+F.phone+" soon.","✅ Request chali gayi. Local agencies aur hosts jaldi hi "+F.phone+" par call karenge."));F=null;menu()}
 catch(e){say(e.message);F.need=null}}
const fmtD=d=>{try{return new Date(d+"T00:00:00").toLocaleDateString("en-IN",{weekday:"short",day:"numeric",month:"short"})}catch(e){return d}};

/* ---------- main ---------- */
function handle(text,fromChip){
 const t=text.trim();if(!t)return;
 if(!fromChip){if(HGW.test(t)||/[ऀ-ॿ]/.test(t))HG=true;else if(ENW.test(t))HG=false}
 if(/^(hi|hello|hey|namaste|namaskar|ram ram|jai shree|helo|hii+)\b/i.test(t)&&!svcOf(t)){F=null;return greet()}
 if(/^(menu|start|restart|cancel this|band karo|chhodo|reset)$/i.test(t)){F=null;say(L("Okay. What would you like to do?","Theek hai. Kya karna hai?"));return menu()}
 if(/^(thanks|thank you|dhanyavad|dhanyawad|shukriya|ok thanks)\b/i.test(t))return say(L("You're welcome! Happy journey 🙏","Aapka swagat hai! Shubh yatra 🙏"));
 if(F&&F.need){
  /* a new request or a portal question in the middle of a booking: answer that instead of insisting */
  const ks=svcOf(t),kb=kbAnswer(t),looksAnswer=F.need==="date"?!!dateOf(t):F.need==="nights"?/^\s*\d{1,2}\b/.test(t):F.need==="phone"?/\d{10}/.test(t.replace(/\D/g,"")):true;
  if(!looksAnswer&&(ks||kb)){
   if(kb&&(!ks||ks===F.k)){say(HG?kb.h:kb.a);if(kb.go)chips([{label:kb.go[0],href:kb.go[1]}]);return}   // answer, keep waiting for the same detail
   F.need=null;if(ks&&ks!==F.k)F=null}
  else if(!looksAnswer&&(F.need==="date"||F.need==="nights")&&F.miss){F.miss=0;say(L("Let's start again. What would you like to do?","Chaliye phir se shuru karte hain. Kya karna hai?"));F=null;return menu()}
  else{if(!looksAnswer)F.miss=1;return fill(t)}}
 const k=svcOf(t),info=kbAnswer(t),wantsBook=BOOKW.test(t)||!!cityList(t).length||/\bse\b/i.test(t);
 if(k&&(wantsBook||!info)&&!/\b(kaise|how|kya hai|what is|policy|rule)\b/i.test(t)){
  const p=places(t),d=dateOf(t),tm=timeOf(t),pre={};
  if(k==="tour"){pre.to=p.to||p.from}else{pre.from=p.from;if(k==="cab")pre.to=p.to}
  if(d)pre.date=d;if(tm)pre.time=tm;const g=t.match(/\b(\d{1,2})\s*(guests?|log|people|persons?|adults?|jan)\b/i);if(g)pre.guests=+g[1];
  const nn=t.match(/\b(\d{1,2})\s*(nights?|raat|din|days?)\b/i);if(nn&&k==="stay")pre.nights=+nn[1];
  return start(k,pre)}
 if(info){say(HG?info.h:info.a);if(info.go)chips([{label:info.go[0],href:info.go[1]}]);return}
 if(F&&!F.done)return ask();
 say(L("Sorry, I can only help with 99yatra — bookings, stays, tours, payments, cancellations and your account. Try one of these:","Maaf kijiye, main sirf 99yatra se jude kaam mein madad karta hoon — booking, stay, tour, payment, cancellation aur account. Inmein se chuniye:"));menu()}
form.onsubmit=e=>{e.preventDefault();const v=inp.value;if(!v.trim())return;inp.value="";add("mb-m mb-u",esc(v));handle(v,false)};
})();
