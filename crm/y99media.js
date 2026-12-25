/* 99yatra.in v10.1 — admin: 📰 News, 🎬 Reels (events: "Travel events" tab) */
(function(){
const $i=id=>document.getElementById(id),re=t=>{tab=t;go()};
["news","reels"].forEach(t=>{if(TABS.admin&&!TABS.admin.includes(t))TABS.admin.splice(4,0,t)});
if(TABS.admin&&TABS.admin.includes("events")){TABS.admin.splice(TABS.admin.indexOf("events"),1);TABS.admin.splice(6,0,"events")}
Object.assign(NAME,{news:"📰 News",reels:"🎬 Reels",events:"📅 Travel events"});
if(window.A2_TAB_PERM_ADD)A2_TAB_PERM_ADD({news:"content",reels:"content"});
let N=null;
V.news=async()=>{N=await api("news_admin_list");const url=s=>new URL("../news/"+s,location.href).href;
 return `<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px"><h3 style="margin:0">Write news</h3><a class="sm" href="../news" target="_blank">Open news page ↗</a></div><div id="nwf">${form({status:"live",cat:"Travel news"})}</div></div>
 ${tbl(["News","Category","Status","Views",""],N.list.map(n=>[`<b>${esc(n.title)}</b><br><small class="mut">${esc(String(n.created).slice(0,10))}${+n.pinned?" · 📌 pinned":""}</small>`,esc(n.cat),n.status==="live"?tag("live","ok"):tag("draft","warn"),n.views,
 `<button class="sm" onclick="nwEd(${n.id})">Edit</button> ${n.status==="live"?`<a class="sm" target="_blank" href="${url(n.slug)}">View</a> <a class="sm" target="_blank" rel="noopener" href="https://wa.me/?text=${encodeURIComponent(n.title+" "+url(n.slug))}">WhatsApp</a>`:""} <button class="sm" onclick="nwDel(${n.id})">Delete</button>`]))}`};
function form(n){return `<input type="hidden" id="nw_id" value="${+n.id||0}"><label class="fl">Headline<input id="nw_t" maxlength="160" value="${esc(n.title||"")}" placeholder="Ujjain: Mahakal darshan timings changed for Shravan"></label>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px"><label class="fl">Category<select id="nw_c">${N.cats.map(c=>`<option ${n.cat===c?"selected":""}>${esc(c)}</option>`).join("")}</select></label><label class="fl">City / place<input id="nw_city" maxlength="80" value="${esc(n.city||"")}"></label><label class="fl">Status<select id="nw_s"><option value="live" ${n.status==="live"?"selected":""}>Live</option><option value="draft" ${n.status!=="live"?"selected":""}>Draft</option></select></label></div>
 <label class="fl">Short summary (shows on cards and Google)<input id="nw_sum" maxlength="400" value="${esc(n.summary||"")}"></label>
 <label class="fl">Full text<textarea id="nw_b" rows="8" style="width:100%">${esc(n.body||"")}</textarea></label>
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px"><label class="fl">Picture (Google Drive or https link)<input id="nw_i" maxlength="400" value="${esc(n.img||"")}"></label><label class="fl">Source link (if from another site)<input id="nw_src" maxlength="200" value="${esc(n.source||"")}"></label></div>
 <label><input type="checkbox" id="nw_p" ${+n.pinned?"checked":""}> 📌 Pin on top</label><p class="mut">Write in your own words; when news comes from another site, give the source link. Do not copy whole articles.</p><p><button class="cta" onclick="nwSave()">${n.id?"Save":"Publish"}</button>${n.id?` <button onclick="re('news')">Cancel</button>`:""}</p>`}
window.re=re;
window.nwEd=id=>{$i("nwf").innerHTML=form(N.list.find(x=>+x.id===id));scrollTo(0,0)};
window.nwSave=async()=>{const v=x=>$i(x).value;try{await api("news_save",{id:+v("nw_id"),title:v("nw_t"),cat:v("nw_c"),city:v("nw_city"),status:v("nw_s"),summary:v("nw_sum"),body:v("nw_b"),img:v("nw_i"),source:v("nw_src"),pinned:$i("nw_p").checked?1:0});toast("Saved.");re("news")}catch(e){toast(e.message)}};
window.nwDel=async id=>{if(!confirm("Delete this news?"))return;try{await api("news_save",{del:id});re("news")}catch(e){toast(e.message)}};
V.reels=async()=>{const l=await api("reels_admin");
 return `<div class="card"><h3 style="margin-top:0">Post a reel as 99yatra</h3><p class="mut" style="margin-top:0">Paste a Google Drive (shared "anyone with the link") or YouTube / Shorts link. ⭐ Featured reels show first on the home page and in the social hub.</p>
 <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px"><label class="fl">Video link<input id="rl_l" placeholder="https://youtube.com/shorts/... or https://drive.google.com/file/d/..."></label><label class="fl">Place<input id="rl_p" maxlength="60" placeholder="Omkareshwar"></label></div>
 <label class="fl">Caption<input id="rl_c" maxlength="400"></label><label><input type="checkbox" id="rl_f" checked> ⭐ Feature it</label> <button class="cta" onclick="rlPost()">Post reel</button></div>
 ${tbl(["Reel","By","Likes","Status",""],l.map(r=>[`<a target="_blank" href="../social.html#p=${r.id}">${esc(String(r.body||"").replace(/https?:\S+/g,"").slice(0,80)||"(video)")}</a><br><small class="mut">${esc(String(r.created_at).slice(0,10))}${r.vid?" · uploaded video":""}</small>`,esc(r.name),r.likes,(+r.feat?tag("⭐ featured","ok")+" ":"")+(r.status==="live"?tag("live","ok"):tag("hidden","bad")),
 (+r.feat?`<button class="sm" onclick="rlSet(${r.id},'unfeature')">Unfeature</button>`:`<button class="sm" onclick="rlSet(${r.id},'feature')">⭐ Feature</button>`)+" "+(r.status==="live"?`<button class="sm" onclick="rlSet(${r.id},'hide')">Hide</button>`:`<button class="sm" onclick="rlSet(${r.id},'show')">Show</button>`)]))}`};
window.rlSet=async(id,d)=>{try{await api("reels_set",{id,do:d});re("reels")}catch(e){toast(e.message)}};
window.rlPost=async()=>{try{await api("reel_post",{link:$i("rl_l").value.trim(),caption:$i("rl_c").value,place:$i("rl_p").value,feature:$i("rl_f").checked?1:0});toast("Posted.");re("reels")}catch(e){toast(e.message)}};
})();
