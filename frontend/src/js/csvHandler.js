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
}
