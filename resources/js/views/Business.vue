<script setup>
import { computed, ref } from 'vue'
import { api } from '../api'
const b = ref(null)
api('business').then(r => b.value = r)
const link = computed(() => `${location.origin}/#/b/${b.value.slug}`)
const zones = ['Europe/Kaliningrad', 'Europe/Moscow', 'Europe/Samara', 'Asia/Yekaterinburg', 'Asia/Omsk', 'Asia/Krasnoyarsk', 'Asia/Irkutsk', 'Asia/Vladivostok']
async function save() { b.value = await api('business', 'PUT', b.value); window.toast('Сохранено') }
async function copy() { await navigator.clipboard.writeText(link.value); window.toast('Ссылка скопирована') }
</script>
<template>
  <h1>Мой бизнес</h1>
  <template v-if="b">
    <div class="card"><h3>Ссылка для клиентов</h3><p><a :href="link">{{ link }}</a></p><button @click="copy">Скопировать</button></div>
    <form class="card stack" @submit.prevent="save">
      <label>Название <input v-model="b.name" required></label>
      <label>Часовой пояс <select v-model="b.timezone"><option v-for="z in zones" :key="z">{{ z }}</option></select></label>
      <label>Адрес для webhooks (куда слать события о бронях) <input v-model="b.webhook_url"></label>
      <button>Сохранить</button>
    </form>
  </template>
</template>
