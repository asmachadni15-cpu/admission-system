// Small progressive-enhancement helpers. No inline scripts (CSP: script-src 'self').
(function () {
  'use strict';

  // Mobile nav / sidebar toggle: <button data-toggle="#target">
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-toggle]');
    if (t) {
      var el = document.querySelector(t.getAttribute('data-toggle'));
      if (el) {
        el.classList.toggle('hidden');
        t.setAttribute('aria-expanded', el.classList.contains('hidden') ? 'false' : 'true');
      }
    }

    // Dismiss alert: <button data-dismiss>
    var d = ev.target.closest('[data-dismiss]');
    if (d && d.parentElement) {
      d.parentElement.remove();
    }

    // Print: <button data-print>
    if (ev.target.closest('[data-print]')) {
      window.print();
    }

    // Copy to clipboard: <button data-copy="#selector" data-copied="Copied">
    var c = ev.target.closest('[data-copy]');
    if (c) {
      var src = document.querySelector(c.getAttribute('data-copy'));
      if (src) {
        var text = (src.value !== undefined ? src.value : src.textContent).trim();
        var done = function () {
          var original = c.textContent;
          c.textContent = c.getAttribute('data-copied') || 'Copied';
          setTimeout(function () { c.textContent = original; }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(text).then(done);
        } else {
          var ta = document.createElement('textarea');
          ta.value = text;
          document.body.appendChild(ta);
          ta.select();
          try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ }
          document.body.removeChild(ta);
        }
      }
    }
  });

  // Show/hide a password field: <input type="checkbox" data-reveal="#selector">
  document.addEventListener('change', function (ev) {
    var sel = ev.target.getAttribute && ev.target.getAttribute('data-reveal');
    var field = sel && document.querySelector(sel);
    if (field) {
      field.type = ev.target.checked ? 'text' : 'password';
    }
  });

  // Confirm before submitting: <form data-confirm="Are you sure?">
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      ev.preventDefault();
    }
  });
})();
