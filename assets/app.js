/* BusBook – form behaviour: live validation, strength meter, show/hide, captcha refresh, OTP boxes, photo preview */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---- validators (mirror the PHP rules) ---- */
  var V = {
    name: function (v) { return /^[A-Za-z][A-Za-z .'-]{1,59}$/.test(v) || 'Use letters only (2–60 characters).'; },
    username: function (v) { return /^[A-Za-z][A-Za-z0-9_]{3,19}$/.test(v) || '4–20 characters: letters, numbers, underscore. Start with a letter.'; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Enter a valid email address.'; },
    mobile: function (v) { return /^[6-9][0-9]{9}$/.test(v) || 'Enter a valid 10-digit mobile number starting with 6–9.'; },
    dob: function (v, el) {
      if (!v) return 'Select your date of birth.';
      var max = el.getAttribute('max'); return (!max || v <= max) || 'You must be at least ' + (el.dataset.minage || 18) + ' years old.';
    },
    address: function (v) { return (v.length >= 10 && v.length <= 255) || 'Address must be 10–255 characters.'; },
    password: function (v) { return (v.length >= 8 && /[a-z]/.test(v) && /[A-Z]/.test(v) && /\d/.test(v)) || 'Min 8 characters with uppercase, lowercase and a number.'; },
    required: function (v) { return v.length > 0 || 'This field is required.'; },
    ident: function (v) {
      if (!v) return 'Enter your email or username.';
      if (v.indexOf('@') > -1) return V.email(v);
      return /^[A-Za-z][A-Za-z0-9_]{2,49}$/.test(v) || 'Enter a valid username or email address.';
    },
    captcha: function (v) { return /^-?\d+$/.test(v.trim()) || 'Solve the question to continue.'; },
    current: function (v) { return v.length > 0 || 'Enter your current password.'; }
  };

  function box(el) { return el.closest('.fl') || el.closest('.field') || el.closest('.field-block') || el.parentNode; }
  function msgOf(el) { var b = box(el); return $('.msg', b) || (b.parentNode && $('.msg', b.parentNode)); }
  function show(el, res) {
    var b = box(el), m = msgOf(el), ok = res === true;
    b.classList.toggle('err', !ok); b.classList.toggle('ok', ok && el.value !== '');
    el.classList.toggle('err', !ok);
    if (m) { m.textContent = ok ? '' : res; m.classList.toggle('show', !ok); }
    return ok;
  }
  function check(el) {
    var rule = el.dataset.v, v = el.value.trim(), res = true;
    if (el.dataset.match) { var o = $(el.dataset.match); res = (v === o.value && v !== '') || 'Passwords do not match.'; }
    else if (rule === 'password' || rule === 'current') { res = V[rule](el.value, el); }
    else if (el.required && v === '' && rule !== 'ident') { res = 'This field is required.'; }
    else if (rule && V[rule]) { if (v !== '' || el.required || rule === 'ident' || rule === 'captcha') res = V[rule](v, el); }
    return show(el, res);
  }

  /* ---- wire up forms ---- */
  $$('form[data-validate]').forEach(function (form) {
    var fields = $$('[data-v],[data-match]', form);
    fields.forEach(function (el) {
      var t = null;
      el.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { if (el.value !== '' || box(el).classList.contains('err')) check(el); }, 220); });
      el.addEventListener('blur', function () { if (el.value !== '') check(el); });
    });
    $$('input[name=mobile],input[name=phone]', form).forEach(function (el) {
      el.addEventListener('input', function () { el.value = el.value.replace(/\D/g, '').slice(0, 10); });
    });
    $$('input[name=otp\\[\\]]', form);
    form.addEventListener('submit', function (ev) {
      var bad = null;
      fields.forEach(function (el) { if (!check(el) && !bad) bad = el; });
      var terms = $('input[name=terms]', form);
      if (terms && !terms.checked) { var m = $('.terms-msg', form); if (m) { m.textContent = 'Please accept the Terms & Conditions.'; m.classList.add('show'); } if (!bad) bad = terms; }
      if (bad) { ev.preventDefault(); bad.focus(); return; }
      var btn = $('.btn-main', form); if (btn) { btn.classList.add('loading'); setTimeout(function () { btn.disabled = true; }, 0); }
    });
  });

  /* ---- show / hide password ---- */
  $$('[data-toggle-pass]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.togglePass); if (!i) return;
      var s = i.type === 'password'; i.type = s ? 'text' : 'password';
      b.classList.toggle('on', s); b.setAttribute('aria-label', s ? 'Hide password' : 'Show password');
    });
  });

  /* ---- password strength ---- */
  $$('[data-strength]').forEach(function (inp) {
    var m = document.getElementById(inp.dataset.strength), t = m && m.nextElementSibling;
    var names = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'];
    inp.addEventListener('input', function () {
      var v = inp.value, s = 0;
      if (v.length >= 8) s++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
      if (/\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) s++;
      if (!v) s = 0;
      m.dataset.level = s;
      if (t) t.textContent = v ? 'Password strength: ' + names[s] : 'Use 8+ characters with upper, lower case and a number.';
    });
  });

  /* ---- captcha refresh ---- */
  $$('[data-captcha-refresh]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.classList.add('spin');
      fetch('captcha.php', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
        var q = document.getElementById('cq'); if (q) q.textContent = d.q + ' = ?';
        var i = $('input[name=captcha]', b.closest('.captcha')); if (i) { i.value = ''; }
      }).catch(function () {}).then(function () { setTimeout(function () { b.classList.remove('spin'); }, 400); });
    });
  });

  /* ---- profile photo preview ---- */
  $$('input[type=file][data-preview]').forEach(function (f) {
    f.addEventListener('change', function () {
      var d = document.getElementById(f.dataset.preview), file = f.files[0]; if (!file || !d) return;
      if (file.size > 2 * 1024 * 1024) { alert('Photo must be 2 MB or smaller.'); f.value = ''; return; }
      if (d.tagName === 'IMG') { d.src = URL.createObjectURL(file); return; }
      d.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')'; d.classList.add('has-img');
    });
  });

  /* ---- OTP boxes: auto-advance, backspace, paste ---- */
  var otp = $$('.otp input');
  if (otp.length) {
    otp[0].focus();
    otp.forEach(function (el, i) {
      el.addEventListener('input', function () {
        el.value = el.value.replace(/\D/g, '').slice(-1);
        if (el.value && otp[i + 1]) otp[i + 1].focus();
        if (otp.every(function (o) { return o.value; })) { var f = el.form; if (f && f.dataset.autosubmit) f.requestSubmit(); }
      });
      el.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !el.value && otp[i - 1]) otp[i - 1].focus(); });
      el.addEventListener('paste', function (e) {
        var d = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, otp.length);
        if (!d) return; e.preventDefault();
        d.split('').forEach(function (c, k) { otp[k].value = c; });
        (otp[Math.min(d.length, otp.length - 1)]).focus();
      });
    });
  }

  /* ---- resend countdown ---- */
  var rs = $('[data-resend]');
  if (rs) {
    var left = parseInt(rs.dataset.resend, 10) || 0, label = rs.textContent;
    (function tick() { if (left > 0) { rs.disabled = true; rs.textContent = 'Resend OTP in ' + left + 's'; left--; setTimeout(tick, 1000); } else { rs.disabled = false; rs.textContent = label; } })();
  }

})();
