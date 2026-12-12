<script setup>
import { onMounted, ref } from 'vue';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import familyPersonManager from '../../js/familyPersonManager';
import entityManager from '../../js/entityManager';
import entityPersonManager from '../../js/entityPersonManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import showPopup from '../../js/myPopup';

const family = familiesObj.getEmptyFamily();
const loading = ref(false);

const selectedFamily = ref(null);
const members = ref([]);
const originalMembers = ref([]);
const loadingMembers = ref(false);
const isSaving = ref(false);
const familyCrudRef = ref(null);

const relationFamily = ref(null);
const familyMembers = ref([]);
const loadingRelationMembers = ref(false);
const relationEditingRows = ref([]);
const isRelationSaving = ref(false);
const entities = ref([]);

const familyActions = [
  { icon: 'pencil', event: 'edited', title: 'Gerenciar Família', severity: 'secondary' },
  { icon: 'building', event: 'select', title: 'Gerenciar Associações', severity: 'success' },
  { icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }
];

onMounted(async () => {
  entities.value = await entityManager.getEntities();
});

async function search(family) {
  loading.value = true;
  await familiesObj.searchFamilies(family);
  loading.value = false;
  selectedFamily.value = null;
  relationFamily.value = null;
}

async function selectFamily(fam) {
  selectedFamily.value = fam;
  await loadMembers();
}

async function deleteFamily(family) {
  if (confirm(`Tem certeza que deseja deletar "${family.name}"?`)) {
    await familiesObj.deleteFamily(family.id);
  }
}

async function selectRelationFamily(family) {
  relationFamily.value = family;
  await loadRelationMembers();
}

function handleFamilyAction({ action, family }) {
  const handlers = {
    edited: selectFamily,
    select: selectRelationFamily,
    delete: deleteFamily
  };

  handlers[action.event]?.(family);
}

