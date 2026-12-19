import { ref } from 'vue';
import { get, post, put, del, buildQueryString } from './myApiClient';
import csvHandler from './csvHandler';
import {
  RELATION_DEFAULT,
  RELATION_TITULAR,
  titularRelationOption,
  relationOptions,
  entityPersonStatusOptions,
  importFieldOptions,
  FAMILY_ID_IMPORT_FIELD,
  RELATION_IMPORT_FIELD,
  normalizePeriod
} from './familyFields';

// API helper: never shows popups. Every request method returns the myApiClient
// response { ok, status, message, data }; the component decides what to show.
class familyManager {

  families = ref([]);

  // Family CRUD (/family)

  getEmptyFamily(){
    const date = new Date();
    const period = date.getMonth() < 6 ? 1 : 2;

    return {
      'id': '',
      'year': date.getFullYear(),
      'period': period,
      'name': '',
      'cpf': '',
      'phone': '',
      'birth_date': '',
      'addr_cep': '',
      'addr_number': '',
      'addr_compl': '',
      'notes': ''
    };
  };

  // convert DD/MM/YYYY (user) to YYYY-MM-DD (API)
  formatDateToApi(dateStr) {
    if (dateStr && typeof dateStr === 'string' && dateStr.includes('/')) {
      const parts = dateStr.split('/');
      if (parts.length === 3) {
        return `${parts[2]}-${parts[1]}-${parts[0]}`;
      }
    }
    return dateStr;
  }

