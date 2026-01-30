<script setup>
import '../css/global.css';
import { ref } from 'vue';
import familiesObj from '../js/familyManager';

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
  <div class="divPage">

    <div class="divSubpage blackPage borderRound">

      <h1>Nova família</h1>
      <div>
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
        <button class="submitButton borderRound" @click="familiesObj.sendFamily(newFamily)">Criar</button>
      </div>

    </div>

    <div class="divSubpage blackPage borderRound">

      <h1>Famílias atuais</h1>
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