const filtrosLista = document.querySelector('#filtrosLista')
const resultadosLista = document.querySelector('#resultadosLista')
let esperaLista
let consultaLista

// Usar los filtros de lista.php y cambiar solo los resultados para seguir escribiendo.
async function buscarLista() {
  document.querySelector('#errorBusqueda').textContent = ''
  const url = new URL(filtrosLista.action)
  url.search = ''
  for (const [campo, valor] of new FormData(filtrosLista)) {
    if (valor.trim()) url.searchParams.set(campo, valor.trim())
  }

  consultaLista = new AbortController()
  try {
    const respuesta = await fetch(url, { signal: consultaLista.signal })
    if (!respuesta.ok) throw new Error('No se pudo consultar la lista')
    const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html')
    const filas = pagina.querySelector('#resultadosLista')
    resultadosLista.replaceChildren(...filas.children)
    history.replaceState(null, '', url)
  } catch (error) {
    if (error.name !== 'AbortError') {
      document.querySelector('#errorBusqueda').textContent = 'No se pudo buscar. Pulsa Enter para reintentar.'
    }
  }
}

// Cancelar la búsqueda anterior y esperar una pausa breve al escribir.
function programarBusqueda(pausa) {
  clearTimeout(esperaLista)
  consultaLista?.abort()
  esperaLista = setTimeout(buscarLista, pausa)
}

filtrosLista.addEventListener('input', evento => {
  programarBusqueda(['search', 'number'].includes(evento.target.type) ? 250 : 0)
})

// Enter permite buscar inmediatamente sin recargar la página.
filtrosLista.addEventListener('submit', evento => {
  evento.preventDefault()
  programarBusqueda(0)
})
