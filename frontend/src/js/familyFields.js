// Field definitions shared by FamilyInputs (forms) and FamilyDataTable (columns).
// Keys follow the FamilyDataTable column shape: field, header, editor, mask, placeholder, options...
// `editor` can be: input, input-mask, number, select, textarea

// Option values match the keys stored by the API (lowercase, without accents)
export const entityPersonStatusOptions = [
  { value: 'planejado', label: 'Planejado' },
  { value: 'ativo', label: 'Ativo' },
  { value: 'concluido', label: 'Concluido' },
  { value: 'inativo', label: 'Inativo' }
];

export const entityPersonLogRegistryOptions = [
  { value: 'presente', label: 'Presente' },
  { value: 'ausente', label: 'Ausente' }
];

export const periodOptions = [
  { label: '1 (Janeiro a Junho)', value: 1 },
  { label: '2 (Julho a Dezembro)', value: 2 },
  { label: 'Todos', value: '' }
];

export const statusFilterOptions = [
  ...entityPersonStatusOptions,
  { value: '', label: 'Todos' }
];

export const RELATION_TITULAR = 'titular';
export const RELATION_DEFAULT = 'outros';

export const titularRelationOption = { value: RELATION_TITULAR, label: 'Titular' };

// Options a member can be assigned to; titular is set only by the system
export const relationOptions = [
  { value: 'pai', label: 'Pai' },
  { value: 'mae', label: 'Mãe' },
  { value: 'irma(o)', label: 'Irmã(o)' },
  { value: 'filha(o)', label: 'Filha(o)' },
  { value: 'neta(o)', label: 'Neta(o)' },
  { value: 'prima(o)', label: 'Prima(o)' },
  { value: 'conjuge', label: 'Cônjuge' },
  { value: RELATION_DEFAULT, label: 'Outros' }
];

export function getRelationLabel(relation) {
  const option = [titularRelationOption, ...relationOptions].find(
    item => item.value === relation
  );
  return option ? option.label : relation;
}

// Select options must match by type; the API may return the period as a string
export function normalizePeriod(period) {
  if (period === '' || period === null || period === undefined) {
    return '';
  }

  const numericPeriod = Number(period);
  return numericPeriod === 1 || numericPeriod === 2 ? numericPeriod : period;
}

const familyFields = {
  year: {
    field: 'year',
    header: 'Ano',
    editor: 'number'
  },
  period: {
    field: 'period',
    header: 'Período',
    editor: 'select',
    options: periodOptions,
    placeholder: 'Selecione o período'
  },
  status: {
    field: 'status',
    header: 'Status',
    editor: 'select',
    options: statusFilterOptions,
    placeholder: 'Selecione o status'
  },
  addr_cep: {
    field: 'addr_cep',
    header: 'CEP',
    editor: 'input-mask',
    mask: '99999-999'
  },
  addr_number: {
    field: 'addr_number',
    header: 'Número da casa',
    editor: 'number'
  },
  addr_compl: {
    field: 'addr_compl',
    header: 'Complemento do endereço',
    editor: 'input'
  },
  notes: {
    field: 'notes',
    header: 'Observações',
    editor: 'textarea',
    rows: 3
  },
  name: {
    field: 'name',
    header: 'Nome',
    editor: 'input',
    placeholder: 'Nome completo'
  },
  cpf: {
    field: 'cpf',
    header: 'CPF',
    editor: 'input-mask',
    mask: '999.999.999-99',
    placeholder: '000.000.000-00'
  },
  phone: {
    field: 'phone',
    header: 'Telefone',
    editor: 'input-mask',
    mask: '(99) 99999-9999',
    placeholder: '(00) 00000-0000'
  },
  birth_date: {
    field: 'birth_date',
    header: 'Data de Nascimento',
    editor: 'input-mask',
    mask: '99/99/9999',
    placeholder: 'Ex: 01/12/1999'
  }
};

export default familyFields;

// Fields a CSV column can be imported into: `target` says whether the value
// belongs to the family or to the person of that line. `value` is unique.
// family.id only groups the lines of the same family; it is not saved.
// entity.* is the entity of the person of that line, added after the family is
// created when both the entity name and the status are filled.
export const FAMILY_ID_IMPORT_FIELD = 'family.id';
export const RELATION_IMPORT_FIELD = 'person.relation';

// CSV column names also recognized for each field, besides its label, header and field name
const importFieldAliases = {
  'family.id': ['familia', 'id familia', 'id da familia', 'codigo familia', 'codigo da familia'],
  'family.period': ['semestre'],
  'family.addr_number': ['numero', 'nº', 'no'],
  'family.addr_compl': ['complemento'],
  'family.notes': ['obs', 'observacao', 'observacoes'],
  'person.name': ['nome completo'],
  'person.phone': ['celular', 'tel', 'fone', 'whatsapp'],
  'person.birth_date': ['nascimento', 'data nascimento', 'data de nasc'],
  'person.relation': ['relacao', 'parentesco', 'grau de parentesco'],
  'entity.name': ['nome entidade', 'nome da entidade'],
  'entity.status': ['status entidade', 'status da entidade', 'status na entidade']
};

const importTargetLabels = {
  family: 'Família',
  person: 'Membro',
  entity: 'Entidade'
};

function importOption(target, field, header, label = header) {
  const value = `${target}.${field}`;

  return {
    value,
    target,
    field,
    header,
    label: `${importTargetLabels[target]} - ${label}`,
    aliases: importFieldAliases[value] ?? []
  };
}

export const importFieldOptions = [
  importOption('family', 'id', 'ID'),
  ...['year', 'period', 'addr_cep', 'addr_number', 'addr_compl', 'notes'].map(field =>
    importOption('family', field, familyFields[field].header)
  ),
  ...['name', 'cpf', 'phone', 'birth_date'].map(field =>
    importOption('person', field, familyFields[field].header)
  ),
  importOption('person', 'relation', 'Relação'),
  importOption('entity', 'name', 'Entidade', 'Nome'),
  importOption('entity', 'status', 'Status')
];
