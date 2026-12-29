<script setup>
import { ref, watch } from 'vue'
import { api, auth } from '../api'
import ClientLogin from './ClientLogin.vue'
const list = ref([])
const load = async () => { if (auth.token) list.value = await api('my/bookings') }
watch(() => auth.token, load, { immediate: true })
async function cancel(b) {
  if (await window.ask('Отменить бронь?', 'Отменить бронь')) { await api('my/bookings/' + b.id, 'DELETE'); load() }
}
</script>
<template>
  <h1>Мои брони</h1>
  <ClientLogin v-if="!auth.token" />
  <template v-else>
    <p v-if="!list.length">Броней пока нет. <RouterLink to="/b/demo">Выбрать время</RouterLink></p>
    <ul><li v-for="b in list" :key="b.id">{{ b.company }}, {{ b.hall }}, {{ b.at }}, {{ b.price / 100 }} ₽ <span v-if="b.status === 'cancelled'">(отменена)</span> <button v-if="b.can_cancel" @click="cancel(b)">Отменить</button></li></ul>
    <button @click="auth.token = ''">Сменить телефон</button>
  </template>
</template>
