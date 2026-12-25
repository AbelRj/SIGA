const foto = document.getElementById('foto')
const vistaFoto = document.getElementById('vistaFoto')
const textoFoto = document.getElementById('textoFoto')
// Recordar la foto guardada o el avatar que mostró PHP al abrir el formulario.
const fotoInicial = vistaFoto.src
const textoInicial = textoFoto.textContent

function restaurarFoto() {
  textoFoto.textContent = textoInicial
  if (vistaFoto.src !== fotoInicial) {
    URL.revokeObjectURL(vistaFoto.src)
    vistaFoto.src = fotoInicial
  }
}

// Mostrar la foto elegida antes de guardar.
foto.onchange = function () {
  restaurarFoto()
  const archivo = foto.files[0]
  if (archivo) {
    vistaFoto.src = URL.createObjectURL(archivo)
    // El mismo botón permite elegir otra imagen antes de guardar.
    textoFoto.textContent = 'Cambiar foto'
  }
}

// Cancelar descarta la vista previa y recupera la foto y el texto iniciales.
foto.form.onreset = restaurarFoto
