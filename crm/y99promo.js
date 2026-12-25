/* 99yatra.in — admin: announcements (top bar) and offers (cards), with dates and pages */
(function(){
if(TABS.admin&&!TABS.admin.includes("promos"))TABS.admin.splice(3,0,"promos");
NAME.promos="📣 Announcements & offers";
let L=null;const $i=id=>document.getElementById(id);
const PN={all:"All pages",home:"Home",cabs:"Cabs",stays:"Stays",tours:"Tours",app:"Apps page",social:"Feed",jobs:"Jobs"};
const live=p=>+p.active&&(!p.starts||p.starts<=new Date().toISOString().slice(0,10))&&(!p.ends||p.ends>=new Date().toISOString().slice(0,10));
V.promos=async()=>{L=await api("promo_list");const row=p=>[`${p.kind==="ann"?"📣":"🎁"} <b>${esc(p.title)}</b>${p.code?` <code>${esc(p.code)}</code>`:""}<br><small class="mut">${esc(p.body||"")}</small>`,esc(p.pages.split(",").map(x=>PN[x]||x).join(", ")),esc((p.starts||"now")+" → "+(p.ends||"no end")),live(p)?tag("showing","ok"):tag(+p.active?"scheduled / ended":"off","warn"),`<button class="sm" onclick="prEdit(${p.id})">Edit</button> <button class="sm" onclick="prDel(${p.id})">Delete</button>`];
 return `<div class="card"><h3 style="margin-top:0">Announcements & offers</h3><p class="mut">📣 <b>Announcement</b> = thin bar at the very top of the chosen pages (several rotate). 🎁 <b>Offer</b> = card in the "Offers" section on the home page and apps page. Set dates and they switch on and off by themselves.</p>
 <button class="cta" onclick="prEdit(0,'ann')">+ New announcement</button> <button class="cta" onclick="prEdit(0,'offer')">+ New offer</button></div>
 <h3>📣 Announcements</h3>${tbl(["Text","Pages","Dates","Status",""],L.list.filter(p=>p.kind==="ann").map(row))}
 <h3>🎁 Offers</h3>${tbl(["Offer","Pages","Dates","Status",""],L.list.filter(p=>p.kind==="offer").map(row))}
 <p class="mut">The older single bar in "Home page" settings still works; you can switch it off there and use this instead.</p>`};
window.prEdit=(id,kind)=>{const p=L.list.find(x=>+x.id===id)||{kind,active:1,pages:"all",color:"#f5b400"},o=p.kind==="offer",d=$i("dlg"),pg=(p.pages||"all").split(",");
 d.innerHTML=`<h3>${o?"🎁 Offer":"📣 Announcement"}</h3><div style="display:grid;gap:8px;min-width:min(560px,86vw)">
 <label class="fl">${o?"Offer title":"Announcement text"}<input id="pr_t" maxlength="120" value="${esc(p.title||"")}" placeholder="${o?"Diwali special: 15% off on Ujjain tours":"🎉 Launch offer: 0% commission for partners"}"></label>
 <label class="fl">${o?"Details":"Extra small text (optional)"}<input id="pr_b" maxlength="500" value="${esc(p.body||"")}"></label>
 <div style="display:grid;grid-template-columns:1fr 1fr 90px;gap:8px"><label class="fl">Coupon code (optional)<input id="pr_c" maxlength="30" value="${esc(p.code||"")}"></label>${o?`<label class="fl">Badge (e.g. 15% OFF)<input id="pr_bd" maxlength="30" value="${esc(p.badge||"")}"></label>`:`<span></span>`}<label class="fl">Colour<input id="pr_col" type="color" value="${esc(p.color||"#f5b400")}"></label></div>
 <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px"><label class="fl">Link (optional)<input id="pr_l" maxlength="400" value="${esc(p.link||"")}" placeholder="tours.html or https://..."></label><label class="fl">Link button text<input id="pr_lt" maxlength="40" value="${esc(p.link_text||"")}" placeholder="${o?"Get offer":"Know more"}"></label></div>
 ${o?`<label class="fl">Picture (Google Drive link or image link, optional)<input id="pr_i" maxlength="400" value="${esc(p.img||"")}"></label>`:""}
 <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:8px"><label class="fl">Start date<input id="pr_s" type="date" value="${esc(p.starts||"")}"></label><label class="fl">End date<input id="pr_e" type="date" value="${esc(p.ends||"")}"></label><label class="fl">Order<input id="pr_o" type="number" value="${+p.sort||0}"></label></div>
 <div><b style="font-size:13px">Show on</b><br>${Object.entries(PN).map(([k,l])=>`<label style="margin-right:10px;white-space:nowrap"><input type="checkbox" class="pr_p" value="${k}" ${pg.includes(k)?"checked":""}> ${l}</label>`).join("")}</div>
 <label><input type="checkbox" id="pr_a" ${+p.active?"checked":""}> Switched on</label></div>
 <p><button class="cta" onclick="prSave(${+p.id||0},'${p.kind}')">Save</button> <button onclick="this.closest('dialog').close()">Cancel</button></p>`;d.showModal()};
window.prSave=async(id,kind)=>{const v=x=>($i(x)||{}).value||"";try{await api("promo_save",{id,kind,title:v("pr_t"),body:v("pr_b"),code:v("pr_c"),badge:v("pr_bd"),color:v("pr_col"),link:v("pr_l"),link_text:v("pr_lt"),img:v("pr_i"),starts:v("pr_s"),ends:v("pr_e"),sort:+v("pr_o")||0,active:$i("pr_a").checked?1:0,pages:[...document.querySelectorAll(".pr_p:checked")].map(x=>x.value)});$i("dlg").close();toast("Saved.");tab="promos";go()}catch(e){toast(e.message)}};
window.prDel=async id=>{if(!confirm("Delete it?"))return;try{await api("promo_save",{del:id});tab="promos";go()}catch(e){toast(e.message)}};
})();
