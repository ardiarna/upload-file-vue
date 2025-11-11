import { createRouter, createWebHistory } from 'vue-router'
import AdminDashboard from './views/AdminDashboard.vue'
import UploadView from './views/UploadView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      component: UploadView,
    },
    {
      path: '/admin',
      component: AdminDashboard,
    },
  ],
})

export default router
