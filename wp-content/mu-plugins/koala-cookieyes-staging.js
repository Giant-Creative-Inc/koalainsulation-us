(() => {
  'use strict';
  if (location.hostname !== 'staging.koalainsulation.com') return;
  const cookieState = () => {
    const raw = document.cookie.split('; ').find(part => part.startsWith('cookieyes-consent='));
    const flags = Object.fromEntries(decodeURIComponent(raw?.split('=').slice(1).join('=') || '').split(',').map(part => part.split(':')));
    return { analytics: flags.action === 'yes' && flags.analytics === 'yes', functional: flags.action === 'yes' && flags.functional === 'yes', advertisement: flags.action === 'yes' && flags.advertisement === 'yes' };
  };
  let state = cookieState(), hotjarRequested = false, capturePromise;
  // Execute before CookieYes and the first-party Google gateway.
  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
  const googleState = () => ({
    analytics_storage: state.analytics ? 'granted' : 'denied',
    ad_storage: state.advertisement ? 'granted' : 'denied',
    ad_user_data: state.advertisement ? 'granted' : 'denied',
    ad_personalization: state.advertisement ? 'granted' : 'denied',
  });
  window.gtag('consent', 'default', {
    analytics_storage: 'denied', ad_storage: 'denied',
    ad_user_data: 'denied', ad_personalization: 'denied', wait_for_update: 500,
  });
  window.gtag('set', 'ads_data_redaction', true);
  window.gtag('consent', 'update', googleState());
  const gates = new Set();
  const fields = ['kgi_attrib', 'utm_source', 'utm_medium', 'utm_term', 'utm_content', 'utm_campaign', 'gclid', 'handl_original_ref', 'handl_landing_page', 'handl_ip', 'handl_ref', 'handl_url', 'email', 'username'];
  const endpoint = '/wp-json/koala-staging-consent/v1/handl';
  const post = data => fetch(endpoint, { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
  const clearAttribution = () => {
    const hotjar = document.cookie.split('; ').map(c => c.split('=')[0]).filter(n => n.startsWith('_hj'));
    for (const name of [...fields, ...hotjar]) {
      for (const domain of ['', '; domain=staging.koalainsulation.com']) {
        document.cookie = `${name}=; path=/; max-age=0; Secure; SameSite=Lax${domain}`;
      }
    }
  };
  const revoke = () => { clearAttribution(); return post({ mode: 'revoke' }).catch(() => {}); };
  const script = src => new Promise((resolve, reject) => {
    const element = document.createElement('script');
    element.src = src;
    element.onload = resolve;
    element.onerror = reject;
    document.head.append(element);
  });
  const jqueryReady = () => new Promise(resolve => {
    let attempts = 0;
    const check = () => {
      if (!state.analytics || window.jQuery || ++attempts > 200) return resolve(!!window.jQuery);
      setTimeout(check, 50);
    };
    check();
  });
  const capture = () => {
    if (!state.analytics || capturePromise) return;
    capturePromise = post({ mode: 'capture', url: location.href, referrer: document.referrer }).then(async response => {
      if (!response.ok) throw new Error('Consent-gated HandL capture failed');
      if (!state.analytics) return revoke();
      if (!await jqueryReady() || !state.analytics) return;
      window.handl_utm = window.handl_utm || {};
      if (!window.Cookies) await script('/wp-content/plugins/handl-utm-grabber/js/js.cookie.js');
      if (state.analytics) await script('/wp-content/plugins/handl-utm-grabber/js/handl-utm-grabber.js');
    }).catch(() => {}).finally(() => { if (!state.analytics) revoke(); });
  };
  let preferencesPending = false, preferenceAttempts = 0;
  const flushPreferences = () => {
    if (!preferencesPending) return;
    // The SDK global can exist before its internal UI state is ready.
    // Its own controls retain the correct bound handler and initialization order.
    const control = document.querySelector('[data-cky-tag="settings-button"]') || document.querySelector('button[aria-label="Consent Preferences"]');
    if (control) {
      preferencesPending = false;
      preferenceAttempts = 0;
      control.click();
    } else if (++preferenceAttempts < 200) {
      setTimeout(flushPreferences, 50);
    }
  };
  const openPreferences = () => {
    preferencesPending = true;
    preferenceAttempts = 0;
    flushPreferences();
  };
  // Capture the first click before delayed theme handlers are installed.
  document.addEventListener('click', event => {
    const button = event.target.closest?.('[data-service-video-play], [data-location-hero-video], [data-location-about-play], [data-koala-video-consent]');
    if (!button || state.functional) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    openPreferences();
  }, true);
  window.koalaConsent = {
    allows: category => !!state[category],
    gate(category, activate, deactivate) {
      const gate = { category, activate, deactivate };
      gates.add(gate);
      (state[category] ? activate : deactivate)();
      return () => gates.delete(gate);
    },
    videoUrl(raw) {
      const url = new URL(raw, location.href);
      if (url.hostname === 'player.vimeo.com') url.searchParams.set('dnt', '1');
      return url.href;
    },
    allowHotjar() { hotjarRequested = true; return state.analytics; },
    openPreferences,
    showVideoNotice(parent) {
      if (parent.querySelector('[data-koala-video-consent]')) return;
      const button = document.createElement('button');
      button.type = 'button';
      button.dataset.koalaVideoConsent = '';
      button.textContent = 'Allow functional cookies to play this video';
      button.style.cssText = 'position:absolute;z-index:3;left:50%;top:50%;transform:translate(-50%,-50%);max-width:90%;border:0;border-radius:24px;padding:12px 20px;background:#afd56c;color:#042e53;cursor:pointer';
      button.addEventListener('click', openPreferences);
      parent.append(button);
    },
    hideVideoNotice(parent) { parent.querySelector('[data-koala-video-consent]')?.remove(); },
  };
  const sync = event => {
    const before = state;
    state = event?.detail?.accepted ? { analytics: event.detail.accepted.includes('analytics'), functional: event.detail.accepted.includes('functional'), advertisement: event.detail.accepted.includes('advertisement') } : cookieState();
    window.gtag('consent', 'update', googleState());
    flushPreferences();
    for (const gate of [...gates]) {
      if (before[gate.category] !== state[gate.category]) (state[gate.category] ? gate.activate : gate.deactivate)();
    }
    if (!state.analytics) {
      const hasHandl = document.cookie.split('; ').some(c => fields.some(name => c.startsWith(name + '=')));
      if (before.analytics || hasHandl) revoke();
      capturePromise = undefined;
      // End Hotjar connections and HandL's installed form handlers on withdrawal.
      if (before.analytics) {
        clearAttribution();
        location.reload();
        return;
      }
    } else {
      capture();
      if (hotjarRequested && typeof window.koalaLoadHotjar === 'function') window.koalaLoadHotjar();
    }
  };
  document.addEventListener('cookieyes_banner_load', sync);
  document.addEventListener('cookieyes_consent_update', sync);
  document.addEventListener('DOMContentLoaded', () => {
    if (!state.functional) document.querySelectorAll('iframe[data-service-autoplay]').forEach(frame => window.koalaConsent.showVideoNotice(frame.parentElement));
    sync();
  });
})();
