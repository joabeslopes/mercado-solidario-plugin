import { get, post, put, del, buildQueryString } from './myApiClient';

// API helper: never shows popups. Every request method returns the myApiClient
// response { ok, status, message, data }; the component decides what to show.
class entityManager {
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
    if (!response.ok) response.data = [];
    return response;
  }

  addPersonEntity(personId, entityId, status = 'planejado', notes = '') {
    return post(`/entity/${entityId}/person`, { person_id: personId, status, notes });
  }

  // only status and notes are editable; the ids go in the URL
  updatePersonEntity(personId, entityId, { status, notes }) {
    return put(`/entity/${entityId}/person/${personId}`, { status, notes });
  }

  removePersonEntity(personId, entityId) {
    return del(`/entity/${entityId}/person/${personId}`);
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
