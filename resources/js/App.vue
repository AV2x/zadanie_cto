<script setup>
import { ref, watch } from 'vue'
import { api, auth } from './api'
const slug = ref('')
watch(() => auth.key, async key => slug.value = key ? (await api('me')).slug : '', { immediate: true })
</script>
<template>
  <div v-if="$route.meta.admin && auth.key" class="shell">
    <aside class="side">
      <span class="logo">Залы</span>
      <RouterLink to="/admin">Календарь</RouterLink>
      <RouterLink to="/admin/halls">Залы и тарифы</RouterLink>
      <RouterLink to="/admin/business">Мой бизнес</RouterLink>
      <RouterLink to="/admin/integrations">Интеграции (amoCRM)</RouterLink>
      <RouterLink v-if="slug" :to="'/b/' + slug">Страница для клиентов</RouterLink>
      <RouterLink to="/my">Кабинет клиента</RouterLink>
      <RouterLink to="/">О сервисе</RouterLink>
      <button @click="auth.key = ''; $router.push('/')">Выйти</button>
    </aside>
    <main class="main"><RouterView :key="$route.path" /></main>
  </div>
  <template v-else>
    <nav class="top">
      <RouterLink to="/" class="logo">Залы</RouterLink>
      <RouterLink to="/b/demo">Забронировать</RouterLink>
      <RouterLink to="/my">Вход для клиента</RouterLink>
      <RouterLink :to="auth.key ? '/admin' : '/login'" class="btn primary">{{ auth.key ? 'Кабинет' : 'Войти' }}</RouterLink>
    </nav>
    <main class="wrap" :class="{ narrow: $route.path !== '/' }"><RouterView :key="$route.path" /></main>
  </template>
</template>
