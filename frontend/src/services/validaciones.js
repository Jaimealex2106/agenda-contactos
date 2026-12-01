// Reglas de validación del Front-End (las mismas que aplica el Back-End).

export const TIPOS_IMAGEN = ['image/jpeg', 'image/png', 'image/webp']
export const EXT_IMAGEN = ['jpg', 'jpeg', 'png', 'webp']
export const TAMANO_MAX_IMAGEN = 2 * 1024 * 1024 // 2 MB

export const reglas = {
  usuario: (v) =>
    /^[A-Za-z0-9_.]{3,50}$/.test(v || '') ||
    'El usuario debe tener de 3 a 50 caracteres (letras, números, punto o guion bajo).',
  password: (v) => (v || '').length >= 6 || 'La contraseña debe tener al menos 6 caracteres.',
  requerido: (nombre) => (v) => (v || '').toString().trim() !== '' || `${nombre} es obligatorio.`,
  telefono: (v) =>
    /^[0-9+\-\s()]{7,20}$/.test((v || '').trim()) ||
    'El teléfono debe tener entre 7 y 20 dígitos (se permiten +, -, espacios y paréntesis).',
  email: (v) =>
    !v || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'El correo electrónico no es válido.',
  max: (n, nombre) => (v) => (v || '').length <= n || `${nombre} no debe exceder ${n} caracteres.`
}

/** Valida una imagen: formato JPG/PNG/WEBP y tamaño máximo 2 MB. */
export function validarImagen(archivo) {
  if (!archivo) return true
  const ext = archivo.name.split('.').pop().toLowerCase()
  if (!TIPOS_IMAGEN.includes(archivo.type) || !EXT_IMAGEN.includes(ext)) {
    return 'Formato no permitido. Usa JPG, PNG o WEBP.'
  }
  if (archivo.size > TAMANO_MAX_IMAGEN) {
    return 'La imagen no debe superar los 2 MB.'
  }
  return true
}

/**
 * Aplica un conjunto de reglas a un objeto de datos.
 * esquema = { campo: [regla1, regla2] }  ->  devuelve { campo: 'mensaje' }
 */
export function validar(datos, esquema) {
  const errores = {}
  for (const [campo, listaReglas] of Object.entries(esquema)) {
    for (const regla of listaReglas) {
      const r = regla(datos[campo])
      if (r !== true) {
        errores[campo] = r
        break
      }
    }
  }
  return errores
}

/** Convierte entidades HTML (&amp;, &lt;...) devueltas por el API en texto normal. */
export function decodificar(texto) {
  if (!texto || typeof texto !== 'string' || !texto.includes('&')) return texto || ''
  const el = document.createElement('textarea')
  el.innerHTML = texto
  return el.value
}
