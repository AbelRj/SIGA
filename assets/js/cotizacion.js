// 1. Mostrar los datos de la opción elegida sin volver a consultar la base.
const cliente = document.querySelector('#cliente')
function mostrarCliente() {
  const datos = cliente.selectedOptions[0].dataset
  document.querySelectorAll('[data-campo]').forEach(campo => {
    campo.textContent = datos[campo.dataset.campo] || '—'
  })
}
cliente.onchange = mostrarCliente
mostrarCliente()

const detalle = document.querySelector('#detalle')

// Al editar, avisar si el número elegido hará que se guarde una copia.
const candado = document.querySelector('#candadoNumero')
if (candado) {
  const numero = document.querySelector('input[name="numero"]')
  const textoGuardar = document.querySelector('#textoGuardar')
  function mostrarAccion() {
    const cambioNumero = numero.valueAsNumber !== Number(numero.defaultValue)
    textoGuardar.textContent = cambioNumero ? 'Guardar como nueva' : 'Guardar cambios'
  }
  numero.addEventListener('input', mostrarAccion)
  // Al cerrar el candado recuperamos el número original sin tocar los demás campos.
  function bloquearNumero(bloqueado) {
    numero.readOnly = bloqueado
    numero.classList.toggle('bg-body-tertiary', bloqueado)
    candado.querySelector('i').className = bloqueado ? 'bi bi-lock' : 'bi bi-unlock'
    candado.title = bloqueado ? 'Desbloquear número para crear una copia' : 'Restaurar el número original y bloquear'
    candado.setAttribute('aria-label', candado.title)
    if (bloqueado) numero.value = numero.defaultValue
    else numero.focus()
    mostrarAccion()
  }
  candado.onclick = () => bloquearNumero(!numero.readOnly)
  window.addEventListener('pageshow', () => bloquearNumero(true))
}
const porcentaje = document.querySelector('[name="gastos_generales"]')

// 2. Buscar la fila que sigue a todo el grupo, incluidos sus descendientes.
function despuesDelGrupo(fila) {
  let siguiente = fila.nextElementSibling
  while (siguiente && siguiente.nivel > fila.nivel) {
    siguiente = siguiente.nextElementSibling
  }
  return siguiente
}

// 3. Un ítem principal tiene nivel 1. Cada subítem baja un nivel.
function agregarFila(referencia, nivel = 1, datos = null) {
  const fila = document.querySelector('#plantilla').content.querySelector('tr').cloneNode(true)
  fila.nivel = nivel
  detalle.insertBefore(fila, referencia ? despuesDelGrupo(referencia) : null)

  // Insertar al mismo nivel después de la fila y de todos sus subítems.
  fila.querySelector('.insertar').onclick = () => agregarFila(fila, fila.nivel)

  fila.querySelector('.agregar').onclick = () => {
    if (!fila.querySelector('.cantidad').disabled && (fila.querySelector('.cantidad').value || fila.querySelector('.precio_unitario').value)) {
      if (!confirm('Esta fila será un título y su importe dejará de sumarse. ¿Continuar?')) return
    }
    agregarFila(fila, fila.nivel + 1)
  }
  fila.querySelector('.quitar').onclick = () => {
    const limite = despuesDelGrupo(fila)
    if (fila.nextElementSibling !== limite && !confirm('¿Eliminar el ítem y todos sus subítems?')) return
    while (fila.nextElementSibling !== limite) fila.nextElementSibling.remove()
    fila.remove()
    // Al borrar el último ítem o grupo, dejamos una fila vacía con sus botones.
    if (detalle.rows.length === 0) {
      agregarFila(null)
      return
    }
    numerar()
  }
  // Al editar, llenamos las filas primero y numeramos una sola vez al final.
  if (datos) {
    fila.querySelector('.descripcion').value = datos.descripcion
    fila.querySelector('.unidad').value = datos.unidad_medida || ''
    fila.querySelector('.cantidad').value = datos.cantidad ?? ''
    fila.querySelector('.precio_unitario').value = datos.precio_unitario ?? ''
  } else {
    numerar()
    fila.querySelector('.descripcion').focus({preventScroll: !referencia})
  }
}

// 4. Cada nivel tiene su propio contador. Al volver al nivel superior,
// borramos los contadores inferiores. El punto separa números, así 1.9 pasa a 1.10.
function numerar() {
  const contadores = []
  Array.from(detalle.rows).forEach((fila) => {
    const nivel = fila.nivel
    contadores.length = nivel
    contadores[nivel - 1] = (contadores[nivel - 1] || 0) + 1
    const numero = contadores.join('.')
    fila.querySelector('.numero').textContent = numero
    fila.querySelector('.agregar').disabled = nivel === 3

    // Si la fila siguiente es hija, esta fila solo lleva descripción.
    const grupo = fila.nextElementSibling?.nivel > nivel
    fila.classList.toggle('table-primary', grupo)
    fila.querySelector('.descripcion').style.paddingLeft = (nivel - 1) * 14 + 10 + 'px'
    for (const campo of ['descripcion', 'unidad', 'cantidad', 'precio_unitario']) {
      const entrada = fila.querySelector('.' + campo)
      entrada.name = 'items[' + numero + '][' + campo + ']'
      entrada.disabled = grupo && campo !== 'descripcion'
      entrada.hidden = entrada.disabled
    }
  })
  calcular()
}

// 5. Trabajar en céntimos y redondear cada línea antes de sumarla.
function soles(centimos) {
  return 'S/ ' + (centimos / 100).toFixed(2)
}
function calcular() {
  let subtotal = 0
  for (const fila of detalle.rows) {
    const cantidad = fila.querySelector('.cantidad')
    const precio = fila.querySelector('.precio_unitario')
    const milesimas = Math.round(Number(cantidad.value) * 1000)
    const centimos = Math.round(Number(precio.value) * 100)
    const importe = cantidad.disabled ? 0 : Math.round(milesimas * centimos / 1000)
    fila.querySelector('.importe').textContent = cantidad.disabled ? '' : (importe / 100).toFixed(2)
    subtotal += importe
  }
  // La nota de IGV es solo texto. El único recargo son los gastos generales.
  const gastos = Math.round(subtotal * Math.round(Number(porcentaje.value) * 100) / 10000)
  document.querySelector('#subtotal').textContent = soles(subtotal)
  document.querySelector('#gastos').textContent = soles(gastos)
  document.querySelector('#total').textContent = soles(subtotal + gastos)
}

detalle.oninput = calcular
porcentaje.oninput = calcular

// Cada parte del número indica un nivel. Por ejemplo, 1.2.3 tiene tres niveles.
const guardados = JSON.parse(document.querySelector('#itemsGuardados').textContent)
if (guardados.length) {
  for (const datos of guardados) {
    agregarFila(null, datos.item.split('.').length, datos)
  }
  numerar()
} else {
  agregarFila(null)
}
