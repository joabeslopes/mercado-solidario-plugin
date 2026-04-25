<script setup>
import { ref } from 'vue';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';

const family = familiesObj.getEmptyFamily();
const loading = ref(false);
const idModified = ref('');

async function search(family){
  loading.value = true;
  await familiesObj.searchFamilies(family);
  loading.value = false;
};

function setModified(id){
  idModified.value = id;
};

async function update(family){
  // Backend
  const success = await familiesObj.updateFamily(family);

  if (success){
    // Screen
    const index = familiesObj.families.value.findIndex(item => item.id === family.id);
    if (index !== -1) {
      familiesObj.families.value[index] = family;
    };

    idModified.value = '';
  };

};

</script>

<template>

  <div class="divPage">

    <div class="divSubpage blackPage borderRound">
      <h1>Buscar famílias</h1>
      <FamilyCRUD :family="family" @send="search" action_name="Buscar" />
    </div>

    <div v-if="loading" class="divSubpage blackPage borderRound">
      <Loading />
    </div>
    <div v-else class="divSubpage blackPage borderRound">
      <h1>Resultados</h1>
      <div v-for="family in familiesObj.families.value" class="divBox miniSubPage">
        <FamilyCRUD v-if="idModified == family.id" :family="family" @send="update" action_name="Atualizar" />

        <FamilyResult v-else :family="family" />

        <button class="submitButton borderRound" @click="familiesObj.deleteFamily(family.id)">Deletar</button>
        <button class="submitButton borderRound" @click="setModified(family.id)">Modificar</button>
      </div>

    </div>

  </div>

</template>

<style scoped>
  .divBox {
    width: 90%;
    margin: 10px;
    padding: .7em 2em 1em;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    box-sizing: border-box;
  }
</style>