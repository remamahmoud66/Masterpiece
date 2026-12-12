import { useEffect, useState } from 'react';
import { useLocation } from 'react-router';
import Modal from '../components/Modal.jsx';
import { withoutError } from '../components/Field.jsx';
import { api, t, tc } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';
import { EmptyRow, LoadingRow, nameIn, useDebounced } from './parts.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';

/**
 * One reusable table + form for products, baskets, ready-made gifts and greeting cards
 * (the React version of Salla.crud in the old admin.js). It talks to a Laravel apiResource:
 *   GET endpoint (?search=&filters)   the rows
 *   POST endpoint                     a new one
 *   POST endpoint/{id} + _method=PUT  a change (files only travel with POST; Laravel reads _method)
 *   DELETE endpoint/{id}              remove it
 *
 * props:
 *   endpoint  '/api/admin/products'
 *   newLabel  the button and the form's title for a new one
 *   filters   [{ name, label, options: [{ value, label }] }]   drop-downs above the table
 *   columns   [{ label, render: (row) => JSX }]
 *   fields    [{ name, label, type, options, default, full, dir, step }]
 *             type: text (default) · number · textarea · select · toggle · checks · color · items · images
 *   products  for the "items" field: [{ id, name, price }]
 */
export default function Crud({ endpoint, newLabel, filters = [], columns, fields, products = [] }) {
  const toast = useToast();
  const location = useLocation();
  const [rows, setRows] = useState(null);
  const [search, setSearch] = useState('');
  // start with the filters in the address (a notification opens /admin/products?stock=low)
  const [chosen, setChosen] = useState(() => Object.fromEntries(new URLSearchParams(location.search)));
  const [editing, setEditing] = useState(undefined); // undefined: no form · null: a new one · a row: change it
  const query = useDebounced(search.trim());
  const paged = usePaged(rows, query + JSON.stringify(chosen));

  function load() {
    const params = { ...chosen };
    if (query) params.search = query;
    api('GET', endpoint + '?' + new URLSearchParams(params))
      .then((res) => setRows(res.data))
      .catch((err) => toast.error(err));
  }

  useEffect(load, [query, chosen]);

  function choose(name, value) {
    const next = { ...chosen };
    if (value) next[name] = value;
    else delete next[name];
    setChosen(next);
  }

  async function remove(row) {
    if (!confirm(t('Delete “:name”? Old orders keep their copy.', { name: nameIn(row) }))) return;
    try {
      toast((await api('DELETE', endpoint + '/' + row.id)).message);
      load();
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <>
      <div className="toolbar-a">
        <div className="search">
          <i className="bi bi-search"></i>
          <input
            className="input"
            type="search"
            placeholder={t('Search…')}
            aria-label={t('Search…')}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        {filters.map((f) => (
          <select
            key={f.name}
            className="select"
            aria-label={f.label}
            value={chosen[f.name] || ''}
            onChange={(e) => choose(f.name, e.target.value)}
          >
            <option value="">{f.label}</option>
            {f.options.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </select>
        ))}
        <span className="spacer"></span>
        {rows && <span className="muted">{tc(':count item|:count items', rows.length)}</span>}
        <button type="button" className="btn btn-accent btn-sm" onClick={() => setEditing(null)}>
          <i className="bi bi-plus-lg"></i>
          {newLabel}
        </button>
      </div>

      <div className="table-wrap">
        <table className="t">
          <thead>
            <tr>
              <th className="num">#</th>
              {columns.map((c) => (
                <th key={c.label}>{c.label}</th>
              ))}
              <th></th>
            </tr>
          </thead>
          <tbody>
            {!rows && <LoadingRow colSpan={columns.length + 2} />}
            {rows?.length === 0 && <EmptyRow colSpan={columns.length + 2} />}
            {paged.items?.map((row, i) => (
              <tr key={row.id}>
                <td className="num">{paged.from + i + 1}</td>
                {columns.map((c) => (
                  <td key={c.label}>{c.render(row)}</td>
                ))}
                <td>
                  <div className="row-actions">
                    <button
                      type="button"
                      className="icon-btn"
                      title={t('Edit')}
                      aria-label={t('Edit') + (row.name ? ' — ' + nameIn(row) : '')}
                      onClick={() => setEditing(row)}
                    >
                      <i className="bi bi-pencil"></i>
                    </button>
                    <button
                      type="button"
                      className="icon-btn"
                      title={t('Delete')}
                      aria-label={t('Delete') + (row.name ? ' — ' + nameIn(row) : '')}
                      onClick={() => remove(row)}
                    >
                      <i className="bi bi-trash3"></i>
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        <Pager {...paged} summary />
      </div>

      {editing !== undefined && (
        <CrudForm
          row={editing}
          endpoint={endpoint}
          newLabel={newLabel}
          fields={fields}
          products={products}
          onClose={() => setEditing(undefined)}
          onSaved={() => {
            setEditing(undefined);
            load();
          }}
          onImageRemoved={load}
        />
      )}
    </>
  );
}

// The form in a window: a new row (row = null) or a change to one
function CrudForm({ row, endpoint, newLabel, fields, products, onClose, onSaved, onImageRemoved }) {
  const toast = useToast();
  // every field starts with the row's value, or its default for a new one
  const [values, setValues] = useState(() =>
    Object.fromEntries(
      fields.map((f) => {
        if (row) return [f.name, row[f.name] ?? ''];
        if (f.type === 'checks') return [f.name, []];
        if (f.type === 'items') return [f.name, products.length ? [{ id: products[0].id, quantity: 1 }] : []];
        if (f.type === 'contents') return [f.name, [{ name: '', name_ar: '', quantity: 1 }]];
        if (f.type === 'select') return [f.name, f.default ?? f.options[0]?.value ?? '']; // starts on the first choice
        return [f.name, f.default ?? (f.type === 'toggle' ? false : '')];
      }),
    ),
  );
  const [images, setImages] = useState(row?.images || []); // photos already saved
  const [newFiles, setNewFiles] = useState([]); // [{ file, preview }] chosen now
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);

  // clean the small preview addresses when the window closes
  useEffect(() => () => newFiles.forEach((f) => URL.revokeObjectURL(f.preview)), [newFiles]);

  function set(name, value) {
    setValues((old) => ({ ...old, [name]: value }));
    setErrors((old) => withoutError(old, name));
  }

  // list is a plain array (copied in onChange): emptying the input afterwards also empties its FileList
  function addFiles(list) {
    setNewFiles((old) => [...old, ...[...list].map((file) => ({ file, preview: URL.createObjectURL(file) }))]);
  }

  async function removeImage(id) {
    try {
      await api('DELETE', '/api/admin/images/' + id);
      setImages(images.filter((img) => img.id !== id));
      onImageRemoved();
    } catch (err) {
      toast.error(err);
    }
  }

  async function save(e) {
    e.preventDefault();
    const data = new FormData();
    fields.forEach((f) => {
      const value = values[f.name];
      if (f.type === 'images') return;
      if (f.type === 'checks')
        data.append(f.name, JSON.stringify(value)); // a list travels as JSON
      else if (f.type === 'contents')
        data.append(
          f.name,
          JSON.stringify(
            value
              .map((c) => ({
                name: c.name.trim(),
                name_ar: (c.name_ar || '').trim(),
                quantity: Number(c.quantity) || 1,
              }))
              .filter((c) => c.name),
          ),
        );
      else if (f.type === 'items')
        data.append(f.name, JSON.stringify(value.map((i) => ({ id: Number(i.id), quantity: Number(i.quantity) }))));
      else if (f.type === 'toggle') data.append(f.name, value ? '1' : '0');
      else data.append(f.name, value ?? '');
    });
    newFiles.forEach(({ file }) => data.append('images[]', file));
    if (row) data.append('_method', 'PUT');

    setSending(true);
    try {
      const res = await api('POST', endpoint + (row ? '/' + row.id : ''), data);
      toast(res.message);
      onSaved();
    } catch (err) {
      setErrors(err.errors || {});
      toast.error(err);
      setSending(false);
    }
  }

  const error = (name) => errors[name]?.[0] && <p className="error">{errors[name][0]}</p>;
  // a list's lines answer with keys like contents.2.name: show the first of them under the list
  const listError = (name) => {
    const key = Object.keys(errors).find((k) => k === name || k.startsWith(name + '.'));
    return key && <p className="error">{errors[key][0]}</p>;
  };
  const invalid = (base, name) => base + (errors[name] ? ' is-invalid' : '');

  function input(f) {
    const value = values[f.name];
    const id = 'f-' + f.name;
    switch (f.type) {
      case 'textarea':
        return (
          <textarea
            id={id}
            className={invalid('textarea', f.name)}
            dir={f.dir}
            value={value || ''}
            onChange={(e) => set(f.name, e.target.value)}
          />
        );
      case 'select':
        return (
          <select
            id={id}
            className={invalid('select', f.name)}
            value={value ?? ''}
            onChange={(e) => set(f.name, e.target.value)}
          >
            {f.options.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </select>
        );
      case 'color':
        return (
          <input
            id={id}
            className="input input-color"
            type="color"
            value={value || '#ffffff'}
            onChange={(e) => set(f.name, e.target.value)}
          />
        );
      default:
        return (
          <input
            id={id}
            className={invalid('input', f.name)}
            type={f.type || 'text'}
            step={f.step}
            dir={f.dir}
            value={value ?? ''}
            onChange={(e) => set(f.name, e.target.value)}
          />
        );
    }
  }

  function field(f) {
    const full = f.full ? ' full' : '';
    if (f.type === 'toggle') {
      return (
        <div key={f.name} className={'field' + full}>
          <label className="toggle">
            <input type="checkbox" checked={Boolean(values[f.name])} onChange={(e) => set(f.name, e.target.checked)} />{' '}
            {f.label}
          </label>
        </div>
      );
    }
    if (f.type === 'checks') {
      const list = values[f.name] || [];
      return (
        <div key={f.name} className={'field' + full}>
          <span className="label">{f.label}</span>
          <div className="checks">
            {f.options.map((o) => (
              <label key={o.value} className="checkbox">
                <input
                  type="checkbox"
                  checked={list.includes(o.value)}
                  onChange={(e) =>
                    set(f.name, e.target.checked ? [...list, o.value] : list.filter((v) => v !== o.value))
                  }
                />{' '}
                {o.label}
              </label>
            ))}
          </div>
          {error(f.name)}
        </div>
      );
    }
    if (f.type === 'contents') {
      // what is inside a ready-made package: written lines (English, Arabic, how many), not the shop's products
      const list = values[f.name] || [];
      const change = (i, key, v) =>
        set(
          f.name,
          list.map((line, j) => (j === i ? { ...line, [key]: v } : line)),
        );
      return (
        <div key={f.name} className="field full">
          <label>{f.label}</label>
          <div className="contents-editor">
            <div className="contents-head" aria-hidden="true">
              <span>{t('In English')}</span>
              <span>{t('In Arabic')}</span>
              <span>{t('How many')}</span>
              <span></span>
            </div>
            {list.map((line, i) => (
              <div className="row" key={i}>
                <input
                  className="input"
                  value={line.name}
                  onChange={(e) => change(i, 'name', e.target.value)}
                  placeholder={t('e.g. Butter croissant')}
                  aria-label={t('Piece :n in English', { n: i + 1 })}
                  maxLength={120}
                />
                <input
                  className="input"
                  dir="rtl"
                  value={line.name_ar || ''}
                  onChange={(e) => change(i, 'name_ar', e.target.value)}
                  placeholder="كرواسون بالزبدة"
                  aria-label={t('Piece :n in Arabic', { n: i + 1 })}
                  maxLength={120}
                />
                <input
                  className="input"
                  type="number"
                  min="1"
                  max="99"
                  value={line.quantity}
                  onChange={(e) => change(i, 'quantity', e.target.value)}
                  aria-label={t('How many') + ' — ' + (line.name || i + 1)}
                />
                <button
                  type="button"
                  className="icon-btn"
                  disabled={list.length < 2}
                  aria-label={t('Remove') + ' — ' + (line.name || i + 1)}
                  onClick={() =>
                    set(
                      f.name,
                      list.filter((_, j) => j !== i),
                    )
                  }
                >
                  <i className="bi bi-x"></i>
                </button>
              </div>
            ))}
          </div>
          <button
            type="button"
            className="btn btn-ghost btn-sm add-row"
            onClick={() => set(f.name, [...list, { name: '', name_ar: '', quantity: 1 }])}
          >
            <i className="bi bi-plus"></i>
            {t('Add a piece')}
          </button>
          {listError(f.name)}
        </div>
      );
    }
    if (f.type === 'items') {
      // the products inside a ready-made gift: a product and how many, one line each
      const list = values[f.name] || [];
      const change = (i, key, v) =>
        set(
          f.name,
          list.map((item, j) => (j === i ? { ...item, [key]: Number(v) } : item)),
        );
      return (
        <div key={f.name} className="field full">
          <label>{f.label}</label>
          <div className="items-editor">
            {list.map((item, i) => (
              <div className="row" key={i}>
                <select
                  className="select"
                  value={item.id}
                  onChange={(e) => change(i, 'id', e.target.value)}
                  aria-label={t('Product')}
                >
                  {products.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name} — {p.price}
                    </option>
                  ))}
                </select>
                <input
                  className="input"
                  type="number"
                  min="1"
                  max="10"
                  value={item.quantity}
                  onChange={(e) => change(i, 'quantity', e.target.value)}
                  aria-label={t('Quantity')}
                />
                <button
                  type="button"
                  className="icon-btn"
                  aria-label={
                    t('Remove') + ' — ' + (products.find((p) => String(p.id) === String(item.id))?.name || '')
                  }
                  onClick={() =>
                    set(
                      f.name,
                      list.filter((_, j) => j !== i),
                    )
                  }
                >
                  <i className="bi bi-x"></i>
                </button>
              </div>
            ))}
          </div>
          <button
            type="button"
            className="btn btn-ghost btn-sm add-row"
            onClick={() => set(f.name, [...list, { id: products[0].id, quantity: 1 }])}
          >
            <i className="bi bi-plus"></i>
            {t('Add product')}
          </button>
          {error(f.name)}
        </div>
      );
    }
    if (f.type === 'images') {
      return (
        <div key={f.name} className="field full">
          <label>{f.label}</label>
          <div className="img-grid">
            {images.map((img) => (
              <div className="img" key={img.id}>
                <img src={img.url} alt="" />
                <button
                  type="button"
                  aria-label={t('Remove') + ' — ' + t('Photo') + ' ' + (images.indexOf(img) + 1)}
                  onClick={() => removeImage(img.id)}
                >
                  ×
                </button>
              </div>
            ))}
            {newFiles.map((f2) => (
              <div className="img new" key={f2.preview}>
                <img src={f2.preview} alt="" />
              </div>
            ))}
            <label className="drop" aria-label={t('Add photos')}>
              <i className="bi bi-plus-lg"></i>
              <input
                type="file"
                accept="image/*"
                multiple
                hidden
                onChange={(e) => {
                  addFiles([...e.target.files]);
                  e.target.value = '';
                }}
              />
            </label>
          </div>
          <p className="hint hint-flush">
            {t('Several photos of the SAME item from different angles. JPG/PNG/WebP, up to 4 MB.')}
          </p>
          {Object.keys(errors)
            .filter((k) => k.startsWith('images'))
            .map((k) => (
              <p key={k} className="error">
                {errors[k][0]}
              </p>
            ))}
        </div>
      );
    }
    return (
      <div key={f.name} className={'field' + full}>
        <label htmlFor={'f-' + f.name}>{f.label}</label>
        {input(f)}
        {error(f.name)}
      </div>
    );
  }

  return (
    <Modal onClose={onClose} labelledBy="crud-title">
      <h2 id="crud-title" className="form-title">
        {row ? t('Edit :name', { name: nameIn(row) }) : newLabel}
      </h2>
      <form className="form-grid-a" onSubmit={save} noValidate>
        {fields.map(field)}
        <div className="full form-buttons after-fields">
          <button type="button" className="btn btn-ghost" onClick={onClose}>
            {t('Cancel')}
          </button>
          <button className="btn btn-accent" type="submit" disabled={sending}>
            {t('Save')}
          </button>
        </div>
      </form>
    </Modal>
  );
}
