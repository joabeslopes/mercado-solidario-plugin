<script setup>
import { ref, defineEmits } from 'vue';
import familiesObj from '../js/familyManager';

const emit = defineEmits(['send']);

const newFamily = ref(familiesObj.getEmptyFamily());

function numericInput(evt){
  const property = evt.target.name;
  newFamily.value[property] = newFamily.value[property].replace(/[^0-9]/g,'');
};

function alphaNumericInput(evt){
  const property = evt.target.name;
  newFamily.value[property] = newFamily.value[property].replace(/[^a-z0-9]/gi,'').toUpperCase();
};

</script>

<template>

  <div class="divSubpage blackPage borderRound">

    <h1>Nova família</h1>
    <div class="miniSubPage singleFamily">
      <p>Nome responsável</p>
      <input v-model="newFamily.name" name="name" />
      <p>Ano</p>
      <input v-model="newFamily.year" name="year" @input="numericInput" />
      <p>Período</p>
      <input v-model="newFamily.period" name="period" @input="numericInput" />
      <p>CPF</p>
      <input v-model="newFamily.cpf" name="cpf" @input="alphaNumericInput" />
      <p>Telefone</p>
      <input v-model="newFamily.phone" name="phone" @input="numericInput" />
      <p>Saldo por mes</p>
      <input v-model="newFamily.monthly_balance" name="monthly_balance" @input="numericInput" />
      <p>CEP</p>
      <input v-model="newFamily.addr_cep" name="addr_cep" @input="numericInput" />
      <p>Número da casa</p>
      <input v-model="newFamily.addr_number" name="addr_number" @input="numericInput" />
      <p>Complemento</p>
      <input v-model="newFamily.addr_compl" name="addr_compl" />
      <p>Observações</p>
      <textarea v-model="newFamily.notes" name="notes" />
      <p></p>
      <button class="submitButton borderRound" @click="emit('send', newFamily)">Enviar</button>
    </div>

  </div>

</template>

<style scoped>
  input, textarea {
    width: 100%;
  }

  .singleFamily{
    width: 80%;
  }
</style>