
<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { obtenerApiUrl } from '../services/api'

const router = useRouter()
const auth = useAuthStore()

const nombreDeUsuario = ref('')
const password = ref('')
const foto = ref(null)
const fotoActual = ref('')
const mensaje = ref('')
const cargando = ref(false)
const cargandoPerfil = ref(true)

async function cargarPerfil() {
  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(`${apiUrl}/auth/perfil.php`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${auth.token}`
      }
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo cargar el perfil.')
    }

    nombreDeUsuario.value = resultado.data.nombre_de_usuario
    fotoActual.value = resultado.data.foto || ''

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargandoPerfil.value = false
  }
}

function seleccionarFoto(evento) {
  foto.value = evento.target.files[0] || null
}

async function actualizarPerfil() {
  mensaje.value = ''
  cargando.value = true

  try {
    const apiUrl = await obtenerApiUrl()
    const datos = new FormData()

    datos.append('nombre_de_usuario', nombreDeUsuario.value)

    if (password.value) {
      datos.append('password', password.value)
    }

    if (foto.value) {
      datos.append('foto', foto.value)
    }

    const respuesta = await fetch(`${apiUrl}/auth/editar.php`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${auth.token}`
      },
      body: datos
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo actualizar el perfil.')
    }

    mensaje.value = resultado.message || 'Perfil actualizado correctamente.'

    password.value = ''
    foto.value = null

    await cargarPerfil()

    auth.usuario = {
      ...auth.usuario,
      nombre_de_usuario: nombreDeUsuario.value,
      foto: fotoActual.value
    }

    localStorage.setItem('usuario', JSON.stringify(auth.usuario))

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}

onMounted(cargarPerfil)
</script>

<template>
  <main class="perfil-container">
    <section class="perfil-card">
      <button class="volver-btn" @click="router.push('/contactos')">
        ← Volver a contactos
      </button>

      <h1>Mi perfil</h1>
      <p class="subtitle">Administra la información de tu cuenta</p>

      <p v-if="cargandoPerfil" class="estado">
        Cargando perfil...
      </p>

      <form v-else @submit.prevent="actualizarPerfil">
        <div class="foto-container">
          <img
            v-if="fotoActual"
            :src="fotoActual"
            alt="Foto de perfil"
            class="foto"
          />

          <div v-else class="foto-placeholder">
            {{ nombreDeUsuario.charAt(0).toUpperCase() }}
          </div>
        </div>

        <div class="form-group">
          <label for="usuario">Nombre de usuario *</label>
          <input
            id="usuario"
            v-model="nombreDeUsuario"
            type="text"
            maxlength="100"
            required
          />
        </div>

        <div class="form-group">
          <label for="password">Nueva contraseña (opcional)</label>
          <input
            id="password"
            v-model="password"
            type="password"
            minlength="8"
            placeholder="Deja vacío para conservar la actual"
          />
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

        <p v-if="mensaje" class="mensaje">
          {{ mensaje }}
        </p>

        <button type="submit" class="guardar-btn" :disabled="cargando">
          {{ cargando ? 'Guardando...' : 'Guardar cambios' }}
        </button>
      </form>
    </section>
  </main>
</template>

<style scoped>
.perfil-container {
  min-height: 100vh;
  background: #f1f5f9;
  display: flex;
  justify-content: center;
  padding: 40px 20px;
}

.perfil-card {
  width: 100%;
  max-width: 500px;
  background: white;
  padding: 35px;
  border-radius: 14px;
  box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
}

h1 {
  color: #1e293b;
  text-align: center;
  margin-top: 25px;
}

.subtitle {
  color: #64748b;
  text-align: center;
  margin-bottom: 30px;
}

.volver-btn {
  background: #e2e8f0;
  color: #334155;
  border: none;
  padding: 10px 15px;
  border-radius: 7px;
  cursor: pointer;
}

.foto-container {
  display: flex;
  justify-content: center;
  margin-bottom: 25px;
}

.foto,
.foto-placeholder {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  object-fit: cover;
}

.foto-placeholder {
  display: flex;
  justify-content: center;
  align-items: center;
  background: #dbeafe;
  color: #1d4ed8;
  font-size: 40px;
  font-weight: bold;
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

input {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  box-sizing: border-box;
}

.guardar-btn {
  width: 100%;
  padding: 13px;
  background: #2563eb;
  color: white;
  border: none;
  border-radius: 7px;
  font-weight: bold;
  cursor: pointer;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.mensaje {
  text-align: center;
  color: #2563eb;
}

.estado {
  text-align: center;
  color: #64748b;
}
</style>
