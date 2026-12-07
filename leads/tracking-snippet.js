// Logs WhatsApp, phone and email clicks and request form submissions to /leads/track.php.
(function () {
  'use strict';
  var KEY = 'lead-source', last = '', lastAt = 0;

  // Remember how the visitor arrived, for this tab only.
  function source() {
    try { var saved = sessionStorage.getItem(KEY); if (saved) return saved; } catch (e) {}
    var q = new URLSearchParams(location.search), s = 'Direct';
    if (q.get('gclid') || q.get('gbraid') || q.get('wbraid')) s = 'Google Ads' + (q.get('utm_campaign') ? ': ' + q.get('utm_campaign') : '');
    else if (q.get('utm_source')) s = [q.get('utm_source'), q.get('utm_medium'), q.get('utm_campaign')].filter(Boolean).join(' / ');
    else if (document.referrer) { try { var host = new URL(document.referrer).hostname; if (host !== location.hostname) s = host; } catch (e) {} }
    s = s.slice(0, 150);
    try { sessionStorage.setItem(KEY, s); } catch (e) {}
    return s;
  }
  var from = source();

  function send(data) {
    var id = data.type, now = Date.now();
    if (id === last && now - lastAt < 2000) return; // ignore double taps
    last = id; lastAt = now;
    data.page = location.pathname;
    data.source = from;
    var body = JSON.stringify(data);
    if (!(navigator.sendBeacon && navigator.sendBeacon('/leads/track.php', body))) {
      fetch('/leads/track.php', { method: 'POST', body: body, keepalive: true }).catch(function () {});
    }
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var type = /^tel:/i.test(a.href) ? 'phone' : /^mailto:/i.test(a.href) ? 'email'
      : /^https?:\/\/(wa\.me|api\.whatsapp\.com)\//i.test(a.href) ? 'whatsapp' : '';
    if (!type) return;
    send({ type: type });
  }, true);

  // The booking form: save the request, then main.js opens WhatsApp with the same details.
  var form = document.getElementById('bookingForm');
  if (form) form.addEventListener('booking:valid', function () {
    var f = form.elements;
    send({ type: 'form', name: f.name.value, phone: f.phone.value, area: f.area.value,
      service: f.service.value, message: f.message.value, website: f.website.value });
    (window.dataLayer = window.dataLayer || []).push({ event: 'lead_form' });
  });
})();