async function loadMembers() {
  if (!selectedFamily.value) return;
  loadingMembers.value = true;
  const membersList = await familyPersonManager.getMembers(selectedFamily.value.id);

  if (membersList) {
    const mapped = membersList.map(person => ({
      ...person,
      _tempId: `existing-${person.person_id}`,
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
  const currentMembers = familyCrudRef.value
    ? familyCrudRef.value.getSyncedMembers()
    : members.value;

  const invalid = currentMembers.some(m => !m.name || m.name.trim() === '' || !m.relation || m.relation.trim() === '');
  if (invalid) {
    showPopup('Erro', 'Todos os membros devem ter Nome e Relação preenchidos.');
    return;
  }

  isSaving.value = true;
  const familyId = selectedFamily.value.id;
  let hasError = false;

  // 1. Identify removed members (ignoring Principal)
  const currentPersonIds = currentMembers.filter(m => m.person_id).map(m => m.person_id);
  const removed = originalMembers.value.filter(o => o.person_id && o.relation !== 'Principal' && !currentPersonIds.includes(o.person_id));

  for (const m of removed) {
    const ok = await familyPersonManager.removeMember(familyId, m.person_id);
    if (!ok) hasError = true;
  }

  // 2. Identify new members to add
  for (const m of currentMembers) {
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
  for (const m of currentMembers) {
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
}

function clearRelationSelection() {
  relationFamily.value = null;
  familyMembers.value = [];
  relationEditingRows.value = [];
}

async function updateFamilyDetails(updatedFamily) {
  const success = await familiesObj.updateFamily(updatedFamily);

  if (success) {
    Object.assign(selectedFamily.value, updatedFamily);
    await saveAll();
  }
}

async function loadRelationMembers() {
    if (!relationFamily.value) return;
    loadingRelationMembers.value = true;

    const members = [];
    const allMembers = await familyPersonManager.getMembers(relationFamily.value.id);

    if (allMembers && allMembers.length > 0) {
      allMembers.forEach(member => {
        members.push({
          id: member.person_id,
          name: member.name,
          type: member.relation,
          entities: [],
          originalEntities: [],
          loading: true
        });
      });
    } else {
      members.push({
        id: relationFamily.value.person_id || relationFamily.value.id,
        name: relationFamily.value.name,
        type: 'Principal',
        entities: [],
        originalEntities: [],
        loading: true
      });
    }

    familyMembers.value = members;

    for (const member of familyMembers.value) {
      const data = await entityPersonManager.getPersonEntities(member.id);
      member.originalEntities = JSON.parse(JSON.stringify(data));
      member.entities = data.map(item => ({
        ...item,
        _uid: `existing-${member.id}-${item.entity_id}`
      }));
      member.loading = false;
    }

    loadingRelationMembers.value = false;
  }

  function addNewRelationRow(member) {
    const newRow = {
      _uid: `new-${member.id}-${Date.now()}`,
      person_id: member.id,
      entity_id: null,
      status: 'planned',
      notes: '',
      isNew: true
    };
    member.entities.push(newRow);
    relationEditingRows.value = [...relationEditingRows.value, newRow];
  }

  function onRelationRowEditSave(event, member) {
    const { newData, index } = event;

    if (newData.isNew && !newData.entity_id) {
      member.entities.splice(index, 1);
      return;
    }

    member.entities[index] = newData;
  }

  function onRelationRowEditCancel(event, member) {
    const { data, index } = event;
    if (data.isNew) {
      member.entities.splice(index, 1);
    }
  }

  function removeRelation(member, entityId) {
    member.entities = member.entities.filter(entity => entity.entity_id !== entityId);
  }

  async function saveRelations() {
    relationEditingRows.value.forEach(editedRow => {
      for (const member of familyMembers.value) {
        const index = member.entities.findIndex(entity => entity._uid === editedRow._uid);
        if (index !== -1) {
          member.entities[index] = { ...editedRow };
        }
      }
    });

    relationEditingRows.value = [];
    isRelationSaving.value = true;
    let hasError = false;

    for (const member of familyMembers.value) {
      const original = member.originalEntities;
      const current = member.entities;
      const currentIds = current
        .filter(entity => !entity.isNew)
        .map(entity => Number(entity.entity_id));
      const removed = original.filter(
        entity => !currentIds.includes(Number(entity.entity_id))
      );

      for (const relation of removed) {
        const ok = await entityPersonManager.removePersonEntity(
          member.id,
          relation.entity_id
        );
        if (!ok) hasError = true;
      }

      for (const relation of current) {
        if (relation.isNew) {
          if (relation.entity_id) {
            const result = await entityPersonManager.addPersonEntity(
              member.id,
              relation.entity_id,
              relation.status,
              relation.notes
            );
            if (!result) hasError = true;
          }
        } else {
          const originalRelation = original.find(
            entity => Number(entity.entity_id) === Number(relation.entity_id)
          );
          if (
            originalRelation &&
            (
              originalRelation.status !== relation.status ||
              originalRelation.notes !== relation.notes
            )
          ) {
            const ok = await entityPersonManager.updatePersonEntity(
              member.id,
              relation.entity_id,
              relation
            );
            if (!ok) hasError = true;
          }
        }
      }
    }

    if (!hasError) {
      showPopup('Sucesso', 'Todas as alterações foram salvas.');
      await loadRelationMembers();
    }
    isRelationSaving.value = false;
  }

  function getEntityName(entityId) {
    if (!entityId) return '---';
    const entity = entities.value.find(item => Number(item.id) === Number(entityId));
    return entity ? entity.name : `Desconhecida (ID: ${entityId})`;
  }

  const statusOptions = [
    { value: 'planned', label: 'Planejada' },
    { value: 'active', label: 'Ativa' },
    { value: 'completed', label: 'Concluída' },
    { value: 'inactive', label: 'Inativa' }
  ];

function getStatusLabel(status) {
    const option = statusOptions.find(item => item.value === status);
    return option ? option.label : status;
}
</script>

<template>
  <div class="divPage">

    <div v-if="!selectedFamily && !relationFamily" class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar famílias</h2>
      <FamilyCRUD :family="family" @send="search" action_name="Buscar" />
    </div>

    <div v-if="!selectedFamily && !relationFamily" class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyResult 
          :families="familiesObj.families.value" 
          :actions="familyActions"
          @action="handleFamilyAction"
        />
      </div>
    </div>

    <div v-else-if="selectedFamily" class="divSubpage blackPage borderRound">
      <Button label="Voltar para Busca" icon="pi pi-arrow-left" @click="clearSelection" style="margin-bottom: 20px;" />

      <h1>Gerenciar Família: {{ selectedFamily.name }}</h1>

      <div v-if="loadingMembers" class="fullWidth">
        <Loading />
      </div>
      
      <div v-else class="fullWidth membersList">
        <h2>Dados da Família</h2>
        <FamilyCRUD
          ref="familyCrudRef"
          :family="selectedFamily"
          v-model:members="members"
          @send="updateFamilyDetails"
          action_name="Salvar"
        />
      </div>
    </div>

    <div v-else class="divSubpage blackPage borderRound">
      <Button
        label="Voltar para Busca"
        icon="pi pi-arrow-left"
        @click="clearRelationSelection"
        style="margin-bottom: 20px;"
      />

      <h1>Gerenciar Associações: {{ relationFamily.name }}</h1>

      <div v-if="loadingRelationMembers" class="fullWidth">
        <Loading />
      </div>

      <div v-else class="fullWidth membersList">
        <div v-for="member in familyMembers" :key="member.id" class="person-card">
          <div class="person-header">
            <h3>{{ member.name }} <small>({{ member.type }})</small></h3>
          </div>

          <div class="person-content">
            <DataTable
              :value="member.entities"
              editMode="row"
              v-model:editingRows="relationEditingRows"
              @row-edit-save="(event) => onRelationRowEditSave(event, member)"
              @row-edit-cancel="(event) => onRelationRowEditCancel(event, member)"
              dataKey="_uid"
              tableStyle="min-width: 50rem"
              class="fullWidth"
              scrollable
            >
              <Column
                :rowEditor="true"
                style="width: 10%; min-width: 8rem"
                bodyStyle="text-align:center"
                headerStyle="text-align:center"
              >
                <template #header>
                  <div style="width: 100%; display: flex; justify-content: center;">
                    <Button
                      icon="pi pi-plus"
                      severity="success"
                      text
                      rounded
                      @click="addNewRelationRow(member)"
                      title="Adicionar Associação"
                    />
                  </div>
                </template>
              </Column>

              <Column header="Ações" style="width: 10%" bodyStyle="text-align:center">
                <template #body="slotProps">
                  <Button
                    icon="pi pi-trash"
                    severity="danger"
                    text
                    rounded
                    @click="removeRelation(member, slotProps.data.entity_id)"
                  />
                </template>
              </Column>

              <Column field="entity_id" header="Entidade">
                <template #body="slotProps">
                  {{ getEntityName(slotProps.data.entity_id) }}
                </template>
                <template #editor="{ data, field }">
                  <Select
                    v-if="data.isNew"
                    v-model="data[field]"
                    :options="entities"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="Selecione"
                    filter
                    class="fullWidth"
                  />
                  <span v-else>{{ getEntityName(data[field]) }}</span>
                </template>
              </Column>

              <Column field="status" header="Status">
                <template #body="slotProps">
                  {{ getStatusLabel(slotProps.data.status) }}
                </template>
                <template #editor="{ data, field }">
                  <Select
                    v-model="data[field]"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    class="fullWidth"
                  />
                </template>
              </Column>

              <Column field="notes" header="Observações">
                <template #body="slotProps">
                  {{ slotProps.data.notes }}
                </template>
                <template #editor="{ data, field }">
                  <Textarea v-model="data[field]" rows="1" class="fullWidth" />
                </template>
              </Column>

              <template #empty>
                <div style="text-align: center; padding: 20px; color: #999;">
                  Nenhuma associação encontrada. Clique no + para adicionar.
                </div>
              </template>
            </DataTable>
          </div>
        </div>

        <div style="margin-top: 20px; display: flex; justify-content: center; width: 100%;">
          <Button
            label="Salvar Todas as Alterações"
            @click="saveRelations"
            :loading="isRelationSaving"
            severity="success"
            class="submitButton borderRound masterActionButton"
          />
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
