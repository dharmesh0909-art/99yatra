/* 99yatra.in v10 — partner: country, currency, time zone, Stripe card payments; admin: exchange rates */
(function(){
const $i=id=>document.getElementById(id),re=t=>{tab=t;go()};
window.Y99_EXTRA=(window.Y99_EXTRA||[]).concat(["geo","stripe"]);if(window.Y99_GROUPS)Y99_GROUPS.reapply();
["owner","manager"].forEach(r=>{if(TABS[r])["geo","stripe"].forEach(t=>{if(!TABS[r].includes(t))TABS[r].push(t)})});
if(TABS.admin&&!TABS.admin.includes("fxadm"))TABS.admin.push("fxadm");
Object.assign(NAME,{geo:"🌍 Country & currency",stripe:"💳 Card payments (Stripe)",fxadm:"💱 Currency rates"});
const CC=Object.fromEntries(Object.entries(window.Y99_COUNTRIES||{IN:["India","INR"]}).map(([k,v])=>[k,v[0]]).sort((a,b)=>a[1].localeCompare(b[1])));
V.geo=async()=>{const d=await api("geo_me");let tz=[];try{tz=Intl.supportedValuesOf("timeZone")}catch(e){tz=[d.tz,"Asia/Kolkata","Asia/Dubai","Europe/London","America/New_York"]}
 return `<div class="card"><h3 style="margin-top:0">Where is your business?</h3><p class="mut">Customers can filter by country. Your prices are shown in your currency and converted for the visitor using the admin's exchange rates.</p>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px"><label class="fl">Country<select id="g_c" onchange="gCur(this.value)">${Object.entries(CC).map(([k,v])=>`<option value="${k}" ${d.country===k?"selected":""}>${v}</option>`).join("")}</select></label>
 <label class="fl">Currency of your prices<select id="g_u">${d.fx.map(c=>`<option ${d.currency===c?"selected":""}>${c}</option>`).join("")}</select></label>
 <label class="fl">Time zone<select id="g_t">${[...new Set([d.tz,...tz])].map(z=>`<option ${d.tz===z?"selected":""}>${esc(z)}</option>`).join("")}</select></label></div>
 ${U.role==="owner"?`<p><button class="cta" onclick="gSave()">Save</button></p>`:""}<p class="mut">⚠️ If you change the currency, also change your prices to that currency. UPI / Razorpay works only in INR; for other currencies use 💳 Card payments (Stripe).</p></div>`};
window.gCur=c=>{const cur=((window.Y99_COUNTRIES||{})[c]||[])[1],sel=$i("g_u");if(!cur)return;if([...sel.options].some(o=>o.value===cur))sel.value=cur;else toast(cur+" is not in the rate list yet — ask the admin to add it, or keep your prices in another currency.")};
window.gSave=async()=>{try{await api("geo_save",{country:$i("g_c").value,currency:$i("g_u").value,tz:$i("g_t").value});toast("Saved.")}catch(e){toast(e.message)}};
V.stripe=async()=>{const d=await api("stripe_keys_get");return `<div class="card"><h3 style="margin-top:0">Take card payments from any country</h3>
 <p class="mut">Stripe sends the money straight to <b>your own Stripe account</b> — 99yatra never holds it. Customers see "🌍 Pay by card" on their booking, in your currency.</p>
 <ol class="mut"><li>Open an account at stripe.com (available in many countries; in India Stripe takes only selected businesses — use UPI / Razorpay there).</li><li>Stripe Dashboard → Developers → API keys → copy the <b>Secret key</b> (or make a restricted key with Checkout Sessions write).</li><li>Paste it here. It is stored encrypted and never shown again.</li></ol>
 <p>Now: ${+d.on?tag("on","ok"):tag("off","warn")}</p>${U.role==="owner"?`<label class="fl">Secret key<input id="sk" type="password" autocomplete="off" placeholder="sk_live_..."></label><p><button class="cta" onclick="skSave()">Save key</button> ${+d.on?`<button onclick="skOff()">Turn off</button>`:""}</p>`:""}</div>`};
window.skSave=async()=>{try{const r=await api("stripe_keys_save",{secret:$i("sk").value.trim()});toast(r.note);re("stripe")}catch(e){toast(e.message)}};
window.skOff=async()=>{try{await api("stripe_keys_save",{off:1});re("stripe")}catch(e){toast(e.message)}};
V.fxadm=async()=>{const d=await api("fx_get");return `<div class="card"><h3 style="margin-top:0">Exchange rates</h3><p class="mut">How many rupees one unit is worth. Used to show prices in the visitor's currency and to compare partners. Last updated: ${esc(d.updated||"starting values")}. Check them every week (e.g. on a bank or Google).</p>
 <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px">${Object.entries(d.fx).map(([c,v])=>`<label class="fl">1 ${c} = ₹<input class="fxi" data-c="${c}" type="number" step="0.0001" min="0" value="${v}" ${c==="INR"?"disabled":""}></label>`).join("")}</div>
 <div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin-top:10px"><label class="fl">Add currency (code)<input id="fx_nc" maxlength="3" placeholder="VND" style="text-transform:uppercase;width:110px"></label><label class="fl">1 unit = ₹<input id="fx_nv" type="number" step="0.0001" min="0" style="width:130px"></label><button onclick="fxAdd()">Add</button></div><p class="mut">Countries list their usual currency (e.g. Vietnam → VND). Add a rate here so partners there can price in it.</p>
 <p><button class="cta" onclick="fxSave()">Save rates</button></p></div>`};
window.fxAdd=async()=>{const c=$i("fx_nc").value.trim().toUpperCase(),v=+$i("fx_nv").value;if(!/^[A-Z]{3}$/.test(c)||!(v>0)){toast("Write a 3-letter code and a rate.");return}const fx={};document.querySelectorAll(".fxi").forEach(i=>fx[i.dataset.c]=+i.value);fx[c]=v;try{await api("fx_save",{fx});toast(c+" added.");re("fxadm")}catch(e){toast(e.message)}};
window.fxSave=async()=>{const fx={};document.querySelectorAll(".fxi").forEach(i=>fx[i.dataset.c]=+i.value);try{await api("fx_save",{fx});toast("Saved.")}catch(e){toast(e.message)}};
})();
