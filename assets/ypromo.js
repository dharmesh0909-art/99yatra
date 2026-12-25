/* 99yatra.in: admin announcements (top bar) and offers (cards), set in CRM → 📣 Announcements & offers */
(function(){
 var P=location.pathname.split("/").pop()||"index.html",H=location.hash;
 var page=/^cabs/.test(P)?"cabs":/^stays/.test(P)?"stays":/^tours/.test(P)?"tours":/^app\./.test(P)?"app":/^social/.test(P)?"social":/^(index\.html)?$/.test(P)?(H==="#jobs"?"jobs":"home"):"other";
 function E(s){return String(s==null?"":s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})}
 function U(u){u=String(u||"");return /^\s*(javascript|data|vbscript):/i.test(u)?"#":u}
 function on(x){var p=(x.pages||"all").split(",");return p.indexOf("all")>=0||p.indexOf(page)>=0}
 var seen;try{seen=JSON.parse(localStorage.getItem("y99_ann_x")||"[]")}catch(e){seen=[]}
 function copy(code,btn){try{navigator.clipboard.writeText(code);btn.textContent="✓ Copied"}catch(e){}}
 window.y99CopyCode=copy;
 fetch("api.php?a=promo_public").then(function(r){return r.json()}).then(function(l){
  if(!Array.isArray(l))return;
  /* announcements: one bar on top, several rotate every 6 seconds */
  var an=l.filter(function(x){return x.kind==="ann"&&on(x)&&seen.indexOf(x.id)<0});
  if(an.length){var bar=document.createElement("div"),i=0;bar.id="y99ann";bar.setAttribute("role","status");
   bar.style.cssText="position:relative;z-index:70;display:flex;align-items:center;justify-content:center;gap:10px;padding:8px 40px;font:600 13.5px/1.4 system-ui,sans-serif;text-align:center;flex-wrap:wrap";
   var show=function(){var a=an[i%an.length];bar.style.background=a.color||"#f5b400";var dark=parseInt((a.color||"#f5b400").slice(1),16);var lum=((dark>>16)&255)*.3+((dark>>8)&255)*.59+(dark&255)*.11;bar.style.color=lum>140?"#111":"#fff";
    bar.innerHTML=E(a.title)+(a.body?' <span style="font-weight:400;opacity:.85">'+E(a.body)+"</span>":"")+(a.code?' <b style="border:1px dashed currentColor;padding:1px 8px;border-radius:6px">'+E(a.code)+"</b>":"")+(a.link?' <a href="'+E(U(a.link))+'" style="color:inherit;text-decoration:underline">'+E(a.link_text||"Know more")+"</a>":"")+
    '<button aria-label="Close" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:0;color:inherit;font-size:18px;cursor:pointer">×</button>';
    bar.querySelector("button").onclick=function(){an.forEach(function(x){seen.push(x.id)});try{localStorage.setItem("y99_ann_x",JSON.stringify(seen.slice(-50)))}catch(e){}bar.remove()}};
   var old=document.getElementById("annBar");if(old)old.style.display="none";show();if(an.length>1)setInterval(function(){i++;show()},6000);document.body.insertBefore(bar,document.body.firstChild)}
  /* offers: cards inside any element with id="y99offers" (home and apps page) */
  var of=l.filter(function(x){return x.kind==="offer"&&on(x)});window.Y99_OFFERS=of;
  function paint(){var box=document.getElementById("y99offers");if(!box||box.dataset.done)return;box.dataset.done=1;if(!of.length){box.innerHTML="";return}
   box.innerHTML='<h2 style="margin:0 0 12px">🎁 Offers</h2><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px">'+of.map(function(o){
    return '<div style="border:1px solid '+(o.color||"#f5b400")+';border-radius:16px;overflow:hidden;background:rgba(255,255,255,.03)">'+(o.img?'<img src="'+E(U(o.img))+'" alt="" loading="lazy" style="width:100%;height:140px;object-fit:cover;display:block" onerror="this.remove()">':"")+
     '<div style="padding:14px">'+(o.badge?'<span style="background:'+(o.color||"#f5b400")+';color:#111;font-weight:700;font-size:12px;padding:3px 8px;border-radius:999px">'+E(o.badge)+"</span>":"")+
     '<h3 style="margin:8px 0 4px;font-size:17px">'+E(o.title)+"</h3>"+(o.body?'<p style="margin:0 0 8px;opacity:.8;font-size:13.5px">'+E(o.body)+"</p>":"")+
     (o.code?'<div style="display:flex;gap:8px;align-items:center;margin:8px 0"><b style="border:1px dashed currentColor;padding:4px 10px;border-radius:8px;letter-spacing:1px">'+E(o.code)+'</b><button type="button" onclick="y99CopyCode(\''+E(o.code)+'\',this)" style="cursor:pointer;border:1px solid currentColor;background:none;color:inherit;border-radius:8px;padding:4px 10px">Copy</button></div>':"")+
     (o.ends?'<small style="opacity:.7">Valid till '+E(o.ends)+"</small>":"")+(o.link?'<div style="margin-top:10px"><a href="'+E(U(o.link))+'" style="display:inline-block;background:'+(o.color||"#f5b400")+';color:#111;font-weight:700;padding:8px 14px;border-radius:10px;text-decoration:none">'+E(o.link_text||"Get offer")+"</a></div>":"")+"</div></div>"}).join("")+"</div>"}
  paint();new MutationObserver(function(){var b=document.getElementById("y99offers");if(b&&!b.dataset.done)paint()}).observe(document.body,{childList:true,subtree:true});
 }).catch(function(){});
})();
