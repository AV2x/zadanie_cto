<script setup>
import { onUnmounted, ref } from 'vue'
import { api, auth } from '../api'
const bookings = ref([]), log = ref({ out: [], in: [] }), id = ref(null)
let last
async function load() {
  bookings.value = await api('bookings')
  log.value = await api('integrations/log')
}
load()
const timer = setInterval(load, 4000)
onUnmounted(() => clearInterval(timer))
async function send(status, bad) {
  if (status) {
    if (!id.value) return window.toast('Выберите бронь')
    last = { event_id: 'crm-' + Date.now(), booking_id: id.value, status, occurred_at: new Date().toISOString() }
  }
  if (!last) return window.toast('Сначала подтвердите или отмените бронь')
  const sign = await api('mock-crm/sign', 'POST', last)
  const r = await fetch('/api/webhooks/' + sign.business, { method: 'POST', body: JSON.stringify(last), headers: {
    'Content-Type': 'application/json', Accept: 'application/json', 'X-Signature': bad ? 'bad' : sign.signature } })
  const json = await r.json()
  const names = { queued: 'принято, в очереди', applied: 'статус обновлён', duplicate: 'повтор отклонён', ignored: 'событие пропущено: бронь отменена или событие устарело' }
  window.toast(r.status === 401 ? 'Неверная подпись: запрос отклонён, так и должно быть' : names[json.result] || json.message)
  load()
}
</script>
<template>
  <h1>Фейковая amoCRM</h1>
  <p>Здесь видно оба направления обмена. 1) Создайте, перенесите или отмените бронь в календаре: событие уйдёт во внешнюю систему. 2) Выберите бронь и ответьте от имени CRM. 3) Нажмите «Повторить событие»: повтор будет отклонён.</p>
  <header>
    <select v-model="id"><option :value="null">Выберите бронь</option>
      <option v-for="b in bookings" :key="b.id" :value="b.id">№{{ b.id }}, {{ b.phone }}, {{ new Date(b.starts_at).toLocaleString('ru') }}, {{ b.status }}</option></select>
    <button class="primary" @click="send('confirmed')">Подтвердить</button>
    <button @click="send('cancelled')">Отменить</button>
    <button @click="send()">Повторить событие</button>
    <button @click="send(null, true)">Неверная подпись</button>
  </header>
  <p v-if="!bookings.length">Броней пока нет: создайте первую в расписании.</p>
  <div class="cards">
    <div><h2>Исходящие: сервис → CRM</h2><ul><li v-for="e in log.out" :key="e.id">{{ { 'booking.created': 'Создана', 'booking.updated': 'Изменена', 'booking.cancelled': 'Отменена' }[e.type] }} бронь №{{ e.booking_id }}: {{ e.sent_at ? 'доставлено' : 'в очереди' }}</li></ul></div>
    <div><h2>Входящие: CRM → сервис</h2><ul><li v-for="e in log.in" :key="e.event_id">Бронь №{{ e.booking_id }} → {{ e.status === 'confirmed' ? 'подтвердить' : 'отменить' }}: {{ !e.result ? 'в очереди' : e.result === 'applied' ? 'применено' : 'пропущено' }}<span v-if="e.repeats">, отклонено повторов: {{ e.repeats }}</span></li></ul></div>
  </div>
</template>
