// Bootstrap despliega las secciones. Aquí se controla la selección azul.
const sidebar = document.querySelector('.sidebar')

sidebar?.addEventListener('click', event => {
  const item = event.target.closest('.btn-toggle, li a')
  if (!item) return

  if (item.matches('a[href="#"]')) event.preventDefault()
  // Mantener marcada la página actual mientras se exploran otros submenús.
  if (sidebar.querySelector('[aria-current="page"]')) return
  const previous = sidebar.querySelector('.active')
  previous?.classList.remove('active')
  previous?.removeAttribute('aria-current')
  item.classList.add('active')
  item.setAttribute('aria-current', 'true')
})
