
import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  {
    path: '/',
    redirect: '/login'
  },
  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/LoginView.vue'),
    meta: { requiereInvitado: true }
  },
  {
    path: '/registro',
    name: 'Registro',
    component: () => import('../views/RegistroView.vue'),
    meta: { requiereInvitado: true }
  },
  {
    path: '/contactos',
    name: 'Contactos',
    component: () => import('../views/ContactosView.vue'),
    meta: { requiereAuth: true }
  },
  {
    path: '/contactos/nuevo',
    name: 'CrearContacto',
    component: () => import('../views/CrearContactoView.vue'),
    meta: { requiereAuth: true }
  },
  {
    path: '/contactos/:id',
    name: 'DetalleContacto',
    component: () => import('../views/DetalleContactoView.vue'),
    meta: { requiereAuth: true }
  },
  {
    path: '/contactos/:id/editar',
    name: 'EditarContacto',
    component: () => import('../views/EditarContactoView.vue'),
    meta: { requiereAuth: true }
  },
  {
    path: '/perfil',
    name: 'Perfil',
    component: () => import('../views/PerfilView.vue'),
    meta: { requiereAuth: true }
  }
]

const router = createRouter({
  history: createWebHashHistory(import.meta.env.BASE_URL),
  routes
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiereAuth && !auth.estaAutenticado) {
    return '/login'
  }

  if (to.meta.requiereInvitado && auth.estaAutenticado) {
    return '/contactos'
  }
})

export default router
