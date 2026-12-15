<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import familyPersonManager from '../../js/familyPersonManager';
import entityManager from '../../js/entityManager';
import entityPersonManager from '../../js/entityPersonManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const route = useRoute();
const router = useRouter();

const relationFamily = ref(null);
const familyMembers = ref([]);
const loadingRelationMembers = ref(false);
const relationEditingRows = ref([]);
const isRelationSaving = ref(false);
const entities = ref([]);

const statusOptions = [
  { value: 'planejado', label: 'Planejado' },
  { value: 'ativo', label: 'Ativo' },
  { value: 'concluido', label: 'Concluido' },
  { value: 'inativo', label: 'Inativo' }
];

function resolveFamily() {
  const routeFamily = router.options.history.state?.family;
  const familyId = Number(route.params.id);

  relationFamily.value = routeFamily || familiesObj.families.value.find(
    family => Number(family.id) === familyId
  ) || null;

  if (!relationFamily.value) {
    showPopup('Erro', 'Família não encontrada.');
    router.replace('/search');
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
      type: 'Titular',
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
    status: 'planejado',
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
  member.entities = member.entities.filter(
    entity => entity.entity_id !== entityId
  );
}

async function saveRelations() {
  relationEditingRows.value.forEach(editedRow => {
    for (const member of familyMembers.value) {
      const index = member.entities.findIndex(
        entity => entity._uid === editedRow._uid
      );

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

  const entity = entities.value.find(
    item => Number(item.id) === Number(entityId)
  );

  return entity ? entity.name : `Desconhecida (ID: ${entityId})`;
}

function getStatusLabel(status) {
  const option = statusOptions.find(item => item.value === status);
  return option ? option.label : status;
}

onMounted(async () => {
  resolveFamily();
  entities.value = await entityManager.getEntities();
  await loadRelationMembers();
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <Button
        label="Voltar para Busca"
        icon="pi pi-arrow-left"
        @click="router.push('/search')"
        style="margin-bottom: 20px;"
      />

      <template v-if="relationFamily">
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
      </template>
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
