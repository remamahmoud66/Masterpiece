import { useEffect, useState } from 'react';
import Modal from '../components/Modal.jsx';
import Field, { inputClass, withoutError } from '../components/Field.jsx';
import { AdminPage, LoadingRow, nameIn } from './parts.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import { api, t } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';

// three kinds of lists share one page (and one Laravel controller): /api/admin/categories/{group}
const GROUPS = [
  ['products', 'Product categories'],
  ['baskets', 'Basket types'],
  ['cards', 'Card occasions'],
];

// add or change one category
function CategoryForm({ group, row, onClose, onSaved }) {
  const toast = useToast();
  const [form, setForm] = useState({
    name: row?.name || '',
    name_ar: row?.name_ar || '',
    sort_order: row?.sort_order ?? 0,
    ...(group === 'products' ? { icon: row ? row.icon || '' : 'bi-box' } : {}),
  });
  const [errors, setErrors] = useState({});

  const set = (name) => (e) => {
    setForm({ ...form, [name]: e.target.value });
    setErrors((old) => withoutError(old, name));
  };

  async function save(e) {
    e.preventDefault();
    try {
      const res = await api(row ? 'PUT' : 'POST', '/api/admin/categories/' + group + (row ? '/' + row.id : ''), form);
      toast(res.message);
      onSaved();
    } catch (err) {
      setErrors(err.errors || {});
      toast.error(err);
    }
  }

  return (
    <Modal onClose={onClose} size="sm" labelledBy="category-title">
      <h2 id="category-title" className="form-title">
        {row ? t('Edit :name', { name: nameIn(row) }) : t('Add')}
      </h2>
      <form className="form-grid-a" onSubmit={save} noValidate>
        <Field name="name" label={t('Name (English)')} errors={errors}>
          <input id="name" className={inputClass('input', errors, 'name')} value={form.name} onChange={set('name')} />
        </Field>
        <Field name="name_ar" label={t('Name (Arabic)')} errors={errors}>
          <input
            id="name_ar"
            className={inputClass('input', errors, 'name_ar')}
            dir="rtl"
            value={form.name_ar}
            onChange={set('name_ar')}
          />
        </Field>
        <Field name="sort_order" label={t('Display order')} errors={errors}>
          <input
            id="sort_order"
            type="number"
            className={inputClass('input', errors, 'sort_order')}
            value={form.sort_order}
            onChange={set('sort_order')}
          />
        </Field>
        {group === 'products' && (
          <Field name="icon" label={t('Icon (Bootstrap Icons, e.g. bi-cup-hot)')} errors={errors}>
            <input
              id="icon"
              className={inputClass('input', errors, 'icon')}
              dir="ltr"
              value={form.icon}
              onChange={set('icon')}
            />
          </Field>
        )}
        <div className="full form-buttons">
          <button type="button" className="btn btn-ghost" onClick={onClose}>
            {t('Cancel')}
          </button>
          <button className="btn btn-accent">{t('Save')}</button>
        </div>
      </form>
    </Modal>
  );
}

/** Product categories, basket types and card occasions: names in both languages and their order. */
export default function Categories() {
  const toast = useToast();
  const [group, setGroup] = useState('products');
  const [rows, setRows] = useState(null);
  const paged = usePaged(rows, group);
  const [editing, setEditing] = useState(undefined); // undefined: closed · null: new · a row: change it

  function load() {
    api('GET', '/api/admin/categories/' + group)
      .then((res) => setRows(res.data))
      .catch((err) => toast.error(err));
  }
  useEffect(load, [group]);

  async function remove(row) {
    if (!confirm(t('Delete this?'))) return;
    try {
      toast((await api('DELETE', '/api/admin/categories/' + group + '/' + row.id)).message);
      load();
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <AdminPage title={t('Categories')}>
      <div className="toolbar-a">
        <div className="tabs" role="tablist">
          {GROUPS.map(([key, label]) => (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={group === key}
              className={group === key ? 'active' : undefined}
              onClick={() => {
                if (key !== group) {
                  setRows(null);
                  setGroup(key);
                }
              }}
            >
              {t(label)}
            </button>
          ))}
        </div>
        <span className="spacer"></span>
        <button type="button" className="btn btn-accent btn-sm" onClick={() => setEditing(null)}>
          <i className="bi bi-plus-lg"></i>
          {t('Add')}
        </button>
      </div>
      <div className="table-wrap">
        <table className="t">
          <thead>
            <tr>
              <th className="num">#</th>
              <th>{t('Name')}</th>
              <th>{t('Arabic')}</th>
              <th>{t('Items')}</th>
              <th>{t('Order')}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {!rows && <LoadingRow colSpan={6} />}
            {paged.items?.map((r, i) => (
              <tr key={r.id}>
                <td className="num">{paged.from + i + 1}</td>
                <td>
                  <div className="cell-main">
                    {r.icon && (
                      <span className="icon-btn icon-static">
                        <i className={'bi ' + r.icon}></i>
                      </span>
                    )}
                    <b>{r.name}</b>
                  </div>
                </td>
                <td dir="rtl" className="text-start">
                  {r.name_ar}
                </td>
                <td>{r.count}</td>
                <td>{r.sort_order}</td>
                <td>
                  <div className="row-actions">
                    <button
                      type="button"
                      className="icon-btn"
                      aria-label={t('Edit') + ' — ' + nameIn(r)}
                      title={t('Edit')}
                      onClick={() => setEditing(r)}
                    >
                      <i className="bi bi-pencil"></i>
                    </button>
                    <button
                      type="button"
                      className="icon-btn"
                      aria-label={t('Delete') + ' — ' + nameIn(r)}
                      title={t('Delete')}
                      onClick={() => remove(r)}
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
        <CategoryForm
          key={group}
          group={group}
          row={editing}
          onClose={() => setEditing(undefined)}
          onSaved={() => {
            setEditing(undefined);
            load();
          }}
        />
      )}
    </AdminPage>
  );
}
