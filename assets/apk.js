/* Runs inside the Android apps (customer, agency, admin) and on the website too.
   The native app calls window.applyApkRole(role) after each page loads. Roles: CUSTOMER, AGENCY_DRIVER, SUPER_ADMIN.
   This only shapes what each app shows. The server still checks every request, so this is not a security wall. */
(function(){
 function role(){return window.MANGAL_APK_ROLE||(window.MangalNative&&MangalNative.getAppRole&&MangalNative.getAppRole())||""}
 window.applyApkRole=function(r){
  r=r||role();if(!r)return;document.documentElement.dataset.app=r;
  // The customer app is for booking, so it does not promote the partner sign-up.
  if(r==="CUSTOMER"){var p=document.getElementById("navPartner");if(p)p.hidden=true}
  // Show a small label so staff know which app they are in.
  if((r==="AGENCY_DRIVER"||r==="SUPER_ADMIN")&&!document.getElementById("apkTag")&&document.querySelector(".top .acts")){
   var t=document.createElement("span");t.id="apkTag";t.textContent=r==="SUPER_ADMIN"?"Admin app":"Agency app";
   t.style.cssText="background:#F5B731;color:#111A3B;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:700;margin-right:8px";
   document.querySelector(".top .acts").prepend(t);
  }
 };
 // Each staff app accepts only its own kind of login, so an agency owner cannot sign in to the admin app by mistake.
 var of=window.fetch;
 window.fetch=function(u,o){
  var p=of.apply(this,arguments),r=role();
  if(!r||r==="CUSTOMER"||typeof u!=="string"||u.indexOf("a=login")<0)return p;
  return p.then(function(res){
   if(!res.ok)return res;
   return res.clone().json().then(function(d){
    var admin=d&&d.role==="admin",bad=(r==="SUPER_ADMIN"&&!admin)||(r==="AGENCY_DRIVER"&&admin);
    if(!bad)return res;
    of("api.php?a=logout",{method:"POST",headers:{"Content-Type":"application/json"},body:"{}"}).catch(function(){});
    return new Response(JSON.stringify({error:r==="SUPER_ADMIN"?"This is the admin app. Please use the 99yatra Agency app.":"Admins please use the 99yatra Admin app."}),{status:403,headers:{"Content-Type":"application/json"}});
   }).catch(function(){return res});
  });
 };
 document.addEventListener("DOMContentLoaded",function(){if(role())window.applyApkRole(role())});
})();
