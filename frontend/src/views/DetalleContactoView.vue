
<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { obtenerApiUrl } from '../services/api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const contacto = ref(null)
const mensaje = ref('')
const cargando = ref(true)
const eliminando = ref(false)

async function cargarContacto() {
  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(
      `${apiUrl}/contactos/detalle.php?id=${route.params.id}`,
      {
        method: 'GET',
        headers: {
          'Authorization': `Bearer ${auth.token}`
        }
      }
    )

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo cargar el contacto.')
    }

    contacto.value = resultado.data

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}

async function eliminarContacto() {
  const confirmar = window.confirm(
    `¿Estás seguro de eliminar a ${contacto.value.nombre}? Esta acción no se puede deshacer.`
  )

  if (!confirmar) return

  eliminando.value = true
  mensaje.value = ''

  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(`${apiUrl}/contactos/eliminar.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${auth.token}`
      },
      body: JSON.stringify({
        id: contacto.value.id
      })
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo eliminar el contacto.')
    }

    alert('Contacto eliminado correctamente.')
    await router.push('/contactos')

  } catch (error) {
    mensaje.value = error.message
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarContacto)
</script>

<template>
  <main class="detalle-container">
    <section class="detalle-card">
      <button class="volver-btn" @click="router.push('/contactos')">
        ← Volver a contactos
      </button>

      <p v-if="cargando" class="estado">
        Cargando información...
      </p>

      <p v-else-if="mensaje" class="error">
        {{ mensaje }}
      </p>

      <div v-else-if="contacto" class="contenido">
        <img
          v-if="contacto.foto"
          :src="contacto.foto"
          :alt="`Foto de ${contacto.nombre}`"
          class="foto"
        />

        <h1>{{ contacto.nombre }} {{ contacto.apellido }}</h1>

        <div class="datos">
          <div>
            <strong>Teléfono</strong>
            <p>{{ contacto.telefono }}</p>
          </div>

          <div>
            <strong>Correo electrónico</strong>
            <p>{{ contacto.email || 'No registrado' }}</p>
          </div>

          <div>
            <strong>Dirección</strong>
            <p>{{ contacto.direccion || 'No registrada' }}</p>
          </div>

          <div>
            <strong>Notas</strong>
            <p>{{ contacto.notas || 'Sin notas' }}</p>
          </div>
        </div>

        <button
          class="editar-btn"
          @click="router.push(`/contactos/${contacto.id}/editar`)"
        >
          Editar contacto
        </button>

        <button
          class="eliminar-btn"
          :disabled="eliminando"
          @click="eliminarContacto"
        >
          {{ eliminando ? 'Eliminando...' : 'Eliminar contacto' }}
        </button>
      </div>
    </section>
  </main>
</template>

<style scoped>
.detalle-container {
  min-height: 100vh;
  background: #f1f5f9;
  padding: 40px 20px;
}

.detalle-card {
  max-width: 650px;
  margin: auto;
  background: white;
  padding: 35px;
  border-radius: 14px;
  box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
}

.volver-btn {
  background: #e2e8f0;
  color: #334155;
  border: none;
  padding: 10px 15px;
  border-radius: 7px;
  cursor: pointer;
}

.contenido {
  text-align: center;
  padding-top: 25px;
}

.foto {
  width: 130px;
  height: 130px;
  border-radius: 50%;
  object-fit: cover;
}

h1 {
  color: #1e293b;
  margin: 20px 0 30px;
}

.datos {
  text-align: left;
}

.datos div {
  padding: 12px 0;
  border-bottom: 1px solid #e2e8f0;
}

.datos strong {
  color: #334155;
}

.datos p {
  color: #64748b;
  margin-bottom: 0;
  overflow-wrap: anywhere;
}

.editar-btn,
.eliminar-btn {
  width: 100%;
  margin-top: 15px;
  padding: 13px;
  color: white;
  border: none;
  border-radius: 7px;
  font-weight: bold;
  cursor: pointer;
}

.editar-btn {
  background: #2563eb;
}

.eliminar-btn {
  background: #dc2626;
}

.eliminar-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.estado,
.error {
  text-align: center;
  padding: 30px 0;
}

.error {
  color: #dc2626;
}
</style>
