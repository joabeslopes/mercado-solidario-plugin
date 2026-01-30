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
      <input v-model="newFamily.name" />
      <p>CPF</p>
      <input v-model="newFamily.cpf" name="cpf" @input="alphaNumericInput" />
      <p>Telefone</p>
      <input v-model="newFamily.phone" name="phone" @input="numericInput" />
      <p>Saldo por compra</p>
      <input v-model="newFamily.balance" name="balance" @input="numericInput" />
      <p>Válida até</p>
      <input v-model="newFamily.valid_until" type="date" />
      <p>Observações</p>
      <textarea v-model="newFamily.notes" />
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