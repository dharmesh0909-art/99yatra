(function(){try{var q=new URLSearchParams(location.search),c=(q.get("inv")||"").toLowerCase().replace(/[^a-z0-9]/g,"");if(c){localStorage.setItem("mya_inv",c);fetch("api.php?a=inv_hit",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({code:c}),credentials:"same-origin"}).catch(function(){})}}catch(e){}})();
const $=s=>document.querySelector(s);let hi=false;
function setLang(){document.querySelectorAll("[data-hi]").forEach(e=>{e.dataset.en??=e.textContent;e.textContent=hi?e.dataset.hi:e.dataset.en});$("#lang").textContent=hi?"English":"हिन्दी";document.documentElement.lang=hi?"hi":"en"}
$("#lang").onclick=()=>{hi=!hi;setLang()};setLang();
$("#pgo").onclick=async()=>{const e=$("#perr");e.textContent="";
 const b={agency:$("#ag").value,name:$("#nm").value,phone:$("#ph").value.trim(),city:$("#ct").value,password:$("#pw").value,otp:($("#po")||{}).value||"",types:[...document.querySelectorAll(".pf-types input:checked")].map(x=>x.value),inv:(()=>{try{return localStorage.getItem("mya_inv")||""}catch(e){return""}})()};
 try{const r=await fetch("api.php?a=partner_register",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(b)});const d=await r.json();if(!r.ok)throw new Error(d.error||"Something went wrong.");
  $("#pok").hidden=false;$("#pgo").disabled=true;$("#pok").scrollIntoView()}catch(x){e.textContent=x.message}};
if(window.SUPPORT){const a=document.createElement("a");a.href="https://wa.me/"+SUPPORT;a.textContent=" · WhatsApp";a.style.color="#F5B731";document.querySelector("footer .wrap").append(a)}

fetch("api.php?a=info").then(r=>r.json()).then(i=>{if(i&&i.otp)$("#potp").hidden=false}).catch(()=>{});
$("#pos").onclick=async()=>{const b=$("#pos"),e=$("#perr");e.textContent="";try{const r=await fetch("api.php?a=otp_send",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({phone:$("#ph").value.trim(),purpose:"partner"})}),d=await r.json();if(!r.ok)throw new Error(d.error||"Could not send the code.");b.disabled=true;let s=30;const t=setInterval(()=>{b.textContent="Resend in "+(--s)+"s";if(s<=0){clearInterval(t);b.disabled=false;b.textContent="Send code on WhatsApp"}},1000)}catch(x){e.textContent=x.message}};
