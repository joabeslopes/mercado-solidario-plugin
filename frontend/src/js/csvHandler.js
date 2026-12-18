// CSV helper: never shows popups, the component decides what to show.
// Values are separated by the separator (';' by default); since values are not
// quoted, the separator inside a text value is replaced by ',' and line breaks
// by spaces, so each record stays on one line.
export default class csvHandler {
  constructor(separator = ';') {
    this.separator = separator;
  }

  // Default file name for an export: export_{timestamp}.csv
  static defaultFileName() {
    return `export_${Date.now()}.csv`;
  }

  // Lowercase, without accents, with spaces, '_' and '-' collapsed to one space,
  // to compare text typed by users (e.g. "Data_Nascimento" and "data de nascimento")
  static normalizeText(text) {
    return String(text ?? '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[\s_-]+/g, ' ')
      .trim()
      .toLowerCase();
  }

  // First option whose `keys` (string or array of strings) match the text
  // after normalization; null when nothing matches or the text is empty
  static findOption(text, options, keys = ['value', 'label']) {
    const normalized = csvHandler.normalizeText(text);
    if (!normalized) {
      return null;
    }

    return options.find(option =>
      keys
        .flatMap(key => option[key] ?? [])
        .some(candidate => csvHandler.normalizeText(candidate) === normalized)
    ) ?? null;
  }

  sanitize(value) {
    if (value === null || value === undefined) {
      return '';
    }

    const replacement = this.separator === ',' ? ';' : ',';

    return String(value)
      .replaceAll(this.separator, replacement)
      .replace(/\r\n|\r|\n/g, ' ');
  }

  // headers: array of column titles; rows: array of arrays of values
  stringify(headers, rows) {
    return [headers, ...rows]
      .map(row => row.map(value => this.sanitize(value)).join(this.separator))
      .join('\r\n');
  }

  // Saves the content through the browser's standard download
  download(content, fileName = csvHandler.defaultFileName()) {
    // BOM so spreadsheet apps read accents as UTF-8
    const blob = new Blob(['\uFEFF' + content], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = fileName;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);

    return fileName;
  }

  export(headers, rows, fileName = csvHandler.defaultFileName()) {
    return this.download(this.stringify(headers, rows), fileName);
  }

  // Reads a File (from an input) as UTF-8 text, without the BOM
  async readFile(file) {
    const text = await file.text();
    return text.replace(/^\uFEFF/, '');
  }

  // Splits the text into records of values. Values may be quoted ("a;b"),
  // with "" as an escaped quote, so separators and line breaks inside quotes
  // stay in the value. Values are trimmed and blank lines are skipped.
  parse(text) {
    if (!this.separator) {
      throw new Error('O separador não pode ser vazio.');
    }

    const records = [];
    let record = [];
    let value = '';
    let inQuotes = false;

    const endValue = () => {
      record.push(value.trim());
      value = '';
    };

    const endRecord = () => {
      endValue();
      if (record.some(item => item !== '')) {
        records.push(record);
      }
      record = [];
    };

    for (let i = 0; i < text.length; i++) {
      const char = text[i];

      if (inQuotes) {
        if (char === '"' && text[i + 1] === '"') {
          value += '"';
          i++;
        } else if (char === '"') {
          inQuotes = false;
        } else {
          value += char;
        }
      } else if (char === '"') {
        inQuotes = true;
      } else if (text.startsWith(this.separator, i)) {
        endValue();
        i += this.separator.length - 1;
      } else if (char === '\r' || char === '\n') {
        if (char === '\r' && text[i + 1] === '\n') {
          i++;
        }
        endRecord();
      } else {
        value += char;
      }
    }

    endRecord();

    return records;
  }

  // First record of the text: the column names
  parseHeaders(text) {
    return this.parse(text)[0] ?? [];
  }

  // { headers, rows }: rows are arrays of values in the headers' order
  parseWithHeaders(text) {
    const [headers = [], ...rows] = this.parse(text);
    return { headers, rows };
  }
}
