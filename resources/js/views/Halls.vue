<script setup>
import { ref } from 'vue'
import { api, hm, today, rub } from '../api'
const names = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс']
const halls = ref([]), form = ref(null)
const load = async () => halls.value = (await api('calendar?date=' + today())).halls
load()
const days = h => h.weekdays.replace(/[{}]/g, '').split(',').map(Number)
const toMin = (t, end) => t.split(':').reduce((h, m) => h * 60 + +m, 0) || (end ? 1440 : 0)
const row = (t = {}) => ({ weekday: t.weekday ?? null, from: hm(t.from_min ?? 540), to: hm((t.to_min ?? 1380) % 1440), hours: (t.min_minutes ?? 0) / 60, price: (t.price_per_hour ?? 100000) / 100 })
async function edit(h) {
  const tariffs = h ? await api(`halls/${h.id}/tariffs`) : [{}]
  form.value = { id: h?.id, name: h?.name ?? '', weekdays: h ? days(h) : [1, 2, 3, 4, 5, 6, 7], open: hm(h?.open_min ?? 540), close: hm((h?.close_min ?? 1380) % 1440), tariffs: tariffs.map(t => row(t)) }
  window.scrollTo(0, 0)
}
async function save() {
  const f = form.value
  await api('halls' + (f.id ? '/' + f.id : ''), f.id ? 'PUT' : 'POST', { name: f.name, weekdays: f.weekdays, open_min: toMin(f.open), close_min: toMin(f.close, true),
    tariffs: f.tariffs.map(t => ({ weekday: t.weekday, from_min: toMin(t.from), to_min: toMin(t.to, true), min_minutes: Math.round(t.hours * 60), price_per_hour: Math.round(t.price * 100) })) })
  form.value = null; window.toast('Зал сохранён'); load()
}
</script>
<template>
  <header><h1>Залы и тарифы</h1><button class="primary" @click="edit()">+ Добавить зал</button></header>
  <form v-if="form" class="card stack" @submit.prevent="save">
    <h2>{{ form.id ? 'Редактирование зала' : 'Новый зал' }}</h2>
    <label>Название <input v-model="form.name" required></label>
    <div>Рабочие дни<div class="days"><label v-for="(n, i) in names" :key="n"><input type="checkbox" :value="i + 1" v-model="form.weekdays"><span>{{ n }}</span></label></div></div>
    <div class="line"><label>Открыт с <input type="time" step="1800" v-model="form.open"></label><label>до <input type="time" step="1800" v-model="form.close"></label></div>
    <h3>Тарифы</h3>
    <p>Цена зависит от дня, времени суток и длительности. Тариф на конкретный день важнее тарифа «Все дни», тариф «от N часов» важнее обычного.</p>
    <div class="line" v-for="(t, i) in form.tariffs" :key="i">
      <label>День <select v-model="t.weekday"><option :value="null">Все дни</option><option v-for="(n, d) in names" :key="n" :value="d + 1">{{ n }}</option></select></label>
      <label>С <input type="time" step="1800" v-model="t.from"></label><label>До <input type="time" step="1800" v-model="t.to"></label>
      <label>От часов <input type="number" min="0" step="0.5" v-model.number="t.hours"></label>
      <label>₽ за час <input type="number" min="0" v-model.number="t.price"></label>
      <button type="button" @click="form.tariffs.splice(i, 1)">Убрать</button>
    </div>
    <div class="line"><button type="button" @click="form.tariffs.push(row())">+ Тариф</button><button class="primary">Сохранить зал</button><button type="button" @click="form = null">Отмена</button></div>
  </form>
  <p v-if="!halls.length && !form">Залов пока нет. Добавьте первый, и он появится в календаре и на странице клиентов.</p>
  <div class="cards">
    <div class="card" v-for="h in halls" :key="h.id">
      <h3>{{ h.name }}</h3>
      <div class="chips"><span v-for="(n, i) in names" :key="n" :class="{ on: days(h).includes(i + 1) }">{{ n }}</span></div>
      <p>{{ hm(h.open_min) }}–{{ hm(h.close_min) }}</p><button @click="edit(h)">Настроить</button>
    </div>
  </div>
</template>
