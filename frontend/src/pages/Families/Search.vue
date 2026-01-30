<script setup>
import { ref } from 'vue';
import Loading from '../../components/Loading.vue';
import FamilySearch from '../../components/FamilySearch.vue';
import familiesObj from '../../js/familyManager';

const loading = ref(false);
const familyId = ref('');

async function search(){
  loading.value = true;
  await familiesObj.getAllFamilies();
  loading.value = false;
};

</script>

<template>

  <div class="divPage">

    <div class="divSubpage blackPage borderRound">
      <FamilySearch />
      <button class="submitButton borderRound" @click="search">Pesquisar</button>
    </div>


    <div v-if="loading" class="divSubpage blackPage borderRound">
      <Loading />
    </div>
    <div v-else class="divSubpage blackPage borderRound">
      <h1>Resultados</h1>
      <div v-for="family in familiesObj.families.value">
        <p>
          Nome responsável: {{ family.name }}
        </p>
        <p>
          CPF: {{ family.cpf }}
        </p>
        <p>
          Saldo por compra: {{ family.balance }}
        </p>
        <p>
          Válida até: <input type="date"
                        :value="family.valid_until"
                        :min="family.valid_until" 
                        :max="family.valid_until" />
        </p>
        <p>
          Observações: {{ family.notes }}
        </p>
        <button class="submitButton borderRound" @click="familiesObj.deleteFamily(family.id)">Deletar</button>
      </div>

    </div>

  </div>

</template>