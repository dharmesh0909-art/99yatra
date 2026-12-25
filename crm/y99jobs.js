/* 99yatra.in v9.2 — partner tab: post travel jobs and manage applicants */
(function(){
["owner","manager"].forEach(r=>{if(TABS[r]&&!TABS[r].includes("jobs"))TABS[r].splice(Math.min(5,TABS[r].length),0,"jobs")});
NAME.jobs="💼 Jobs & hiring";
{const s=document.createElement("style");s.textContent=".jl{display:flex;flex-direction:column;gap:4px;font-size:13px}.jl select,.jl input{width:100%}";document.head.appendChild(s)}
const M=n=>"₹"+Number(n||0).toLocaleString("en-IN");
let D=null;
const sel=(id,o,v)=>`<select id="${id}">${Object.entries(o).map(([k,l])=>`<option value="${k}" ${k===v?"selected":""}>${esc(l)}</option>`).join("")}</select>`;
V.jobs=async()=>{D=await api("job_mine");
 const st=j=>j.status!=="active"?tag("closed","bad"):+j.adm_ok?tag("live","ok"):tag("waiting for admin","warn");
 return `<div class="card"><h3 style="margin-top:0">Post a job</h3><p class="mut" style="margin:0 0 10px">Drivers, guides, hotel staff… Each job shows on 99yatra.in → Jobs after the admin approves it. Jobs stay open 45 days.</p><div id="jform">${form({})}</div></div>
 <h3>My jobs (${D.jobs.length})</h3>${tbl(["Job","Salary","Status","Applicants",""],D.jobs.map(j=>[`<b>${esc(j.title)}</b><br><small class="mut">${esc(D.roles[j.role]||j.role)} · ${esc(j.city)}</small>`,j.sal_min||j.sal_max?M(j.sal_min)+(j.sal_max?"–"+M(j.sal_max):"")+" / "+esc(j.sal_per):"—",st(j),`<a href="#" onclick="y99Apps(${j.id});return false">${+j.apps} view</a>`,`<button class="sm" onclick="y99JobEdit(${j.id})">Edit</button> <button class="sm" onclick="y99JobClose(${j.id},${j.status==="active"?0:1})">${j.status==="active"?"Close":"Reopen"}</button>`]))}
 <div id="japps"></div>`};
function form(j){return `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:8px">
 <input type="hidden" id="jb_id" value="${+j.id||0}">
 <label class="jl">Job title<input id="jb_t" maxlength="120" value="${esc(j.title||"")}" placeholder="Outstation driver (Innova)"></label>
 <label class="jl">Kind of job${sel("jb_r",D.roles,j.role||"driver")}</label>
 <label class="jl">City<input id="jb_c" maxlength="80" value="${esc(j.city||"")}"></label>
 <label class="jl">Job type${sel("jb_jt",D.types,j.jtype||"full")}</label>
 <label class="jl">Salary from (₹)<input id="jb_mn" type="number" min="0" value="${+j.sal_min||""}"></label>
 <label class="jl">Salary up to (₹)<input id="jb_mx" type="number" min="0" value="${+j.sal_max||""}"></label>
 <label class="jl">Per${sel("jb_p",{month:"Month",day:"Day",trip:"Trip"},j.sal_per||"month")}</label>
 <label class="jl">Min. experience (years)<input id="jb_e" type="number" min="0" max="40" value="${+j.exp_min||0}"></label>
 <label class="jl">Openings<input id="jb_o" type="number" min="1" max="500" value="${+j.openings||1}"></label></div>
 <label style="display:block;margin-top:8px">Details (duties, timing, licence, food/stay, how to reach)<textarea id="jb_d" rows="4" maxlength="3000" style="width:100%">${esc(j.descr||"")}</textarea></label>
 <button class="cta" style="margin-top:8px" onclick="y99JobSave()">${j.id?"Save changes":"Post job"}</button>${j.id?` <button onclick="tab='jobs';go()">Cancel</button>`:""}`}
window.y99JobEdit=id=>{const j=D.jobs.find(x=>+x.id===id);if(j){document.getElementById("jform").innerHTML=form(j);scrollTo(0,0)}};
window.y99JobSave=async()=>{const g=i=>document.getElementById(i).value;try{const r=await api("job_save",{id:+g("jb_id"),title:g("jb_t"),role:g("jb_r"),city:g("jb_c"),jtype:g("jb_jt"),sal_min:+g("jb_mn")||0,sal_max:+g("jb_mx")||0,sal_per:g("jb_p"),exp_min:+g("jb_e")||0,openings:+g("jb_o")||1,descr:g("jb_d")});toast(r.note||"Saved.");(tab="jobs",go())}catch(e){toast(e.message)}};
window.y99JobClose=async(id,open)=>{try{await api("job_close",{id,open});(tab="jobs",go())}catch(e){toast(e.message)}};
window.y99Apps=async id=>{try{const d=await api("job_apps&id="+id);const el=document.getElementById("japps");
 el.innerHTML=`<h3>Applicants — ${esc(d.job.title)} (${d.apps.length})</h3>${tbl(["Name","Profile","Note","Status",""],d.apps.map(a=>[`<b>${esc(a.name)}</b><br><a href="tel:${esc(a.phone)}">${esc(a.phone)}</a>`,`${esc(a.headline||"")}${a.city?"<br><small class='mut'>📍 "+esc(a.city)+"</small>":""}${+a.exp_years?"<br><small class='mut'>"+a.exp_years+" yrs</small>":""}${a.skills?"<br><small class='mut'>"+esc(a.skills)+"</small>":""}`,esc(a.note||""),tag(a.status,a.status==="hired"||a.status==="shortlisted"?"ok":a.status==="rejected"?"bad":"warn"),
 ["shortlisted","hired","rejected"].map(s=>`<button class="sm" onclick="y99AppSet(${a.id},'${s}',${id})">${s==="shortlisted"?"Shortlist":s==="hired"?"Hired":"Reject"}</button>`).join(" ")+` <a class="sm" target="_blank" rel="noopener" href="https://wa.me/91${String(a.phone).replace(/\D/g,"").slice(-10)}">WhatsApp</a>`]))}`;el.scrollIntoView({behavior:"smooth"})}catch(e){toast(e.message)}};
window.y99AppSet=async(id,status,job)=>{try{await api("job_app_set",{id,status});y99Apps(job)}catch(e){toast(e.message)}};
/* open a tab from the link, e.g. crm/#jobs */
{let n=0;const w=setInterval(()=>{if(typeof U!=="undefined"&&U){clearInterval(w);const h=location.hash.slice(1);if(h&&TABS[U.role]&&TABS[U.role].includes(h)){tab=h;go()}}else if(++n>1200)clearInterval(w)},250)}
})();
