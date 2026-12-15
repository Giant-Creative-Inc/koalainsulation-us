/* One persistent SERV component; native dialog supports its shadow-root controls. */
(() => {
  'use strict';
  const root = document.querySelector('[data-serv-booking]');
  if (!root) return;
  const dialog = root.querySelector('[data-serv-dialog]');
  const trigger = root.querySelector('[data-sidebar-open]');
  const status = root.querySelector('[data-serv-status]');
  const hasSidebar = root.dataset.servMode !== 'popup';
  const wide = window.matchMedia('(min-width:1230px)');
  const widget = root.querySelector('express-booking-widget');
  function updateStep(step) {
    if (typeof step !== 'string' || !step) return;
    document.body.classList.toggle('koala-serv-expanded', step !== 'contact' && step !== 'done');
  }
  widget.addEventListener('step-change', event => {
    if (event.target === widget) updateStep(event.detail?.step);
  });
  widget.addEventListener('ready', () => updateStep(widget.step || 'contact'));
  let modal = false;
  let sidebarExpanded = false;
  let previousFocus = null;
  let loading = false;
  let loaded = false;
  function load() {
    if (loading || loaded) return;
    loading = true;
    const script = document.createElement('script');
    script.src = 'https://dfwbook.koalainsulation.com/widget.js';
    script.async = true;
    script.dataset.servVendor = '';
    const fail = () => {
      loading = false;
      script.remove();
      status.replaceChildren(document.createTextNode('Booking options could not load. Call the number below or '));
      const retry = document.createElement('button');
      retry.type = 'button';
      retry.textContent = 'try again';
      retry.addEventListener('click', () => {status.textContent = 'Loading booking options…'; load();});
      status.append(retry);
    };
    script.onerror = fail;
    script.onload = () => {
      if (!customElements.get('express-booking-widget')) { fail(); return; }
      loading = false;
      loaded = true;
      status.hidden = true;
    };
    document.head.append(script);
  }
  function layout() {
    if (!wide.matches && sidebarExpanded) {
      sidebarExpanded = false;
      root.classList.remove('is-expanded');
      trigger.setAttribute('aria-expanded', 'false');
    }
    if (modal) return;
    if (hasSidebar && wide.matches) { if (!dialog.open) dialog.show(); load(); }
    else if (dialog.open) dialog.close();
  }
  function open(button) {
    if (hasSidebar && wide.matches && !modal) {
      previousFocus = button;
      sidebarExpanded = true;
      root.classList.add('is-expanded');
      trigger.setAttribute('aria-expanded', 'true');
      layout();
      dialog.scrollTop = 0;
      widget.shadowRoot?.querySelector('input[name="firstName"]')?.focus({preventScroll:true});
      return;
    }
    if (modal) return;
    previousFocus = button;
    if (dialog.open) dialog.close();
    modal = true;
    dialog.classList.add('is-modal');
    document.body.classList.add('koala-serv-modal-open');
    trigger.setAttribute('aria-expanded', 'true');
    dialog.showModal();
    load();
  }
  function close(restoreFocus = true) {
    if (sidebarExpanded && !modal) {
      sidebarExpanded = false;
      root.classList.remove('is-expanded');
      trigger.setAttribute('aria-expanded', 'false');
      if (restoreFocus && previousFocus && previousFocus.isConnected) previousFocus.focus();
      return;
    }
    if (!modal) return;
    modal = false;
    dialog.close();
    dialog.classList.remove('is-modal');
    document.body.classList.remove('koala-serv-modal-open');
    trigger.setAttribute('aria-expanded', 'false');
    layout();
    if (restoreFocus && previousFocus && previousFocus.isConnected) previousFocus.focus();
  }
  function quoteOpener(target) {
    const explicit = target.closest('[data-serv-open], [data-location-quote-popup-trigger], [data-sidebar-open], .location-quote-btn, #get-estimate-btn, #get-estimate-btn1, #get-estimate-btn2, #service-detail-est-btn');
    if (explicit) return explicit;
    // PHP templates print Bricks interactions directly and bypass its render filters.
    let otherPopup = false;
    for (let element = target.closest('[data-interactions]'); element; element = element.parentElement?.closest('[data-interactions]')) {
      try {
        const actions = JSON.parse(element.getAttribute('data-interactions'));
        if (Array.isArray(actions) && actions.some(action => action?.trigger === 'click' && action.action === 'show' && action.target === 'popup' && String(action.templateId) === '4865')) return element;
        if (Array.isArray(actions) && actions.some(action => action?.trigger === 'click' && action.target === 'popup')) otherPopup = true;
      } catch (_) { otherPopup = true; /* Leave malformed interactions to their owner. */ }
    }
    const owner = target.closest('a, button, [role="button"], .btn, .btn-white');
    const sidebar = target.closest('.show-sidebar-form') || owner?.querySelector('.show-sidebar-form');
    return sidebar && !otherPopup ? owner || sidebar : null;
  }
  document.addEventListener('click', event => {
    const button = quoteOpener(event.target);
    if (button) { event.preventDefault(); event.stopPropagation(); open(button); }
    else if (sidebarExpanded && !modal && !dialog.contains(event.target)) close(false);
  }, true);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && sidebarExpanded && !modal) { event.preventDefault(); close(); }
  });
  root.querySelector('[data-estimate-close]').addEventListener('click', close);
  dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
  let outsideDown = false;
  const outside = event => {
    const rect = dialog.getBoundingClientRect();
    return event.target === dialog && (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom);
  };
  dialog.addEventListener('pointerdown', event => { outsideDown = outside(event); });
  dialog.addEventListener('click', event => { if (modal && outsideDown && outside(event)) close(); outsideDown = false; });
  wide.addEventListener('change', layout);
  layout();
})();
