/* Booking link: the agency's own page, a link for each vehicle and package, and how many bookings came through them. Owner and manager. */
(function(){
TABS.owner.splice(TABS.owner.indexOf("packages")+1,0,"share");TABS.manager.splice(TABS.manager.indexOf("packages")+1,0,"share");
NAME.share="Booking link";
const shareUrl=(slug,extra)=>new URL("../?a="+encodeURIComponent(slug),location.href).href+(extra||"");
const waLink=t=>"https://wa.me/?text="+encodeURIComponent(t);
const KIND2={car:"Car",bike:"Bike",bus:"Bus"};
async function copyTxt(t){try{await navigator.clipboard.writeText(t);toast("Link copied")}catch(e){toast(t)}}
document.addEventListener("click",e=>{const b=e.target.closest("[data-copy]");if(b)copyTxt(b.dataset.copy)});
const linkBtns=(url,text)=>`<button class="ghost" data-copy="${esc(url)}">Copy link</button> <a class="ghost lk" target="_blank" rel="noopener" href="${esc(waLink(text))}">WhatsApp</a>`;
V.share=async()=>{const d=await api("agency_link"),u=shareUrl(d.slug),ok=d.vehicles.filter(v=>v.status==="approved"),pk=d.packages.filter(p=>+p.active),
 wait=d.vehicles.length-ok.length;
 return `<div class="card"><b>Your booking page</b><p class="mut" style="margin:4px 0 8px">Send this link to your own customers. They see only your vehicles and packages and book directly with you. Customers can also find you in the “Choose an agency” list on the home page.</p>
 <input readonly value="${esc(u)}" onfocus="this.select()" aria-label="Your booking link"><div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px"><button class="cta" data-copy="${esc(u)}">Copy link</button><a class="ghost lk" target="_blank" rel="noopener" href="${esc(waLink("Book your trip with "+d.brand+": "+u))}">Share on WhatsApp</a><a class="ghost lk" target="_blank" rel="noopener" href="${esc(u)}">Open page</a></div>
 <p class="mut" style="font-size:13px;margin:8px 0 0">Your link name is <b>${esc(d.slug)}</b>. You can change it in Settings, but links you already sent will stop working.</p></div>
 <div class="kpis"><div class="kpi">Bookings through your link<b>${d.stats.total}</b></div><div class="kpi">In the last 30 days<b>${d.stats.d30}</b></div></div>
 <h2>Send one vehicle</h2><p class="mut" style="margin-top:-6px">This link opens the booking window for that vehicle. The customer logs in or registers, enters the trip and sends the request.</p>`
 +(ok.length?tbl(["Vehicle","Type","Link"],ok.map(v=>[esc(v.name),(KIND2[v.type]||v.type)+" · "+(v.mode==="taxi"?"with driver":"rental"),linkBtns(u+"&v="+v.id,"Book "+v.name+" with "+d.brand+": "+u+"&v="+v.id)])):'<p class="mut">No approved vehicle yet. Add a vehicle in the Vehicles tab. It can be shared after admin approval.</p>')
 +(wait>0?`<p class="mut" style="font-size:13px">${wait} vehicle${wait>1?"s are":" is"} waiting for approval and cannot be booked yet.</p>`:"")
 +(pk.length?'<h2>Send one package</h2>'+tbl(["Package","Type","Link"],pk.map(p=>[esc(p.title),p.kind==="local"?"Local package":"Transfer",linkBtns(u+"&p="+p.id,p.title+" with "+d.brand+": "+u+"&p="+p.id)])):"")};
/* a link card on the overview so every agency sees it first */
const _ov4=V.overview;V.overview=async()=>{let h=await _ov4();
 if(["owner","manager"].includes(U.role)){try{const d=await api("agency_link"),u=shareUrl(d.slug);
  h=`<div class="card"><b>Your booking link</b> <span class="mut">Send it to your customers so they book your vehicles directly.</span><div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;align-items:center"><button class="cta" data-copy="${esc(u)}">Copy link</button><a class="ghost lk" target="_blank" rel="noopener" href="${esc(waLink("Book your trip with "+d.brand+": "+u))}">Share on WhatsApp</a><a href="#" onclick="tab='share';go();return false">More: one link per vehicle</a></div></div>`+h}catch(e){}}
 return h};
})();
