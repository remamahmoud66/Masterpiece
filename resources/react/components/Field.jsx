// One form field: its label, the input (children), and the server's error under it in red.
// errors is Laravel's answer: { name: ['The name field is required.'] }
export default function Field({ name, label, errors, className = 'field', style, children }) {
  const error = errors?.[name]?.[0];
  return (
    <div className={className} style={style}>
      {label && <label htmlFor={name}>{label}</label>}
      {children}
      {error && <p className="error">{error}</p>}
    </div>
  );
}

// The errors without one field's: a field loses its red error as soon as it is changed
export function withoutError(errors, name) {
  const next = { ...errors };
  delete next[name];
  return next;
}

// The class for an input: red when the server refused it
export function inputClass(base, errors, name) {
  return base + (errors?.[name] ? ' is-invalid' : '');
}
