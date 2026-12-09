<script setup>
import { ref } from 'vue';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyPersonCRUD from '../../components/FamilyPersonCRUD.vue';
import familiesObj from '../../js/familyManager';
import Button from 'primevue/button';
import showPopup from '../../js/myPopup';

const family = ref(familiesObj.getEmptyFamily());
const members = ref([]);
const personCrudRef = ref(null);

async function createFamily() {
  // 1. Validate titular data (Principal)
  if (!family.value.name || !family.value.cpf || !family.value.phone) {
    showPopup('Erro', 'Por favor, preencha os dados obrigatórios do titular (Nome, CPF e Telefone).');
    return;
  }

  // 2. Retrieve synced members from the CRUD component (including rows currently being edited)
  const currentMembers = personCrudRef.value ? personCrudRef.value.getSyncedMembers() : members.value;
  // Filter out any row that was added but left blank
  const validMembers = currentMembers.filter(m => m.name && m.name.trim() !== '');

  // 3. Validate relations on valid members
  const invalidMember = validMembers.some(m => !m.relation || m.relation.trim() === '');
  if (invalidMember) {
    showPopup('Erro', 'Todos os membros devem ter o campo "Relação" preenchido.');
    return;
  }

  // 4. Save family with principal and additional members in a single payload
  const newFamily = await familiesObj.sendFamily(family.value, validMembers);
  
  if (newFamily && newFamily.id) {
    // Reset state after successful creation
    family.value = familiesObj.getEmptyFamily();
    members.value = [];
  }
}
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <h1>Nova família</h1>
      
      <p style="margin-bottom: 20px;">
        Preencha os dados da família e adicione membros familiares se houver. Ao final, clique em "Criar".
      </p>

      <div style="display: flex; flex-direction: column; gap: 20px; width: 100%; align-items: center;">
        <FamilyCRUD 
          :family="family" 
          @update:family="(val) => family = val" 
        />
        
        <FamilyPersonCRUD 
          ref="personCrudRef"
          v-model:members="members" 
        />

        <Button label="Criar" @click="createFamily" class="submitButton borderRound masterActionButton" />
      </div>

    </div>
  </div>
</template>

<style scoped>
  .masterActionButton {
    width: 20%;
    margin-top: 10px;
  }
</style>
