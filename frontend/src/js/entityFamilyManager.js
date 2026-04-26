import { get, post, del, put } from './myApiClient';
import showPopup from './myPopup';

class entityFamilyManager {
  async getFamilyEntities(familyId) {
    const response = await get(`/families/${familyId}/entities`);
    if (response.ok) {
      return response.data;
    } else {
      return [];
    }
  }

  async addFamilyEntity(familyId, entityId, status = 'planned', notes = '') {
    const response = await post(`/families/${familyId}/entities`, { family_id: familyId, entity_id: entityId, status, notes });
    if (response.ok) {
      showPopup('Sucesso', 'Entidade associada com sucesso');
      return response.data;
    } else {
      showPopup('Erro ao associar entidade', response.message);
      return null;
    }
  }

  async updateFamilyEntity(familyId, entityId, data) {
    const response = await put(`/families/${familyId}/entities/${entityId}`, data);
    if (response.ok) {
      showPopup('Sucesso', 'Relação atualizada com sucesso');
      return true;
    } else {
      showPopup('Erro ao atualizar relação', response.message);
      return false;
    }
  }

  async removeFamilyEntity(familyId, entityId) {
    const response = await del(`/families/${familyId}/entities/${entityId}`, { family_id: familyId, entity_id: entityId });
    if (response.ok) {
      showPopup('Sucesso', 'Associação removida com sucesso');
      return true;
    } else {
      showPopup('Erro ao remover associação', response.message);
      return false;
    }
  }
}

export default new entityFamilyManager();