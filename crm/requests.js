/* 99yatra CRM v8.1 — 📥 Travel requests from customers whose search found nothing. Admin sees all; owners and managers see their city. */
(function(){
["owner","manager"].forEach(r=>{const L=TABS[r];if(L&&!L.includes("requests"))L.splice(1,0,"requests")});
if(!TABS.admin.includes("requests"))TABS.admin.splice(1,0,"requests");
NAME.requests="📥 Requests";
const K={cab:"🚖 Cab",stay:"🏨 Stay",tour:"🧳 Tour",seat:"💺 Seat",other:"📝 Other"},ST={new:'<span class="tag bad">NEW</span>',contacted:'<span class="tag">Contacted</span>',booked:'<span class="tag ok">Booked</span>',closed:'<span class="tag">Closed</span>'};
const df=d=>d?new Date(String(d).slice(0,10)+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short"}):"";
V.requests=async()=>{const l=await api("req_list");
 const card=r=>{const wa=`https://wa.me/91${r.phone}?text=${encodeURIComponent("Namaste "+r.name+", this is "+(U.agency_name||"99yatra")+" about your "+(K[r.kind]||"trip").replace(/^\S+ /,"").toLowerCase()+" request ("+r.from_city+(r.to_city?" to "+r.to_city:"")+(r.trip_date?", "+df(r.trip_date):"")+").")}`;
  return `<div class="card" style="${r.status==="new"?"border-left:4px solid #F5B731":""}"><div class="row"><b>${K[r.kind]||r.kind} · ${esc(r.from_city||"")}${r.to_city?" → "+esc(r.to_city):""}</b>${ST[r.status]||""}</div>
  <p style="margin:6px 0">${esc(r.name)} · <a href="tel:${esc(r.phone)}">${esc(r.phone)}</a>${r.trip_date?` · 📅 ${df(r.trip_date)}${r.end_date?" – "+df(r.end_date):""}${r.trip_time?" "+esc(r.trip_time):""}`:""}${+r.people?` · 👥 ${r.people}`:""}${r.service?` · ${esc(r.service)}`:""}${r.budget?` · Budget ${esc(r.budget)}`:""}</p>
  ${r.note?`<p class="mut" style="margin:4px 0">“${esc(r.note)}”</p>`:""}${r.staff_note?`<p class="mut" style="margin:4px 0">Note: ${esc(r.staff_note)}</p>`:""}
  <p class="mut" style="margin:4px 0;font-size:13px">Received ${esc(String(r.created_at).slice(0,16))}${r.agency?` · Handled by ${esc(r.agency)}`:""}</p>
  <div class="row" style="justify-content:flex-start;gap:8px;flex-wrap:wrap"><a class="cta" style="text-decoration:none" href="tel:${esc(r.phone)}">📞 Call</a><a class="ghost" target="_blank" rel="noopener" href="${wa}">💬 WhatsApp</a>
  ${r.status!=="contacted"?`<button class="ghost" onclick="rqSet(${r.id},'contacted')">Mark contacted</button>`:""}${r.status!=="booked"?`<button class="ghost" onclick="rqSet(${r.id},'booked')">Booked ✓</button>`:""}${r.status!=="closed"?`<button class="ghost" onclick="rqSet(${r.id},'closed')">Close</button>`:""}</div></div>`};
 return `<div class="card"><h3 style="margin:0">📥 Travel requests</h3><p class="mut" style="margin:2px 0 0">Customers who could not find what they wanted send a request here. Call them quickly — the first agency to call usually gets the booking.</p></div>`+(l.length?l.map(card).join(""):'<div class="card"><p class="mut" style="margin:0">No requests yet.</p></div>')};
window.rqSet=async(id,status)=>{const note=status==="closed"?await ask("Why is it closed? (optional)"):"";try{await api("req_set",{id,status,note:note||""});toast("Updated.");go()}catch(e){toast(e.message)}};
})();
