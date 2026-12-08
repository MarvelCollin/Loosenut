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
    form.addEventListener('submit', (event) => {
      if (!form.querySelector('input[name="ln_slot"]:checked')) {
        event.preventDefault();
        const first = form.querySelector('.ln-book__slots:not([hidden]) input:not(:disabled)');
        if (first) first.focus();
        let note = form.querySelector('.ln-book__error');
        if (!note) {
          note = document.createElement('p');
          note.className = 'ln-book__error';
          note.setAttribute('role', 'alert');
          form.querySelector('.ln-book__times').append(note);
        }
        note.textContent = 'Pick a drop-off time to continue.';
      }
    });
  });
})();
