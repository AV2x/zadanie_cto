import { createApp } from 'vue'
import { createRouter, createWebHashHistory } from 'vue-router'
import App from './App.vue'
import Home from './views/Home.vue'
import Login from './views/Login.vue'
import Calendar from './views/Calendar.vue'
import Book from './views/Book.vue'
import Cabinet from './views/Cabinet.vue'
import Halls from './views/Halls.vue'
import Business from './views/Business.vue'
import Integrations from './views/Integrations.vue'
import { auth } from './api'

const router = createRouter({ history: createWebHashHistory(), routes: [
  { path: '/', component: Home },
  { path: '/login', component: Login },
  { path: '/admin', component: Calendar, meta: { admin: true } },
  { path: '/admin/integrations', component: Integrations, meta: { admin: true } },
  { path: '/admin/halls', component: Halls, meta: { admin: true } },
  { path: '/admin/business', component: Business, meta: { admin: true } },
  { path: '/b/:slug', component: Book, props: true },
  { path: '/my', component: Cabinet },
] })
router.beforeEach(to => to.meta.admin && !auth.key ? '/login' : true)
createApp(App).use(router).mount('#app')
