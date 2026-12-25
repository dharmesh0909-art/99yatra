/* 99yatra.in: pages other than the home page follow the language chosen on 99yatra.in (20 languages).
   English and Hindi are written by us; other languages are machine-translated on the visitor's screen (free MyMemory service),
   cached in the browser, and marked "Auto-translated" with a "Show original" switch. */
(function(){
 var LANGS={en:"English",hi:"हिन्दी",es:"Español",fr:"Français",ar:"العربية",zh:"中文",ja:"日本語",de:"Deutsch",pt:"Português",ru:"Русский",bn:"বাংলা",ur:"اردو",id:"Bahasa Indonesia",mr:"मराठी",te:"తెలుగు",tr:"Türkçe",ta:"தமிழ்",vi:"Tiếng Việt",ko:"한국어",it:"Italiano"};
 var RTL={ar:1,ur:1};
 function get(){try{return JSON.parse(localStorage.getItem("y99_lang")||'"en"')}catch(e){return"en"}}
 function set(l){try{localStorage.setItem("y99_lang",JSON.stringify(l))}catch(e){}}
 var lang=new URLSearchParams(location.search).get("lang")||get();if(!LANGS[lang])lang="en";set(lang);
 /* picker on pages that have none */
 function picker(){if(document.getElementById("langSel")||document.getElementById("ytrSel"))return;var s=document.createElement("select");s.id="ytrSel";s.setAttribute("aria-label","Language");
  s.style.cssText="position:fixed;left:10px;bottom:48px;z-index:90;width:auto;max-width:190px;min-height:0;padding:6px 8px;border-radius:10px;border:1px solid #33415588;background:#0b1220;color:#eef2ff;font:13px system-ui";
  s.innerHTML=Object.keys(LANGS).map(function(k){return'<option value="'+k+'"'+(k===lang?" selected":"")+">🌐 "+LANGS[k]+"</option>"}).join("");
  s.onchange=function(){set(s.value);location.reload()};document.body.appendChild(s)}
 if(lang==="en"||lang==="hi"){document.addEventListener("DOMContentLoaded",function(){picker();if(lang==="hi"&&window.MYHI)try{MYHI.set("hi")}catch(e){}});if(document.readyState!=="loading")picker();return}
 var KEY="y99_tr_"+lang,cache={};try{cache=JSON.parse(localStorage.getItem(KEY)||"{}")}catch(e){}
 var nodes=[],orig=true,banner,queue=[],busy=0,saveT;
 function keep(){clearTimeout(saveT);saveT=setTimeout(function(){try{var k=Object.keys(cache);if(k.length>3000){k.slice(0,1000).forEach(function(x){delete cache[x]})}localStorage.setItem(KEY,JSON.stringify(cache))}catch(e){}},800)}
 function ok(t){return t.length>1&&t.length<=480&&/[A-Za-z]{2}/.test(t)&&!/^[\d\s.,:/₹$€£%+#@()-]+$/.test(t)&&!/^https?:/.test(t)}
 function walk(root){var w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,{acceptNode:function(n){var p=n.parentNode;if(!p||/^(SCRIPT|STYLE|CODE|TEXTAREA|NOSCRIPT)$/.test(p.nodeName)||p.closest("[data-notr],#ytrBar,#ytrSel,.notranslate"))return 2;return ok(n.data.trim())?1:2}});
  var n;while(n=w.nextNode()){if(n.__ytr)continue;n.__ytr=n.data;var t=n.data.trim();nodes.push(n);if(cache[t])n.data=n.data.replace(t,cache[t]);else if(queue.indexOf(t)<0)queue.push(t)}
  pump()}
 function pump(){while(busy<4&&queue.length){(function(t){busy++;fetch("https://api.mymemory.translated.net/get?q="+encodeURIComponent(t)+"&langpair=en|"+(lang==="zh"?"zh-CN":lang)).then(function(r){return r.json()}).then(function(j){var o=j&&j.responseData&&j.responseData.translatedText;
   if(o&&j.responseStatus===200&&!/MYMEMORY WARNING|QUERY LENGTH/i.test(o)){cache[t]=o;keep();if(!orig)return;nodes.forEach(function(n){if(n.__ytr&&n.__ytr.trim()===t&&n.data.trim()===t)n.data=n.__ytr.replace(t,o)})}else if(/MYMEMORY WARNING/i.test(o||"")){queue.length=0;note("Free translation limit reached for today — showing English.")}}).catch(function(){}).then(function(){busy--;pump()})})(queue.shift())}}
 function note(m){if(banner)banner.querySelector("span").textContent=m}
 function bar(){banner=document.createElement("div");banner.id="ytrBar";banner.setAttribute("data-notr","1");
  banner.style.cssText="position:fixed;right:10px;bottom:48px;z-index:90;background:#0b1220ee;color:#eef2ff;border:1px solid #33415588;border-radius:10px;padding:6px 10px;font:12.5px system-ui;display:flex;gap:8px;align-items:center";
  banner.innerHTML='<span>🌐 Auto-translated to '+LANGS[lang]+'</span><button style="background:none;border:1px solid #64748b;color:inherit;border-radius:8px;padding:2px 8px;cursor:pointer">Show original</button>';
  banner.querySelector("button").onclick=function(){orig=!orig;nodes.forEach(function(n){var t=n.__ytr.trim();n.data=orig&&cache[t]?n.__ytr.replace(t,cache[t]):n.__ytr});this.textContent=orig?"Show original":"Translate"};document.body.appendChild(banner)}
 function start(){if(RTL[lang]&&!/\/crm\//.test(location.pathname))document.documentElement.dir="rtl";document.documentElement.lang=lang;picker();bar();walk(document.body);
  new MutationObserver(function(ms){if(!orig)return;ms.forEach(function(m){m.addedNodes.forEach(function(a){if(a.nodeType===1&&!a.closest("#ytrBar,#ytrSel"))walk(a);else if(a.nodeType===3&&a.parentNode)walk(a.parentNode)})})}).observe(document.body,{childList:true,subtree:true})}
 if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start);else start();
})();
