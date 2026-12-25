/* 99yatra Social. Feed, posts with photos, polls, road alerts, questions, reviews of real trips,
   profiles, follow and connect, notifications, search, trending. Text rules (no phone numbers, emails or links) are enforced by the server. */
(()=>{
"use strict";
const $=s=>document.querySelector(s);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
let S={dm:false,live:0,video:false,videoMb:40,dmn:0,user:null,otp:false,scope:"all",posts:[],more:false,busy:false,notif:0,lang:"en",skew:0,view:"feed",prof:null};
try{S.lang=localStorage.getItem("my_lang")||"en"}catch(e){}

const TYPES={story:["📖","Story"],tip:["💡","Tip"],question:["❓","Question"],poll:["📊","Poll"],review:["⭐","Review"],alert:["⚠️","Road alert"]};
const ALERTS={jam:["🚗","Traffic jam"],accident:["🚨","Accident"],blocked:["⛔","Road blocked"],badroad:["🕳️","Bad road"],police:["👮","Police checking"],toll:["🧾","Toll problem"],weather:["🌧️","Weather"],fuel:["⛽","Fuel or CNG"],other:["ℹ️","Other"]};
const REACT={like:["👍","Like"],love:["❤️","Love"],helpful:["🙏","Helpful"],wow:["😮","Wow"]};

/* ---------- api ---------- */
async function api(a,body,qs){
 const u="api.php?a="+a+(qs?"&"+new URLSearchParams(qs):"");
 let r;try{r=await fetch(u,{method:body?"POST":"GET",headers:{"Content-Type":"application/json"},body:body?JSON.stringify(body):undefined})}catch(e){throw new Error("No internet connection. Please try again.")}
 const st=r.headers.get("X-Server-Time");if(st){const t=Date.parse(st.replace(" ","T"));if(!isNaN(t))S.skew=t-Date.now()}
 let d;try{d=await r.json()}catch(e){throw new Error("Server error. Please try again in a moment.")}
 if(!r.ok)throw Object.assign(new Error(d.error||"Something went wrong."),{status:r.status});return d}
function toast(m){const e=$("#toast");e.textContent=m;e.style.display="block";clearTimeout(e._t);e._t=setTimeout(()=>e.style.display="none",3200)}
const sh=$("#sheet");
function sheet(title,body,foot){sh.innerHTML=`<div class="in"><header><h2 id="shT">${title}</h2><button class="xb" aria-label="Close" data-close>×</button></header><div class="body">${body}</div>${foot?`<div class="ft">${foot}</div>`:""}</div>`;if(!sh.open)sh.showModal()}
const closeSheet=()=>{if(sh.open)sh.close()};
sh.addEventListener("click",e=>{if(e.target===sh||e.target.closest("[data-close]"))closeSheet()});
function need(fn){if(S.user)return fn();authSheet(fn)}

/* ---------- small helpers ---------- */
function ago(ts){
 const t=Date.parse(String(ts).replace(" ","T"));if(isNaN(t))return"";
 const s=Math.max(0,Math.round((Date.now()+S.skew-t)/1000));
 if(s<60)return"just now";if(s<3600)return Math.floor(s/60)+" min ago";if(s<86400)return Math.floor(s/3600)+" h ago";if(s<604800)return Math.floor(s/86400)+" d ago";
 return new Date(t).toLocaleDateString("en-IN",{day:"numeric",month:"short"})}
function left(ts){const t=Date.parse(String(ts).replace(" ","T"));if(isNaN(t))return"";const s=Math.round((t-(Date.now()+S.skew))/1000);if(s<=0)return"ended";if(s<3600)return"ends in "+Math.max(1,Math.floor(s/60))+" min";if(s<86400)return"ends in "+Math.floor(s/3600)+" h";return"ends in "+Math.floor(s/86400)+" d"}
const tagify=t=>esc(t).replace(/#([\p{L}\p{N}_]{2,30})/gu,(m,g)=>`<a href="#t=${encodeURIComponent(g.toLowerCase())}">#${g}</a>`).replace(/\n/g,"<br>");
function av(u,size){size=size||40;const ini=(u.name||"?").trim().charAt(0).toUpperCase();
 return u.avatar?`<img class="av" width="${size}" height="${size}" alt="" loading="lazy" src="api.php?a=s2_img&u=${u.id}">`:`<span class="av" style="width:${size}px;height:${size}px;font-size:${Math.round(size*.45)}px" aria-hidden="true">${esc(ini)}</span>`}
async function shrink(file,max,q){
 let b;try{b=await createImageBitmap(file)}catch(e){b=await new Promise((ok,no)=>{const i=new Image();i.onload=()=>ok(i);i.onerror=no;i.src=URL.createObjectURL(file)})}
 const w=b.width||b.naturalWidth,h=b.height||b.naturalHeight,s=Math.min(1,max/Math.max(w,h)),c=document.createElement("canvas");c.width=Math.round(w*s);c.height=Math.round(h*s);c.getContext("2d").drawImage(b,0,0,c.width,c.height);return c.toDataURL("image/jpeg",q||.72)}

/* ---------- start ---------- */
async function init(){
 $("#lang").onclick=()=>{S.lang=S.lang==="hi"?"en":"hi";try{localStorage.setItem("my_lang",S.lang)}catch(e){}if(window.MYHI)MYHI.set("en");chrome();render();if(window.MYHI)MYHI.set(S.lang)};
 $("#authBtn").onclick=()=>S.user?logout():authSheet();
 $("#bell").onclick=()=>need(notifSheet);$("#dmb").onclick=()=>need(inboxSheet);$("#sBtn").onclick=searchSheet;$("#fab").onclick=()=>need(()=>composeSheet());
 addEventListener("hashchange",render);
 try{S.otp=!!(await api("info")).otp}catch(e){}
 try{S.user=await api("me",null,{portal:"customer"})}catch(e){}
 try{const st=await api("s2_dm_status");S.dm=!!st.on;S.live=st.live||0;S.video=!!st.video;S.videoMb=st.video_mb||40}catch(e){}
 chrome();if(window.MYHI)MYHI.set(S.lang);
 render();ticker();trending();pollNotif();
 setInterval(()=>{if(!document.hidden){pollNotif();ticker()}},60000);
}
function chrome(){
 $("#authBtn").textContent=S.user?(S.lang==="hi"?"लॉग आउट":"Log out"):(S.lang==="hi"?"लॉगिन":"Log in");
 $("#bell").hidden=!S.user;$("#dmb").hidden=!(S.user&&S.dm);$("#lang").textContent=S.lang==="hi"?"English":"हिन्दी";document.documentElement.lang=S.lang}
async function logout(){try{await api("logout",{})}catch(e){}S.user=null;S.notif=0;chrome();bell();render();toast("Logged out.")}
async function pollNotif(){if(!S.user)return;try{S.notif=(await api("s2_notif_count")).n}catch(e){}if(S.dm){try{S.dmn=(await api("s2_dm_unread")).n}catch(e){}}bell()}
function bell(){const b=$("#bn");b.hidden=!S.notif;b.textContent=S.notif>99?"99+":S.notif;const d=$("#dn");d.hidden=!S.dmn;d.textContent=S.dmn>99?"99+":S.dmn}
async function ticker(){
 const el=$("#ticker");let l=[];try{l=await api("s2_ticker")}catch(e){}
 clearInterval(ticker._t);if(!l.length){el.hidden=true;return}
 el.hidden=false;let i=0;const show=()=>{const a=l[i%l.length];el.innerHTML=`<a href="#p=${a.id}"><b>${(ALERTS[a.akind]||ALERTS.other)[0]} ${esc((ALERTS[a.akind]||ALERTS.other)[1])}</b><span>${esc(a.place||"")}: ${esc(a.body)}</span><span class="sub">${esc(ago(a.created_at))}</span></a>`;i++};
 show();if(l.length>1&&!matchMedia("(prefers-reduced-motion:reduce)").matches)ticker._t=setInterval(show,4500)}

/* ---------- routing ---------- */
function route(){const h=location.hash.slice(1);const m=h.match(/^(u|t|p)=(.+)$/);return m?{k:m[1],v:decodeURIComponent(m[2])}:{k:"feed"}}
function render(){
 const r=route(),col=$("#col");S.posts=[];S.more=false;
 if(r.k==="u")return profileView(+r.v);
 if(r.k==="t"){col.innerHTML=`<h1 style="font-size:24px;margin:4px 0 12px">#${esc(r.v)}</h1><a href="#" class="sub">← Back to the feed</a><div id="feed"></div><p style="text-align:center"><button class="btn" id="more" hidden>Load more</button></p>`;S.scope="tag";S.tag=r.v;return loadFeed(true)}
 if(r.k==="p"){col.innerHTML=`<a href="#" class="sub">← Back to the feed</a><div id="feed"></div>`;S.scope="post";S.pid=r.v;return loadFeed(true)}
 const tabs=[["all","For you"],["following","Following"],["trending","Trending"],["alerts","Road alerts"],["questions","Questions"],["saved","Saved"]];
 if(!tabs.find(t=>t[0]===S.scope)||["tag","post","user"].includes(S.scope))S.scope="all";
 col.innerHTML=`<div class="tabs" role="tablist" aria-label="Feed">${tabs.map(t=>`<button role="tab" data-scope="${t[0]}" aria-selected="${S.scope===t[0]}">${t[1]}</button>`).join("")}</div>
 <div class="tchips" id="tchips"></div>
 <button class="card launch" id="launch">${S.user?av({name:S.user.name,id:S.user.id},40):'<span class="av" style="width:40px;height:40px" aria-hidden="true">✏️</span>'}<span>Share a story, ask a question, warn about the road…</span></button>
 <div id="feed" aria-live="polite"></div><p style="text-align:center"><button class="btn" id="more" hidden>Load more</button></p>`;
 trendChips();loadFeed(true)}
function trendChips(){const t=S.trend;const el=$("#tchips");if(el&&t)el.innerHTML=t.tags.map(x=>`<a href="#t=${encodeURIComponent(x.tag)}">#${esc(x.tag)}</a>`).join("")}

/* ---------- feed ---------- */
async function loadFeed(reset){
 if(S.busy)return;S.busy=true;const f=$("#feed");
 if(reset){S.posts=[];f.innerHTML='<div class="skel"></div><div class="skel" style="margin-top:12px"></div>'}
 try{
  const q={scope:S.scope};
  if(S.scope==="tag")q.tag=S.tag;if(S.scope==="post")q.id=S.pid;if(S.scope==="user")q.user_id=S.uid;
  if(!reset&&S.posts.length&&!["trending","post"].includes(S.scope))q.before=S.posts[S.posts.length-1].id;
  const d=await api("s2_feed",null,q);S.posts=reset?d.posts:S.posts.concat(d.posts);S.more=d.more;
  f.innerHTML=S.posts.length?S.posts.map(post).join(""):emptyText();
  const m=$("#more");if(m)m.hidden=!S.more;
 }catch(e){
  f.innerHTML=e.status===401?`<div class="empty2"><p>Please log in to see this.</p><button class="btn pri" id="lgin">Log in</button></div>`:`<div class="card">${esc(e.message)} <button class="btn sm" id="retry">Try again</button></div>`;
 }
 S.busy=false}
function emptyText(){
 const m={following:"Follow people and agencies to see their posts here.",saved:"Posts you save will be here.",alerts:"No road alerts right now. Safe travels!",questions:"No questions yet. Ask the first one!",tag:"No posts with this tag yet."}[S.scope];
 return`<div class="empty2">${m||"Nothing here yet. Be the first to share a trip story!"}</div>`}

/* ---------- one post ---------- */
function post(p){
 const u=p.user,t=TYPES[p.type]||TYPES.story,mine=u.me;
 let h=`<article class="card post ${p.type==="alert"?"alertp":""}" id="p${p.id}" data-id="${p.id}">
 <div class="phd"><a href="#u=${u.id}" aria-label="Profile of ${esc(u.name)}">${av(u,44)}</a><div class="who"><a class="nm" href="#u=${u.id}">${esc(u.name)}</a>${u.badges.map(b=>`<span class="bdg">${esc(b)}</span>`).join("")}<div class="sub">${esc(ago(p.at))}${p.edited?" · edited":""}${p.vis==="connections"?" · 🔒 Connections":""}${p.place?` · 📍 ${esc(p.place)}`:""}</div></div>
 ${!mine&&!u.follow?`<button class="btn sm" data-act="follow" data-uid="${u.id}">Follow</button>`:""}<button class="pillb" style="padding:0 10px" data-act="menu" aria-label="More options">⋯</button></div>
 <span class="tp ${p.type}" style="margin-top:8px">${t[0]} ${t[1]}</span>`;
 if(p.type==="alert"){const a=p.alert,k=ALERTS[a.kind]||ALERTS.other;h+=`<div class="pbody"><b>${k[0]} ${esc(k[1])}</b>${p.place?" at "+esc(p.place):""}</div>`}
 if(p.type==="review"&&p.review){const r=p.review;h+=`<div class="rvw"><span class="stars" aria-label="${r.rating} out of 5">${"★".repeat(r.rating)}${"☆".repeat(5-r.rating)}</span> <b>✔ Verified trip</b>${r.route?" · "+esc(r.route):""}<br>${r.slug?`Reviewed <a href="./?a=${esc(r.slug)}">${esc(r.agency)}</a>`:`Reviewed ${esc(r.agency||"")}`}</div>`}
 h+=`<div class="pbody">${tagify(p.body)}</div>`;
 {const dl=(String(p.body||"").match(/https:\/\/drive\.google\.com\/file\/d\/[\w-]{20,}/g)||[]).slice(0,4);dl.forEach(u=>{h+=`<iframe src="${u.replace(/^.*\/d\//,"https://drive.google.com/file/d/")}/preview" loading="lazy" allow="autoplay" title="Photo or video from Google Drive" style="width:100%;aspect-ratio:16/10;border:0;border-radius:14px;margin-top:8px;background:#000"></iframe>`})}
 if(p.media.length)h+=`<div class="gal n${p.media.length}">${p.media.map((m,i)=>`<img loading="lazy" alt="Photo ${i+1} of ${p.media.length}" data-act="zoom" data-i="${i}" src="api.php?a=s2_img&m=${m}">`).join("")}</div>`;
if(p.video)h+=`<video controls preload="none" playsinline aria-label="Video" ${p.video.poster?`poster="api.php?a=s2_vid&id=${p.video.id}&p=1"`:""} src="api.php?a=s2_vid&id=${p.video.id}" style="width:100%;max-height:480px;border-radius:14px;background:#000;margin:8px 0"></video>`;
 if(p.type==="poll"&&p.poll){const q=p.poll,show=q.mine!=null||q.ended||mine;
  h+=`<div class="poll">${q.options.map(o=>{const pc=q.total?Math.round(o.votes*100/q.total):0;return show?`<div class="bar2 ${q.mine===o.id?"me":""}"><i style="width:${pc}%"></i><span>${esc(o.label)}${q.mine===o.id?" ✔":""}</span><span>${pc}%</span></div>`:`<button class="opt" data-act="vote" data-o="${o.id}">${esc(o.label)}</button>`}).join("")}<div class="sub">${q.total} vote${q.total===1?"":"s"} · ${q.ended?"Poll ended":esc(left(q.ends))}</div></div>`}
 if(p.type==="alert"){const a=p.alert;h+=`<div class="alertbox"><div class="sub">${a.expired?"This alert has ended.":esc(left(a.expires))+" · Is it still there?"}</div>${a.expired?"":`<div class="chk"><button data-act="confirm" data-s="1" aria-pressed="${a.mine===1}">Yes, still there (${a.yes})</button><button data-act="confirm" data-s="0" aria-pressed="${a.mine===0}">No, cleared (${a.no})</button></div>`}</div>`}
 if(p.type==="question"&&p.best)h+=`<div class="sub" style="color:var(--ok);font-weight:700">✔ Answered</div>`;
 const top=Object.keys(p.react||{}).sort((a,b)=>p.react[b]-p.react[a]).slice(0,3).map(k=>(REACT[k]||REACT.like)[0]).join("");
 h+=`<div class="stats"><span>${top} ${p.reactions||0}</span><span data-act="comments" style="cursor:pointer">${p.comments} comment${p.comments===1?"":"s"}</span></div>
 <div class="pact"><button data-act="react" class="${p.mine?"on":""}" aria-pressed="${!!p.mine}">${p.mine?(REACT[p.mine]||REACT.like)[0]:"👍"} ${p.mine?(REACT[p.mine]||REACT.like)[1]:"Like"}</button><button data-act="picker" aria-label="More reactions">▾</button><button data-act="comments">💬 ${p.type==="question"?"Answer":"Comment"}</button><button data-act="save" class="${p.saved?"on":""}">${p.saved?"🔖 Saved":"🔖 Save"}</button><button data-act="share">↗ Share</button></div>
 <div class="cm" hidden></div></article>`;
 return h}
function byId(id){return S.posts.find(x=>x.id===+id)}
function redraw(id){const p=byId(id),el=$("#p"+id);if(p&&el){const open=!el.querySelector(".cm").hidden;const d=document.createElement("div");d.innerHTML=post(p);const n=d.firstElementChild;el.replaceWith(n);if(window.MYHI&&S.lang==="hi")MYHI.set("hi");if(open)toggleComments(id,true)}}

/* ---------- clicks in the feed ---------- */
document.addEventListener("click",async e=>{
 const t=e.target;
 if(t.id==="retry"||t.id==="lgin"){t.id==="lgin"?authSheet(render):loadFeed(true);return}
 if(t.id==="more"){loadFeed(false);return}
 if(t.id==="launch"||t.closest("#launch")){need(()=>composeSheet());return}
 const tb=t.closest("[data-scope]");if(tb){S.scope=tb.dataset.scope;location.hash="";document.querySelectorAll("[data-scope]").forEach(b=>b.setAttribute("aria-selected",b===tb));loadFeed(true);return}
 const a=t.closest("[data-act]");if(!a)return;
 const card=a.closest(".post"),id=card?+card.dataset.id:0,p=id?byId(id):null,act=a.dataset.act;
 document.querySelectorAll(".rpick").forEach(x=>{if(act!=="picker"&&act!=="pick")x.remove()});
 try{
  if(act==="react")return need(()=>react(id,"like"));
  if(act==="picker"){const ex=card.querySelector(".rpick");if(ex)return ex.remove();const d=document.createElement("div");d.className="rpick";d.setAttribute("role","group");d.innerHTML=Object.keys(REACT).map(k=>`<button data-act="pick" data-k="${k}" aria-label="${REACT[k][1]}">${REACT[k][0]}</button>`).join("");card.querySelector(".pact").appendChild(d);return}
  if(act==="pick")return need(()=>react(id,a.dataset.k));
  if(act==="comments")return toggleComments(id);
  if(act==="save")return need(async()=>{const r=await api("s2_save",{id});p.saved=r.saved;redraw(id);toast(r.saved?"Saved.":"Removed from saved.")});
  if(act==="share"){const u=location.origin+location.pathname+"#p="+id;if(navigator.share)navigator.share({title:"99yatra Social",url:u}).catch(()=>{});else if(navigator.clipboard)navigator.clipboard.writeText(u).then(()=>toast("Link copied."));return}
  if(act==="follow")return need(async()=>{await api("s2_follow",{user_id:+a.dataset.uid});S.posts.forEach(x=>{if(x.user.id===+a.dataset.uid)x.user.follow=1});S.posts.forEach(x=>redraw(x.id));toast("Following.")});
  if(act==="vote")return need(async()=>{const r=await api("s2_vote",{id,opt:+a.dataset.o});p.poll=Object.assign(p.poll,r);redraw(id)});
  if(act==="confirm")return need(async()=>{const r=await api("s2_confirm",{id,still:+a.dataset.s});Object.assign(p.alert,r);redraw(id)});
  if(act==="menu")return menuSheet(p);
  if(act==="zoom")return zoom(p,+a.dataset.i);
  if(act==="cbest")return need(async()=>{await api("s2_best",{id,comment_id:+a.dataset.c});p.best=+a.dataset.c;redraw(id);toast("Best answer chosen.")});
  if(act==="cdel"){await api("soc_comment_del",{id:+a.dataset.c});p.comments=Math.max(0,p.comments-1);redraw(id);return}
  if(act==="cedit")return cEdit(id,+a.dataset.c);
  if(act==="creply"){const b=card.querySelector(".cin input");b.dataset.parent=a.dataset.c;b.placeholder="Reply to "+a.dataset.n+"…";b.focus();return}
  if(act==="csend")return need(()=>cSend(id,card));
 }catch(x){if(x.status===401){S.user=null;chrome();authSheet()}else toast(x.message)}
});
document.addEventListener("keydown",e=>{if(e.key==="Enter"&&e.target.closest(".cin input")){e.preventDefault();const c=e.target.closest(".post");need(()=>cSend(+c.dataset.id,c))}});
async function react(id,k){const p=byId(id),r=await api("s2_react",{id,kind:k});p.mine=r.mine;p.react=r.react;p.reactions=r.reactions;redraw(id)}

/* ---------- comments ---------- */
async function toggleComments(id,keep){
 const el=$("#p"+id+" .cm"),p=byId(id);if(!keep&&!el.hidden){el.hidden=true;return}
 el.hidden=false;el.innerHTML='<div class="skel" style="height:60px"></div>';
 try{
  const d=await api("s2_comments",null,{id}),one=c=>`<div class="c1 ${c.parent?"rep":""}"><a href="#u=${c.user_id}">${av({name:c.name,id:c.user_id},32)}</a><div style="flex:1;min-width:0"><div class="cb ${c.best?"best":""}"><div class="nm">${esc(c.name)}${c.badge?`<span class="bdg">${esc(c.badge)}</span>`:""}${c.best?'<span class="bdg" style="background:var(--ok);color:#fff">✔ Best answer</span>':""}</div><div class="tx">${tagify(c.body)}</div></div><div class="ca"><span>${esc(ago(c.at))}${c.edited?" · edited":""}</span><button data-act="creply" data-c="${c.parent||c.id}" data-n="${esc(c.name)}">Reply</button>${d.owner&&p.type==="question"&&!c.best&&!c.parent?`<button data-act="cbest" data-c="${c.id}">Mark best</button>`:""}${c.mine?`<button data-act="cedit" data-c="${c.id}">Edit</button><button data-act="cdel" data-c="${c.id}">Delete</button>`:""}</div></div></div>`;
  el.innerHTML=(d.comments.length?d.comments.map(c=>one(c)+c.replies.map(r=>one(Object.assign(r,{parent:c.id}))).join("")).join(""):`<div class="sub">${p.type==="question"?"No answers yet. Be the first to help.":"No comments yet."}</div>`)+
   `<div class="cin"><input maxlength="300" placeholder="${p.type==="question"?"Write an answer…":"Write a comment…"}" aria-label="Comment"><button class="btn pri sm" data-act="csend">Send</button></div><div class="err" role="alert"></div>`;
  if(window.MYHI&&S.lang==="hi")MYHI.set("hi");
 }catch(x){el.innerHTML=`<div class="err">${esc(x.message)}</div>`}}
async function cSend(id,card){
 const i=card.querySelector(".cin input"),er=card.querySelector(".cm .err"),v=i.value.trim();er.textContent="";if(v.length<2){er.textContent="Write a comment.";return}
 try{await api("s2_comment",{id,body:v,parent_id:+i.dataset.parent||0});const p=byId(id);p.comments++;redraw(id);toggleComments(id,true)}catch(x){er.textContent=x.message}}
function cEdit(id,cid){
 const el=$("#p"+id).querySelector(`[data-act="cedit"][data-c="${cid}"]`).closest(".c1").querySelector(".tx"),old=el.textContent;
 sheet("Edit comment",`<label><span>Comment</span><textarea id="ce" maxlength="300" rows="3">${esc(old)}</textarea></label><div class="err" id="cee"></div>`,`<button class="btn pri block" id="ces">Save</button>`);
 $("#ces").onclick=async()=>{try{await api("s2_comment_edit",{id:cid,body:$("#ce").value});closeSheet();toggleComments(id,true)}catch(x){$("#cee").textContent=x.message}}}

/* ---------- post menu, report, lightbox ---------- */
function menuSheet(p){
 const mine=p.user.me,adm=S.user&&S.user.role==="admin";
 sheet("Post options",`<div class="chk" style="flex-direction:column">${mine?`<button data-m="edit">✏️ Edit text</button>`:""}${mine||adm?`<button data-m="del">🗑️ Delete post</button>`:""}${!mine?`<button data-m="report">🚩 Report this post</button><button data-m="block">🚫 Block ${esc(p.user.name)}</button>`:""}<button data-m="copy">🔗 Copy link</button></div>`);
 sh.querySelector(".body").onclick=async e=>{
  const m=e.target.closest("[data-m]");if(!m)return;const k=m.dataset.m;
  try{
   if(k==="copy"){closeSheet();const u=location.origin+location.pathname+"#p="+p.id;navigator.clipboard&&navigator.clipboard.writeText(u).then(()=>toast("Link copied."));return}
   if(k==="del"){if(!confirm("Delete this post for good?"))return;await api("s2_del",{id:p.id});closeSheet();S.posts=S.posts.filter(x=>x.id!==p.id);$("#p"+p.id)&&$("#p"+p.id).remove();toast("Deleted.");return}
   if(k==="edit"){sheet("Edit post",`<label><span>Text</span><textarea id="ep" maxlength="1000" rows="5">${esc(p.body)}</textarea></label><div class="err" id="epe"></div>`,`<button class="btn pri block" id="eps">Save</button>`);$("#eps").onclick=async()=>{try{await api("s2_edit",{id:p.id,body:$("#ep").value});p.body=$("#ep").value;p.edited=1;closeSheet();redraw(p.id)}catch(x){$("#epe").textContent=x.message}};return}
   if(k==="block"){if(!confirm("Block "+p.user.name+"? You will not see each other's posts."))return;await api("s2_block",{user_id:p.user.id});closeSheet();toast("Blocked.");loadFeed(true);return}
   if(k==="report"){return need(()=>reportSheet(p))}
  }catch(x){toast(x.message)}}}
function reportSheet(p){
 const R=[["spam","Spam or advertising"],["abuse","Abuse or hate"],["misinformation","False information"],["privacy","Shares private details"],["safety","Unsafe or dangerous"],["intimate","Private or intimate photo"],["impersonation","Pretending to be someone"],["other","Something else"]];
 sheet("Report this post",`<div class="chk" style="flex-direction:column">${R.map(r=>`<button data-r="${r[0]}">${r[1]}</button>`).join("")}</div><div class="err" id="re"></div>`);
 sh.querySelector(".body").onclick=async e=>{const b=e.target.closest("[data-r]");if(!b)return;try{await api("soc_report",{type:"spost",id:p.id,reason:b.dataset.r});closeSheet();toast("Thank you. Our team will review it.")}catch(x){$("#re").textContent=x.message}}}
function zoom(p,i){sheet("Photos",`<div class="lbox">${p.media.map(m=>`<img alt="Photo" src="api.php?a=s2_img&m=${m}">`).join("")}</div>`);setTimeout(()=>{const l=sh.querySelector(".lbox");if(l)l.scrollLeft=l.clientWidth*i},30)}

/* ---------- composer ---------- */
let C={type:"story",body:"",place:"",vis:"public",akind:"jam",hours:6,days:3,opts:["",""],imgs:[],trips:null,trip:0,rating:0};
function composeSheet(type){
 try{const d=JSON.parse(localStorage.getItem("soc_draft")||"null");if(d&&!C.touched)Object.assign(C,d,{imgs:[]})}catch(e){}
 if(type)C.type=type;C.touched=true;drawCompose()}
async function drawCompose(){
 const t=C.type,f=[];
 f.push(`<div class="chk" role="group" aria-label="What do you want to share?">${Object.keys(TYPES).map(k=>`<button data-ty="${k}" aria-pressed="${t===k}">${TYPES[k][0]} ${TYPES[k][1]}</button>`).join("")}</div>`);
 if(t==="alert")f.push(`<label><span>What is happening?</span><div class="chk">${Object.keys(ALERTS).map(k=>`<button data-ak="${k}" aria-pressed="${C.akind===k}">${ALERTS[k][0]} ${ALERTS[k][1]}</button>`).join("")}</div></label>`);
 if(t==="review"){
  if(C.trips===null){try{C.trips=await api("s2_my_trips")}catch(e){C.trips=[]}}
  f.push(C.trips.length?`<label><span>Which trip?</span><select id="ctrip">${C.trips.map(x=>`<option value="${x.id}" ${C.trip===x.id?"selected":""}>${esc(x.agency)} · ${esc(x.from_city||"")}${x.to_city?" → "+esc(x.to_city):""} · ${esc(String(x.trip_date).slice(0,10))}</option>`).join("")}</select></label><label><span>Your rating</span><div class="starin" id="cst">${[1,2,3,4,5].map(i=>`<button type="button" data-st="${i}" class="${i<=C.rating?"on":""}" aria-label="${i} stars">★</button>`).join("")}</div></label>`:`<div class="note">You can review a trip after it is completed. Your review will carry a <b>Verified trip</b> mark.</div>`)}
 f.push(`<label><span>${{question:"Your question",poll:"Your poll question",review:"Tell others about the trip",alert:"Details (what should travellers know?)"}[t]||"What would you like to share?"}</span><textarea id="cbody" maxlength="${["story","tip","review"].includes(t)?1000:600}" placeholder="${t==="alert"?"e.g. Long queue at the toll, about 40 minutes.":"Use #tags like #Bhopal or #Pachmarhi"}">${esc(C.body)}</textarea></label><div class="sub" id="ccount" style="text-align:right"></div>`);
 if(t!=="review"||true)f.push(`<label><span>${t==="alert"?"Where? (road, town or toll plaza)":"Place (optional)"}</span><input id="cplace" maxlength="60" value="${esc(C.place)}" placeholder="e.g. Obaidullaganj, NH-46" list="cpl"></label><datalist id="cpl">${((S.trend&&S.trend.places)||[]).map(x=>`<option value="${esc(x.place)}">`).join("")}</datalist>`);
 if(t==="poll")f.push(`<div id="copts"><span class="sub">Options (2 to 4)</span>${C.opts.map((o,i)=>`<input data-op="${i}" maxlength="40" value="${esc(o)}" placeholder="Option ${i+1}" style="margin:6px 0">`).join("")}${C.opts.length<4?'<button type="button" class="btn sm" id="addop">+ Add option</button>':""}</div><label><span>Poll closes in</span><select id="cdays">${[1,3,7].map(d=>`<option value="${d}" ${C.days===d?"selected":""}>${d} day${d>1?"s":""}</option>`).join("")}</select></label>`);
 if(t==="alert")f.push(`<label><span>Show this alert for</span><select id="chours">${[3,6,12,24].map(h=>`<option value="${h}" ${C.hours===h?"selected":""}>${h} hours</option>`).join("")}</select></label>`);
 if(S.video&&t!=="poll"&&!C.imgs.length)f.push(C.video?`<div class="card" style="box-shadow:none;padding:10px"><img src="${C.video.poster}" alt="Video preview" style="width:100%;border-radius:12px"><div class="sub">🎬 ${esc(C.video.name)} · ${C.video.mb} MB</div><button type="button" class="btn sm" data-rmv>Remove video</button></div>`:`<label class="btn" style="cursor:pointer">🎬 Add a video (up to 60 seconds, ${S.videoMb} MB)<input type="file" id="cvid" accept="video/mp4,video/quicktime,video/webm" hidden></label><div id="cvp" class="sub" role="status"></div>`);
 if(!["poll"].includes(t)&&!C.video)f.push(`<div><div class="thumbs" id="cth">${C.imgs.map((s,i)=>`<div><img alt="Selected photo ${i+1}" src="${s}"><button type="button" data-rm="${i}" aria-label="Remove photo">×</button></div>`).join("")}</div>${C.imgs.length<4?`<label class="btn" style="cursor:pointer">📷 Add photos (up to 4)<input type="file" id="cfile" accept="image/*" multiple hidden></label>`:""}</div>`);
 if(["story","tip"].includes(t))f.push(`<div class="chk" role="group" aria-label="Who can see this"><button data-vis="public" aria-pressed="${C.vis==="public"}">🌍 Public</button><button data-vis="connections" aria-pressed="${C.vis==="connections"}">🔒 Connections only</button></div>`);
 f.push(`<p class="sub">No phone numbers, emails or links. Be kind. Your first name and last initial are shown.</p><div class="err" id="cerr" role="alert"></div>`);
 sheet("Create a post",f.join(""),`<button class="btn pri block" id="cgo">Post</button>`);
 const b=sh.querySelector(".body"),cnt=()=>{const e=$("#cbody");if(e){const m=e.maxLength;$("#ccount").textContent=(m-e.value.length)+" left"}};cnt();
 b.oninput=e=>{const i=e.target;if(i.id==="cbody"){C.body=i.value;cnt();saveDraft()}else if(i.id==="cplace"){C.place=i.value;saveDraft()}else if(i.dataset.op!==undefined)C.opts[+i.dataset.op]=i.value;else if(i.id==="cdays")C.days=+i.value;else if(i.id==="chours")C.hours=+i.value;else if(i.id==="ctrip")C.trip=+i.value};
 b.onclick=e=>{
  const x=e.target.closest("button");if(!x)return;
  if(x.dataset.ty){C.type=x.dataset.ty;return drawCompose()}if(x.dataset.ak){C.akind=x.dataset.ak;return drawCompose()}
  if(x.dataset.vis){C.vis=x.dataset.vis;return drawCompose()}if(x.dataset.st){C.rating=+x.dataset.st;return drawCompose()}
  if(x.dataset.rm!==undefined){C.imgs.splice(+x.dataset.rm,1);return drawCompose()}
  if(x.dataset.rmv!==undefined){C.video=null;return drawCompose()}
  if(x.id==="addop"){C.opts.push("");return drawCompose()}};
 const cv=$("#cvid");if(cv)cv.onchange=()=>pickVideo(cv.files[0]);
 const fl=$("#cfile");if(fl)fl.onchange=async()=>{for(const f of [...fl.files].slice(0,4-C.imgs.length)){try{C.imgs.push(await shrink(f,1280,.72))}catch(e){toast("A photo could not be read.")}}drawCompose()};
 $("#cgo").onclick=sendPost}
/* Checks length and size on the phone, makes a poster picture from the first moment, then uploads with a progress number. */
async function pickVideo(f){
 const st=$("#cvp");if(!f)return;
 if(f.size>S.videoMb*1048576){st.textContent="This video is "+Math.round(f.size/1048576)+" MB. The limit is "+S.videoMb+" MB. Try a shorter clip.";return}
 st.textContent="Checking the video…";
 try{
  const url=URL.createObjectURL(f),v=document.createElement("video");v.muted=true;v.playsInline=true;v.preload="metadata";v.src=url;
  await new Promise((ok,no)=>{v.onloadedmetadata=ok;v.onerror=()=>no(new Error("bad"))});
  if(isFinite(v.duration)&&v.duration>60.5){st.textContent="This video is "+Math.round(v.duration)+" seconds. The limit is 60 seconds.";return}
  v.currentTime=Math.min(.5,(v.duration||1)/2);await new Promise(r=>{v.onseeked=r;setTimeout(r,1500)});
  const c=document.createElement("canvas"),s=Math.min(1,720/Math.max(v.videoWidth||720,v.videoHeight||720));c.width=Math.round((v.videoWidth||720)*s);c.height=Math.round((v.videoHeight||405)*s);
  c.getContext("2d").drawImage(v,0,0,c.width,c.height);const poster=c.toDataURL("image/jpeg",.7);URL.revokeObjectURL(url);
  const fd=new FormData();fd.append("video",f);fd.append("poster",poster);
  const id=await new Promise((ok,no)=>{const x=new XMLHttpRequest();x.open("POST","api.php?a=s2_video_up");
   x.upload.onprogress=e=>{if(e.lengthComputable)st.textContent="Uploading… "+Math.round(e.loaded*100/e.total)+"%"};
   x.onload=()=>{let d={};try{d=JSON.parse(x.responseText)}catch(e){}x.status>=200&&x.status<300&&d.id?ok(d.id):no(new Error(d.error||"The upload failed. Please try again."))};
   x.onerror=()=>no(new Error("No internet connection. Please try again."));x.send(fd)});
  C.video={id,poster,name:f.name.slice(0,40),mb:Math.max(1,Math.round(f.size/1048576))};drawCompose();
 }catch(e){st.textContent=e.message==="bad"?"This video could not be read. Try an MP4 from your phone's gallery.":e.message}}
function saveDraft(){try{localStorage.setItem("soc_draft",JSON.stringify({type:C.type,body:C.body,place:C.place,vis:C.vis}))}catch(e){}}
async function sendPost(){
 const er=$("#cerr"),btn=$("#cgo");er.textContent="";btn.disabled=true;btn.textContent="Posting…";
 const t=C.type,b={ptype:t,body:C.body,place:C.place,vis:C.vis,images:C.imgs};
 if(t==="alert"){b.akind=C.akind;b.hours=C.hours}
 if(t==="poll"){b.options=C.opts.filter(x=>x.trim());b.days=C.days}
 if(C.video)b.video_id=C.video.id;
 if(t==="review"){b.booking_id=C.trip||(C.trips&&C.trips[0]&&C.trips[0].id)||0;b.rating=C.rating}
 try{await api("s2_post",b);try{localStorage.removeItem("soc_draft")}catch(e){}C={type:"story",body:"",place:"",vis:"public",akind:"jam",hours:6,days:3,opts:["",""],imgs:[],trips:null,trip:0,rating:0};closeSheet();toast("Posted!");S.scope="all";if(location.hash)location.hash="";else render();ticker();trending()}
 catch(x){if(x.status===401){S.user=null;chrome();authSheet()}else{er.textContent=x.message;btn.disabled=false;btn.textContent="Post"}}}

/* ---------- profile ---------- */
async function profileView(id){
 const col=$("#col");col.innerHTML='<div class="skel"></div>';
 try{
  const p=await api("s2_profile",null,{user_id:id});S.prof=p;S.scope="user";S.uid=id;
  const cn={none:"Connect",pending_out:"Request sent",pending_in:"Accept request",accepted:"Connected",self:""}[p.conn];
  col.innerHTML=`<a href="#" class="sub">← Back to the feed</a><div class="card pcover">${av({name:p.name,id:p.id,avatar:p.avatar},84)}<h1>${esc(p.name)}</h1><div>${p.badges.map(b=>`<span class="bdg">${esc(b)}</span>`).join("")}</div><div class="sub">${p.city?"📍 "+esc(p.city)+" · ":""}Member since ${esc(p.since)}</div>${p.bio?`<p style="margin:10px 0">${esc(p.bio)}</p>`:""}
  <div class="pst"><div><b>${p.posts}</b><span>Posts</span></div><div><b>${p.followers}</b><span>Followers</span></div><div><b>${p.following}</b><span>Following</span></div>${p.trips?`<div><b>${p.trips}</b><span>Trips</span></div>`:""}</div>
  <div class="pbtns">${p.me?`<button class="btn pri" id="pedit">Edit profile</button>`:`<button class="btn ${p.follow?"":"pri"}" id="pfol">${p.follow?"Following ✔":"Follow"}</button>${cn?`<button class="btn" id="pconn" ${["pending_out","accepted"].includes(p.conn)?"":""}>${cn}</button>`:""}${S.dm&&!p.blocked?`<button class="btn" id="pmsg">✉️ Message</button>`:""}<button class="btn" id="pblk">${p.blocked?"Unblock":"Block"}</button>`}</div></div>
  <div id="feed"></div><p style="text-align:center"><button class="btn" id="more" hidden>Load more</button></p>`;
  const act=async(fn)=>{try{await fn();profileView(id)}catch(x){if(x.status===401)authSheet(()=>profileView(id));else toast(x.message)}};
  if(p.me)$("#pedit").onclick=editProfile;
  else{
   $("#pfol").onclick=()=>need(()=>act(()=>api("s2_follow",{user_id:id})));
   const c=$("#pconn");if(c)c.onclick=()=>need(()=>act(async()=>{if(p.conn==="none")await api("soc_conn_request",{user_id:id});else if(p.conn==="pending_in")await api("soc_conn_respond",{user_id:id,accept:1});else if(p.conn==="accepted"){if(confirm("Remove this connection?"))await api("soc_conn_remove",{user_id:id})}}));
   $("#pblk").onclick=()=>need(()=>act(()=>api("s2_block",{user_id:id})));
   const pm=$("#pmsg");if(pm)pm.onclick=()=>need(()=>threadSheet(id,p.name));
  }
  loadFeed(true);
 }catch(x){col.innerHTML=`<div class="empty2"><p>${esc(x.message)}</p><a class="btn" href="#">Back to the feed</a></div>`}}
function editProfile(){
 const p=S.prof;let av64=null,rm=false;
 sheet("Edit profile",`<div style="text-align:center">${av({name:p.name,id:p.id,avatar:p.avatar},84)}</div><label class="btn" style="cursor:pointer;margin:8px 0">📷 Change photo<input type="file" id="pav" accept="image/*" hidden></label>${p.avatar?'<button class="btn" id="prm">Remove photo</button>':""}<label><span>Short bio (160 characters)</span><textarea id="pbio" maxlength="160" rows="3">${esc(p.bio||"")}</textarea></label><label><span>Home city</span><input id="pcity" maxlength="40" value="${esc(p.city||"")}"></label><label style="display:flex;gap:10px;align-items:flex-start;font-weight:400"><input type="checkbox" id="pwa" style="width:22px;min-height:22px;margin-top:4px" ${p.wa?"checked":""}> <span style="margin:0;color:var(--ink)">Also tell me on WhatsApp when someone messages me, replies to me or wants to connect (up to 6 a day). It never shows the text.</span></label><p class="sub">No phone numbers, emails or links in your bio.</p><div class="err" id="pe" role="alert"></div>`,`<button class="btn pri block" id="psv">Save</button>`);
 $("#pav").onchange=async e=>{const f=e.target.files[0];if(f){av64=await shrink(f,480,.8);toast("Photo ready. Tap Save.")}};
 const r=$("#prm");if(r)r.onclick=()=>{rm=true;toast("Photo will be removed. Tap Save.")};
 $("#psv").onclick=async()=>{try{await api("s2_profile_set",{bio:$("#pbio").value,city:$("#pcity").value,avatar:av64,remove_avatar:rm,wa_notify:$("#pwa").checked?1:0});closeSheet();profileView(p.id)}catch(x){$("#pe").textContent=x.message}}}

/* ---------- notifications and search ---------- */
async function notifSheet(){
 try{
  const l=await api("s2_notifs"),T={react:"reacted to your post",comment:"commented on your post",reply:"replied to your comment",follow:"started following you",conn_req:"wants to connect with you",conn_ok:"accepted your connection",best:"chose your answer as the best"};
  sheet("Notifications",l.length?l.map(n=>`<div class="nrow ${+n.seen?"":"new"}" data-go="${n.post_id?"#p="+n.post_id:"#u="+n.actor_id}">${av({name:n.actor,id:n.actor_id},40)}<div style="flex:1;min-width:0"><b>${esc(n.actor)}</b> ${T[n.kind]||"did something"}${n.snippet?`<div class="sub">“${esc(n.snippet)}”</div>`:""}<div class="sub">${esc(ago(n.created_at))}</div>${n.kind==="conn_req"?`<div style="margin-top:6px"><button class="btn pri sm" data-cr="1" data-u="${n.actor_id}">Accept</button> <button class="btn sm" data-cr="0" data-u="${n.actor_id}">Decline</button></div>`:""}</div></div>`).join(""):'<div class="empty2">No notifications yet.</div>');
  sh.querySelector(".body").onclick=async e=>{
   const c=e.target.closest("[data-cr]");if(c){try{await api("soc_conn_respond",{user_id:+c.dataset.u,accept:+c.dataset.cr});c.closest(".nrow").remove();toast(+c.dataset.cr?"Connected.":"Declined.")}catch(x){toast(x.message)}return}
   const r=e.target.closest("[data-go]");if(r){closeSheet();location.hash=r.dataset.go}};
  await api("s2_notif_read",{});S.notif=0;bell();
 }catch(x){toast(x.message)}}
function searchSheet(){
 sheet("Search",`<label><span>People, places, #tags or words</span><input id="sq" maxlength="40" autocomplete="off" placeholder="e.g. Pachmarhi" autofocus></label><div id="sr"></div>`);
 let t;$("#sq").oninput=()=>{clearTimeout(t);t=setTimeout(async()=>{
  const q=$("#sq").value.trim(),o=$("#sr");if(q.length<2){o.innerHTML="";return}
  try{const d=await api("s2_search",null,{q});
   o.innerHTML=(d.people.length?`<h3 style="margin:12px 0 4px">People</h3>${d.people.map(p=>`<a class="srow" href="#u=${p.id}" data-close>${av({name:p.name,id:p.id},36)}<span><b>${esc(p.name)}</b>${p.badge?`<span class="sub">${esc(p.badge)}</span>`:""}</span></a>`).join("")}`:"")+
   (d.tags.length?`<h3 style="margin:12px 0 4px">Tags</h3><div class="tchips" style="display:flex">${d.tags.map(x=>`<a href="#t=${encodeURIComponent(x.tag)}" data-close>#${esc(x.tag)} · ${x.n}</a>`).join("")}</div>`:"")+
   (d.posts.length?`<h3 style="margin:12px 0 4px">Posts</h3>${d.posts.map(p=>`<a class="srow" href="#p=${p.id}" data-close><span><b>${esc(p.user.name)}</b><span class="sub">${esc(p.body.slice(0,90))}</span></span></a>`).join("")}`:"")||'<div class="empty2">Nothing found.</div>'}catch(x){o.innerHTML=`<div class="err">${esc(x.message)}</div>`}},300)};
 setTimeout(()=>{const q=$("#sq");q&&q.focus()},60)}

/* ---------- side column ---------- */
async function trending(){
 try{S.trend=await api("s2_trending")}catch(e){return}
 const t=S.trend;trendChips();
 $("#side").innerHTML=`<div class="card"><h3>🔥 Trending tags</h3>${t.tags.length?`<div class="tchips" style="display:flex;flex-wrap:wrap">${t.tags.map(x=>`<a href="#t=${encodeURIComponent(x.tag)}">#${esc(x.tag)} · ${x.n}</a>`).join("")}</div>`:'<div class="sub">Nothing yet. Use #tags in your posts.</div>'}</div>
 ${t.places.length?`<div class="card"><h3>📍 Popular places</h3>${t.places.map(x=>`<div class="srow"><span><b>${esc(x.place)}</b><span class="sub">${x.n} post${x.n==1?"":"s"}</span></span></div>`).join("")}</div>`:""}
 ${t.people.length?`<div class="card"><h3>👥 People to follow</h3>${t.people.map(p=>`<div class="srow"><a href="#u=${p.id}">${av({name:p.name,id:p.id},36)}</a><span style="flex:1"><a href="#u=${p.id}" style="color:inherit;text-decoration:none"><b>${esc(p.name)}</b></a>${p.badge?`<span class="sub">${esc(p.badge)}</span>`:""}</span><button class="btn sm" data-sf="${p.id}">Follow</button></div>`).join("")}</div>`:""}
 <p class="sub">Be kind. No phone numbers, links or private details. Read the <a href="guidelines.html">guidelines</a>.</p>`;
 $("#side").onclick=e=>{const b=e.target.closest("[data-sf]");if(b)need(async()=>{try{await api("s2_follow",{user_id:+b.dataset.sf});b.textContent="Following ✔";b.disabled=true}catch(x){toast(x.message)}})}}

/* ---------- private messages ---------- */
let DM={timer:null,last:0,uid:0};
sh.addEventListener("close",()=>{clearInterval(DM.timer);DM.timer=null;DM.uid=0});
async function inboxSheet(){
 try{
  const l=await api("s2_dm_inbox"),req=l.filter(x=>x.request),main=l.filter(x=>!x.request);
  const row=x=>`<div class="nrow ${x.unread?"new":""}" data-dm="${x.id}" data-n="${esc(x.name)}">${av({name:x.name,id:x.id},44)}<div style="flex:1;min-width:0"><b>${esc(x.name)}</b>${x.badge?`<span class="bdg">${esc(x.badge)}</span>`:""}<div class="sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${x.mine?"You: ":""}${esc(x.last)}</div></div><div class="sub">${esc(ago(x.at))}${x.unread?` <b style="color:#9B2C20">●${x.unread}</b>`:""}</div></div>`;
  sheet("Messages",(main.length?main.map(row).join(""):'<div class="empty2">No messages yet. Open someone\'s profile and tap Message.</div>')+(req.length?`<h3 style="margin:16px 0 4px">Message requests</h3><p class="sub" style="margin:0 0 6px">People you are not connected with. Reply to accept, or report or block if it feels wrong.</p>${req.map(row).join("")}`:""));
  sh.querySelector(".body").onclick=e=>{const r=e.target.closest("[data-dm]");if(r)threadSheet(+r.dataset.dm,r.dataset.n)};
 }catch(x){toast(x.message)}}
async function threadSheet(uid,name){
 DM.uid=uid;DM.last=0;
 sheet(`✉️ ${esc(name||"Messages")}`,`<div id="dmbox" style="min-height:200px;max-height:50dvh;overflow:auto;display:flex;flex-direction:column;gap:6px"></div><p class="sub" id="dmnote"></p><div class="err" id="dme" role="alert"></div>`,`<input id="dmin" maxlength="500" placeholder="Write a message…" aria-label="Message" style="flex:1"><button class="btn pri" id="dmgo">Send</button>`);
 const box=$("#dmbox");
 const draw=(m)=>{box.insertAdjacentHTML("beforeend",`<div style="align-self:${m.mine?"flex-end":"flex-start"};max-width:82%;background:${m.mine?"var(--g)":"var(--tint)"};color:${m.mine?"#fff":"var(--ink)"};padding:8px 12px;border-radius:16px;overflow-wrap:anywhere" data-m="${m.id}">${esc(m.body)}<div style="font-size:11px;opacity:.7;text-align:right">${esc(ago(m.created_at))}${m.mine?` · <a href="#" data-del="${m.id}" style="color:inherit">delete</a>`:""}</div></div>`);DM.last=Math.max(DM.last,m.id)};
 const load=async first=>{
  try{const d=await api("s2_dm_thread",null,{user_id:uid,after:DM.last});
   const near=box.scrollHeight-box.scrollTop-box.clientHeight<80;d.messages.forEach(draw);
   if(first||near||d.messages.some(m=>!m.mine))box.scrollTop=box.scrollHeight;
   if(first&&!d.messages.length)box.innerHTML='<div class="empty2" style="margin:auto">Say hello 👋</div>';else if(d.messages.length){const e=box.querySelector(".empty2");if(e)e.remove()}
   $("#dmnote").textContent=d.can?(d.connected?"":"You are not connected yet. Until they reply you can send one message."):d.why;
   $("#dmin").disabled=!d.can;$("#dmgo").disabled=!d.can;
   if(window.MYHI&&S.lang==="hi")MYHI.set("hi");
  }catch(x){if(first)$("#dme").textContent=x.message}};
 await load(true);pollNotif();
 clearInterval(DM.timer);const sleep=ms=>new Promise(r=>setTimeout(r,ms));
 if(S.live>0){
  // Live: the server answers the moment a new message arrives (or after a few seconds with "nothing new"), then we ask again.
  const mine=DM.run=(DM.run||0)+1;
  (async()=>{while(sh.open&&DM.uid===uid&&DM.run===mine){
   if(document.hidden){await sleep(2000);continue}
   try{const w=await api("s2_dm_wait",null,{user_id:uid,after:DM.last});if(w.changed)await load(false)}catch(e){await sleep(5000)}}})();
 }else DM.timer=setInterval(()=>{if(!document.hidden&&sh.open)load(false)},15000);
 const send=async()=>{const i=$("#dmin"),v=i.value.trim();if(!v)return;$("#dme").textContent="";
  try{await api("s2_dm_send",{to:uid,body:v});i.value="";await load(false);box.scrollTop=box.scrollHeight}catch(x){$("#dme").textContent=x.message}};
 $("#dmgo").onclick=send;$("#dmin").onkeydown=e=>{if(e.key==="Enter"){e.preventDefault();send()}};
 box.onclick=async e=>{const d=e.target.closest("[data-del]");if(!d)return;e.preventDefault();try{await api("s2_dm_del",{id:+d.dataset.del});d.closest("[data-m]").remove()}catch(x){toast(x.message)}}}

/* ---------- login and register ---------- */
function authSheet(after,mode){
 mode=mode||"login";const reg=mode==="register";
 sheet(reg?"Register":"Log in",`<div class="seg" role="group"><button type="button" data-m="login" aria-pressed="${!reg}">Log in</button><button type="button" data-m="register" aria-pressed="${reg}">Register</button></div><form onsubmit="return false" novalidate>${reg?`<label><span>Name</span><input id="an" maxlength="60" autocomplete="name"></label>`:""}<label><span>Mobile number</span><input id="ap" inputmode="tel" maxlength="18" autocomplete="tel"></label>${reg&&S.otp?`<label><span>6-digit code sent on WhatsApp</span><div class="rowf" style="grid-template-columns:1fr auto"><input id="ao" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button type="button" class="btn" id="aso">Send code</button></div></label>`:""}<label><span>Password</span><input id="aw" type="password" autocomplete="${reg?"new-password":"current-password"}"></label><div class="err" id="aerr" role="alert"></div></form>`,`<button class="btn pri block" id="ago">${reg?"Register":"Log in"}</button>`);
 const b=sh.querySelector(".body");b.onclick=e=>{const m=e.target.closest("[data-m]");if(m)authSheet(after,m.dataset.m)};
 const so=$("#aso");if(so)so.onclick=async()=>{try{await api("otp_send",{phone:$("#ap").value.trim(),purpose:"register"});toast("Code sent on WhatsApp.");so.disabled=true;setTimeout(()=>so.disabled=false,30000)}catch(x){$("#aerr").textContent=x.message}};
 $("#ago").onclick=async()=>{const ph=$("#ap").value.trim(),pw=$("#aw").value,o=$("#ao")?$("#ao").value.trim():"";try{S.user=reg?await api("register",{name:$("#an").value,phone:ph,password:pw,otp:o}):await api("login",{phone:ph,password:pw,portal:"customer"});chrome();closeSheet();pollNotif();toast("Welcome, "+S.user.name.split(" ")[0]+"!");if(after)after();else render()}catch(x){$("#aerr").textContent=x.message}}}

init();
})();
