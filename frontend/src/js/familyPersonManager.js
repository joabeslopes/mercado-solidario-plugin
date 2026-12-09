import { get, post, del, put } from './myApiClient';
import showPopup from './myPopup';

class familyPersonManager {

  async getMembers(familyId) {
    const response = await get(`/families/${familyId}/members`);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return [];
    }
  }

  async addMember(familyId, member) {
    const response = await post(`/families/${familyId}/members`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async updateMember(familyId, member) {
    const personId = member.person_id || member.id;
    const response = await put(`/families/${familyId}/members/${personId}`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async removeMember(familyId, personId) {
    const response = await del(`/families/${familyId}/members/${personId}`);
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
