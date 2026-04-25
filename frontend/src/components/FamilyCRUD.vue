<script setup>
import { ref, defineEmits, defineProps } from 'vue';
import familiesObj from '../js/familyManager';

const props = defineProps(['family', 'action_name']);
const emit = defineEmits(['send']);

const newFamily = ref({...props.family});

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

  <div class="divSubpage borderRound singleFamily">

    <p>Nome responsável</p>
    <input v-model="newFamily.name" name="name" />
    <p>Ano</p>
    <input v-model="newFamily.year" name="year" @input="numericInput" />
    <p>Período</p>
    <select v-model="newFamily.period" name="period">
      <option value=''></option>
      <option value=1>1 (Janeiro a Junho)</option>
      <option value=2>2 (Julho a Dezembro)</option>
    </select>
    <p>CPF</p>
    <input v-model="newFamily.cpf" name="cpf" @input="alphaNumericInput" />
    <p>Telefone</p>
    <input v-model="newFamily.phone" name="phone" @input="numericInput" />
    <p>CEP</p>
    <input v-model="newFamily.addr_cep" name="addr_cep" @input="numericInput" />
    <p>Número da casa</p>
    <input v-model="newFamily.addr_number" name="addr_number" @input="numericInput" />
    <p>Complemento do endereço</p>
    <input v-model="newFamily.addr_compl" name="addr_compl" />
    <p>Observações</p>
    <textarea v-model="newFamily.notes" name="notes" />
    <p></p>
    <button class="submitButton borderRound" @click="emit('send', newFamily)">{{props.action_name}}</button>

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