/* 99yatra social hub: left (me + menu), stories row, right (hiring now, offers, events). Works next to soc.js. */
(function(){
 const E=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c])),$=s=>document.querySelector(s);
 const api=(a,b)=>fetch("api.php?a="+a,b?{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(b),credentials:"same-origin"}:{credentials:"same-origin"}).then(r=>r.json()).then(j=>{if(j&&j.error)throw new Error(j.error);return j});
 const toast=m=>{const t=$("#toast");if(t){t.textContent=m;t.classList.add("on");setTimeout(()=>t.classList.remove("on"),2600)}else alert(m)};
 const M=n=>"₹"+Number(n||0).toLocaleString("en-IN"),ago=d=>{const m=Math.max(1,Math.round((Date.now()-new Date(String(d).replace(" ","T")))/6e4));return m<60?m+"m":Math.round(m/60)+"h"};
 const tabClick=s=>{const b=document.querySelector(`[data-scope="${s}"]`);if(b)b.click();else location.hash="";scrollTo({top:0,behavior:"smooth"})};
 window.yhubTab=tabClick;
 let ME=null;
 function left(d){const m=d.me,L=$("#hleft");if(!L)return;
  L.innerHTML=(m?`<div class="hcard hme"><div class="hav">${E((m.name||"?")[0])}</div><b>${E(m.name)}</b><div style="font-size:12.5px;opacity:.7">${E(m.role==="customer"?"Traveller":m.role)}</div>
   <div class="hst"><a href="#" onclick="yhubTab('all');return false"><b>${m.posts}</b><span>Posts</span></a><a href="#"><b>${m.followers}</b><span>Followers</span></a><a href="#"><b>${m.following}</b><span>Following</span></a>
   <a href="#"><b>${m.likes}</b><span>Likes got</span></a><a href="index.html#network"><b>${m.connections}</b><span>Connections</span></a><a href="#" onclick="yhubTab('saved');return false"><b>${m.saved}</b><span>Saved</span></a></div></div>`
   :`<div class="hcard hme"><div class="hav">👋</div><b>Join the travel community</b><p style="font-size:13px;opacity:.75;margin:6px 0 10px">Share trips, ask questions, find travel groups.</p><a class="btn pri" href="cabs.html?back=social.html#trips">Log in / Join free</a></div>`)+
  `<div class="hcard hnav"><button onclick="yhubTab('all')">🏠 Live feed</button><button onclick="yhubTab('following')">👥 Following</button><button onclick="yhubTab('trending')">🔥 Trending</button><button onclick="yhubTab('alerts')">⚠️ Road alerts</button><button onclick="yhubTab('questions')">❓ Questions</button><button onclick="yhubTab('saved')">🔖 Saved</button>
   <a href="index.html#groups">🧭 Trip groups</a><a href="index.html#network">🤝 Network & people</a><a href="index.html#jobs">💼 Jobs</a><a href="events.html">📅 Events</a><a href="news">📰 News</a><button onclick="document.getElementById('dmb')&&document.getElementById('dmb').click()">✉️ Messages</button><a href="index.html#planner">🗺️ Trip planner</a></div>`}
 function right(d){const R=$("#hright");if(!R)return;let h="";
  if(d.offers.length)h+=`<div class="hcard"><div class="hsec"><h3>🎁 Offers</h3><a href="index.html">See all</a></div>${d.offers.map(o=>`<div class="hrow"><a href="${E(o.link||"index.html")}">${o.badge?`<b style="color:#f5b400">${E(o.badge)}</b> `:""}${E(o.title)}</a>${o.code?`<small><code>${E(o.code)}</code></small>`:""}</div>`).join("")}</div>`;
  h+=`<div class="hcard"><div class="hsec"><h3>💼 Hiring now</h3><a href="index.html#jobs">All jobs</a></div>${d.jobs.length?d.jobs.map(j=>`<div class="hrow"><a href="index.html#job-${j.id}"><b>${E(j.title)}</b><br><small>${E(j.org)} · ${E(j.city)}</small></a><small>${j.sal_max||j.sal_min?M(j.sal_max||j.sal_min):""}</small></div>`).join(""):`<p style="font-size:13px;opacity:.7;margin:0">No jobs yet. <a href="crm/#jobs">Post one</a></p>`}</div>`;
  if((d.news||[]).length)h+=`<div class="hcard"><div class="hsec"><h3>📰 News</h3><a href="news">All</a></div>${d.news.map(n=>`<div class="hrow"><a href="news/${encodeURIComponent(n.slug)}"><b>${E(n.title)}</b><br><small>${E(n.cat)}</small></a></div>`).join("")}</div>`;
  if(d.events.length)h+=`<div class="hcard"><div class="hsec"><h3>📅 Events</h3><a href="events.html">All</a></div>${d.events.map(e=>`<div class="hrow"><a href="events.html"><b>${E(e.title)}</b><br><small>${E(e.city||"")}</small></a><small>${E(String(e.starts).slice(5))}</small></div>`).join("")}</div>`;
  h+=`<div class="hcard"><div class="hsec"><h3>🧭 Find a travel group</h3></div><p style="font-size:13px;opacity:.8;margin:0 0 8px">Going somewhere? Join people on the same trip and share cab and stay costs.</p><a class="btn pri" href="index.html#groups" style="width:100%;text-align:center">See trip groups</a></div>`;
  R.innerHTML=h}
 /* stories */
 let ST=[];
 function stories(){api("story_list").then(l=>{ST=l;const by=[];l.forEach(s=>{let g=by.find(x=>x.uid===s.user_id);if(!g)by.push(g={uid:s.user_id,name:s.name,list:[]});g.list.push(s)});
  const box=$("#hstories");if(!box)return;
  box.innerHTML=`<button class="hs add" onclick="yhubAddStory()"><i><span>＋</span></i><small>Your story</small></button>`+by.map((g,k)=>`<button class="hs" onclick="yhubView(${k})"><i><span>${E((g.name||"?")[0])}</span></i><small>${E(String(g.name).split(" ")[0])}</small></button>`).join("");
  window._ySG=by}).catch(()=>{})}
 window.yhubView=k=>{const g=window._ySG[k];let i=0;const v=document.createElement("div");v.id="storyv";document.body.appendChild(v);
  const draw=()=>{const s=g.list[i];v.innerHTML=`<div class="sv" style="background:${E(s.bg||"#1e1b4b")}"><div class="bar">${g.list.map((x,j)=>`<i class="${j<=i?"on":""}"></i>`).join("")}</div><div class="who">${E(g.name)} · ${ago(s.created)}</div>
   <button class="x" aria-label="Close">×</button>${s.img?`<img src="${E(s.img)}" alt="" onerror="this.remove()">`:""}${s.txt?`<p>${E(s.txt)}</p>`:""}<div class="nav"><button aria-label="Previous"></button><button aria-label="Next"></button></div>
   ${+s.mine?`<button style="position:absolute;bottom:14px;right:14px;z-index:3" class="btn" onclick="yhubDel(${s.id})">Delete</button>`:""}</div>`;
   v.querySelector(".x").onclick=close;const [p,n]=v.querySelectorAll(".nav button");p.onclick=()=>{if(i>0){i--;draw()}};n.onclick=()=>{if(++i<g.list.length)draw();else close()}};
  const close=()=>{clearInterval(t);v.remove()};const t=setInterval(()=>{if(++i<g.list.length)draw();else close()},5000);draw()};
 window.yhubDel=async id=>{try{await api("story_del",{id});document.getElementById("storyv")?.remove();stories()}catch(e){toast(e.message)}};
 window.yhubAddStory=()=>{if(!ME){location.href="cabs.html?back=social.html#trips";return}const d=document.getElementById("sheet");
  d.innerHTML=`<div style="padding:18px;min-width:min(420px,90vw)"><h2 style="margin-top:0">Add a story <small style="font-size:13px;opacity:.7">(shows for 24 hours)</small></h2>
  <label style="display:block;font-size:13px">Text<textarea id="st_t" maxlength="200" rows="3" style="width:100%" placeholder="Sunrise at Omkareshwar 🌅"></textarea></label>
  <label style="display:block;font-size:13px;margin-top:8px">Photo (Google Drive link, optional)<input id="st_i" style="width:100%" placeholder="https://drive.google.com/..."></label>
  <label style="display:block;font-size:13px;margin-top:8px">Background <input id="st_b" type="color" value="#1e1b4b"></label>
  <p style="font-size:12.5px;opacity:.7">No phone numbers or links. Be kind.</p><div style="display:flex;gap:8px"><button class="btn pri" id="st_go">Share story</button><button class="btn" onclick="this.closest('dialog').close()">Cancel</button></div></div>`;
  d.showModal();document.getElementById("st_go").onclick=async()=>{try{await api("story_add",{txt:document.getElementById("st_t").value,img:document.getElementById("st_i").value,bg:document.getElementById("st_b").value});d.close();toast("Story shared.");stories()}catch(e){toast(e.message)}}};
 api("hub_side").then(d=>{ME=d.me;left(d);right(d)}).catch(()=>{});stories();
})();
