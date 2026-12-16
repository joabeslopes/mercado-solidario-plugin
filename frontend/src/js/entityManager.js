import { get, post, put, del } from './myApiClient';
import showPopup from './myPopup';
import buildQueryString from './buildQueryString';

class entityManager {
  // Entity CRUD (/entity)
  async getEntities() {
    const response = await get('/entity');
    if (response.ok) {
      // API returns an object indexed by ID, we map it to an array
      return Object.values(response.data);
    } else {
      showPopup('Erro', response.message);
      return [];
    }
  }

  async createEntity(name) {
    const response = await post('/entity', {
      entity: { name }
    });

    if (response.ok) {
      showPopup('Sucesso', 'Entidade cadastrada');
      return response.data;
    }

    showPopup('Erro', response.message);
    return null;
  }

  async updateEntity(entity) {
    const response = await put('/entity', {
      id: entity.id,
      entity: { name: entity.name }
    });

    if (response.ok) {
      showPopup('Sucesso', 'Entidade atualizada');
      return response.data;
    }

    showPopup('Erro', response.message);
    return null;
  }

  async deleteEntity(id) {
    const response = await del('/entity', { id });

    if (response.ok) {
      showPopup('Sucesso', 'Entidade deletada');
      return true;
    }

    showPopup('Erro', response.message);
    return false;
  }

  // Entity <-> person relations (/entity/:entityId/person)
  async getPersonEntities(personId) {
    const response = await get(`/entity/person/${personId}`);
    if (response.ok) {
      return response.data;
    } else {
      return [];
    }
  }

  async getEntityPersons(entityId, filter = {}) {
    const queryString = buildQueryString(filter);
    const url = `/entity/${entityId}/person` + (queryString ? `?${queryString}` : '');
    const response = await get(url);
    if (response.ok) {
      return response.data;
    } else {
      return [];
    }
  }

  async addPersonEntity(personId, entityId, status = 'planejado', notes = '') {
    const response = await post(`/entity/${entityId}/person`, { person_id: personId, entity_id: entityId, status, notes });
    if (response.ok) {
      showPopup('Sucesso', 'Entidade associada com sucesso');
      return response.data;
    } else {
      showPopup('Erro ao associar entidade', response.message);
      return null;
    }
  }

  async updatePersonEntity(personId, entityId, data) {
    const response = await put(`/entity/${entityId}/person/${personId}`, data);
    if (response.ok) {
      showPopup('Sucesso', 'Relação atualizada com sucesso');
      return true;
    } else {
      showPopup('Erro ao atualizar relação', response.message);
      return false;
    }
  }

  async removePersonEntity(personId, entityId) {
    const response = await del(`/entity/${entityId}/person/${personId}`, { person_id: personId, entity_id: entityId });
    if (response.ok) {
      showPopup('Sucesso', 'Associação removida com sucesso');
      return true;
    } else {
      showPopup('Erro ao remover associação', response.message);
      return false;
    }
  }

  // Entity person presence logs (/entity/:entityId/log)
  async getEntityPersonLogs(entityId, filter = {}) {
    const queryString = buildQueryString(filter);
    const url = `/entity/${entityId}/log` + (queryString ? `?${queryString}` : '');
    const response = await get(url);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro ao buscar registros', response.message);
      return [];
    }
  }

  async addEntityPersonLog(entityId, log) {
    const response = await post(`/entity/${entityId}/log`, { ...log, entity_id: entityId });
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro ao salvar registro', response.message);
      return null;
    }
  }

  async updateEntityPersonLog(entityId, logId, data) {
    const response = await put(`/entity/${entityId}/log/${logId}`, data);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro ao atualizar registro', response.message);
      return null;
    }
  }

  async removeEntityPersonLog(entityId, logId) {
    const response = await del(`/entity/${entityId}/log/${logId}`, { id: logId, entity_id: entityId });
    if (response.ok) {
      showPopup('Sucesso', 'Registro removido com sucesso');
      return true;
    } else {
      showPopup('Erro ao remover registro', response.message);
      return false;
    }
  }
}

export default new entityManager();