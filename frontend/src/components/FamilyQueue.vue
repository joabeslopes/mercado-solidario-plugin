<script setup>
import '../css/global.css';
import { post } from '../js/myApiClient';
import { ref } from 'vue';
import showPopup from '../js/myPopup';
import Loading from './Loading.vue';
import FamilySearch from './FamilySearch.vue';

const loading = ref(false);
const familyId = ref('');

async function addQueue(){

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
      <h1>Fila atual</h1>
    </div>

  </div>

</template>