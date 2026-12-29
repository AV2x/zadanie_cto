<script setup>
import { reactive } from 'vue'
import { api, auth } from '../api'
const form = reactive({ phone: '', code: '' })
const login = async () => auth.token = (await api('client/auth', 'POST', form)).token
</script>
<template>
  <form id="login" @submit.prevent="login">
    <input v-model="form.phone" placeholder="+79991234567" required><input v-model="form.code" placeholder="Код (0000)" required><button>Подтвердить телефон</button>
  </form>
</template>
