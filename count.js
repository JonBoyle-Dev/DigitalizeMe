/* Visitor counter. Sets no cookies, saves nothing on the visitor's device and sends nothing that says who they are. count.php adds the numbers up, stats.php shows them. */
(() => {
  if (!/(^|\.)digitalizeme\.co\.za$/.test(location.hostname) || navigator.webdriver) return; // not on previews or for robots
  const page = document.currentScript.dataset.page || location.pathname, here = new URL(location.href), q = here.searchParams;
  let host = '';
  try { host = new URL(document.referrer).hostname; } catch {}
  const inside = /(^|\.)digitalizeme\.co\.za$/.test(host); // they were already on this site
  const from = q.get('from') || q.get('utm_source') || (inside ? 'inside' : q.has('gclid') ? 'google-ads' : host || (q.has('fbclid') ? 'facebook' : 'unknown'));
  if (q.has('from')) { q.delete('from'); history.replaceState(history.state, '', here); } // so a copied link doesn't carry the tag along
  const send = what => { try { navigator.sendBeacon('/count.php', new URLSearchParams({what, page, from, small: innerWidth < 760 ? 1 : 0})); } catch {} };
  const done = new Set();
  window.countAction = what => { if (!done.has(what)) { done.add(what); send(what); } }; // once per page view

  const how = performance.getEntriesByType('navigation')[0]?.type;
  const view = () => { if (how !== 'reload' && how !== 'back_forward') send('view'); };
  document.prerendering ? document.addEventListener('prerenderingchange', view, {once: true}) : view();

  addEventListener('click', e => {
    const to = e.target.closest?.('a[href]')?.href || '';
    if (to.startsWith('https://wa.me/27730387838')) countAction('whatsapp');
    else if (to.startsWith('tel:+27730387838')) countAction('call');
    else if (to.startsWith('mailto:hello@digitalizeme.co.za')) countAction('email');
  });
})();
