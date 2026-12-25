/* 99yatra v7.9 — visitor analytics.
   Records page views and what visitors do (searches and searches with no results, items opened, prices checked, bookings,
   call/WhatsApp taps) by watching the site's own api.php calls, so no page needs its own tracking code.
   A random visitor id is kept in this browser. The server adds the IP address and approximate location. See privacy.html. */
(function(){
if(window.__myaT)return;window.__myaT=1;
var LS;try{LS=window.localStorage;LS.setItem("_t","1");LS.removeItem("_t")}catch(e){LS=null}
function rid(n){var a=new Uint8Array(n/2),s="";(window.crypto||window.msCrypto).getRandomValues(a);for(var i=0;i<a.length;i++)s+=("0"+a[i].toString(16)).slice(-2);return s}
var vid=(LS&&LS.getItem("mya_vid"))||rid(16);if(LS)LS.setItem("mya_vid",vid);
var sid;try{sid=sessionStorage.getItem("mya_sid")||rid(12);sessionStorage.setItem("mya_sid",sid)}catch(e){sid=rid(12)}
var base=(function(){var s=document.currentScript&&document.currentScript.src;return s?s.replace(/assets\/track\.js.*$/,""):"./"})();
var page=(location.pathname.split("/").pop()||"index").replace(/\.(html|php)$/,"")||"index";
if(/\/(stay|tour|agency|city)\//.test(location.pathname))page=location.pathname.match(/\/(stay|tour|agency|city)\//)[1]+"_page";
var qs=new URLSearchParams(location.search),ctx={lang:(navigator.language||"").slice(0,12),sw:screen.width||0,ref:document.referrer?(function(){try{return new URL(document.referrer).host}catch(e){return""}})():""};
try{ctx.tz=Intl.DateTimeFormat().resolvedOptions().timeZone}catch(e){}
["utm_source","utm_medium","utm_campaign"].forEach(function(k){var v=qs.get(k);if(v){ctx[k]=v;try{sessionStorage.setItem(k,v)}catch(e){}}else{try{var s=sessionStorage.getItem(k);if(s)ctx[k]=s}catch(e){}}});
var Q=[],T=null;
function send(beacon){if(!Q.length)return;var body=JSON.stringify({vid:vid,sid:sid,ctx:ctx,events:Q.splice(0,25)}),url=base+"api.php?a=an_track";
 if(beacon&&navigator.sendBeacon){navigator.sendBeacon(url,new Blob([body],{type:"text/plain"}))}else{(window.__myaFetch||fetch)(url,{method:"POST",body:body,credentials:"same-origin",keepalive:true}).catch(function(){})}
 if(Q.length)send(beacon)}
function track(ev,d){d=d||{};d.ev=ev;d.page=d.page||page;Q.push(d);if(Q.length>=10)return send();if(!T)T=setTimeout(function(){T=null;send()},700)}
window.myaTrack=track;
document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden")send(true)});
addEventListener("pagehide",function(){send(true)});

/* what each api action means */
var MAP={stay_public:["search","stays"],tour_public:["browse","tours"],dep_public:["browse","seats"],v7_catalog:["browse","cabs"],agency_dir:["search","agencies"],
 stay_get:["item","stays"],tour_get:["item","tours"],v7_agency:["item","agency"],
 stay_quote:["quote","stays"],tour_quote:["quote","tours"],v7_estimate:["quote","cabs"],
 stay_book:["book","stays"],tour_book:["book","tours"],v7_book:["book","cabs"],dep_book:["book","seats"],register:["signup","account"],login:["login","account"]};
function params(u){var o={};try{new URL(u,location.href).searchParams.forEach(function(v,k){o[k]=v})}catch(e){}return o}
var of=window.fetch;window.__myaFetch=of;
window.fetch=function(input,init){
 var url=typeof input==="string"?input:(input&&input.url)||"",p=of.apply(this,arguments);
 if(url.indexOf("api.php?a=")<0||url.indexOf("a=an_")>=0)return p;
 var g=params(url),a=g.a,m=MAP[a];if(!m)return p;
 var body={};try{body=init&&init.body&&typeof init.body==="string"?JSON.parse(init.body):{}}catch(e){}
 if(a==="login"&&body.portal&&body.portal!=="customer")return p;
 p.then(function(r){var c=r.clone();return c.json().then(function(d){
   var e={cat:m[1],ok:r.ok?1:0},q=[];
   if(a==="stay_public"){if(g.q)q.push(g.q);if(g.kind&&g.kind!=="all")q.push("type:"+g.kind);if(+g.guests>2)q.push(g.guests+" guests");if(g.instant)q.push("instant");if(+g.max>0)q.push("under ₹"+g.max)}
   if((a==="agency_dir"||a==="tour_public"||a==="v7_catalog")&&g.q)q.push(g.q);
   if(q.length)e.q=q.join(" · ");else if(m[0]==="search")m=["browse",m[1]];
   if(Array.isArray(d))e.results=d.length;
   if(m[0]==="item")e.item=String(g.id||g.slug||body.id||"");
   if(m[0]==="quote"||m[0]==="book")e.item=String(body.id||body.vehicle_id||body.room_id||"");
   if(a==="stay_quote"&&body.checkin)e.q=body.checkin+" → "+(body.checkout||"");
   if(a==="tour_quote"&&body.date)e.q=body.date;
   if((a==="stay_public"&&!g.q&&!g.kind)&&r.ok&&e.results!=null&&!q.length&&page!=="stays")return; /* background loads */
   track(m[0],e)})}).catch(function(){});
 return p};

/* taps on call, WhatsApp, share and service tiles; typed searches that filter on the page */
document.addEventListener("click",function(ev){var el=ev.target.closest&&ev.target.closest("a,button");if(!el)return;
 var h=el.getAttribute("href")||"";
 if(/^tel:/.test(h))track("contact",{cat:"call",q:h.slice(4)==="112"||h.slice(4)==="1091"?"emergency":"phone"});
 else if(/wa\.me|whatsapp/.test(h))track("contact",{cat:"whatsapp"});
 else if(el.dataset&&el.dataset.svc)track("click",{cat:"cabs",q:"service:"+el.dataset.svc});
 else if(/share/i.test(el.textContent||"")&&el.tagName==="BUTTON")track("share",{cat:page});
},true);
var ST={};document.addEventListener("input",function(ev){var el=ev.target;if(!el||el.type!=="search"||el.id==="q")return;
 clearTimeout(ST[el.id]);ST[el.id]=setTimeout(function(){var v=el.value.trim();if(v.length<2)return;
  var shown=document.querySelectorAll("[data-book],.s4-card,.t3-card,.ag-card,.card").length;track("search",{cat:el.id==="agq"?"agencies":page,q:v,results:shown})},1200)},true);

track("view",{});
})();
