/* 99yatra.in — admin: pick the theme for the whole public site.
   Classic (5): dark look, visitor can switch light. Global (5): each has Light · Medium · Dark tone. */
(function(){
if(TABS.admin&&!TABS.admin.includes("sitetheme"))TABS.admin.splice(4,0,"sitetheme");
NAME.sitetheme="🎨 Site theme";
const OLD=[["midnight","Midnight Gold","Navy + gold (default)","#070C1E","#121B3A","#F5B731"],
 ["ocean","Ocean Blue","Deep sea + aqua","#04131C","#0B2A3A","#22D3EE"],
 ["emerald","Emerald","Forest + green","#04140F","#0C2B21","#34D399"],
 ["royal","Royal Purple","Night purple + lavender","#0E0920","#1E1442","#A78BFA"],
 ["saffron","Saffron Sunset","Dusk brown + saffron","#1A0B05","#2E170D","#FB923C"]];
/* [id,name,note,{tone:[bg,card,ink,mut,accent,accentInk]}] */
const NEW=[["aegean","Aegean Breeze","Coastal blue — best in Light",{light:["#F4F9FC","#FFFFFF","#0C2336","#4B6B84","#0284C7","#fff"],medium:["#263849","#31465B","#F1F8FD","#B7CEE0","#38BDF8","#082032"],dark:["#081826","#0F263A","#F0F9FF","#8FB3CC","#0EA5E9","#081826"]}],
 ["nordic","Nordic Crisp","Clean white + coral — best in Light",{light:["#FFFFFF","#F8FAFC","#111827","#6B7280","#FF385C","#fff"],medium:["#E5E7EB","#F3F4F6","#111827","#4B5563","#E11D48","#fff"],dark:["#111318","#1A1D24","#F8FAFC","#9CA3AF","#FF5A5F","#fff"]}],
 ["sandstone","Sandstone Warm","Earthy, low glare — best in Medium",{light:["#FAF7F2","#FFFFFF","#261F1A","#6E6156","#C85A32","#fff"],medium:["#EAE3D7","#F8F5EF","#231C17","#5E5247","#C85A32","#fff"],dark:["#141916","#1D2520","#F2EFE9","#A3B0A7","#E0734B","#141916"]}],
 ["twilight","Twilight Slate","Dusk blue-grey + gold — best in Medium",{light:["#F1F5F9","#FFFFFF","#0F172A","#475569","#0284C7","#fff"],medium:["#334155","#475569","#F8FAFC","#CBD5E1","#F5B731","#0F172A"],dark:["#0B1222","#131D35","#F1F5F9","#94A3B8","#F5B731","#0B1222"]}],
 ["heritage","Saffron Heritage","Warm ivory + indigo — best in Light",{light:["#FDF8F2","#FFFFFF","#241B35","#6B5E7E","#D97706","#fff"],medium:["#E7DDD1","#F5EFE7","#231934","#5E5172","#D97706","#fff"],dark:["#161229","#211B3B","#FAF7FF","#B3A8D6","#F59E0B","#161229"]}]];
const TN={light:"☀️ Light",medium:"🌤️ Medium",dark:"🌙 Dark"};
V.sitetheme=async()=>{const d=await api("site_theme"),cur=d.theme,ct=d.tone;
 const old=t=>`<button type="button" onclick="stPick('${t[0]}','dark')" style="text-align:left;padding:0;border-radius:16px;overflow:hidden;cursor:pointer;border:${t[0]===cur?"3px solid "+t[5]:"1px solid #8884"};background:${t[3]};color:#F4F7FF;min-width:0">
  <div style="padding:14px;background:radial-gradient(260px 120px at 90% 0%,${t[5]}33,transparent 70%)">
   <div style="display:flex;align-items:center;gap:8px"><span style="width:30px;height:30px;border-radius:9px;border:1.5px solid ${t[5]};display:grid;place-items:center;background:${t[4]}">🧭</span><b style="font-size:16px">99yatra<span style="color:${t[5]}">.in</span></b></div>
   <div style="margin:12px 0 8px;background:${t[4]};border-radius:12px;padding:10px;font-size:13px;color:#C9D1EA">Card · listing preview</div>
   <span style="display:inline-block;background:${t[5]};color:#111;font-weight:800;border-radius:10px;padding:6px 12px;font-size:13px">Search</span></div>
  <div style="padding:10px 14px;background:${t[4]}"><b>${t[1]}</b>${t[0]===cur?" ✅":""}<br><small style="color:#AEB8D6">${t[2]}</small></div></button>`;
 const mini=(t,k)=>{const c=t[3][k],on=t[0]===cur&&k===ct;return `<button type="button" onclick="stPick('${t[0]}','${k}')" title="${t[1]} · ${k}" style="flex:1;min-width:0;padding:8px;border-radius:12px;cursor:pointer;background:${c[0]};color:${c[2]};border:${on?"3px solid "+c[4]:"1px solid #8885"};text-align:left">
   <div style="background:${c[1]};border-radius:8px;padding:6px;font-size:11px;color:${c[3]}">99yatra<b style="color:${c[4]}">.in</b></div>
   <div style="margin-top:6px;display:flex;justify-content:space-between;align-items:center;gap:4px"><small style="font-weight:700">${TN[k]}</small><span style="width:14px;height:14px;border-radius:50%;background:${c[4]}"></span></div>${on?'<small>✅ live</small>':""}</button>`};
 const nw=t=>`<div style="border:1px solid #8884;border-radius:16px;padding:12px;${t[0]===cur?"box-shadow:0 0 0 3px "+t[3][ct||"light"][4]:""}"><b>${t[1]}</b><br><small class="mut">${t[2]}</small><div style="display:flex;gap:8px;margin-top:10px">${["light","medium","dark"].map(k=>mini(t,k)).join("")}</div></div>`;
 return `<div class="card"><h3 style="margin-top:0">🎨 Site theme</h3><p class="mut">One theme for the whole website (home, stays, tours, social, country pages, news, jobs). Tap a theme to put it live. Changes show on the site within a few minutes.</p>
 <h4>Global themes — Light · Medium · Dark <small class="mut">(tap the tone you want; visitors can still switch light / dark with ☀️)</small></h4>
 <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px">${NEW.map(nw).join("")}</div>
 <h4 style="margin-top:22px">Classic themes — night look</h4>
 <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px">${OLD.map(old).join("")}</div>
 <p style="margin-top:14px"><a class="sm" href="../" target="_blank" rel="noopener">Open the website ↗</a></p></div>`;};
window.stPick=async(t,tone)=>{const n=OLD.find(x=>x[0]===t)||NEW.find(x=>x[0]===t);const nm=n[1]+(NEW.includes(n)?" · "+tone:"");if(!confirm(`Use "${nm}" for the whole website?`))return;
 try{await api("site_theme_save",{theme:t,tone});try{localStorage.setItem("y99_site",t);localStorage.setItem("y99_tone",tone);localStorage.removeItem("y99_tone_pick")}catch(e){}toast("Site theme: "+nm);go();}catch(e){toast(e.message)}};
})();
