
import { defineStore } from 'pinia'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('token') || null,
    usuario: JSON.parse(localStorage.getItem('usuario')) || null
  }),

  getters: {
    estaAutenticado: (state) => !!state.token
  },

  actions: {
    guardarSesion(datos) {
      this.token = datos.token

      this.usuario = {
        id: datos.id,
        nombre_de_usuario: datos.nombre_de_usuario,
        foto: datos.foto
      }

      localStorage.setItem('token', datos.token)
      localStorage.setItem('usuario', JSON.stringify(this.usuario))
    },

    cerrarSesion() {
      this.token = null
      this.usuario = null

      localStorage.removeItem('token')
      localStorage.removeItem('usuario')
    }
  }
})
