const $ = id => document.getElementById(id);
const show = (el, msg, good) => { el.textContent = msg; el.className = 'hint' + (good ? ' good' : ''); };

/* ---- Phone: digits only, 11 digits, starts 09, real prefix, not fake ---- */
function phoneError(p) {
  if (!/^09\d{9}$/.test(p)) return 'Must be 11 digits starting with 09 (' + p.length + '/11)';
  if (typeof PREFIX !== 'undefined' && !PREFIX.includes(p.slice(0, 4))) return 'Not a valid Philippine mobile prefix';
  const l = p.slice(4);
  if (new Set(l).size <= 2 || '0123456789'.includes(l) || '9876543210'.includes(l) || /(\d)\1{4,}/.test(p.slice(2)))
    return 'This looks like a fake number';
  return '';
}
/* ---- Gmail: real-looking only ---- */
function emailError(m) {
  m = m.trim().toLowerCase();
  if (!/^(?!.*\.\.)[a-z0-9][a-z0-9.]{4,28}[a-z0-9]@gmail\.com$/.test(m)) return 'Use a valid Gmail (e.g. juan.delacruz@gmail.com)';
  if (!/[a-z]/.test(m) || /(.)\1{4,}/.test(m) || /(test|fake|sample|example|asdf|qwer|abcd|1234|noemail|dummy|temp|email@|none@)/.test(m))
    return 'This looks like a fake Gmail';
  return '';
}
const ph = $('phone'), em = $('email');
if (ph) {
  ph.addEventListener('keypress', e => { if (!/\d/.test(e.key)) e.preventDefault(); });
  ph.addEventListener('input', () => {
    ph.value = ph.value.replace(/\D/g, '').slice(0, 11);
    if (!ph.value) return show($('phint'), '');
    if (ph.value.length >= 2 && !ph.value.startsWith('09')) return show($('phint'), 'Number must start with 09');
    const er = ph.value.length === 11 ? phoneError(ph.value) : ph.value.length + '/11 digits';
    show($('phint'), er || '✓ Looks good', !er);
  });
}
if (em) em.addEventListener('input', () => { const er = emailError(em.value); show($('ehint'), em.value ? (er || '✓ Looks good') : '', !er); });
const reg = ph && ph.form;
if (reg && em) reg.addEventListener('submit', e => {
  const a = phoneError(ph.value), b = emailError(em.value);
  if (a || b) { e.preventDefault(); show($('phint'), a); show($('ehint'), b); }
});

/* ---- Order steppers & live total ---- */
const qs = document.querySelectorAll('.qty');
if (qs.length) {
  const upd = () => {
    let t = 0; qs.forEach(i => t += (parseInt(i.value) || 0) * parseFloat(i.dataset.price));
    $('total').textContent = '₱' + t.toFixed(2);
  };
  document.querySelectorAll('.step button').forEach(b => b.addEventListener('click', () => {
    const i = b.parentNode.querySelector('input');
    i.value = Math.max(0, (parseInt(i.value) || 0) + parseInt(b.dataset.d)); upd();
  }));
  qs.forEach(i => i.addEventListener('input', upd));
}

/* ---- SMS code page ---- */
const code = $('code');
if (code) {
  code.addEventListener('input', () => code.value = code.value.replace(/\D/g, '').slice(0, 6));
  const rs = $('resend'); let w = parseInt(rs.dataset.wait) || 0;
  const tick = () => { rs.disabled = w > 0; rs.textContent = w > 0 ? 'Resend code in ' + w + 's' : 'Resend code'; if (w > 0) { w--; setTimeout(tick, 1000); } };
  tick();
}
