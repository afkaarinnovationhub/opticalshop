/**
 * Prescription form helpers (exam form only).
 *  - Formats powers on blur: "-1.5" -> "-1.50", "2" -> "+2.00", "0"/"pl" -> "PL".
 *  - Copy previous exam, copy Right -> Left, compute Near = Distance + ADD.
 * The server re-validates everything; this is only for speed and readability.
 */
(function () {
  const form = document.getElementById('exam-form');
  if (!form) return;

  const field = (name) => form.elements.namedItem(name);

  function parse(v) {
    v = String(v || '').trim().toUpperCase().replace(',', '.').replace('−', '-');
    if (v === '') return null;
    if (v === 'PL' || v === 'PLANO') return 0;
    if (!/^[+-]?(\d+(\.\d*)?|\.\d+)$/.test(v)) return NaN;
    return parseFloat(v);
  }

  function format(n, isAdd) {
    if (n === null || isNaN(n)) return null;
    if (Math.abs(n) < 0.001) return isAdd ? '' : 'PL';
    return (n > 0 ? '+' : '-') + Math.abs(n).toFixed(2);
  }

  form.querySelectorAll('[data-power]').forEach(function (input) {
    input.addEventListener('blur', function () {
      const n = parse(input.value);
      const f = format(n, input.hasAttribute('data-add'));
      if (f !== null) input.value = f;
    });
  });

  function set(name, value) {
    const el = field(name);
    if (el) el.value = value == null ? '' : value;
  }

  const eyes = ['od', 'os'];
  const rows = ['dv', 'nv'];
  const cols = ['sph', 'cyl', 'axis', 'va'];

  form.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-rx]');
    if (!btn) return;
    const action = btn.dataset.rx;

    if (action === 'previous') {
      const prev = JSON.parse(form.dataset.previous || '{}');
      Object.keys(prev).forEach(k => set(k, prev[k]));
    }

    if (action === 'copy-right') {
      rows.forEach(r => cols.forEach(c => set(`os_${r}_${c}`, field(`od_${r}_${c}`).value)));
      set('os_add', field('od_add').value);
    }

    if (action === 'near') {
      let done = 0;
      eyes.forEach(function (eye) {
        const sph = parse(field(`${eye}_dv_sph`).value);
        const add = parse(field(`${eye}_add`).value);
        if (sph === null || isNaN(sph) || add === null || isNaN(add) || add === 0) return;
        set(`${eye}_nv_sph`, format(sph + add));
        set(`${eye}_nv_cyl`, field(`${eye}_dv_cyl`).value);
        set(`${eye}_nv_axis`, field(`${eye}_dv_axis`).value);
        done++;
      });
      if (!done) alert('Enter Distance SPH and ADD first.');
    }
  });
})();
