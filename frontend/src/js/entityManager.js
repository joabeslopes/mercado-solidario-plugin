import { get, post, put, del } from './myApiClient';
import showPopup from './myPopup';

class entityManager {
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
}

export default new entityManager();