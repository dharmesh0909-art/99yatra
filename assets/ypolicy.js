/* 99yatra.in: shows the partner's cancellation & refund policy on cab, stay and tour pages */
(function(){
 function q(){var p=new URLSearchParams(location.search),h=location.hash;if(p.get("a"))return"slug="+encodeURIComponent(p.get("a"));var m=h.match(/^#s(\d+)/);if(m)return"stay="+m[1];m=h.match(/^#t(\d+)/);if(m)return"tour="+m[1];return""}
 var shown="";
 function run(){var k=q();if(!k||k===shown)return;shown=k;
  fetch("api.php?a=policy_get&"+k).then(function(r){return r.json()}).then(function(p){var old=document.getElementById("y99pol");if(old)old.remove();
   if(!p||!p.org||(!p.text&&!p.cab&&!(p.trust&&p.trust.warn)))return;var d=document.createElement("details");d.id="y99pol";
   d.style.cssText="position:fixed;left:12px;bottom:84px;z-index:60;max-width:340px;background:#121b2e;color:#eef2ff;border:1px solid #22304d;border-radius:12px;padding:10px 14px;font:13px/1.5 system-ui,sans-serif;box-shadow:0 6px 24px #0006";
   var s=document.createElement("summary");s.textContent="📜 Cancellation & refund policy";s.style.cursor="pointer";s.style.fontWeight="700";d.appendChild(s);
   var b=document.createElement("div");b.style.marginTop="6px";b.textContent=(p.text?p.text+" ":"")+(p.cab||"");d.appendChild(b);if(p.trust&&p.trust.warn){var w=document.createElement("div");w.style.cssText="margin-top:8px;color:#fbbf24;font-weight:700";w.textContent="⚠️ Trust score "+p.trust.score+"/100 — complaints against this partner were found true.";d.appendChild(w);d.open=true}
   var f=document.createElement("div");f.style.cssText="margin-top:6px;opacity:.7";f.textContent="Set by "+p.org+". Ask them before booking if anything is unclear.";d.appendChild(f);document.body.appendChild(d)}).catch(function(){})}
 addEventListener("hashchange",run);addEventListener("load",run);setTimeout(run,800);
})();
