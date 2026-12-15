// Admission form enhancements (the form works without JS; server validates everything).
(function () {
  'use strict';

  // "Permanent address same as present"
  var same = document.getElementById('same_address');
  var present = document.getElementById('present_address');
  var permanent = document.getElementById('permanent_address');
  if (same && present && permanent) {
    var sync = function () {
      if (same.checked) {
        permanent.value = present.value;
        permanent.readOnly = true;
        permanent.classList.add('bg-slate-100');
      } else {
        permanent.readOnly = false;
        permanent.classList.remove('bg-slate-100');
      }
    };
    same.addEventListener('change', sync);
    present.addEventListener('input', function () { if (same.checked) { permanent.value = present.value; } });
    sync();
  }

  // File inputs: instant size/type check (all of them) + preview (photo only)
  var preview = document.getElementById('photo-preview');
  document.querySelectorAll('input[type="file"][data-max-kb]').forEach(function (input) {
    var errBox = document.getElementById(input.id + '-client-error');
    input.addEventListener('change', function () {
      if (errBox) { errBox.classList.add('hidden'); }
      if (input.id === 'photo' && preview) { preview.classList.add('hidden'); }
      var file = input.files && input.files[0];
      if (!file) { return; }
      var maxKb = parseInt(input.getAttribute('data-max-kb'), 10) || 300;
      var types = (input.getAttribute('data-types') || 'image/jpeg,image/png').split(',');
      var problem = '';
      if (types.indexOf(file.type) === -1) {
        problem = input.getAttribute('data-msg-type');
      } else if (file.size > maxKb * 1024) {
        problem = input.getAttribute('data-msg-size');
      }
      if (problem) {
        if (errBox) {
          errBox.textContent = problem;
          errBox.classList.remove('hidden');
        }
        input.value = '';
        return;
      }
      if (input.id === 'photo' && preview) {
        var reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;   // data: URL (allowed by CSP)
          preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // Submit with fetch: the page does not reload on errors, so chosen files stay selected.
  var form = document.getElementById('admission-form');
  var alertBox = document.getElementById('form-alert');
  if (!form || !alertBox || !window.fetch || !window.FormData) { return; }
  var button = form.querySelector('button[type="submit"]');

  var clearErrors = function () {
    alertBox.classList.add('hidden');
    form.querySelectorAll('.field-error').forEach(function (el) {
      if (/-client-error$/.test(el.id)) { el.classList.add('hidden'); } else { el.remove(); }
    });
    form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
      el.classList.remove('input-error');
      el.removeAttribute('aria-invalid');
      var hint = document.getElementById(el.id + '-hint');
      if (hint) { el.setAttribute('aria-describedby', hint.id); } else { el.removeAttribute('aria-describedby'); }
    });
  };

  var showFieldError = function (name, message) {
    var field = form.elements[name];
    if (!field) { return; }
    var p = document.createElement('p');
    p.id = name + '-error';
    p.className = 'field-error';
    p.textContent = message;
    if (field.type === 'checkbox') {
      field.closest('label').insertAdjacentElement('afterend', p);
    } else {
      field.classList.add('input-error');
      field.parentElement.appendChild(p);
    }
    var hint = document.getElementById(name + '-hint');
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', (hint ? hint.id + ' ' : '') + p.id);
  };

  var showFailure = function (message, errors) {
    Object.keys(errors || {}).forEach(function (name) { showFieldError(name, errors[name]); });
    alertBox.textContent = message;
    alertBox.classList.remove('hidden');
    button.disabled = false;
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) {
      first.focus({ preventScroll: true });
      first.scrollIntoView({ block: 'center' });
    } else {
      alertBox.scrollIntoView({ block: 'center' });
    }
  };

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (button.disabled) { return; }
    button.disabled = true;
    clearErrors();

    fetch(form.getAttribute('action'), {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'fetch' },
      credentials: 'same-origin'
    }).then(function (res) {
      if (res.status === 419) {
        showFailure(form.getAttribute('data-msg-expired'));
        return;
      }
      return res.json().then(function (data) {
        if (data.redirect) {
          window.location.assign(data.redirect);
        } else {
          showFailure(data.message || form.getAttribute('data-msg-failed'), data.errors);
        }
      }, function () {
        showFailure(form.getAttribute('data-msg-failed'));   // not JSON (server error page)
      });
    }, function () {
      showFailure(form.getAttribute('data-msg-network'));
    });
  });
})();
