(function () {
  const form = document.querySelector('#orden-form');
  if (!form) return;
  const lines = document.querySelector('#order-lines');
  const totalEl = document.querySelector('#order-total');
  const submit = document.querySelector('#order-submit');
  const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  function render() {
    let total = 0, count = 0;
    lines.innerHTML = '';
    form.querySelectorAll('.dish-card').forEach(card => {
      const input = card.querySelector('.qty-input');
      if (!input) return;
      const qty = Math.max(0, Math.min(20, parseInt(input.value, 10) || 0));
      input.value = qty;
      card.classList.toggle('is-selected', qty > 0);
      if (!qty) return;
      const subtotal = qty * parseFloat(card.dataset.precio);
      total += subtotal; count += qty;
      const li = document.createElement('li');
      const name = document.createElement('span');
      name.textContent = qty + ' × ' + card.dataset.nombre;
      const price = document.createElement('span');
      price.textContent = money.format(subtotal);
      li.append(name, price);
      lines.append(li);
    });
    if (!count) {
      const li = document.createElement('li');
      li.className = 'empty-state';
      li.textContent = 'Aún no agregas platillos.';
      lines.append(li);
    }
    totalEl.textContent = money.format(total);
    submit.disabled = count === 0;
  }

  form.addEventListener('click', event => {
    const button = event.target.closest('.qty-btn');
    if (!button) return;
    const input = button.parentElement.querySelector('.qty-input');
    input.value = (parseInt(input.value, 10) || 0) + parseInt(button.dataset.delta, 10);
    render();
  });
  form.addEventListener('input', render);
  render();
})();
