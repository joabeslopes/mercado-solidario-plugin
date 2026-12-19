<script setup>
  import '../../css/global.css';
  const canEditFamily = mercadoSolidarioSettings.capabilities.family;
</script>

<template>
  <div class="app">
    <nav class="borderRound">
      <RouterLink to="/search">Pesquisa</RouterLink>
      <RouterLink v-if="canEditFamily" to="/crud">Cadastro</RouterLink>
      <RouterLink to="/entity">Entidades</RouterLink>
    </nav>

    <RouterView />

  </div>
</template>

<style scoped>
.app {
  display: flex;
  flex-direction: column;
}

nav{
  background-color:rgb(27, 134, 158);
  width: 100%;
  height: 60px;
  display: flex;
  justify-content: center;
}

.router-link-exact-active {
  color: #c61c8bd4;
}
</style>

<style>
.subpageSearch {
  flex: unset;
  width: 40%;
}

@media (max-width: 768px) {
    .subpageSearch{
      width: 100%;
    }
}
</style>
