
<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { obtenerApiUrl } from '../services/api'

const router = useRouter()

const nombreDeUsuario = ref('')
const password = ref('')
const foto = ref(null)
const mensaje = ref('')
const cargando = ref(false)

function seleccionarFoto(evento) {
  foto.value = evento.target.files[0] || null
}

async function registrarUsuario() {
  mensaje.value = ''
  cargando.value = true

  try {
    const apiUrl = await obtenerApiUrl()
    const datos = new FormData()

    datos.append('nombre_de_usuario', nombreDeUsuario.value)
    datos.append('password', password.value)

    if (foto.value) {
      datos.append('foto', foto.value)
    }

    const respuesta = await fetch(`${apiUrl}/auth/registrar.php`, {
      method: 'POST',
      body: datos
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo registrar el usuario.')
    }

    mensaje.value = resultado.message || 'Usuario registrado correctamente.'

    nombreDeUsuario.value = ''
    password.value = ''
    foto.value = null

    setTimeout(() => {
      router.push('/login')
    }, 1500)

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <main class="registro-container">
    <section class="registro-card">
      <h1>Crear cuenta</h1>
      <p class="subtitle">Regístrate en Agenda de Contactos</p>

      <form @submit.prevent="registrarUsuario">
        <div class="form-group">
          <label for="usuario">Nombre de usuario</label>
          <input
            id="usuario"
            v-model="nombreDeUsuario"
            type="text"
            maxlength="100"
            placeholder="Ingresa un nombre de usuario"
            required
          />
        </div>

        <div class="form-group">
          <label for="password">Contraseña</label>
          <input
            id="password"
            v-model="password"
            type="password"
            minlength="8"
            placeholder="Mínimo 8 caracteres"
            required
          />
        </div>

        <div class="form-group">
          <label for="foto">Foto de perfil (opcional)</label>
          <input
            id="foto"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            @change="seleccionarFoto"
          />
        </div>

        <button type="submit" :disabled="cargando">
          {{ cargando ? 'Registrando...' : 'Registrarme' }}
        </button>

        <p v-if="mensaje" class="message">
          {{ mensaje }}
        </p>
      </form>

      <p class="login-text">
        ¿Ya tienes una cuenta?
        <RouterLink to="/login">Inicia sesión</RouterLink>
      </p>
    </section>
  </main>
</template>

<style scoped>
.registro-container {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px;
  background: #f1f5f9;
}

.registro-card {
  width: 100%;
  max-width: 420px;
  padding: 35px;
  background: white;
  border-radius: 14px;
  box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
}

h1 {
  text-align: center;
  color: #1e293b;
  font-size: 26px;
}

.subtitle {
  text-align: center;
  color: #64748b;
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

input {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  box-sizing: border-box;
}

button {
  width: 100%;
  padding: 13px;
  border: none;
  border-radius: 7px;
  background: #2563eb;
  color: white;
  font-weight: bold;
  cursor: pointer;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.message {
  color: #2563eb;
  text-align: center;
}

.login-text {
  text-align: center;
  margin-top: 25px;
  color: #64748b;
}

a {
  color: #2563eb;
  text-decoration: none;
}
</style>
