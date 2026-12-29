<script setup>
import { computed, ref, watch } from 'vue'
import { api, hm, today, rub } from '../api'
const date = ref(today()), data = ref({ halls: [], bookings: [] }), find = ref(''), form = ref(null), quote = ref(null)
const load = async () => data.value = await api('calendar?date=' + date.value)
watch(date, load, { immediate: true })
const halls = computed(() => data.value.halls.filter(h => h.name.toLowerCase().includes(find.value.toLowerCase())))
const times = computed(() => {
  const from = Math.min(1440, ...halls.value.map(h => h.open_min)), to = Math.max(0, ...halls.value.map(h => h.close_min))
  return Array.from({ length: Math.max(0, (to - from) / 30) }, (_, i) => from + i * 30)
})
const weekday = computed(() => new Date(date.value).getUTCDay() || 7)
const open = (h, m) => h.weekdays.replace(/[{}]/g, '').split(',').includes(String(weekday.value)) && m >= h.open_min && m < h.close_min
const at = (h, m) => data.value.bookings.find(b => b.hall_id === h.id && b.from_min <= m && m < b.to_min)
const shift = n => { const d = new Date(date.value); d.setUTCDate(d.getUTCDate() + n); date.value = d.toISOString().slice(0, 10) }
function show(h, m, b) {
  form.value = { id: b?.id, hall_id: h.id, date: date.value, time: hm(b ? b.from_min : m), minutes: b ? b.to_min - b.from_min : 60, phone: b?.phone ?? '+7' }
}
watch(form, async f => {
  quote.value = null
  if (f) quote.value = await api('quote?' + new URLSearchParams({ hall_id: f.hall_id, minutes: f.minutes, starts_at: `${f.date} ${f.time}` }))
}, { deep: true })
async function save() {
  const f = form.value
  await api('bookings' + (f.id ? '/' + f.id : ''), f.id ? 'PUT' : 'POST', { hall_id: f.hall_id, starts_at: `${f.date} ${f.time}`, minutes: f.minutes, phone: f.phone })
  form.value = null; window.toast(f.id ? 'Бронь перенесена' : 'Бронь создана'); load()
}
async function cancel() {
  const id = form.value.id; form.value = null
  if (await window.ask('Отменить эту бронь? Время освободится.', 'Отменить бронь')) { await api('bookings/' + id, 'DELETE'); load() }
}
</script>
<template>
  <header><h1>Календарь всех залов</h1><button class="primary" v-if="halls.length" @click="show(halls[0], halls[0].open_min)">+ Новая бронь</button></header>
  <header>
    <button @click="shift(-1)">←</button><input type="date" v-model="date"><button @click="shift(1)">→</button><button @click="date = today()">Сегодня</button>
    <input v-model="find" placeholder="Найти зал">
    <div class="legend"><span class="free">Свободно</span><span class="new">Новая бронь</span><span class="busy">Подтверждена</span><span class="off">Не работает</span></div>
  </header>
  <p v-if="!data.halls.length">Залов пока нет. <RouterLink to="/admin/halls">Добавить зал</RouterLink></p>
  <div id="grid" v-else><table>
    <thead><tr><th>Время</th><th v-for="h in halls" :key="h.id">{{ h.name }}</th></tr></thead>
    <tbody><tr v-for="m in times" :key="m"><th>{{ hm(m) }}</th>
      <template v-for="h in halls" :key="h.id">
        <td v-if="at(h, m)?.from_min === m" :rowspan="(at(h, m).to_min - m) / 30" :class="at(h, m).status === 'new' ? 'new' : 'busy'" @click="show(h, m, at(h, m))">
          <b>{{ hm(m) }}–{{ hm(at(h, m).to_min) }}</b><br>{{ at(h, m).phone }}<br>{{ rub(at(h, m).price) }}</td>
        <td v-else-if="!at(h, m)" :class="open(h, m) ? 'free' : 'off'" @click="open(h, m) && show(h, m)">{{ open(h, m) ? '+' : '' }}</td>
      </template>
    </tr></tbody>
  </table></div>
  <dialog open v-if="form" class="modal"><form @submit.prevent="save">
    <h2>{{ form.id ? 'Перенос брони' : 'Новая бронь' }}</h2>
    <label>Зал <select v-model="form.hall_id"><option v-for="h in data.halls" :key="h.id" :value="h.id">{{ h.name }}</option></select></label>
    <label>Дата <input type="date" v-model="form.date"></label>
    <label>Начало <input type="time" step="1800" v-model="form.time"></label>
    <label>Длительность <select v-model="form.minutes"><option v-for="n in 16" :key="n" :value="n * 30">{{ n / 2 }} ч</option></select></label>
    <label>Телефон клиента <input v-model="form.phone" :disabled="!!form.id" required></label>
    <div class="card" v-if="quote"><b>Стоимость: {{ rub(quote.price) }}</b><div v-for="p in quote.parts" :key="p.from">{{ hm(p.from) }}–{{ hm(p.to) }} по {{ rub(p.rate) }}/ч</div></div><br>
    <button>Сохранить</button> <button type="button" v-if="form.id" @click="cancel">Отменить бронь</button> <button type="button" @click="form = null">Закрыть</button>
  </form></dialog>
</template>
