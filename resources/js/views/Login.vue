<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, auth } from '../api'
const router = useRouter(), register = ref(!!useRoute().query.register)
const form = reactive({ phone: '', code: '', business: '' })
async function submit() {
  auth.key = (await api('auth', 'POST', { ...form, business: register.value ? form.business : null })).key
  router.push(register.value ? '/admin/halls' : '/admin')
}
</script>
<template>
  <div class="card auth">
    <div class="tabs">
      <button :class="{ on: !register }" @click="register = false">Вход</button>
      <button :class="{ on: register }" @click="register = true">Регистрация</button>
    </div>
    <h1>{{ register ? 'Новый бизнес' : 'С возвращением' }}</h1>
    <form @submit.prevent="submit">
      <input v-if="register" v-model="form.business" placeholder="Название бизнеса" required>
      <input v-model="form.phone" placeholder="Телефон, +79990000000" required>
      <input v-model="form.code" placeholder="Код из SMS" required>
      <button>{{ register ? 'Зарегистрироваться' : 'Войти' }}</button>
    </form>
    <p><small>Демо: +79990000000, тестовый код 0000.</small></p>
  </div>
</template>
