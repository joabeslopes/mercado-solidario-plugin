<script setup>
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import familiesObj from '../../js/familyManager';

function createFamily(family){
  familiesObj.sendFamily(family);
};

</script>

<template>
  <div class="divSubpage blackPage borderRound">
    <h1>Nova família</h1>
    <FamilyCRUD @send="createFamily" />
  </div>
</template>