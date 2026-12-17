<script setup>
import { ref } from 'vue';
import FamilyInputs from '../../components/FamilyInputs.vue';
import familyFields, { RELATION_TITULAR } from '../../js/familyFields';
import FamilyPersonCRUD from '../../components/FamilyPersonCRUD.vue';
import familiesObj from '../../js/familyManager';
import Button from 'primevue/button';
import showPopup from '../../js/myPopup';

const family = ref(familiesObj.getEmptyFamily());
const members = ref([]);
const personCrudRef = ref(null);

const familyFormFields = [
  familyFields.year,
  familyFields.period,
  familyFields.addr_cep,
  familyFields.addr_number,
  familyFields.addr_compl,
  familyFields.notes
];

async function createFamily() {
  // 1. Retrieve synced members from the members CRUD component
  const currentMembers = personCrudRef.value
    ? personCrudRef.value.getSyncedMembers()
    : members.value;
  const titular = currentMembers.find(member => member.relation === RELATION_TITULAR);

  // 2. Validate titular data
  if (!titular || !titular.name || !titular.cpf || !titular.phone) {
    showPopup('Erro', 'Por favor, preencha os dados obrigatórios do titular (Nome, CPF e Telefone).');
    return;
  }

  // 3. Filter out additional rows that were added but left blank
  const validMembers = currentMembers.filter(m =>
    m.relation !== RELATION_TITULAR && m.name && m.name.trim() !== ''
  );

  // 4. Validate relations on valid members
  const invalidMember = validMembers.some(m => !m.relation || m.relation.trim() === '');
  if (invalidMember) {
    showPopup('Erro', 'Todos os membros devem ter o campo "Relação" preenchido.');
    return;
  }

  family.value.name = titular.name;
  family.value.cpf = titular.cpf;
  family.value.phone = titular.phone;
  family.value.birth_date = titular.birth_date;

  // 5. Save family with titular and additional members in a single payload
  const response = await familiesObj.sendFamily(family.value, validMembers);

  if (!response.ok) {
    showPopup('Erro', response.message);
    return;
  }

  showPopup('Sucesso', 'Família cadastrada.');
  // Reset state after successful creation
  family.value = familiesObj.getEmptyFamily();
  personCrudRef.value?.resetTitular();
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
        <FamilyInputs
          v-model="family"
          :fields="familyFormFields"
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
