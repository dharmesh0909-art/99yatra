/* 99yatra FX — cinematic effects (Threadline style) + admin announcements bar + "viewing as member" bar.
   Safe on every page: it only adds things, never removes. */
(function(){
var root=(document.currentScript&&document.currentScript.src||"").replace(/assets\/yfx\.js.*$/,"");
var reduce=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;

/* page loading bar */
var pb=document.createElement("div");pb.id="yx-pbar";document.documentElement.appendChild(pb);
requestAnimationFrame(function(){pb.style.width="70%"});
addEventListener("load",function(){pb.style.width="100%";setTimeout(function(){pb.style.opacity="0"},350)});

/* hero: woven road line, moving car light, twinkling dots, glow follows the mouse */
function decorateHero(h){if(!h||h.dataset.yx)return;h.dataset.yx=1;
 var w=document.createElement("div");w.className="yx-road";w.setAttribute("aria-hidden","true");
 w.innerHTML='<svg viewBox="0 0 1000 300" preserveAspectRatio="none"><path class="band" d="M-20 246 C 180 291, 320 126, 520 192 S 820 66, 1040 96"/><path d="M-20 230 C 180 275, 320 110, 520 176 S 820 50, 1040 80"/><path d="M-20 262 C 180 307, 320 142, 520 208 S 820 82, 1040 112"/><path class="dash" d="M-20 246 C 180 291, 320 126, 520 192 S 820 66, 1040 96"/></svg><span class="yx-dots"></span>';
 var dots=w.querySelector(".yx-dots");for(var i=0;i<14;i++){var s=document.createElement("i");s.style.left=(Math.random()*100)+"%";s.style.top=(Math.random()*80)+"%";s.style.animationDelay=(Math.random()*4)+"s";dots.appendChild(s)}
 h.insertBefore(w,h.firstChild);
 if(!reduce)h.addEventListener("mousemove",function(e){var r=h.getBoundingClientRect();h.style.setProperty("--mx",((e.clientX-r.left)/r.width*100)+"%");h.style.setProperty("--my",((e.clientY-r.top)/r.height*100)+"%")});
}

/* scroll reveal for cards and tiles */
var io="IntersectionObserver"in window?new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add("in");io.unobserve(e.target)}})},{rootMargin:"0px 0px -40px 0px"}):null;
function reveal(scope){if(!io||reduce)return;(scope||document).querySelectorAll(".card:not(.yx-rv),.tile:not(.yx-rv),.vc:not(.yx-rv),.yx-ev:not(.yx-rv),.kpi:not(.yx-rv)").forEach(function(el,i){
  var r=el.getBoundingClientRect();if(r.top<innerHeight)return;el.classList.add("yx-rv");el.style.transitionDelay=Math.min(i%6*60,300)+"ms";io.observe(el)})}

/* count-up for KPI numbers */
function countUp(scope){if(reduce)return;(scope||document).querySelectorAll(".kpi b:not([data-yx])").forEach(function(b){b.dataset.yx=1;var t=b.textContent.trim(),m=t.match(/^(\D*)([\d,]+)(\D*)$/);if(!m)return;var to=+m[2].replace(/,/g,"");if(!to||to>10000000)return;
  var st=null;function step(ts){if(!st)st=ts;var p=Math.min(1,(ts-st)/900);b.textContent=m[1]+Math.round(to*(1-Math.pow(1-p,3))).toLocaleString("en-IN")+m[3];if(p<1)requestAnimationFrame(step)}requestAnimationFrame(step)})}

/* pages render with JavaScript, so watch for new content */
function scan(){document.querySelectorAll(".hero").forEach(decorateHero);reveal();countUp()}
var t=null;new MutationObserver(function(){clearTimeout(t);t=setTimeout(scan,80)}).observe(document.documentElement,{childList:true,subtree:true});
if(document.readyState!=="loading")scan();else document.addEventListener("DOMContentLoaded",scan);

