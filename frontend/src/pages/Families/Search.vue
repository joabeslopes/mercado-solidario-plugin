<script setup>
import { ref } from 'vue';
import { post } from '../../js/myApiClient';
import showPopup from '../../js/myPopup';
import Loading from '../../components/Loading.vue';
import FamilySearch from '../../components/FamilySearch.vue';

const loading = ref(false);
const familyId = ref('');

async function search(){
  loading.value = true;
};

</script>

<template>

  <div class="divPage">

    <div class="divSubpage blackPage borderRound">
      <FamilySearch />
    </div>


    <div v-if="loading" class="divSubpage blackPage borderRound">
      <Loading />
    </div>
    <div v-else class="divSubpage blackPage borderRound">
      <h1>Resultados</h1>
    </div>

  </div>

</template>