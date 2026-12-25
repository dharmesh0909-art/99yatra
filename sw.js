const C="mangal-v46",F=["./","index.html","cabs.html","events.html","tours.html","stays.html","bookings.html","host.html","assets/yfx.css","assets/yfx.js","offline.html","trip.html","policies.html","guidelines.html","partner.html","privacy.html","manifest.webmanifest","classic.html","assets/app.css","assets/app.js","assets/apk.js","assets/hi.js","assets/soc.js","assets/soc.css","social.html","assets/site.css","assets/site.js","assets/config.js","assets/bot.js","assets/bot-kb.js","icons/icon-192.png","icons/icon-512.png"];
self.addEventListener("install",e=>e.waitUntil(caches.open(C).then(c=>c.addAll(F)).then(()=>self.skipWaiting())));
self.addEventListener("activate",e=>e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k!==C).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener("fetch",e=>{const u=new URL(e.request.url);if(e.request.method!=="GET"||u.origin!==location.origin)return;
 const nav=e.request.mode==="navigate",live=u.pathname.endsWith(".php")||u.pathname.includes("/crm/");
 /* Live data (api.php, the CRM) is never stored, because it holds private trips and documents. Only a friendly offline page is shown when there is no network. */
 if(live){if(nav)e.respondWith(fetch(e.request).catch(()=>caches.match("offline.html")));return}
 e.respondWith(fetch(e.request).then(r=>{if(r&&r.status===200){const k=r.clone();caches.open(C).then(c=>c.put(e.request,k))}return r}).catch(()=>caches.match(e.request).then(r=>r||(nav?caches.match("offline.html"):Response.error()))))});