/* admin announcements (top bar) */
var partner=/\/crm\/|partner\.html|community\.html/.test(location.pathname);
function annBar(list){if(!list||!list.length)return;var seen={};try{seen=JSON.parse(localStorage.getItem("yx_ann_x")||"{}")}catch(e){}
 var hdr=document.querySelector("header.bar,header.top");list.forEach(function(a){if(seen[a.id])return;var d=document.createElement("div");d.className="yx-ann "+(a.level||"info");d.setAttribute("role","status");
  d.innerHTML="<span>📣 <b></b> <span class='b'></span></span>"+(a.link?" <a>Details →</a>":"")+"<button aria-label='Close'>×</button>";
  d.querySelector("b").textContent=a.title;d.querySelector(".b").textContent=a.body||"";
  if(a.link){var l=d.querySelector("a");l.href=/^https?:/.test(a.link)||a.link.charAt(0)==="/"?a.link:root+a.link;if(/^https?:/.test(a.link)){l.target="_blank";l.rel="noopener"}}
  d.querySelector("button").onclick=function(){seen[a.id]=1;try{localStorage.setItem("yx_ann_x",JSON.stringify(seen))}catch(e){}d.remove()};
  if(hdr&&hdr.parentNode)hdr.parentNode.insertBefore(d,hdr.nextSibling);else document.body.prepend(d)})}
fetch(root+"api.php?a=ann_active&aud="+(partner?"partner":"customer"),{credentials:"same-origin"}).then(function(r){return r.ok?r.json():[]}).then(annBar).catch(function(){});

/* yellow "viewing as member" bar on the customer pages (the CRM has its own) */
if(!/\/crm\//.test(location.pathname))fetch(root+"api.php?a=me",{credentials:"same-origin"}).then(function(r){return r.ok?r.json():null}).then(function(u){
 if(!u||!u.viewas||document.getElementById("a2va"))return;var b=document.createElement("div");b.id="a2va";b.className="a2-va";
 b.innerHTML="👁 Admin view: you are seeing the site as <b></b> ("+u.role+"). <button>← Back to admin</button>";b.querySelector("b").textContent=u.name;
 b.querySelector("button").onclick=function(){fetch(root+"api.php?a=unview",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json"},body:"{}"}).then(function(){location.href=root+"crm/index.html"})};
 document.body.prepend(b)}).catch(function(){});

/* sponsored ads from agencies (approved by the admin) */
var slot=/tours\.html/.test(location.pathname)?"tours":/stays\.html/.test(location.pathname)?"stays":/social\.html/.test(location.pathname)?"social":/events\.html/.test(location.pathname)?"events":/(\/|index\.html)$/.test(location.pathname)?"home":"";
if(slot)fetch(root+"api.php?a=ad_serve&slot="+slot,{credentials:"same-origin"}).then(function(r){return r.ok?r.json():[]}).then(function(l){if(!l||!l.length)return;var a=l[0];
 var w=document.createElement("div");w.className="yx-adwrap";var c=document.createElement("a");c.className="yx-ad";c.href="#";c.setAttribute("aria-label","Sponsored: "+a.title);
 c.innerHTML='<span class="sp">Sponsored</span><span class="tx"><b></b><span></span></span><em></em>';c.querySelector("b").textContent=a.title;c.querySelector(".tx span").textContent=(a.body?a.body+" · ":"")+a.agency;c.querySelector("em").textContent=a.cta||"Book now";
 c.onclick=function(e){e.preventDefault();fetch(root+"api.php?a=ad_click&id="+a.id,{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){location.href=/^https?:/.test(d.go)?d.go:root+d.go}).catch(function(){})};
 w.appendChild(c);var main=document.querySelector("main");
 var place=function(){if(slot==="social"){var hs=document.getElementById("hright");if(hs){hs.parentNode.insertBefore(w,hs);return true}}if(slot==="home"){var t=document.querySelector(".tiles");if(t&&t.parentNode){t.parentNode.insertBefore(w,t.nextSibling);return true}return false}if(main){main.insertBefore(w,main.firstChild);return true}return false};
 if(!place()){var n=0,iv=setInterval(function(){if(place()||++n>20)clearInterval(iv)},300)}}).catch(function(){});
})();
