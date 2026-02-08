<script setup>
import { ref } from 'vue';
import Loading from '../../components/Loading.vue';
import FamilySearchCPF from '../../components/FamilySearchCPF.vue';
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
      <FamilySearchCPF />
      <button class="submitButton borderRound" @click="search">Pesquisar</button>
    </div>

    <div v-if="loading" class="divSubpage blackPage borderRound">
      <Loading />
    </div>
    <div v-else class="divSubpage blackPage borderRound">
      <h1>Resultados</h1>
      <div v-for="family in familiesObj.families.value" class="divBox">
        <p>
          Nome responsável: {{ family.name }}
        </p>
        <p>
          Ano: {{ family.year }}
        </p>
        <p>
          Período: {{ family.period }}
        </p>
        <p>
          CPF: {{ family.cpf }}
        </p>
        <p>
          Telefone: {{ family.phone }}
        </p>
        <p>
          Saldo por mes: {{ family.monthly_balance }}
        </p>
        <p>
          CEP: {{ family.addr_cep }}
        </p>
        <p>
          Observações: {{ family.notes }}
        </p>
        <button class="submitButton borderRound" @click="familiesObj.deleteFamily(family.id)">Deletar</button>
      </div>

    </div>

  </div>

</template>

<style scoped>
  .divBox {
    margin: 10px;
    padding: .7em 2em 1em;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    box-sizing: border-box;
  }
</style>