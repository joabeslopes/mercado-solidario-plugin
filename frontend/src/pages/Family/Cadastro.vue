<script setup>
import { ref } from 'vue';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import familiesObj from '../../js/familyManager';
import Button from 'primevue/button';
import showPopup from '../../js/myPopup';

const family = ref(familiesObj.getEmptyFamily());
const members = ref([]);
const familyCrudRef = ref(null);

async function createFamily() {
  // 1. Retrieve synced members from the CRUD component
  const currentMembers = familyCrudRef.value
    ? familyCrudRef.value.getSyncedMembers()
    : members.value;
  const principal = currentMembers.find(member => member.relation === 'Principal');

  // 2. Validate titular data (Principal)
  if (!principal || !principal.name || !principal.cpf || !principal.phone) {
    showPopup('Erro', 'Por favor, preencha os dados obrigatórios do titular (Nome, CPF e Telefone).');
    return;
  }

  // 3. Filter out additional rows that were added but left blank
  const validMembers = currentMembers.filter(m =>
    m.relation !== 'Principal' && m.name && m.name.trim() !== ''
  );

  // 4. Validate relations on valid members
  const invalidMember = validMembers.some(m => !m.relation || m.relation.trim() === '');
  if (invalidMember) {
    showPopup('Erro', 'Todos os membros devem ter o campo "Relação" preenchido.');
    return;
  }

  family.value.name = principal.name;
  family.value.cpf = principal.cpf;
  family.value.phone = principal.phone;
  family.value.birth_date = principal.birth_date;

  // 5. Save family with principal and additional members in a single payload
  const newFamily = await familiesObj.sendFamily(family.value, validMembers);
  
  if (newFamily && newFamily.id) {
    // Reset state after successful creation
    family.value = familiesObj.getEmptyFamily();
    familyCrudRef.value?.resetPrincipal();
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
          ref="familyCrudRef"
          :family="family" 
          v-model:members="members"
          @update:family="(val) => family = val" 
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
