/* On phones every table.tbl becomes a stack of labelled cards (see site.css). Phone numbers become tap-to-call links. Used by the website and the CRM. */
(function(){const PH=/^\+?\d[\d\s-]{8,14}\d$/;
 function cards(){document.querySelectorAll("table.tbl:not(.cal):not([data-d])").forEach(t=>{t.setAttribute("data-d","1");
  const rows=[...t.rows];if(!rows.length)return;const head=rows[0].querySelector("th")?rows[0]:null;
  const labels=head?[...head.cells].map(c=>c.textContent.trim()):[];if(head)head.classList.add("hd");
  rows.forEach(r=>{if(r===head)return;[...r.cells].forEach((c,i)=>{c.setAttribute("data-label",labels[i]||"");
   if(!c.children.length){const tx=c.textContent.trim();if(PH.test(tx)){const a=document.createElement("a");a.href="tel:"+tx.replace(/[^\d+]/g,"");a.className="lk call";a.textContent=tx;c.textContent="";c.appendChild(a)}}})})})}
 new MutationObserver(cards).observe(document.body,{childList:true,subtree:true});cards();
})();
