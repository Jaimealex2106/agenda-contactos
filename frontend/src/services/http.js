import { getApiUrl } from '@/config/api'

/**
 * Cliente HTTP centralizado (fetch).
 * - Antepone la URL leída de config.json.
 * - Agrega "Authorization: Bearer TOKEN" cuando se indica un token.
 * - Envía JSON o FormData (sin fijar Content-Type en FormData para que
 *   el navegador genere el boundary).
 * - Siempre devuelve el JSON del API: { success, message, ... }.
 */
export async function peticion(ruta, { method = 'GET', body = null, token = null } = {}) {
  const headers = {}
  let cuerpo = null

  if (token) headers.Authorization = `Bearer ${token}`

  if (body instanceof FormData) {
    cuerpo = body
  } else if (body !== null) {
    headers['Content-Type'] = 'application/json'
    cuerpo = JSON.stringify(body)
  }

  let respuesta
  try {
    const API_URL = await getApiUrl()
    respuesta = await fetch(`${API_URL}${ruta}`, { method, headers, body: cuerpo })
  } catch (e) {
    return { success: false, message: 'No se pudo conectar con el servidor. Revisa tu conexión o la URL del API.', status: 0 }
  }

  let datos
  try {
    datos = await respuesta.json()
  } catch (e) {
    datos = { success: false, message: `Respuesta inválida del servidor (código ${respuesta.status}).` }
  }

  if (typeof datos !== 'object' || datos === null) {
    datos = { success: false, message: 'Respuesta inválida del servidor.' }
  }
  datos.status = respuesta.status
  return datos
}
