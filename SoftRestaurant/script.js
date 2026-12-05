const dateTarget = document.querySelector('#current-date');
const toast = document.querySelector('.toast');
let toastTimer;

dateTarget.textContent = new Intl.DateTimeFormat('es-MX', {
  weekday: 'long', day: 'numeric', month: 'long'
}).format(new Date()).replace(/^./, character => character.toUpperCase());

document.querySelectorAll('[data-action]').forEach(button => {
  button.addEventListener('click', () => {
    clearTimeout(toastTimer);
    toast.textContent = `${button.dataset.action}: esta función se conectará en la siguiente etapa.`;
    toast.classList.add('show');
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  });
});
