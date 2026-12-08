(() => {
  const forms = document.querySelectorAll('[data-ln-booking]');
  forms.forEach((form) => {
    form.classList.add('is-enhanced');
    const panels = form.querySelectorAll('.ln-book__slots');
    const show = (day) => {
      panels.forEach((panel) => {
        const on = panel.dataset.day === day;
        panel.hidden = !on;
        if (!on) panel.querySelectorAll('input:checked').forEach((input) => { input.checked = false; });
      });
    };
    const checkedDay = form.querySelector('input[name="ln_day"]:checked');
    if (checkedDay) show(checkedDay.value);
    form.addEventListener('change', (event) => {
      const target = event.target;
      if (target.name === 'ln_day') show(target.value);
      if (target.name === 'add-to-cart' && target.dataset.deposit !== undefined) {
        const deposit = Number(target.dataset.deposit);
        const out = form.querySelector('[data-ln-deposit]');
        const option = form.querySelector('[data-ln-deposit-option]');
        if (out) out.textContent = '$' + deposit.toFixed(2);
        if (option) {
          option.hidden = deposit <= 0;
          if (deposit <= 0) form.querySelector('input[name="ln_pay"][value="full"]').checked = true;
        }
      }
    });
    form.noValidate = true;
    const say = (name, text) => {
      const note = form.querySelector('[data-ln-error="' + name + '"]');
      if (!note) return;
      note.textContent = text;
      note.hidden = !text;
    };
    form.addEventListener('change', (event) => {
      if (event.target.name === 'ln_slot') say('slot', '');
    });
    form.addEventListener('input', (event) => {
      if (event.target.name === 'ln_bike' && event.target.value.trim()) {
        say('bike', '');
        event.target.removeAttribute('aria-invalid');
      }
    });
    form.addEventListener('submit', (event) => {
      const bike = form.querySelector('input[name="ln_bike"]');
      const slotMissing = !form.querySelector('input[name="ln_slot"]:checked');
      const bikeMissing = bike && !bike.value.trim();
      say('slot', slotMissing ? 'Pick a drop-off time to continue.' : '');
      say('bike', bikeMissing ? 'Tell us which bike you are bringing.' : '');
      if (bike) bike.toggleAttribute('aria-invalid', !!bikeMissing);
      if (!slotMissing && !bikeMissing) return;
      event.preventDefault();
      if (slotMissing) {
        const first = form.querySelector('.ln-book__slots:not([hidden]) input:not(:disabled)');
        if (first) first.focus();
      } else if (bike) {
        bike.focus();
      }
    });
  });
})();
(() => {
  const note = document.querySelector('[data-ln-focus]');
  if (note) note.focus({ preventScroll: false });
})();
