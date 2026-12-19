<script setup>
import { ref } from 'vue';
import FamilyInputs from '../../components/FamilyInputs.vue';
import familyFields, { RELATION_TITULAR, importFieldOptions } from '../../js/familyFields';
import CsvImport from '../../components/CsvImport.vue';
import csvHandler from '../../js/csvHandler';
import FamilyPersonCRUD from '../../components/FamilyPersonCRUD.vue';
import familiesObj from '../../js/familyManager';
import entityObj from '../../js/entityManager';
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

const importVisible = ref(false);

const importing = ref(false);

// Parses the whole CSV with the column mapping chosen in CsvImport and creates
// each family in turn; one popup at the end lists every result
async function importCsv({ file, separator, columns }) {
  let families;

  try {
    const csv = new csvHandler(separator);
    const text = await csv.readFile(file);
    const { rows } = csv.parseWithHeaders(text);
    families = familiesObj.buildFamiliesFromCsv(rows, columns);
  } catch (error) {
    showPopup('Erro', `Não foi possível ler o arquivo: ${error.message}`);
    return;
  }

  if (!families.length) {
    showPopup('Erro', 'Nenhuma família encontrada no arquivo.');
    return;
  }

  importing.value = true;
  const messages = [];
  let created = 0;

  // Entities are loaded once, only when some member has one in the CSV
  const hasEntities = families.some(family => family.persons.some(person => person.entity));
  const entities = hasEntities ? (await entityObj.getEntities()).data : [];

  for (const [index, family] of families.entries()) {
    const titular = family.persons.find(person => person.relation === RELATION_TITULAR);
    const label = `Família ${index + 1}${titular?.name ? ` (${titular.name})` : ''}`;
    const response = await familiesObj.sendFamily(family, family.persons);

    if (response.ok) {
      created++;
      messages.push(`${label}: cadastrada.`);

      const entityResults = await entityObj.addImportedEntities(response.data.id, family.persons, entities);
      for (const result of entityResults) {
        messages.push(`  ${result.name}: ${result.ok ? '' : 'erro na entidade - '}${result.message}`);
      }
    } else {
      messages.push(`${label}: erro - ${response.message}`);
    }
  }

  importing.value = false;
  importVisible.value = false;

  const title = created === families.length ? 'Sucesso' : 'Resultado da importação';
  showPopup(title, [`${created} de ${families.length} famílias cadastradas.`, '', ...messages].join('\n'));
}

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
    m.name && m.name.trim() !== ''
  );

  // 4. Validate relations on valid members
  const invalidMember = validMembers.some(m => !m.relation || m.relation.trim() === '');
  if (invalidMember) {
    showPopup('Erro', 'Todos os membros devem ter o campo "Relação" preenchido.');
    return;
  }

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
      <div class="titleRow">
        <h1>Nova família</h1>
        <Button
          label="Importar csv"
          icon="pi pi-file-import"
          severity="secondary"
          @click="importVisible = true"
        />
      </div>

      <CsvImport
        v-model:visible="importVisible"
        :fieldOptions="importFieldOptions"
        :loading="importing"
        title="Importar famílias de um CSV"
        @import="importCsv"
      />
      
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
  .titleRow {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
  }

  .titleRow h1 {
    color: white;
  }

  .masterActionButton {
    width: 20%;
    margin-top: 10px;
  }
</style>
