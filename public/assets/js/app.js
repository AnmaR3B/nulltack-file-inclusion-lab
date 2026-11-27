// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// Progressive enhancement. The shell works without JS; this adds the live
// console, hint reveal, and AJAX flag submit. No innerHTML with data.
(() => {
  'use strict';

  // Detect base path from the page's stylesheet href (ends with /assets/css/nulltack.css)
  const baseEl = document.querySelector('link[href$="/assets/css/nulltack.css"]');
  const base = baseEl ? baseEl.getAttribute('href').replace('/assets/css/nulltack.css', '') : '';

  const csrf = () => (document.querySelector('input[name="_csrf"]') || {}).value || '';

  // ---- Live vulnerable-target console ----
  const con = document.querySelector('.nt-console[data-endpoint]');
  if (con) {
    const endpoint = con.dataset.endpoint;
    const param = con.dataset.param || 'page';
    const input = con.querySelector('#nt-payload');
    const out = con.querySelector('#nt-out');
    const urlPayload = con.querySelector('#nt-url-payload');
    const run = con.querySelector('#nt-run');

    const send = async () => {
      const payload = input.value;
      urlPayload.textContent = payload || '…';
      out.textContent = 'Loading…';
      try {
        const url = (payload.includes('=') || payload.includes('&'))
          ? endpoint + '?' + payload                      // raw query (multi-param labs)
          : endpoint + '?' + param + '=' + encodeURIComponent(payload);
        const res = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
        const html = await res.text();
        // Extract the target's output pane; fall back to raw text. textContent only.
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const pane = doc.querySelector('.nt-out');
        out.textContent = pane ? pane.textContent.trim() : doc.body.textContent.trim();
      } catch (e) {
        out.textContent = 'Request failed: ' + e.message;
      }
    };
    run && run.addEventListener('click', send);
    input && input.addEventListener('keydown', (e) => { if (e.key === 'Enter') send(); });
  }

  // ---- Hints: reveal in order, load text from the server ----
  const hintSection = document.querySelector('#hints');
  if (hintSection) {
    const lab = hintSection.dataset.lab;
    const task = hintSection.dataset.task;
    hintSection.querySelectorAll('details.nt-hint').forEach((d) => {
      const body = d.querySelector('.body');
      d.addEventListener('toggle', async () => {
        if (!d.open || !body.hasAttribute('data-empty')) return;
        body.textContent = 'Loading…';
        try {
          const res = await fetch(base + `/labs/${lab}/tasks/${task}/hint`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=' + encodeURIComponent(csrf()),
          });
          const data = await res.json();
          body.textContent = data.text || 'No more hints.';
          body.removeAttribute('data-empty');
        } catch (e) {
          body.textContent = 'Could not load hint.';
        }
      });
    });
  }

  // ---- AJAX flag submit (PRG still works without JS) ----
  const form = document.querySelector('form[data-ajax]');
  if (form) {
    const fb = document.querySelector('#nt-feedback');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      let body = '_csrf=' + encodeURIComponent(csrf());
      if (form.hasAttribute('data-multi')) {
        form.querySelectorAll('input[name="opt[]"]:checked').forEach((c) => {
          body += '&opt[]=' + encodeURIComponent(c.value);
        });
      } else {
        body += '&answer=' + encodeURIComponent(form.querySelector('input[name="answer"]').value);
      }
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
          body,
        });
        const data = await res.json();
        const div = document.createElement('div');
        div.className = 'nt-feedback ' + (data.correct ? 'fb-ok' : 'fb-again');
        div.textContent = (data.correct ? '✓ ' : '✗ ') + data.message;
        fb.replaceChildren(div);
      } catch (err) {
        fb.textContent = 'Submit failed: ' + err.message;
      }
    });
  }
})();
