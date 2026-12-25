/* CRM interface helpers: question box (instead of prompt), phone-friendly table cards, loading skeleton, guided document upload. */
function ask(label,o){o=o||{};return new Promise(res=>{
 let d=document.getElementById("askdlg");if(!d){d=document.createElement("dialog");d.id="askdlg";document.body.appendChild(d)}
 const attrs=o.num?'type="number" inputmode="decimal" min="0" step="any"':o.pin?'type="text" inputmode="numeric" maxlength="4" autocomplete="off"':'type="text" maxlength="300"';
 d.innerHTML=`<form id="askf" novalidate><h3 style="margin:0 0 8px">${esc(label)}</h3>${o.hint?`<p class="mut" style="margin:0 0 8px">${esc(o.hint)}</p>`:""}<input id="askv" ${attrs} value="${esc(o.def==null?"":o.def)}" aria-label="${esc(label)}"><div class="err" id="askerr" role="alert"></div><div class="row"><button type="button" class="ghost" id="askno">Cancel</button><button class="cta" id="askok">${esc(o.ok||"Save")}</button></div></form>`;
 let done=false;const fin=v=>{if(done)return;done=true;d.close();res(v)};
 document.getElementById("askno").onclick=()=>fin(null);d.oncancel=e=>{e.preventDefault();fin(null)};
 document.getElementById("askf").onsubmit=e=>{e.preventDefault();const v=document.getElementById("askv").value.trim();let err="";
  if(o.num){const n=+v;if(!v||!(n>0))err="Enter an amount greater than zero.";else if(o.max!=null&&n>o.max)err="This cannot be more than "+o.max+".";else return fin(n)}
  else if(o.pin){if(!/^\d{4}$/.test(v))err="The PIN has 4 digits."}
  else if(v.length<(o.min||3))err="Please write a short reason.";
  if(err){document.getElementById("askerr").textContent=err;return}fin(v)};
 d.showModal();const i=document.getElementById("askv");i.focus();if(i.select)i.select()})}
(function(){
 const v=document.getElementById("view");if(!v)return;
 function zone(){const f=document.getElementById("df");if(!f||f.dataset.dz)return;f.dataset.dz="1";
  const z=document.createElement("div");z.className="dz";z.tabIndex=0;z.setAttribute("role","button");
  z.innerHTML='<b>Drop a file here</b> or tap to choose<div class="mut">PDF, JPG or PNG, up to 3 MB</div><div id="dzp"></div>';
  f.style.display="none";f.parentNode.insertBefore(z,f);
  const show=()=>{const x=f.files[0],p=document.getElementById("dzp");p.innerHTML="";if(!x)return;
   const err=!/^(application\/pdf|image\/jpeg|image\/png)$/.test(x.type)?"Please choose a PDF, JPG or PNG file.":x.size>3145728?"This file is "+(x.size/1048576).toFixed(1)+" MB. The limit is 3 MB.":"";
   if(err){p.innerHTML='<div class="err">'+esc(err)+"</div>";f.value="";return}
   const kb=x.size>1048576?(x.size/1048576).toFixed(1)+" MB":Math.max(1,Math.round(x.size/1024))+" KB";
   p.innerHTML=(x.type==="application/pdf"?'<span class="pdfi">PDF</span>':'<img alt="">')+'<span>'+esc(x.name)+' <span class="mut">('+kb+')</span></span>';
   const im=p.querySelector("img");if(im)im.src=URL.createObjectURL(x)};
  f.onchange=show;z.onclick=()=>f.click();z.onkeydown=e=>{if(e.key==="Enter"||e.key===" "){e.preventDefault();f.click()}};
  ["dragenter","dragover"].forEach(n=>z.addEventListener(n,e=>{e.preventDefault();z.classList.add("on")}));
  ["dragleave","drop"].forEach(n=>z.addEventListener(n,e=>{e.preventDefault();z.classList.remove("on")}));
  z.addEventListener("drop",e=>{const x=e.dataTransfer.files[0];if(!x)return;const dt=new DataTransfer();dt.items.add(x);f.files=dt.files;show()})}
 new MutationObserver(zone).observe(v,{childList:true,subtree:true});zone();
 const SK='<div class="sk" aria-busy="true" aria-label="Loading"><i></i><i></i><i></i><i></i></div>';
 let last=null;const g=go;go=async function(){const nt=tab!==last;if(nt){last=tab;v.innerHTML=SK}const r=await g();const on=document.querySelector("#tabs button.on");if(on)on.setAttribute("aria-current","page");document.title=((typeof NAME!=="undefined"&&NAME[tab])||tab)+" · 99yatra CRM";if(nt&&window.scrollY>240)window.scrollTo({top:0});return r};
 let busy=false;
 uploadDoc=function(){if(busy)return;const f=document.getElementById("df").files[0];if(!f)return toast("Choose a file.");
  const fd=new FormData();fd.append("owner_type",fv("dt"));fd.append("owner_id",fv("do")||0);fd.append("kind",fv("dk"));fd.append("expires_on",fv("de"));fd.append("file",f);
  const p=document.getElementById("dzp");p.insertAdjacentHTML("beforeend",'<progress id="upb" max="100" value="0"></progress>');busy=true;
  const x=new XMLHttpRequest();x.open("POST","../api.php?a=doc_upload");x.withCredentials=true;
  x.upload.onprogress=e=>{const b=document.getElementById("upb");if(b&&e.lengthComputable)b.value=e.loaded/e.total*100};
  x.onload=()=>{busy=false;let d={};try{d=JSON.parse(x.responseText)}catch(e){}if(x.status>=200&&x.status<300){toast("Document saved.");go()}else{const b=document.getElementById("upb");if(b)b.remove();toast(d.error||"Upload failed.")}};
  x.onerror=()=>{busy=false;const b=document.getElementById("upb");if(b)b.remove();toast("Upload failed. Check your network.")};x.send(fd)};
})();
/* A bike always has 2 seats: lock the Seats box when the vehicle type is Bike. */
document.addEventListener("change",e=>{if(e.target&&e.target.id==="vt"){const s=document.getElementById("vs");if(!s)return;const b=e.target.value==="bike";s.value=b?2:4;s.disabled=b;document.getElementById("vsBox").style.opacity=b?".55":""}});
