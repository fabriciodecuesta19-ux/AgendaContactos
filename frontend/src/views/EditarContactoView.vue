
<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { obtenerApiUrl } from '../services/api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const nombre = ref('')
const apellido = ref('')
const telefono = ref('')
const email = ref('')
const direccion = ref('')
const notas = ref('')
const foto = ref(null)
const fotoActual = ref('')

const mensaje = ref('')
const cargando = ref(false)
const cargandoDatos = ref(true)

async function cargarContacto() {
  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(
      `${apiUrl}/contactos/detalle.php?id=${route.params.id}`,
      {
        headers: {
          'Authorization': `Bearer ${auth.token}`
        }
      }
    )

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo cargar el contacto.')
    }

    const contacto = resultado.data

    nombre.value = contacto.nombre || ''
    apellido.value = contacto.apellido || ''
    telefono.value = contacto.telefono || ''
    email.value = contacto.email || ''
    direccion.value = contacto.direccion || ''
    notas.value = contacto.notas || ''
    fotoActual.value = contacto.foto || ''

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargandoDatos.value = false
  }
}

function seleccionarFoto(evento) {
  foto.value = evento.target.files[0] || null
}

async function actualizarContacto() {
  mensaje.value = ''
  cargando.value = true

  try {
    const apiUrl = await obtenerApiUrl()
    const datos = new FormData()

    datos.append('id', route.params.id)
    datos.append('nombre', nombre.value)
    datos.append('apellido', apellido.value)
    datos.append('telefono', telefono.value)
    datos.append('email', email.value)
    datos.append('direccion', direccion.value)
    datos.append('notas', notas.value)

    if (foto.value) {
      datos.append('foto', foto.value)
    }

    const respuesta = await fetch(`${apiUrl}/contactos/actualizar.php`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${auth.token}`
      },
      body: datos
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo actualizar el contacto.')
    }

    await router.push(`/contactos/${route.params.id}`)

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}

onMounted(cargarContacto)
</script>

<template>
  <main class="form-container">
    <section class="form-card">
      <h1>Editar contacto</h1>
      <p class="subtitle">Modifica la información del contacto</p>

      <p v-if="cargandoDatos" class="estado">
        Cargando información...
      </p>

      <form v-else @submit.prevent="actualizarContacto">
        <div class="form-group">
          <label for="nombre">Nombre *</label>
          <input
            id="nombre"
            v-model="nombre"
            type="text"
            maxlength="100"
            required
          />
        </div>

        <div class="form-group">
          <label for="apellido">Apellido</label>
          <input
            id="apellido"
            v-model="apellido"
            type="text"
            maxlength="100"
          />
        </div>

        <div class="form-group">
          <label for="telefono">Teléfono *</label>
          <input
            id="telefono"
            v-model="telefono"
            type="tel"
            maxlength="20"
            required
          />
        </div>

        <div class="form-group">
          <label for="email">Correo electrónico</label>
          <input
            id="email"
            v-model="email"
            type="email"
            maxlength="150"
          />
        </div>

        <div class="form-group">
          <label for="direccion">Dirección</label>
          <input
            id="direccion"
            v-model="direccion"
            type="text"
            maxlength="255"
          />
        </div>

        <div class="form-group">
          <label for="notas">Notas</label>
          <textarea
            id="notas"
            v-model="notas"
            rows="3"
          ></textarea>
        </div>

        <div class="form-group">
          <label>Fotografía actual</label>

          <img
            v-if="fotoActual"
            :src="fotoActual"
            alt="Fotografía actual del contacto"
            class="foto-actual"
          />

          <p v-else>No hay fotografía disponible.</p>
        </div>

        <div class="form-group">
          <label for="foto">Cambiar fotografía (opcional)</label>
          <input
            id="foto"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            @change="seleccionarFoto"
          />
        </div>

        <p v-if="mensaje" class="error">
          {{ mensaje }}
        </p>

        <div class="botones">
          <button
            type="button"
            class="cancelar-btn"
            @click="router.push(`/contactos/${route.params.id}`)"
          >
            Cancelar
          </button>

          <button type="submit" class="guardar-btn" :disabled="cargando">
            {{ cargando ? 'Actualizando...' : 'Guardar cambios' }}
          </button>
        </div>
      </form>
    </section>
  </main>
</template>

<style scoped>
.form-container {
  min-height: 100vh;
  background: #f1f5f9;
  display: flex;
  justify-content: center;
  padding: 40px 20px;
}

.form-card {
  width: 100%;
  max-width: 600px;
  background: white;
  padding: 35px;
  border-radius: 14px;
  box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
}

h1 {
  color: #1e293b;
  text-align: center;
}

.subtitle {
  color: #64748b;
  text-align: center;
  margin-bottom: 30px;
}

.form-group {
  margin-bottom: 20px;
}

label {
  display: block;
  margin-bottom: 8px;
  color: #334155;
  font-weight: 600;
}

input,
textarea {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  box-sizing: border-box;
  font-family: inherit;
}

textarea {
  resize: vertical;
}

.foto-actual {
  width: 110px;
  height: 110px;
  border-radius: 50%;
  object-fit: cover;
  display: block;
}

.botones {
  display: flex;
  gap: 12px;
  margin-top: 25px;
}

button {
  flex: 1;
  padding: 13px;
  border: none;
  border-radius: 7px;
  font-weight: bold;
  cursor: pointer;
}

.cancelar-btn {
  background: #e2e8f0;
  color: #334155;
}

.guardar-btn {
  background: #2563eb;
  color: white;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error {
  color: #dc2626;
  text-align: center;
}

.estado {
  text-align: center;
  color: #64748b;
}
</style>
