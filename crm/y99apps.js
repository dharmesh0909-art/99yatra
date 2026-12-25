/* 99yatra.in — admin editor for the apps page (99yatra.in/app.html): every text, card, button, link and QR */
(function(){
if(TABS.admin&&!TABS.admin.includes("appspage"))TABS.admin.splice(3,0,"appspage");
NAME.appspage="📲 Apps page";
let P=null;const $i=id=>document.getElementById(id);
const inp=(cls,v,ph,max)=>`<input class="${cls}" value="${esc(v||"")}" placeholder="${esc(ph||"")}" maxlength="${max||200}" style="width:100%">`;
async function defaults(){ /* starting texts live in app.html itself */
 const h=await (await fetch("../app.html",{cache:"no-store"})).text(),m=h.match(/window\.APPS_DEFAULT=(\{[\s\S]*?\});\n\(function/);
 return m?Function("return "+m[1])():{cards:[]}}
function cardHTML(c,i){return `<div class="card" data-card="${i}" style="border-left:4px solid ${+c.show?"#22a55a":"#bbb"}">
 <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center"><b>Card ${i+1}</b><span>
 <label><input type="checkbox" class="c_show" ${+c.show?"checked":""}> Show</label> <label><input type="checkbox" class="c_wide" ${+c.wide?"checked":""}> Full width</label> <label><input type="checkbox" class="c_acc" ${+c.accent?"checked":""}> Gold border</label>
 <button class="sm" onclick="apMove(${i},-1)">↑</button><button class="sm" onclick="apMove(${i},1)">↓</button><button class="sm" onclick="apDel(${i})">Delete</button></span></div>
 <div style="display:grid;grid-template-columns:70px 1fr;gap:8px;margin-top:8px"><label class="fl">Icon${inp("c_icon",c.icon,"🧳",8)}</label><label class="fl">Title${inp("c_title",c.title,"App name",80)}</label></div>
 <label class="fl" style="margin-top:6px">Small line under the title${inp("c_sub",c.sub,"For travellers",160)}</label>
 <label class="fl" style="margin-top:6px">Points (one per line)<textarea class="c_points" rows="4" style="width:100%">${esc((c.points||[]).join("\n"))}</textarea></label>
 <div style="margin-top:6px"><b style="font-size:13px">Buttons</b> <small class="mut">Link can be a full https:// address, a page like crm/, or {APK}/file.apk for the latest GitHub release.</small>
 ${[0,1,2,3].map(j=>{const b=(c.buttons||[])[j]||{};return `<div class="c_btn" style="display:grid;grid-template-columns:1fr 1.6fr auto auto;gap:6px;margin-top:4px">${inp("b_label",b.label,"Button text",60)}${inp("b_url",b.url,"Link",400)}<label style="white-space:nowrap"><input type="checkbox" class="b_main" ${+b.main?"checked":""}> Gold</label><label style="white-space:nowrap"><input type="checkbox" class="b_apk" ${+b.apk?"checked":""}> APK</label></div>`}).join("")}</div>
 <label class="fl" style="margin-top:6px">QR code for (link, empty = no QR)${inp("c_qr",c.qr,"{APK}/99yatra.apk",400)}</label>
 <label class="fl" style="margin-top:6px">Note at the bottom of the card${inp("c_note",c.note,"",300)}</label></div>`}
function read(){const g=id=>$i(id).value;
 P.title=g("ap_title");P.lead=g("ap_lead");P.seo_title=g("ap_st");P.seo_desc=g("ap_sd");P.steps_title=g("ap_stt");P.steps=g("ap_steps").split("\n").map(x=>x.trim()).filter(Boolean);P.footer=g("ap_foot");P.pwa=$i("ap_pwa").checked?1:0;P.show_steps=$i("ap_ss").checked?1:0;
 P.cards=[...document.querySelectorAll("[data-card]")].map(el=>{const q=s=>el.querySelector(s);return {show:q(".c_show").checked?1:0,wide:q(".c_wide").checked?1:0,accent:q(".c_acc").checked?1:0,icon:q(".c_icon").value,title:q(".c_title").value,sub:q(".c_sub").value,
  points:q(".c_points").value.split("\n").map(x=>x.trim()).filter(Boolean),qr:q(".c_qr").value,note:q(".c_note").value,
  buttons:[...el.querySelectorAll(".c_btn")].map(b=>({label:b.querySelector(".b_label").value.trim(),url:b.querySelector(".b_url").value.trim(),main:b.querySelector(".b_main").checked?1:0,apk:b.querySelector(".b_apk").checked?1:0})).filter(b=>b.label&&b.url)}})}
function paint(){$i("ap_cards").innerHTML=P.cards.map(cardHTML).join("")}
V.appspage=async()=>{const d=await api("apps_page"),def=await defaults();P=Object.assign({},def,d.page||{});P.cards=(P.cards||[]).map(c=>Object.assign({},c));
 setTimeout(paint,0);
 return `<div class="card"><div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;align-items:center"><h3 style="margin:0">📲 Apps page — 99yatra.in/app.html</h3><span><a class="sm" href="../app.html" target="_blank">Open page ↗</a> ${d.page?`<button class="sm" onclick="apReset()">Back to starting texts</button>`:`<small class="mut">Showing starting texts</small>`}</span></div>
 <label class="fl" style="margin-top:10px">Page heading${inp("",P.title,"Get the 99yatra apps",100).replace('class=""','id="ap_title"')}</label>
 <label class="fl" style="margin-top:6px">Line under the heading<textarea id="ap_lead" rows="2" style="width:100%" maxlength="300">${esc(P.lead||"")}</textarea></label>
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:6px"><label class="fl">Google title<input id="ap_st" value="${esc(P.seo_title||"")}" maxlength="120"></label><label class="fl">Google description<input id="ap_sd" value="${esc(P.seo_desc||"")}" maxlength="300"></label></div>
 <label style="display:block;margin-top:6px"><input type="checkbox" id="ap_pwa" ${+P.pwa?"checked":""}> Show “Install web app” button on the first card</label></div>
 <div id="ap_cards"></div><p><button onclick="apAdd()">+ Add card</button></p>
 <div class="card"><label><input type="checkbox" id="ap_ss" ${+P.show_steps?"checked":""}> Show the install steps box</label>
 <label class="fl" style="margin-top:6px">Steps heading<input id="ap_stt" value="${esc(P.steps_title||"")}" maxlength="80"></label>
 <label class="fl" style="margin-top:6px">Steps (one per line)<textarea id="ap_steps" rows="4" style="width:100%">${esc((P.steps||[]).join("\n"))}</textarea></label>
 <label class="fl" style="margin-top:6px">Bottom note<textarea id="ap_foot" rows="2" style="width:100%" maxlength="400">${esc(P.footer||"")}</textarea></label></div>
 <p style="position:sticky;bottom:8px"><button class="cta" onclick="apSave()">💾 Save apps page</button></p>`};
window.apAdd=()=>{read();P.cards.push({show:1,icon:"⭐",title:"New card",points:[],buttons:[]});paint()};
window.apDel=i=>{if(!confirm("Delete this card?"))return;read();P.cards.splice(i,1);paint()};
window.apMove=(i,d)=>{read();const j=i+d;if(j<0||j>=P.cards.length)return;[P.cards[i],P.cards[j]]=[P.cards[j],P.cards[i]];paint()};
window.apSave=async()=>{read();try{await api("apps_page_save",{page:P});toast("Saved. The apps page shows it now.")}catch(e){toast(e.message)}};
window.apReset=async()=>{if(!confirm("Remove your changes and show the starting texts again?"))return;try{await api("apps_page_save",{reset:1});tab="appspage";go()}catch(e){toast(e.message)}};
})();
