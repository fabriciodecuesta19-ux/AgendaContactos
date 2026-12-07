
let apiBaseUrl = null

export async function obtenerApiUrl() {
  if (apiBaseUrl) {
    return apiBaseUrl
  }

  try {
    const respuesta = await fetch(
      `${import.meta.env.BASE_URL}config.json`
    )

    if (!respuesta.ok) {
      throw new Error('No se pudo cargar config.json')
    }

    const configuracion = await respuesta.json()

    if (!configuracion.apiBaseUrl) {
      throw new Error('No se encontró apiBaseUrl en config.json')
    }

    apiBaseUrl = configuracion.apiBaseUrl.replace(/\/+$/, '')

    return apiBaseUrl

  } catch (error) {
    console.error('Error al obtener la configuración de la API:', error)
    throw error
  }
}
