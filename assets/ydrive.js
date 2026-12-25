/* 99yatra.in — photos, videos and catalogues go to the member's OWN Google Drive (folder "99yatra"), shared as
   "anyone with the link can view", and the site keeps only the link. Nothing is stored on the 99yatra server.
   Needs window.GDRIVE_CLIENT_ID (assets/config.js) and https://99yatra.in listed as an Authorised JavaScript origin. */
(function () {
  var CID = function () { return window.GDRIVE_CLIENT_ID || ""; }, tok = null, tokAt = 0, folderId = null;
  var MSG = {
    INAPP: "Google sign-in does not work inside WhatsApp / Instagram / Facebook. Open this page in Chrome (⋮ → Open in Chrome) and try again.",
    POPUP: "Your browser blocked the Google window. Allow pop-ups for 99yatra.in and tap again.",
    CLOSED: "Google closed the window. Choose your Google account and tap Allow. If it closes by itself, the admin must add https://99yatra.in in Google Cloud → Authorised JavaScript origins.",
    NOCID: "Google Drive upload is not set up yet. Ask the admin to add the Google Client ID in assets/config.js."
  };
  var inApp = function () { return /FBAN|FBAV|Instagram|WhatsApp|Line\/|Snapchat/i.test(navigator.userAgent); };
  function gsi() {
    return new Promise(function (ok, no) {
      if (window.google && google.accounts && google.accounts.oauth2) return ok();
      var s = document.createElement("script"); s.src = "https://accounts.google.com/gsi/client"; s.async = true;
      s.onload = function () { ok(); }; s.onerror = function () { no(new Error("Could not reach Google. Check your internet.")); };
      document.head.appendChild(s);
    });
  }
  function getToken() {
    if (tok && Date.now() - tokAt < 50 * 60 * 1000) return Promise.resolve(tok);
    if (!CID()) return Promise.reject(new Error(MSG.NOCID));
    if (inApp()) return Promise.reject(new Error(MSG.INAPP));
    return gsi().then(function () {
      return new Promise(function (ok, no) {
        var c = google.accounts.oauth2.initTokenClient({
          client_id: CID(), scope: "https://www.googleapis.com/auth/drive.file",
          callback: function (r) { if (r && r.access_token) { tok = r.access_token; tokAt = Date.now(); ok(tok); } else no(new Error(MSG.CLOSED)); },
          error_callback: function (e) { no(new Error(e && e.type === "popup_failed_to_open" ? MSG.POPUP : MSG.CLOSED)); }
        });
        c.requestAccessToken();
      });
    });
  }
  function gapi(url, opt) { opt = opt || {}; opt.headers = Object.assign({ Authorization: "Bearer " + tok }, opt.headers || {}); return fetch(url, opt).then(function (r) { return r.json().then(function (d) { if (!r.ok) throw new Error((d.error && d.error.message) || "Google Drive error"); return d; }); }); }
  function folder() {
    if (folderId) return Promise.resolve(folderId);
    var q = encodeURIComponent("name='99yatra' and mimeType='application/vnd.google-apps.folder' and trashed=false");
    return gapi("https://www.googleapis.com/drive/v3/files?q=" + q + "&fields=files(id)").then(function (d) {
      if (d.files && d.files[0]) return (folderId = d.files[0].id);
      return gapi("https://www.googleapis.com/drive/v3/files?fields=id", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: "99yatra", mimeType: "application/vnd.google-apps.folder" }) }).then(function (f) { return (folderId = f.id); });
    });
  }
  function upload(file, priv) {
    var max = priv ? 500 : /^video\//.test(file.type) ? 300 : 40;
    if (file.size > max * 1048576) return Promise.reject(new Error("This file is bigger than " + max + " MB."));
    return getToken().then(folder).then(function (fid) {
      var meta = { name: file.name || "99yatra-file", parents: [fid] }, fd = new FormData();
      fd.append("metadata", new Blob([JSON.stringify(meta)], { type: "application/json" })); fd.append("file", file);
      return gapi("https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,mimeType", { method: "POST", body: fd });
    }).then(function (f) {
      if (priv) return f;   /* private file (backups): no public link, only the Drive owner can open it */
      return gapi("https://www.googleapis.com/drive/v3/files/" + f.id + "/permissions", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ role: "reader", type: "anyone" }) }).then(function () { return f; });
    });
  }
  /* pick a file and upload it: accept = "image/*" | "video/*" | "application/pdf,image/*" … → Promise<{id,name,mimeType}> */
  function pick(accept) {
    return new Promise(function (ok, no) {
      // ask Google first (the pop-up must open from the tap), then open the file chooser
      getToken().then(function () {
        var i = document.createElement("input"); i.type = "file"; i.accept = accept || "image/*";
        i.onchange = function () { if (!i.files[0]) return no(new Error("No file chosen.")); upload(i.files[0]).then(ok, no); };
        i.click();
      }, no);
    });
  }
  var idOf = function (v) { v = String(v || ""); var m = v.match(/^gd:([\w-]{20,})$/) || v.match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:export=\w+&)?id=)([\w-]{20,})/); return m ? m[1] : ""; };
  window.yDrive = {
    savePrivate: function (blob, name) { var f = new File([blob], name, { type: "application/octet-stream" }); return upload(f, true); },
    pick: pick, getToken: getToken, idOf: idOf,
    img: function (v, w) { var id = idOf(v); return id ? "https://lh3.googleusercontent.com/d/" + id + "=w" + (w || 1200) : v; },
    view: function (v) { var id = idOf(v); return id ? "https://drive.google.com/file/d/" + id + "/view" : v; },
    embed: function (v) { var id = idOf(v); return id ? "https://drive.google.com/file/d/" + id + "/preview" : ""; },
    link: function (f) { return "https://drive.google.com/file/d/" + f.id + "/view"; }
  };
  /* Feed: adds "📁 Add photo / video from Google Drive" under the post box; the link goes into the post and shows as a player */
  function attachFeed() {
    if (!document.querySelector("script[src*='soc.js']")) return;
    new MutationObserver(function () {
      document.querySelectorAll("textarea").forEach(function (t) {
        if (t.dataset.yd || (+t.maxLength || 0) < 500) return; t.dataset.yd = 1;
        var b = document.createElement("button"); b.type = "button"; b.className = "btn"; b.style.marginTop = "6px";
        b.textContent = "📁 Add photo / video from my Google Drive";
        b.onclick = function () {
          b.disabled = true; b.textContent = "Opening Google…";
          pick("image/*,video/*").then(function (f) { t.value = (t.value ? t.value + "\n" : "") + yDrive.link(f); t.dispatchEvent(new Event("input", { bubbles: true })); b.textContent = "✅ Added — add another"; })
            .catch(function (e) { alert(e.message); b.textContent = "📁 Add photo / video from my Google Drive"; }).finally(function () { b.disabled = false; });
        };
        t.insertAdjacentElement("afterend", b);
      });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", attachFeed); else attachFeed();
})();
