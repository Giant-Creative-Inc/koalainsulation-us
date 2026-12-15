(() => {
  'use strict';
  if (location.hostname !== 'staging.koalainsulation.com') return;
  const destination = 'G-NJR3HLWS3K'; // Existing dedicated staging-only property.
  const canada = /^\/ca(?:\/|$)/.test(location.pathname);
  const root = canada ? '/ca' : '';
  window.koalaHeadScriptOutput = true;
  window.koalaBodyScriptOutput = true;
  window.koalaLocationHeadMarkup = '';
  window.koalaLocationBodyMarkup = '';
  window.koalaLoadLocationGtm = () => Promise.resolve();
  window.koalaInjectLocationMarkup = () => Promise.resolve();
  window.dataLayer = window.dataLayer || [];
  const push = window.dataLayer.push;
  window.dataLayer.push = function (...commands) {
    for (const command of commands) {
      if (command?.[0] === 'consent' && ['default','update'].includes(command[1])) {
        command[2] = {...command[2], ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied'};
      }
    }
    return push.apply(this, commands);
  };
  window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
  // Existing CMP/bridge callbacks can run later than this loader. Keep this
  // analytics-only test environment isolated through every consent update.
  const enqueue = window.gtag;
  window.gtag = function (command, type, values) {
    if (command === 'consent' && (type === 'default' || type === 'update')) {
      values = {...values, ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied'};
      return enqueue(command, type, values);
    }
    if (command === 'config' && type !== destination) return;
    return enqueue.apply(this, arguments);
  };
  const consent = () => {
    const cookie = document.cookie.split('; ').find(c => c.startsWith('cookieyes-consent='));
    const flags = Object.fromEntries(decodeURIComponent(cookie?.slice('cookieyes-consent='.length) || '').split(',').map(p=>p.split(':')));
    if (flags.action !== 'yes' || flags.analytics !== 'yes') {
      for (const item of document.cookie.split('; ')) {
        const name=item.split('=')[0];
        if (name.startsWith('koala_staging_ga')) document.cookie=name+'=; path=/; max-age=0; Secure; SameSite=Lax';
      }
    }
    window.gtag('consent','update',{
      analytics_storage: flags.action === 'yes' && flags.analytics === 'yes' ? 'granted' : 'denied',
      ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',
    });
  };
  consent();
  window.gtag('set','ads_data_redaction',true);
  window.gtag('js', new Date());
  const safeUrl = location.origin + location.pathname;
  window.gtag('config',destination,{
    send_page_view:false,allow_google_signals:false,allow_ad_personalization_signals:false,
    page_location:safeUrl,page_referrer:'',debug_mode:true,
    cookie_prefix:'koala_staging',cookie_domain:'none',
  });
  window.gtag('event','page_view',{send_to:destination,page_location:safeUrl,page_referrer:'',test_environment:canada?'ca_staging':'us_staging'});
  const tag=document.createElement('script');
  tag.async=true;
  tag.setAttribute('data-cookieyes','ignore');
  tag.src='https://www.googletagmanager.com/gtag/js?id='+destination;
  document.head.append(tag);
  document.addEventListener('cookieyes_banner_load',consent);
  document.addEventListener('cookieyes_consent_update',consent);
  const started = new Set();
  document.addEventListener('focusin',event=>{
    const form=event.target.closest?.('form[id^="gform_"]');
    if(!form || started.has(form.id))return;
    started.add(form.id);
    window.gtag('event','qa_form_start',{send_to:destination,form_id:form.id,page_location:safeUrl});
  });
  document.addEventListener('click',event=>{
    const phone=event.target.closest?.('a[href^="tel:"]');
    if(phone)window.gtag('event','phone_click',{send_to:destination,page_location:safeUrl});
  });
  const query=new URLSearchParams(location.search);
  if(/\/thank-you\/?$/.test(location.pathname) && query.has('kgi_entry') && query.has('kgi_sig')) {
    fetch(root+'/wp-json/koala-staging-measurement/v1/conversion',{
      method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},
      body:JSON.stringify({entry:query.get('kgi_entry'),signature:query.get('kgi_sig')}),
    }).then(r=>r.ok?r.json():null).then(result=>{
      if(result?.eligible)window.gtag('event','generate_lead',{
        send_to:destination,form_id:String(result.form_id),event_id:result.event_id,
        page_location:safeUrl,test_environment:canada?'ca_staging':'us_staging',
      });
    }).catch(()=>{});
  }
})();
