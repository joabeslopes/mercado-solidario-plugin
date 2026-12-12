<script setup>
import { ref } from 'vue';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import familyPersonManager from '../../js/familyPersonManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Dropdown from 'primevue/dropdown';
import showPopup from '../../js/myPopup';

const family = familiesObj.getEmptyFamily();
const loading = ref(false);

const selectedFamily = ref(null);
const members = ref([]);
const originalMembers = ref([]);
const loadingMembers = ref(false);
const editingRows = ref([]);
const isSaving = ref(false);
let nextId = 0;

const relationOptions = [
  'Pai',
  'Mãe',
  'Irmã(o)',
  'Filha(o)',
  'Neta(o)',
  'Prima(o)',
  'Outros'
];

async function search(family) {
  loading.value = true;
  await familiesObj.searchFamilies(family);
  loading.value = false;
  selectedFamily.value = null;
}

async function selectFamily(fam) {
  selectedFamily.value = fam;
  await loadMembers();
}

async function loadMembers() {
  if (!selectedFamily.value) return;
  loadingMembers.value = true;
  editingRows.value = [];
  const membersList = await familyPersonManager.getMembers(selectedFamily.value.id);

  if (membersList) {
    const mapped = membersList.map(person => ({
      ...person,
      _tempId: `existing-${person.person_id || nextId++}`,
      birth_date: formatDateForDisplay(person.birth_date)
    }));
    members.value = mapped;
    originalMembers.value = JSON.parse(JSON.stringify(mapped));
  } else {
    members.value = [];
    originalMembers.value = [];
  }
  loadingMembers.value = false;
}

function addNewRow() {
  const newRow = {
    _tempId: `temp-${nextId++}`,
    name: '',
    birth_date: '',
    cpf: '',
    phone: '',
    relation: 'Filha(o)',
    isNew: true
  };
  members.value.push(newRow);
  editingRows.value = [...editingRows.value, newRow];
}

function removeMember(index) {
  const member = members.value[index];
  if (member && member.relation === 'Principal') {
    showPopup('Aviso', 'O membro Principal não pode ser removido.');
    return;
  }
  members.value.splice(index, 1);
}

const onRowEditSave = (event) => {
  let { newData, index } = event;
  if (!newData.name || newData.name.trim() === '') {
    showPopup('Erro', 'O campo Nome é obrigatório.');
    return;
  }
  if (!newData.relation || newData.relation.trim() === '') {
    showPopup('Erro', 'O campo Relação é obrigatório.');
    return;
  }
  members.value[index] = newData;
};

const onRowEditCancel = (event) => {
  let { data, index } = event;
  if (data.isNew && (!data.name || data.name.trim() === '')) {
    members.value.splice(index, 1);
  }
};

function formatDateForApi(dateStr) {
  if (!dateStr) return null;
  const d = String(dateStr).replace(/\D/g, '');
  if (d.length < 8) return null;
  const day = d.substring(0, 2);
  const month = d.substring(2, 4);
  const year = d.substring(4, 8);
  return `${year}-${month}-${day}`;
}

