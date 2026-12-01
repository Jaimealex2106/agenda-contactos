// Lee la URL base del API desde ./config.json (carpeta public).
// Así el docente puede cambiar "API_URL" sin recompilar el proyecto.
let apiUrlCache = null

export async function getApiUrl() {
  if (apiUrlCache) return apiUrlCache

  // no-store: evita que el navegador use una versión vieja de config.json
  const response = await fetch('./config.json', { cache: 'no-store' })
  if (!response.ok) {
    throw new Error('No se pudo leer config.json')
  }
  const config = await response.json()
  apiUrlCache = String(config.API_URL || '').replace(/\/+$/, '')
  return apiUrlCache
}
