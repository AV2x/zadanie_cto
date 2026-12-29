import { reactive, watch } from 'vue'
export const auth = reactive({ key: localStorage.adminKey || '', token: localStorage.clientToken || '' })
watch(auth, () => { localStorage.adminKey = auth.key; localStorage.clientToken = auth.token })

export async function api(url, method = 'GET', body) {
  const r = await fetch('/api/' + url, { method, body: body && JSON.stringify(body), headers: {
    'Content-Type': 'application/json', Accept: 'application/json',
    'X-Api-Key': auth.key, Authorization: 'Bearer ' + auth.token } })
  const json = await r.json()
  if (r.status === 401) {
    // ключ или токен устарел (например, после сброса базы): просим войти заново
    if (url.startsWith('my/') || url.startsWith('public/')) auth.token = ''
    else { auth.key = ''; location.hash = '#/login' }
  }
  if (!r.ok) { window.toast(json.message); throw new Error(json.message) }
  return json
}
export const hm = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0')
export const rub = kop => (kop / 100).toLocaleString('ru') + ' ₽'
export const today = () => new Date().toLocaleDateString('sv')
