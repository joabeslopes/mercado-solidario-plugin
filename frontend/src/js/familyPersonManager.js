import { get, post, del, put } from './myApiClient';
import showPopup from './myPopup';

class familyPersonManager {

  async getMembers(familyId) {
    const response = await get(`/family/${familyId}/person`);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return [];
    }
  }

  async addMember(familyId, member) {
    const response = await post(`/family/${familyId}/person`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async updateMember(familyId, member) {
    const personId = member.person_id || member.id;
    const response = await put(`/family/${familyId}/person/${personId}`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async removeMember(familyId, personId) {
    const response = await del(`/family/${familyId}/person/${personId}`);
    if (response.ok) {
      showPopup('Sucesso', 'Membro removido');
      return true;
    } else {
      showPopup('Erro', response.message);
      return false;
    }
  }
}

export default new familyPersonManager();
