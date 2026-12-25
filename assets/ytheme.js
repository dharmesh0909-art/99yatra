/* 99yatra.in — one theme everywhere: the admin's site theme (10 choices; 5 of them with a Light · Medium · Dark tone),
   the visitor's ☀️/🌙 choice from the home page, and the home page's brand mark on every page. */
(function () {
  var de = document.documentElement;
  var OLD = ["midnight", "ocean", "emerald", "royal", "saffron"];
  /* new themes: which tones have a dark background */
  var NEW = { aegean: { medium: 1, dark: 1 }, nordic: { dark: 1 }, sandstone: { dark: 1 }, twilight: { medium: 1, dark: 1 }, heritage: { dark: 1 } };
  var me = document.currentScript, base = me && me.src ? me.src.replace(/assets\/ytheme\.js.*$/, "") : "";
  var ls = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } };
  var cur = { site: "midnight", tone: "light" }, want = null, busy = false;
  var visitor = function () { try { return JSON.parse(ls("y99_theme") || '"dark"') === "light" ? "light" : "dark"; } catch (e) { return "dark"; } };
  function apply() {
    busy = true; var s = cur.site;
    de.setAttribute("data-site", s);
    if (NEW[s]) {
      var pick = ls("y99_tone_pick"), tone = pick === "light" || pick === "dark" ? pick : cur.tone;
      de.setAttribute("data-tone", tone);
      want = NEW[s][tone] ? "dark" : "light";
    } else { de.removeAttribute("data-tone"); want = visitor(); }
    de.setAttribute("data-theme", want);
    busy = false;
  }
  function site(s, tone) {
    if (!NEW[s] && OLD.indexOf(s) < 0) s = "midnight";
    cur.site = s; if (tone === "light" || tone === "medium" || tone === "dark") cur.tone = tone;
    ls("y99_site", s); ls("y99_tone", cur.tone); apply();
  }
  site(ls("y99_site") || "midnight", ls("y99_tone") || "light");
  fetch(base + "api.php?a=site_theme").then(function (r) { return r.json(); })
    .then(function (d) { if (d && d.theme) site(d.theme, d.tone); }).catch(function () {});
  /* the home page's sun/moon button: on the new themes it switches between the light and dark tone */
  document.addEventListener("click", function (e) {
    if (!e.target.closest || !e.target.closest("#themeBtn")) return;
    setTimeout(function () { var t = de.getAttribute("data-theme") === "light" ? "light" : "dark"; if (NEW[cur.site]) ls("y99_tone_pick", t); apply(); }, 0);
  }, true);
  /* other scripts (home.js start-up) may set data-theme; keep it matching the tone */
  new MutationObserver(function () { if (!busy && NEW[cur.site] && de.getAttribute("data-theme") !== want) apply(); })
    .observe(de, { attributes: true, attributeFilter: ["data-theme"] });
  window.Y99_SITE_THEME = site;
  function brand() {
    var MARK = '<span class="yt-mark" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#F5B731" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="rgba(245,183,49,0.28)"></polygon></svg></span>';
    document.querySelectorAll("header.bar .brand, header.top .logo").forEach(function (a) {
      if (a.classList.contains("yt-brand")) return;
      var s = a.querySelector("small"), sub = s ? s.textContent.trim() : "Travel";
      a.classList.add("yt-brand");
      a.innerHTML = MARK + '<span class="yt-txt"><b>99yatra.in</b><small></small></span>';
      a.querySelector("small").textContent = sub;
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", brand); else brand();
})();
