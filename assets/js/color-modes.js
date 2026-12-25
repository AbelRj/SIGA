/*!
 * Color mode toggler for Bootstrap's docs (https://getbootstrap.com/)
 * Copyright 2011-2026 The Bootstrap Authors
 * Licensed under the Creative Commons Attribution 3.0 Unported License.
 */
// Aplicar el tema antes de dibujar la página evita un destello al recargar.
(() => {
  const system = window.matchMedia('(prefers-color-scheme: dark)')
  const key = 'siga.tema'
  let theme = localStorage.getItem(key) || 'auto'

  function applyTheme() {
    const preferred = system.matches ? 'dark' : 'light'
    document.documentElement.dataset.bsTheme = theme === 'auto' ? preferred : theme
  }

  applyTheme()
  system.addEventListener('change', applyTheme)

  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('#bd-theme')
    if (!toggle) return
    const buttons = document.querySelectorAll('[data-bs-theme-value]')

    function updateMenu() {
      buttons.forEach(button => {
        const active = button.dataset.bsThemeValue === theme
        button.classList.toggle('active', active)
        button.setAttribute('aria-pressed', String(active))
        if (active) {
          const icon = button.querySelector('use').getAttribute('href')
          toggle.querySelector('use').setAttribute('href', icon)
          toggle.setAttribute('aria-label', 'Cambiar tema (' + button.textContent.trim() + ')')
        }
      })
    }

    buttons.forEach(button => {
      button.addEventListener('click', () => {
        theme = button.dataset.bsThemeValue
        applyTheme()
        updateMenu()
        toggle.focus()
        localStorage.setItem(key, theme)
      })
    })
    updateMenu()
  })
})()
