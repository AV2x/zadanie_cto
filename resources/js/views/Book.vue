<script setup>
import { reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api, auth, today, hm, rub } from '../api'
import ClientLogin from './ClientLogin.vue'
const props = defineProps({ slug: String })
const router = useRouter(), company = ref(null), slots = ref([]), chosen = ref(null), quote = ref(null)
async function pick(s) {
  chosen.value = s
  quote.value = await api(`public/${props.slug}/quote?` + new URLSearchParams({ hall_id: f.hall_id, minutes: f.minutes, starts_at: `${f.date} ${s.time}` }))
}
const f = reactive({ hall_id: null, date: today(), minutes: 60 })
api('public/' + props.slug).then(c => { company.value = c; f.hall_id = c.halls[0]?.id })
async function load() {
  chosen.value = null
  if (f.hall_id) slots.value = await api(`public/${props.slug}/slots?` + new URLSearchParams(f))
}
watch(f, load)
async function confirm() {
  await api(`public/${props.slug}/bookings`, 'POST', { hall_id: f.hall_id, starts_at: `${f.date} ${chosen.value.time}`, minutes: f.minutes })
  window.toast('Бронь создана'); router.push('/my')
}
</script>
<template>
  <template v-if="company">
    <h1>{{ company.name }}</h1>
    <h2>Шаг 1. Зал, день и длительность</h2>
    <div id="filters">
      <select v-model="f.hall_id"><option v-for="h in company.halls" :key="h.id" :value="h.id">{{ h.name }}</option></select>
      <input type="date" v-model="f.date">
      <select v-model="f.minutes"><option v-for="m in [60, 90, 120, 180, 240]" :key="m" :value="m">{{ m / 60 }} ч</option></select>
    </div>
    <h2>Шаг 2. Время</h2>
    <div id="slots"><button v-for="s in slots" :key="s.time" :class="{ primary: chosen?.time === s.time }" @click="pick(s)">{{ s.time }}, {{ s.price / 100 }} ₽</button></div>
    <p v-if="!slots.length">Свободного времени нет, выберите другой день.</p>
    <template v-if="chosen">
      <h2>Шаг 3. Подтверждение</h2>
      <div class="card"><b>{{ f.date }} в {{ chosen.time }}: {{ rub(chosen.price) }}</b>
        <div v-for="p in quote?.parts" :key="p.from">{{ hm(p.from) }}–{{ hm(p.to) }} по {{ rub(p.rate) }}/ч</div></div><br>
      <ClientLogin v-if="!auth.token" />
      <button v-else class="primary" @click="confirm">Забронировать</button>
    </template>
  </template>
</template>
