import { get, post, put, del } from './myApiClient';
import buildQueryString from './buildQueryString';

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
    return put('/entity', {
      id: entity.id,
      entity: { name: entity.name }
    });
  }

  deleteEntity(id) {
    return del('/entity', { id });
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
    return post(`/entity/${entityId}/person`, { person_id: personId, entity_id: entityId, status, notes });
  }

  updatePersonEntity(personId, entityId, data) {
    return put(`/entity/${entityId}/person/${personId}`, data);
  }

  removePersonEntity(personId, entityId) {
    return del(`/entity/${entityId}/person/${personId}`, { person_id: personId, entity_id: entityId });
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
    return post(`/entity/${entityId}/log`, { ...log, entity_id: entityId });
  }

  updateEntityPersonLog(entityId, logId, data) {
    return put(`/entity/${entityId}/log/${logId}`, data);
  }

  removeEntityPersonLog(entityId, logId) {
    return del(`/entity/${entityId}/log/${logId}`, { id: logId, entity_id: entityId });
  }
}

export default new entityManager();
