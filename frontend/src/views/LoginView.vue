
<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { obtenerApiUrl } from '../services/api'

const router = useRouter()
const auth = useAuthStore()

const nombreDeUsuario = ref('')
const password = ref('')
const mensaje = ref('')
const cargando = ref(false)

async function iniciarSesion() {
  mensaje.value = ''
  cargando.value = true

  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(`${apiUrl}/auth/login.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        nombre_de_usuario: nombreDeUsuario.value,
        password: password.value
      })
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudo iniciar sesión.')
    }

    auth.guardarSesion(resultado.data)

    await router.push('/contactos')

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <main class="login-container">
    <section class="login-card">
      <h1>Agenda de Contactos</h1>
      <p class="subtitle">Inicia sesión en tu cuenta</p>

      <form @submit.prevent="iniciarSesion">
        <div class="form-group">
          <label for="usuario">Nombre de usuario</label>
          <input
            id="usuario"
            v-model="nombreDeUsuario"
            type="text"
            placeholder="Ingresa tu usuario"
            required
          />
        </div>

        <div class="form-group">
          <label for="password">Contraseña</label>
          <input
            id="password"
            v-model="password"
            type="password"
            placeholder="Ingresa tu contraseña"
            required
          />
        </div>

        <button type="submit" :disabled="cargando">
          {{ cargando ? 'Iniciando sesión...' : 'Iniciar sesión' }}
        </button>

        <p v-if="mensaje" class="message">
          {{ mensaje }}
        </p>
      </form>

      <p class="register-text">
        ¿No tienes una cuenta?
        <RouterLink to="/registro">Regístrate</RouterLink>
      </p>
    </section>
  </main>
</template>

<style scoped>
.login-container {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px;
  background: #f1f5f9;
}

.login-card {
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
  color: #dc2626;
  text-align: center;
  margin-top: 15px;
}

.register-text {
  text-align: center;
  margin-top: 25px;
  color: #64748b;
}

a {
  color: #2563eb;
  text-decoration: none;
}
</style>
