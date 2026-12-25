/* 99yatra.in v10 — admin: verify new numbers and reset passwords by hand on WhatsApp; everyone: "verify your number" banner */
(function(){
const $i=id=>document.getElementById(id),re=t=>{tab=t;go()};
if(TABS.admin&&!TABS.admin.includes("verifyq"))TABS.admin.splice(1,0,"verifyq");
NAME.verifyq="📱 Verify numbers & resets";
V.verifyq=async()=>{const d=await api("vq_list");const row=(u,pu)=>[`<b>${esc(u.name)}</b><br><small class="mut">${esc(u.role)}${u.org?" · "+esc(u.org):""}</small>`,esc(u.phone),
  pu==="verify"?(+u.days>=3?tag(u.days+" days — overdue","bad"):tag(u.days+" day(s)","warn")):esc(String(u.created).slice(0,16)),u.code_at?`<small class="mut">code sent ${esc(String(u.code_at).slice(5,16))}</small>`:"—",
  `<button class="sm" onclick="vqCode(${u.user_id||u.id},'${pu}')">💬 Send code on WhatsApp</button> `+(pu==="verify"?`<button class="sm" onclick="vqMark(${u.id},{})">✓ Mark verified</button> <button class="sm" onclick="vqMark(${u.id},{block:1})">Block</button>`:`<button class="sm" onclick="vqMark(${u.user_id},{reset_done:1})">Done</button>`)];
 return `<div class="card"><p class="mut" style="margin:0">New accounts open at once. Check each number within 3 days: tap <b>Send code on WhatsApp</b> — your WhatsApp opens with the code message ready; the person types the code in their account. Or mark verified after a call. Blocking is your choice.</p></div>
 <h3>🔑 Password reset requests (${d.resets.length})</h3>${tbl(["Person","Mobile","Asked","Code",""],d.resets.map(u=>row(u,"reset")))}
 <h3>📱 Numbers to verify (${d.unverified.length})</h3>${tbl(["Person","Mobile","Waiting","Code",""],d.unverified.map(u=>row(u,"verify")))}`};
window.vqCode=async(uid,pu)=>{try{const r=await api("vq_code",{user_id:uid,purpose:pu});const d=$i("dlg");
 d.innerHTML=`<h3>Code for ${esc(r.phone)}: <span style="letter-spacing:3px">${esc(r.code)}</span></h3><p class="mut">Valid 48 hours. Send this message from your WhatsApp:</p><textarea rows="7" style="width:100%" readonly>${esc(r.msg)}</textarea>
 <p><a class="cta" href="${esc(r.wa)}" target="_blank" rel="noopener">Open WhatsApp with this message</a> <button onclick="navigator.clipboard&&navigator.clipboard.writeText(this.closest('dialog').querySelector('textarea').value);toast('Copied')">Copy</button> <button onclick="this.closest('dialog').close();tab='verifyq';go()">Close</button></p>`;d.showModal()}catch(e){toast(e.message)}};
window.vqMark=async(uid,x)=>{if(x.block&&!confirm("Block this account?"))return;try{await api("vq_mark",Object.assign({user_id:uid},x));re("verifyq")}catch(e){toast(e.message)}};
/* banner for partners and drivers whose number is not checked yet */
let n=0;const w=setInterval(async()=>{if(typeof U!=="undefined"&&U){clearInterval(w);if(U.role==="admin")return;try{const s=await api("ph_status");if(!s.in||s.verified)return;
 const b=document.createElement("div");b.className="card";b.style.cssText="border-left:4px solid #e0a000;margin:10px auto;max-width:1100px";
 b.innerHTML=`<b>📱 Verify your mobile number</b> — ${s.code_sent?"enter the 6-digit code the 99yatra team sent you on WhatsApp:":"the 99yatra team will send you a code on WhatsApp soon. Have it already?"} <input id="vcode" inputmode="numeric" maxlength="6" style="width:110px"> <button class="cta" id="vgo">Verify</button>`;
 const app=$i("app");app.parentNode.insertBefore(b,app);$i("vgo").onclick=async()=>{try{await api("ph_verify",{code:$i("vcode").value});b.remove();toast("✅ Number verified.")}catch(e){toast(e.message)}}}catch(e){}}else if(++n>1200)clearInterval(w)},300);
})();
/* admin 2-step login (authenticator app) */
(function(){
if(TABS.admin&&!TABS.admin.includes("twostep"))TABS.admin.push("twostep");NAME.twostep="🔐 2-step login";
const $i=id=>document.getElementById(id);
V.twostep=async()=>{const s=await api("totp_status");return s.on?`<div class="card"><h3 style="margin-top:0">✅ 2-step login is on</h3><p class="mut">Each admin login asks for the 6-digit code from your authenticator app.</p><label class="fl" style="max-width:220px">Code to turn it off<input id="tf_c" inputmode="numeric" maxlength="6"></label><p><button onclick="tfOff()">Turn off</button></p></div>`
 :`<div class="card"><h3 style="margin-top:0">Protect the admin login</h3><p class="mut">Even if someone learns your password, they cannot log in without your phone. Install Google Authenticator, Microsoft Authenticator or any TOTP app.</p><p><button class="cta" onclick="tfNew()">Set up 2-step login</button></p><div id="tf_box"></div></div>`};
window.tfNew=async()=>{try{const r=await api("totp_new",{});$i("tf_box").innerHTML=`<p>1. In the app tap <b>+</b> → <b>Scan QR</b>, or type this key: <code style="user-select:all">${esc(r.secret)}</code></p><div id="tf_qr" style="background:#fff;display:inline-block;padding:8px;border-radius:8px"></div><p class="mut"><a href="${esc(r.uri)}">Open in the authenticator app (on this phone)</a></p>
 <label class="fl" style="max-width:220px">2. Type the 6-digit code it shows<input id="tf_c" inputmode="numeric" maxlength="6"></label><p><button class="cta" onclick="tfOn()">Turn on</button></p><p class="mut">Keep the key somewhere safe (on paper). If you lose the phone, you need it to log in.</p>`;
 const s=document.createElement("script");s.src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js";s.onload=()=>{const q=qrcode(0,"M");q.addData(r.uri);q.make();$i("tf_qr").innerHTML=q.createImgTag(5,8)};s.onerror=()=>$i("tf_qr").remove();document.head.appendChild(s)}catch(e){toast(e.message)}};
window.tfOn=async()=>{try{await api("totp_on",{code:$i("tf_c").value});toast("2-step login is on.");tab="twostep";go()}catch(e){toast(e.message)}};
window.tfOff=async()=>{try{await api("totp_off",{code:$i("tf_c").value});toast("Turned off.");tab="twostep";go()}catch(e){toast(e.message)}};
})();
