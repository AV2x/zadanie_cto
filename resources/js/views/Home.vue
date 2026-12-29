<script setup>
const features = [
  ['Единое расписание', 'Все залы на одном экране. Пересечения броней запрещены на уровне базы.'],
  ['Гибкие тарифы', 'Цена зависит от зала, дня, времени и длительности и считается сама.'],
  ['Клиенты бронируют сами', 'Публичная ссылка, свободное время с ценой и личный кабинет.'],
  ['Связь с вашей CRM', 'API и webhooks в обе стороны, с подписью и защитой от дублей.'],
]
</script>
<template>
  <section class="hero">
    <div>
      <h1>Аренда залов без звонков и накладок</h1>
      <p>Сервис онлайн-бронирования для студий и площадок: клиенты выбирают время сами, а вы видите загрузку всех залов.</p>
      <RouterLink to="/login?register=1" class="btn primary">Подключить бизнес</RouterLink>
      <RouterLink to="/b/demo" class="btn">Посмотреть демо</RouterLink>
    </div>
    <div class="board" aria-hidden="true">
      <i class="a"></i><i></i><i class="b"></i><i></i><i></i><i class="a"></i><i></i><i class="b"></i>
      <i class="b"></i><i></i><i class="a"></i><i></i><i></i><i class="b"></i><i></i><i></i>
    </div>
  </section>
  <h2>Что умеет сервис</h2>
  <div class="cards"><div class="card" v-for="[title, text] in features" :key="title"><h3>{{ title }}</h3><p>{{ text }}</p></div></div>
  <h2>Как начать</h2>
  <div class="cards">
    <div class="card"><h3>1. Регистрация</h3><p>Телефон и название бизнеса.</p></div>
    <div class="card"><h3>2. Залы и тарифы</h3><p>Часы работы и стоимость каждого зала.</p></div>
    <div class="card"><h3>3. Ссылка клиентам</h3><p>Брони сразу появляются в расписании.</p></div>
  </div>
</template>