function formatDateForDisplay(dateStr) {
  if (!dateStr) return null;
  if (dateStr.includes('/')) return dateStr;
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

async function saveAll() {
  // Synchronize any rows currently in edit mode
  editingRows.value.forEach(editedRow => {
    const index = members.value.findIndex(m => m._tempId === editedRow._tempId);
    if (index !== -1) {
      members.value[index] = { ...editedRow };
    }
  });

  editingRows.value = [];

  const invalid = members.value.some(m => !m.name || m.name.trim() === '' || !m.relation || m.relation.trim() === '');
  if (invalid) {
    showPopup('Erro', 'Todos os membros devem ter Nome e Relação preenchidos.');
    return;
  }

  isSaving.value = true;
  const familyId = selectedFamily.value.id;
  let hasError = false;

  // 1. Identify removed members (ignoring Principal)
  const currentPersonIds = members.value.filter(m => m.person_id).map(m => m.person_id);
  const removed = originalMembers.value.filter(o => o.person_id && o.relation !== 'Principal' && !currentPersonIds.includes(o.person_id));

  for (const m of removed) {
    const ok = await familyPersonManager.removeMember(familyId, m.person_id);
    if (!ok) hasError = true;
  }

  // 2. Identify new members to add
  for (const m of members.value) {
    if (m.isNew || !m.person_id) {
      const formattedDate = formatDateForApi(m.birth_date);
      const res = await familyPersonManager.addMember(familyId, {
        name: m.name,
        relation: m.relation,
        birth_date: formattedDate,
        cpf: m.cpf,
        phone: m.phone
      });
      if (!res) hasError = true;
    }
  }

  // 3. Identify and update modified existing members (INCLUDING PRINCIPAL)
  for (const m of members.value) {
    if (m.person_id && !m.isNew) {
      const orig = originalMembers.value.find(o => o.person_id === m.person_id);
      if (orig) {
        const isChanged = orig.name !== m.name ||
          orig.relation !== m.relation ||
          orig.birth_date !== m.birth_date ||
          orig.cpf !== m.cpf ||
          orig.phone !== m.phone;

        if (isChanged) {
          const formattedDate = formatDateForApi(m.birth_date);
          const res = await familyPersonManager.updateMember(familyId, {
            person_id: m.person_id,
            name: m.name,
            relation: m.relation,
            birth_date: formattedDate,
            cpf: m.cpf,
            phone: m.phone
          });
          if (!res) {
            hasError = true;
          } else if (m.relation === 'Principal') {
            selectedFamily.value.name = m.name;
          }
        }
      }
    }
  }

  if (!hasError) {
    showPopup('Sucesso', 'Todas as alterações foram salvas.');
    await loadMembers();
  }
  isSaving.value = false;
}

function clearSelection() {
  selectedFamily.value = null;
  members.value = [];
  editingRows.value = [];
}

async function updateFamilyDetails(updatedFamily) {
  const success = await familiesObj.updateFamily(updatedFamily);

  if (success) {
    Object.assign(selectedFamily.value, updatedFamily);
  }
}
</script>

<template>
  <div class="divPage">

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar famílias</h2>
      <FamilyCRUD :family="family" @send="search" action_name="Buscar" />
    </div>

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyResult 
          :families="familiesObj.families.value" 
          showButton="pencil"
          @edited="selectFamily"
        />
      </div>
    </div>

    <div v-else class="divSubpage blackPage borderRound">
      <Button label="Voltar para Busca" icon="pi pi-arrow-left" @click="clearSelection" style="margin-bottom: 20px;" />

      <h1>Gerenciar Família: {{ selectedFamily.name }}</h1>

      <h2>Dados da Família</h2>
      <FamilyCRUD
        :family="selectedFamily"
        @send="updateFamilyDetails"
        action_name="Salvar"
      />
      
      <div v-if="loadingMembers" class="fullWidth">
        <Loading />
      </div>
      
      <div v-else class="fullWidth membersList">
        <div class="person-card">
          <div class="person-header">
             <h3>Membros da Família</h3>
          </div>

          <div class="person-content">
            <div class="members-section">
              <DataTable 
                :value="members" 
                editMode="row" 
                v-model:editingRows="editingRows"
                @row-edit-save="onRowEditSave" 
                @row-edit-cancel="onRowEditCancel"
                dataKey="_tempId" 
                tableStyle="min-width: 50rem"
                class="fullWidth"
                scrollable
              >
                <Column :rowEditor="true" style="width: 10%; min-width: 8rem" bodyStyle="text-align:center" headerStyle="text-align:center">
                  <template #header>
                    <div style="width: 100%; display: flex; justify-content: center;">
                      <Button icon="pi pi-plus" severity="success" text rounded @click="addNewRow" title="Adicionar Membro" />
                    </div>
                  </template>
                </Column>

                <Column header="Ações" style="width: 10%" bodyStyle="text-align:center">
                  <template #body="slotProps">
                    <Button 
                      v-if="slotProps.data.relation !== 'Principal'"
                      icon="pi pi-trash" 
                      severity="danger" 
                      text 
                      rounded 
                      @click="removeMember(slotProps.index)" 
                      title="Remover Membro"
                    />
                  </template>
                </Column>

                <Column field="name" header="Nome">
                  <template #body="slotProps">
                    {{ slotProps.data.name || '---' }}
                  </template>
                  <template #editor="{ data, field }">
                    <InputText v-model="data[field]" class="fullWidth" placeholder="Nome completo" />
                  </template>
                </Column>

                <Column field="relation" header="Relação">
                  <template #body="slotProps">
                    {{ slotProps.data.relation || '---' }}
                  </template>
                  <template #editor="{ data, field }">
                    <Dropdown 
                      v-if="data.relation !== 'Principal'"
                      v-model="data[field]" 
                      :options="relationOptions" 
                      placeholder="Selecione" 
                      class="fullWidth" 
                    />
                    <span v-else>Principal</span>
                  </template>
                </Column>

                <Column field="birth_date" header="Data de Nascimento">
                  <template #body="slotProps">
                    {{ slotProps.data.birth_date || '---' }}
                  </template>
                  <template #editor="{ data, field }">
                    <InputMask v-model="data[field]" mask="99/99/9999" placeholder="Ex: 01/12/1999" class="fullWidth" />
                  </template>
                </Column>

                <Column field="cpf" header="CPF (opcional)">
                  <template #body="slotProps">
                    {{ slotProps.data.cpf || '---' }}
                  </template>
                  <template #editor="{ data, field }">
                    <InputMask v-model="data[field]" mask="999.999.999-99" placeholder="000.000.000-00" class="fullWidth" />
                  </template>
                </Column>

                <Column field="phone" header="Telefone (opcional)">
                  <template #body="slotProps">
                    {{ slotProps.data.phone || '---' }}
                  </template>
                  <template #editor="{ data, field }">
                    <InputMask v-model="data[field]" mask="(99) 99999-9999" placeholder="(00) 00000-0000" class="fullWidth" />
                  </template>
                </Column>

                <template #empty>
                  <div style="text-align: center; padding: 20px; color: #999;">
                    Nenhum membro cadastrado além do titular.
                  </div>
                </template>
              </DataTable>
            </div>
          </div>
        </div>

        <div style="margin-top: 20px; display: flex; justify-content: center; width: 100%;">
          <Button label="Salvar Todas as Alterações" @click="saveAll" :loading="isSaving" severity="success" class="submitButton borderRound masterActionButton" />
        </div>
      </div>
    </div>

  </div>
</template>

<style scoped>
  .membersList {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .person-card {
    background: #1e1e1e;
    border: 1px solid #333;
    border-radius: 8px;
    padding: 15px;
    width: 100%;
  }
  .person-header h3 {
    margin-top: 0;
    border-bottom: 1px solid #444;
    padding-bottom: 10px;
  }
  .person-header small {
    font-weight: normal;
    color: #aaa;
  }
  .person-content {
    display: flex;
    flex-direction: column;
    gap: 15px;
  }
  .fullWidth {
    width: 100%;
  }
  .masterActionButton {
    width: 20%;
  }
</style>
