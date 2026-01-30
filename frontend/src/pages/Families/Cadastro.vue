<script setup>
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import familiesObj from '../../js/familyManager';

function createFamily(family){
  familiesObj.sendFamily(family);
};

</script>

<template>
  <div class="divPage">

    <FamilyCRUD @send="createFamily" />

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