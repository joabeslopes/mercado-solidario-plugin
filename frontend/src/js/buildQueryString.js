// Builds a query string with only the filled filter values
// (null, undefined and blank strings are skipped; strings are trimmed).
export default function buildQueryString(filter = {}) {
  const params = new URLSearchParams();

  Object.entries(filter).forEach(([key, value]) => {
    if (value === null || value === undefined) return;

    if (typeof value === 'string') {
      value = value.trim();
      if (value === '') return;
    }

    params.append(key, value);
  });

  return params.toString();
}
