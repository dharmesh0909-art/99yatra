/* 99yatra.in — trust score: admin records upheld complaints (strikes); partners see their own score */
(function(){
const $i=id=>document.getElementById(id),re=t=>{tab=t;go()};
if(TABS.admin&&!TABS.admin.includes("strikes"))TABS.admin.splice(2,0,"strikes");
window.Y99_EXTRA=(window.Y99_EXTRA||[]).concat(["mytrust"]);if(window.Y99_GROUPS)Y99_GROUPS.reapply();
Object.assign(NAME,{strikes:"⚠️ Trust & complaints",mytrust:"⭐ My trust score"});
let D=null;
V.strikes=async()=>{D=await api("strike_list");
 return `<div class="card"><h3 style="margin-top:0">Record an upheld complaint</h3><p class="mut" style="margin-top:0">99yatra does not pay for losses or disputes. When a complaint against a partner, its agent or driver is found true, record it here: the partner's public trust score drops (100 − points in 12 months), they get an alert, and at 0 the account is suspended.</p>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px"><label class="fl">Partner<select id="sk_a" onchange="skStaff()">${D.agencies.map(a=>`<option value="${a.id}">${esc(a.name)} (${a.score})</option>`).join("")}</select></label>
 <label class="fl">Agent / driver (optional)<select id="sk_u"></select></label><label class="fl">Points<select id="sk_p"><option value="5">5 — minor (late, rude)</option><option value="15" selected>15 — serious (overcharge, no-show)</option><option value="30">30 — very serious (unsafe, fraud)</option><option value="60">60 — remove</option></select></label><label class="fl">Booking / complaint no.<input id="sk_r" maxlength="60"></label></div>
 <label class="fl">What was found<input id="sk_w" maxlength="300" placeholder="Driver demanded ₹500 extra over the agreed fare (booking #170)"></label>
 <label><input type="checkbox" id="sk_pub" checked> Show a public warning on the partner</label> <label><input type="checkbox" id="sk_s"> Suspend now</label>
 <p><button class="cta" onclick="skAdd()">Record</button></p></div>
 <h3>Recent</h3>${tbl(["Date","Partner","Who","Points","What",""],D.strikes.map(s=>[esc(String(s.created).slice(0,10)),esc(s.org),esc(s.who||"—"),"−"+s.points,esc(s.reason)+(s.ref?` <small class="mut">${esc(s.ref)}</small>`:"")+(+s.public?"":" <small class='mut'>(private)</small>"),`<button class="sm" onclick="skDel(${s.id})">Remove</button>`]))}
 <h3>Lowest trust</h3>${tbl(["Partner","City","Trust"],D.agencies.filter(a=>+a.score<100).map(a=>[esc(a.name),esc(a.city||""),tag(a.score+"/100",+a.score>=70?"warn":"bad")]))}`};
window.skStaff=()=>{const ag=+$i("sk_a").value;$i("sk_u").innerHTML=`<option value="">— whole business —</option>`+D.staff.filter(s=>+s.agency_id===ag).map(s=>`<option value="${s.id}">${esc(s.name)} (${s.role})</option>`).join("")};
setTimeout(()=>{if($i("sk_a"))skStaff()},300);
window.skAdd=async()=>{try{const r=await api("strike_add",{agency_id:+$i("sk_a").value,user_id:+$i("sk_u").value||0,points:+$i("sk_p").value,ref:$i("sk_r").value,reason:$i("sk_w").value,public:$i("sk_pub").checked?1:0,suspend:$i("sk_s").checked?1:0});toast("Recorded. Trust now "+r.score+"/100.");re("strikes")}catch(e){toast(e.message)}};
window.skDel=async id=>{if(!confirm("Remove this record?"))return;try{await api("strike_del",{id});re("strikes")}catch(e){toast(e.message)}};
V.mytrust=async()=>{const d=await api("trust_me");return `<div class="card" style="text-align:center"><div style="font-size:44px;font-weight:800">${d.score}<small style="font-size:18px">/100</small></div><p class="mut">Your public trust score. It drops when a customer complaint against you, your agent or driver is found true, and recovers after 12 months. At 0 the account is suspended.</p></div>
 ${tbl(["Date","About","Points","What was found"],d.strikes.map(s=>[esc(String(s.created).slice(0,10)),esc(s.who||"Business"),"−"+s.points,esc(s.reason)]))}<p class="mut">Think a decision is wrong? Reply with proof to the 99yatra team.</p>`};
})();
