<script setup>
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import familiesObj from '../../js/familyManager';

const family = familiesObj.getEmptyFamily();

function createFamily(family){
  familiesObj.sendFamily(family);
};

</script>

<template>
  <div class="divSubpage blackPage borderRound">
    <h1>Nova família</h1>
    <FamilyCRUD :family="family" @send="createFamily" action_name="Criar" />
  </div>
</template>