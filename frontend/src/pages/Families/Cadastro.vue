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

  </div>
</template>