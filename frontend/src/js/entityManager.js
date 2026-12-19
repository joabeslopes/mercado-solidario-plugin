import { ref } from 'vue';
import { get, post, put, del, buildQueryString } from './myApiClient';
import familiesObj from './familyManager';
import csvHandler from './csvHandler';

// API helper: never shows popups. Every request method returns the myApiClient
// response { ok, status, message, data }; the component decides what to show.
class entityManager {
  // Last search of ManageEntityPersons, kept so it survives router navigation.
  // persons holds the table rows (with unsaved edits), original the rows as loaded.
  entityPersons = ref({ entityId: null, filter: {}, persons: [], original: [] });

  // Entity CRUD (/entity)
  async getEntities() {
    const response = await get('/entity');
    // API returns an object indexed by ID, we map it to an array
    response.data = response.ok ? Object.values(response.data) : [];
    return response;
  }

  createEntity(name) {
    return post('/entity', {
      entity: { name }
    });
  }

  updateEntity(entity) {
    return put(`/entity/${entity.id}`, {
      entity: { name: entity.name }
    });
  }

  deleteEntity(id) {
    return del(`/entity/${id}`);
  }

  // Entity <-> person relations (/entity/:entityId/person)
  async getPersonEntities(personId) {
    const response = await get(`/entity/person/${personId}`);
    if (!response.ok) response.data = [];
    return response;
  }

  async getEntityPersons(entityId, filter = {}) {
    const queryString = buildQueryString(filter);
    const url = `/entity/${entityId}/person` + (queryString ? `?${queryString}` : '');
    const response = await get(url);

    if (!response.ok) {
      response.data = [];
      return response;
    }

    response.data = response.data.map(person => ({
      ...person,
      _rowKey: `${person.family_id}-${person.person_id}`,
      birth_date: familiesObj.formatDateToUser(person.birth_date)
    }));

    return response;
  }

  // Same as getEntityPersons, but keeps the result in entityPersons
  async searchEntityPersons(entityId, filter = {}) {
    const response = await this.getEntityPersons(entityId, filter);

    if (response.ok) {
      this.entityPersons.value = {
        entityId: Number(entityId),
        filter: { ...filter },
        persons: response.data,
        original: JSON.parse(JSON.stringify(response.data))
      };
    }

    return response;
  }

  // Repeats the last search, e.g. after saving
  reloadEntityPersons() {
    const { entityId, filter } = this.entityPersons.value;
    return this.searchEntityPersons(entityId, filter);
  }

  // Rows of the last search, or none when it was for another entity
  getEntityPersonRows(entityId) {
    const cache = this.entityPersons.value;
    return cache.entityId === Number(entityId) ? cache.persons : [];
  }

  // Row edits only change the cached rows; they are sent by updatePersonEntity
  editEntityPersonRow(person) {
    const persons = this.entityPersons.value.persons;
    const index = persons.findIndex(item => item._rowKey === person._rowKey);
    if (index !== -1) persons[index] = person;
  }

  getUpdatedEntityPersons() {
    const { persons, original } = this.entityPersons.value;

    return persons.filter(person => {
      const item = original.find(row => row._rowKey === person._rowKey);
      return item && (item.status !== person.status || item.notes !== person.notes);
    });
  }

  discardEntityPersonChanges() {
    const cache = this.entityPersons.value;
    cache.persons = JSON.parse(JSON.stringify(cache.original));
  }

  addPersonEntity(personId, entityId, status = 'planejado', notes = '') {
    return post(`/entity/${entityId}/person`, { person_id: personId, status, notes });
  }

  // only status and notes are editable; the ids go in the URL
  updatePersonEntity(personId, entityId, { status, notes }) {
    return put(`/entity/${entityId}/person/${personId}`, { status, notes });
  }

  async removePersonEntity(personId, entityId) {
    const response = await del(`/entity/${entityId}/person/${personId}`);
    const cache = this.entityPersons.value;

    if (response.ok && cache.entityId === Number(entityId)) {
      const keep = person => Number(person.person_id) !== Number(personId);
      cache.persons = cache.persons.filter(keep);
      cache.original = cache.original.filter(keep);
    }

    return response;
  }

  // CSV import: links the members of a created family to the entity of their
  // CSV line. persons: the imported persons ({ name, cpf, entity: { name, status } | null });
  // entities: the entities from getEntities. Members are found by CPF, or by
  // name when the line has no CPF. Returns one { name, ok, message } per person with an entity.
  async addImportedEntities(familyId, persons, entities) {
    const withEntity = persons.filter(person => person.entity);
    if (!withEntity.length) {
      return [];
    }

    const membersResponse = await familiesObj.getMembers(familyId);
    if (!membersResponse.ok) {
      return withEntity.map(person => ({
        name: person.name,
        ok: false,
        message: `não foi possível carregar os membros: ${membersResponse.message}`
      }));
    }

    const members = membersResponse.data ?? [];
    const cpfKey = cpf => String(cpf ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '');
    const results = [];

    for (const person of withEntity) {
      const { name: entityName, status: rawStatus } = person.entity;
      const fail = message => results.push({ name: person.name, ok: false, message });

      const entity = csvHandler.findOption(entityName, entities, ['name']);
      if (!entity) {
        fail(`entidade "${entityName}" não encontrada`);
        continue;
      }

      const status = familiesObj.normalizeEntityStatus(rawStatus);
      if (!status) {
        fail(`status "${rawStatus}" inválido`);
        continue;
      }

      const cpf = cpfKey(person.cpf);
      const member = cpf
        ? members.find(item => cpfKey(item.cpf) === cpf)
        : members.find(item => csvHandler.normalizeText(item.name) === csvHandler.normalizeText(person.name));
      if (!member) {
        fail('membro não encontrado na família cadastrada');
        continue;
      }

      const response = await this.addPersonEntity(member.person_id, entity.id, status);
      results.push({
        name: person.name,
        ok: response.ok,
        message: response.ok ? `vinculado à entidade ${entity.name}` : response.message
      });
    }

    return results;
  }

  // Entity person presence logs (/entity/:entityId/log)
  async getEntityPersonLogs(entityId, filter = {}) {
    const queryString = buildQueryString(filter);
    const url = `/entity/${entityId}/log` + (queryString ? `?${queryString}` : '');
    const response = await get(url);
    if (!response.ok) response.data = [];
    return response;
  }

  addEntityPersonLog(entityId, log) {
    return post(`/entity/${entityId}/log`, log);
  }

  updateEntityPersonLog(entityId, logId, data) {
    return put(`/entity/${entityId}/log/${logId}`, data);
  }

  removeEntityPersonLog(entityId, logId) {
    return del(`/entity/${entityId}/log/${logId}`);
  }
}

export default new entityManager();
