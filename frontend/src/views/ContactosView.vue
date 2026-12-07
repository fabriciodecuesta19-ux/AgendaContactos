
<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { obtenerApiUrl } from '../services/api'

const router = useRouter()
const auth = useAuthStore()

const contactos = ref([])
const mensaje = ref('')
const cargando = ref(true)

async function cargarContactos() {
  mensaje.value = ''

  try {
    const apiUrl = await obtenerApiUrl()

    const respuesta = await fetch(`${apiUrl}/contactos/listar.php`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${auth.token}`
      }
    })

    const resultado = await respuesta.json()

    if (!respuesta.ok || !resultado.success) {
      throw new Error(resultado.message || 'No se pudieron cargar los contactos.')
    }

    contactos.value = resultado.data

  } catch (error) {
    mensaje.value = error.message
  } finally {
    cargando.value = false
  }
}

async function cerrarSesion() {
  try {
    const apiUrl = await obtenerApiUrl()

    await fetch(`${apiUrl}/auth/logout.php`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${auth.token}`
      }
    })
  } catch (error) {
    console.error('Error al cerrar sesión:', error)
  } finally {
    auth.cerrarSesion()
    router.push('/login')
  }
}

onMounted(cargarContactos)
</script>

<template>
  <main class="contactos-container">
    <header class="encabezado">
      <div>
        <h1>Agenda de Contactos</h1>
        <p>
          Bienvenido, {{ auth.usuario?.nombre_de_usuario }}
        </p>
      </div>

      <div class="acciones">
        <button class="perfil-btn" @click="router.push('/perfil')">
          Mi perfil
        </button>

        <button class="cerrar-btn" @click="cerrarSesion">
          Cerrar sesión
        </button>
      </div>
    </header>

    <section class="contenido">
      <div class="titulo-seccion">
        <div>
          <h2>Mis contactos</h2>
          <p>Administra tu lista de contactos personales.</p>
        </div>

        <button class="nuevo-btn" @click="router.push('/contactos/nuevo')">
          + Nuevo contacto
        </button>
      </div>

      <p v-if="cargando" class="estado">
        Cargando contactos...
      </p>

      <p v-else-if="mensaje" class="error">
        {{ mensaje }}
      </p>

      <div v-else-if="contactos.length === 0" class="vacio">
        <h3>Aún no tienes contactos</h3>
        <p>Agrega tu primer contacto para comenzar.</p>
      </div>

      <div v-else class="contactos-grid">
        <article
          v-for="contacto in contactos"
          :key="contacto.id"
          class="contacto-card"
        >
          <img
            v-if="contacto.foto"
            :src="contacto.foto"
            :alt="`Foto de ${contacto.nombre}`"
          />

          <div v-else class="foto-placeholder">
            {{ contacto.nombre.charAt(0).toUpperCase() }}
          </div>

          <h3>{{ contacto.nombre }} {{ contacto.apellido }}</h3>
          <p>{{ contacto.telefono }}</p>
          <p>{{ contacto.email }}</p>

          <button @click="router.push(`/contactos/${contacto.id}`)">
            Ver detalles
          </button>
        </article>
      </div>
    </section>
  </main>
</template>

<style scoped>
.contactos-container {
  min-height: 100vh;
  background: #f1f5f9;
}

.encabezado {
  background: white;
  padding: 22px 6%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

h1 {
  color: #1e293b;
  margin: 0;
}

.encabezado p {
  color: #64748b;
  margin-bottom: 0;
}

.acciones {
  display: flex;
  gap: 10px;
}

button {
  padding: 11px 16px;
  border: none;
  border-radius: 7px;
  cursor: pointer;
  font-weight: 600;
}

.perfil-btn {
  background: #e2e8f0;
  color: #334155;
}

.cerrar-btn {
  background: #fee2e2;
  color: #b91c1c;
}

.contenido {
  max-width: 1100px;
  margin: auto;
  padding: 40px 20px;
}

.titulo-seccion {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.titulo-seccion h2 {
  color: #1e293b;
  margin-bottom: 5px;
}

.titulo-seccion p {
  color: #64748b;
  margin-top: 0;
}

.nuevo-btn {
  background: #2563eb;
  color: white;
}

.contactos-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 20px;
}

.contacto-card {
  background: white;
  padding: 22px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
}

.contacto-card img,
.foto-placeholder {
  width: 90px;
  height: 90px;
  border-radius: 50%;
  object-fit: cover;
  margin: auto;
}

.foto-placeholder {
  display: flex;
  justify-content: center;
  align-items: center;
  background: #dbeafe;
  color: #1d4ed8;
  font-size: 32px;
  font-weight: bold;
}

.contacto-card h3 {
  color: #1e293b;
}

.contacto-card p {
  color: #64748b;
}

.contacto-card button {
  background: #2563eb;
  color: white;
  margin-top: 10px;
}

.estado,
.error,
.vacio {
  text-align: center;
  padding: 35px;
  color: #64748b;
}

.error {
  color: #dc2626;
}

.vacio {
  background: white;
  border-radius: 12px;
}

@media (max-width: 600px) {
  .encabezado,
  .titulo-seccion {
    flex-direction: column;
    align-items: flex-start;
    gap: 18px;
  }

  .acciones {
    width: 100%;
  }
}
</style>
