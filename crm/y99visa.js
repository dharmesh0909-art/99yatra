/* 99yatra.in v9.7 — visa & passport consultant panel */
(function(){
const M=n=>"₹"+Number(n||0).toLocaleString("en-IN"),$i=id=>document.getElementById(id),re=t=>{tab=t;go()};
["owner","manager"].forEach(r=>{if(TABS[r])["visaapps","visaserv"].forEach(t=>{if(!TABS[r].includes(t))TABS[r].push(t)})});
Object.assign(NAME,{visaapps:"📂 Visa applications",visaserv:"🛂 Visa & passport services"});

let L=null;
V.visaserv=async()=>{L=await api("vs_mine");
 return `<div class="card"><h3 style="margin-top:0">Add a service</h3><p class="mut" style="margin-top:0">Customers search by country on 99yatra.in → 🛂 Visa & passport and send you an enquiry. Write your service fee and the government / embassy fee separately so the customer sees the full cost.</p>
 <div id="vsf">${form({kind:"visa",active:1})}</div></div>`+tbl(["Service","Fees","Time","Status",""],L.list.map(s=>[`<b>${esc(s.country)} — ${esc(s.vtype)}</b><br><small class="mut">${esc(s.kind)}</small>`,`${M(s.fee)} service${+s.govt_fee?`<br><small class="mut">+ ${M(s.govt_fee)} govt / embassy</small>`:""}`,esc(s.days||"—"),+s.active?tag("live","ok"):tag("off","warn"),`<button class="sm" onclick="vsEd(${s.id})">Edit</button> <button class="sm" onclick="vsDel(${s.id})">Delete</button>`]))};
function form(s){return `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px"><input type="hidden" id="vs_id" value="${+s.id||0}">
 <label class="fl">Kind<select id="vs_k"><option value="visa" ${s.kind==="visa"?"selected":""}>Visa</option><option value="passport" ${s.kind==="passport"?"selected":""}>Passport</option><option value="other" ${s.kind==="other"?"selected":""}>Other (OCI, PCC, attestation…)</option></select></label>
 <label class="fl">Country<input id="vs_c" maxlength="60" value="${esc(s.country||"")}" placeholder="Dubai (UAE) / India for passport"></label><label class="fl">Type<input id="vs_t" maxlength="60" value="${esc(s.vtype||"")}" placeholder="Tourist 30 days / Fresh passport"></label>
 <label class="fl">Your service fee ₹<input id="vs_f" type="number" min="0" value="${+s.fee||""}"></label><label class="fl">Govt / embassy fee ₹<input id="vs_g" type="number" min="0" value="${+s.govt_fee||""}"></label><label class="fl">Processing time<input id="vs_d" maxlength="30" value="${esc(s.days||"")}" placeholder="3–5 working days"></label></div>
 <label class="fl">Documents needed (one per line)<textarea id="vs_docs" rows="4" maxlength="1500" style="width:100%" placeholder="Passport (6 months valid)&#10;Photo white background&#10;Bank statement 3 months">${esc(s.docs||"")}</textarea></label>
 <label class="fl">Note for customers<input id="vs_n" maxlength="500" value="${esc(s.note||"")}"></label><label><input type="checkbox" id="vs_a" ${+s.active?"checked":""}> Show on 99yatra.in</label>
 <p><button class="cta" onclick="vsSave()">${s.id?"Save":"Add service"}</button></p>`}
window.vsEd=id=>{$i("vsf").innerHTML=form(L.list.find(x=>+x.id===id));scrollTo(0,0)};
window.vsSave=async()=>{const v=x=>$i(x).value;try{await api("vs_save",{id:+v("vs_id"),kind:v("vs_k"),country:v("vs_c"),vtype:v("vs_t"),fee:+v("vs_f")||0,govt_fee:+v("vs_g")||0,days:v("vs_d"),docs:v("vs_docs"),note:v("vs_n"),active:$i("vs_a").checked?1:0});toast("Saved.");re("visaserv")}catch(e){toast(e.message)}};
window.vsDel=async id=>{if(!confirm("Delete this service?"))return;try{await api("vs_save",{del:id});re("visaserv")}catch(e){toast(e.message)}};
let A=null;
V.visaapps=async()=>{A=await api("vapp_list");const st=A.steps;
 return `<div class="card"><p class="mut" style="margin:0">Move each application through the steps and tick documents as you receive them — the customer sees the progress and gets an alert. Collect passports and scans directly; they are not stored on 99yatra.</p></div>`+
 tbl(["Customer","Visa","Travel","Step","Docs",""],A.list.map((a,i)=>{const cl=JSON.parse(a.checklist||"{}"),n=Object.keys(cl).length,got=Object.values(cl).filter(Boolean).length;
  return [`<b>${esc(a.name)}</b><br><a href="tel:${esc(a.phone)}">${esc(a.phone)}</a>`,`${esc(a.country)}<br><small class="mut">${esc(a.vtype)} · ${a.people} person</small>`,esc(a.travel_date||"—"),tag(st[a.status]||a.status,a.status==="approved"||a.status==="delivered"?"ok":a.status==="rejected"||a.status==="cancelled"?"bad":"warn"),n?`${got}/${n}`:"—",`<button class="sm" onclick="vaOpen(${i})">Update</button> <a class="sm" target="_blank" rel="noopener" href="https://wa.me/91${String(a.phone).replace(/\D/g,"").slice(-10)}">WhatsApp</a>`]}))};
window.vaOpen=i=>{const a=A.list[i],cl=JSON.parse(a.checklist||"{}"),d=$i("dlg");
 d.innerHTML=`<h3>${esc(a.name)} — ${esc(a.country)} ${esc(a.vtype)}</h3>${a.note?`<p class="mut">${esc(a.note)}</p>`:""}<label class="fl">Step<select id="va_s">${Object.entries(A.steps).map(([k,l])=>`<option value="${k}" ${a.status===k?"selected":""}>${l}</option>`).join("")}</select></label>
 <div style="margin:10px 0"><b style="font-size:13px">Documents received</b>${Object.keys(cl).map(k=>`<label style="display:block"><input type="checkbox" class="va_c" data-k="${esc(k)}" ${cl[k]?"checked":""}> ${esc(k)}</label>`).join("")||"<p class='mut'>No list for this service.</p>"}</div>
 <label class="fl">Message to the customer<input id="va_n" maxlength="500" value="${esc(a.cnote||"")}" placeholder="Appointment on 20 Dec, 10 am, VFS Mumbai"></label>
 <p><button class="cta" onclick="vaSave(${a.id})">Save</button> <button onclick="this.closest('dialog').close()">Cancel</button></p>`;d.showModal()};
window.vaSave=async id=>{const cl={};document.querySelectorAll(".va_c").forEach(c=>cl[c.dataset.k]=c.checked?1:0);try{await api("vapp_set",{id,status:$i("va_s").value,checklist:cl,cnote:$i("va_n").value});$i("dlg").close();re("visaapps")}catch(e){toast(e.message)}};
})();