  // convert YYYY-MM-DD (API) to DD/MM/YYYY (user)
  formatDateToUser(dateStr) {
    if (dateStr && typeof dateStr === 'string' && dateStr.includes('-')) {
      const parts = dateStr.split('-');
      if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
      }
    }
    return dateStr;
  }

  // members must include the titular; person data is sent only inside persons
  async sendFamily(family, members = []){
    const { year, period, addr_cep, addr_number, addr_compl, notes } = family;

    const persons = (Array.isArray(members) ? members : []).map(m => ({
      name: m.name,
      cpf: m.cpf || null,
      phone: m.phone || null,
      birth_date: this.formatDateToApi(m.birth_date),
      relation: m.relation || RELATION_DEFAULT
    }));

    const request = {
      'newFamily': {
        year,
        period,
        addr_cep,
        addr_number,
        addr_compl,
        notes,
        persons
      }
    };

    const response = await post('/family', request);

    if (response.ok){
      const addedFamily = {...response.data};
      addedFamily.birth_date = this.formatDateToUser(addedFamily.birth_date);

      this.families.value.push(addedFamily);
      response.data = addedFamily;
    };

    return response;
  };

  async deleteFamily(id){
    const response = await del(`/family/${id}`);
  
    if (response.ok){
      for (const index in this.families.value) {
        const family = this.families.value[index];
        if (family.id == id){
          this.families.value.splice(index, 1);
        };
      };
    };

    return response;
  };

  async searchFamilies(filter){
    const isEmptyFilter = filter === null || filter === undefined || typeof filter !== 'object' || Object.keys(filter).length === 0;
    const queryString = buildQueryString(isEmptyFilter ? { year: new Date().getFullYear() } : filter);
    const response = await get(`/family?${queryString}`);

    if (response.ok){
      response.data.forEach(family => {
        family.birth_date = this.formatDateToUser(family.birth_date);
      });
      this.families.value = response.data;
    };

    return response;
  };

  // sends only the family fields; person data is updated through the member endpoints
  async updateFamily(family){
    const { id, year, period, addr_cep, addr_number, addr_compl, notes } = family;

    const request = {
      'updatedFamily': {
        year,
        period,
        addr_cep,
        addr_number,
        addr_compl,
        notes
      }
    };

    return put(`/family/${id}`, request);
  };

  // Family members (/family/:familyId/person)
  getMembers(familyId) {
    return get(`/family/${familyId}/person`);
  }

  addMember(familyId, member) {
    return post(`/family/${familyId}/person`, member);
  }

  // the ids go in the URL; member holds only the person data and relation
  updateMember(familyId, personId, member) {
    return put(`/family/${familyId}/person/${personId}`, member);
  }

  removeMember(familyId, personId) {
    return del(`/family/${familyId}/person/${personId}`);
  }

  // CSV import

  // Relation typed in the CSV (value or label, e.g. "Mãe" or "mae") to its
  // option value; '' when empty, RELATION_DEFAULT when not recognized
  normalizeRelation(relation) {
    if (!csvHandler.normalizeText(relation)) {
      return '';
    }

    const option = csvHandler.findOption(relation, [titularRelationOption, ...relationOptions]);
    return option ? option.value : RELATION_DEFAULT;
  }

  // Entity status typed in the CSV (value or label, e.g. "Concluído") to its
  // option value; null when not recognized
  normalizeEntityStatus(status) {
    const option = csvHandler.findOption(status, entityPersonStatusOptions);
    return option ? option.value : null;
  }

  newImportedFamily() {
    const { year, period } = this.getEmptyFamily();

    return {
      id: '',
      year,
      period,
      addr_cep: '',
      addr_number: '',
      addr_compl: '',
      notes: '',
      persons: []
    };
  }

  // rows: CSV records (arrays of values) without the header line.
  // columns: [{ index, field }] from CsvImport, field being an importFieldOptions
  // value or null when the column is ignored.
  // Lines are grouped into families by the family id column; without it, a
  // titular line starts a new family and the following lines are its members;
  // without the relation column either, each line is a family with its titular.
  buildFamiliesFromCsv(rows, columns) {
    const mapped = columns
      .filter(column => column.field)
      .map(column => ({
        index: column.index,
        option: importFieldOptions.find(option => option.value === column.field)
      }))
      .filter(column => column.option);

    const hasFamilyId = mapped.some(column => column.option.value === FAMILY_ID_IMPORT_FIELD);
    const hasRelation = mapped.some(column => column.option.value === RELATION_IMPORT_FIELD);

    const families = [];
    const familiesById = new Map();
    let current = null;

    for (const row of rows) {
      const familyData = {};
      const person = {};
      const entity = {};

      for (const { index, option } of mapped) {
        const value = row[index] ?? '';
        if (option.target === 'family') {
          familyData[option.field] = value;
        } else if (option.target === 'entity') {
          entity[option.field] = value;
        } else {
          person[option.field] = value;
        }
      }

      if ('year' in familyData && familyData.year !== '' && !isNaN(familyData.year)) {
        familyData.year = Number(familyData.year);
      }
      if ('period' in familyData) {
        familyData.period = normalizePeriod(familyData.period);
      }
      person.relation = this.normalizeRelation(person.relation);

      // Pick the family this line belongs to
      let family;
      if (hasFamilyId) {
        const key = familyData.id;
        family = key ? familiesById.get(key) : null;
        if (!family) {
          family = this.newImportedFamily();
          if (key) {
            familiesById.set(key, family);
          }
          families.push(family);
        }
      } else if (hasRelation && current && person.relation !== RELATION_TITULAR) {
        family = current;
      } else {
        family = this.newImportedFamily();
        families.push(family);
      }
      current = family;

      // Family values: the first non-empty value of each field wins
      family.importedFields ??= new Set();
      for (const [field, value] of Object.entries(familyData)) {
        if (value !== '' && !family.importedFields.has(field)) {
          family[field] = value;
          family.importedFields.add(field);
        }
      }

      // Lines with only family values add no person
      const hasPersonData = ['name', 'cpf', 'phone', 'birth_date'].some(field => person[field]);
      if (!hasPersonData) {
        continue;
      }

      // Without a relation, the first person of the family is the titular
      if (!person.relation) {
        person.relation = family.persons.length ? RELATION_DEFAULT : RELATION_TITULAR;
      }

      family.persons.push({
        name: person.name ?? '',
        cpf: person.cpf ?? '',
        phone: person.phone ?? '',
        birth_date: person.birth_date ?? '',
        relation: person.relation,
        // Only one entity per member, and only when both columns are filled
        entity: entity.name && entity.status ? { name: entity.name, status: entity.status } : null
      });
    }

    families.forEach(family => delete family.importedFields);

    return families;
  }
};

export default new familyManager();
