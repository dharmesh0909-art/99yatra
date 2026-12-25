/* 99yatra v7.8 — pay a stay or tour booking by UPI (straight to the host or agency), and share a booking on WhatsApp.
   Used by stays.html and tours.html. */
(function(){
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c])),inr=n=>"₹"+Math.round(+n||0).toLocaleString("en-IN");
async function call(a,b){const r=await fetch("api.php?a="+a,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(b)});const d=await r.json().catch(()=>({error:"Server error."}));if(!r.ok)throw new Error(d.error||"Something went wrong.");return d}
function box(html){let d=document.getElementById("bkdlg");if(!d){d=document.createElement("dialog");d.id="bkdlg";d.style.cssText="border:0;border-radius:16px;padding:18px;max-width:420px;width:92vw";document.body.appendChild(d)}
 d.innerHTML=`<button type="button" aria-label="Close" onclick="this.closest('dialog').close()" style="float:right;border:0;background:none;font-size:22px;cursor:pointer">×</button>`+html;if(!d.open)d.showModal();return d}
function qr(el,text){const draw=()=>{el.innerHTML="";new QRCode(el,{text,width:180,height:180})};if(window.QRCode)return draw();const s=document.createElement("script");s.src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js";s.onload=draw;document.head.appendChild(s)}
window.bkPay=async function(type,id){
 let p;try{p=await call("bk_payinfo",{type,id})}catch(e){return alert(e.message)}
 if(!p.confirmed)return box(`<h3 style="margin-top:0">Pay after confirmation</h3><p>The ${type==="tour"?"agency":"host"} has not confirmed this booking yet. Payment details appear here once it is confirmed.</p>`);
 const tn=(type==="tour"?"Tour ":"Stay ")+"booking "+id,upi=p.upi?`upi://pay?pa=${encodeURIComponent(p.upi)}&pn=${encodeURIComponent(p.agency)}&am=${p.due}&cu=INR&tn=${encodeURIComponent(tn)}`:"";
 const wa=p.wa?`https://wa.me/91${p.wa}?text=${encodeURIComponent("Hello, I have paid "+inr(p.due)+" for "+tn+" ("+p.what+"). UPI reference: ")}`:"";
 const d=box(`<h3 style="margin-top:0">Pay ${inr(p.due)}</h3><p class="mut" style="margin:0 0 10px">${esc(p.what)} · ${esc(p.agency)}${+p.verified?' <span class="vbadge">✓ Verified</span>':""}</p>`+
  (upi?`<a class="btn pri block" href="${upi}" style="display:block;text-align:center;margin-bottom:10px">Pay with any UPI app</a><div id="bkqr" style="display:flex;justify-content:center;margin:8px 0"></div><p class="mut" style="font-size:13px;text-align:center">UPI ID: <b>${esc(p.upi)}</b><br>The money goes straight to ${esc(p.agency)}. 99yatra does not hold it and adds no fee.</p>`
   :`<p>${esc(p.agency)} has not added a UPI ID yet. Please pay them directly as agreed.</p>`)+
  (wa?`<a class="btn block" target="_blank" rel="noopener" href="${wa}" style="display:block;text-align:center">💬 Send the UPI reference on WhatsApp</a>`:"")+
  `<p class="mut" style="font-size:12px;margin-bottom:0">After paying, the ${type==="tour"?"agency":"host"} marks the booking as paid.</p>`);
 if(upi)qr(d.querySelector("#bkqr"),upi);
};
window.bkShare=async function(type,id){
 let p;try{p=await call("bk_payinfo",{type,id})}catch(e){return alert(e.message)}
 const txt=`My ${type==="tour"?"tour":"stay"} booking on 99yatra\n${p.what} · ${p.agency}\nBooking #${id} · ${inr(p.amount)}\n${location.origin}${location.pathname}`;
 if(navigator.share)navigator.share({title:"My booking",text:txt}).catch(()=>{});else window.open("https://wa.me/?text="+encodeURIComponent(txt),"_blank","noopener");
};
})();
