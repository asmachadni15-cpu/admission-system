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

  // Prevent double submit
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn) {
        setTimeout(function () { btn.disabled = true; }, 0);
      }
    });
  });
})();
