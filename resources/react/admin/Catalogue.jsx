import { useOutletContext } from 'react-router';
import Crud from './Crud.jsx';
import { AdminPage, SwitchPill, codeLabel, nameIn, otherName } from './parts.jsx';
import Money from '../components/Money.jsx';
import { renderCard } from '../cards/renderCard.js';
import { t } from '../lib/api.js';

/*
 * The four catalogue pages. Each one only DESCRIBES its table (columns) and its form (fields);
 * the shared <Crud> component does the searching, filtering, saving and deleting.
 */

// photo + two lines of text in the first column
function Main({ image, title, sub }) {
  return (
    <div className="cell-main">
      <img className="thumb" src={image} alt="" />
      <div>
        <b>{title}</b>
        <span>{sub}</span>
      </div>
    </div>
  );
}

// the fields every catalogue form starts with
const names = () => [
  { name: 'name', label: t('Name (English)') },
  { name: 'name_ar', label: t('Name (Arabic)'), dir: 'rtl' },
];
const descriptions = () => [
  { name: 'description', label: t('Description (English)'), type: 'textarea', full: true },
  { name: 'description_ar', label: t('Description (Arabic)'), type: 'textarea', full: true, dir: 'rtl' },
];

export function Products() {
  const { options } = useOutletContext();
  return (
    <AdminPage title={t('Products')}>
      <Crud
        endpoint="/api/admin/products"
        newLabel={t('New product')}
        filters={[
          { name: 'category_id', label: t('All categories'), options: options.categories },
          { name: 'stock', label: t('Any stock'), options: [{ value: 'low', label: t('Low stock (≤ 5)') }] },
        ]}
        columns={[
          { label: t('Product'), render: (r) => <Main image={r.image} title={nameIn(r)} sub={otherName(r)} /> },
          { label: t('Category'), render: (r) => r.category },
          {
            label: t('Price'),
            render: (r) => (
              <span className="price">
                <Money value={r.price} />
              </span>
            ),
          },
          {
            label: t('Stock'),
            render: (r) => <span className={r.stock <= 5 ? 'stock-low' : undefined}>{r.stock}</span>,
          },
          { label: t('Sold'), render: (r) => r.sold },
          { label: t('Photos'), render: (r) => r.images.length },
          { label: t('Status'), render: (r) => <SwitchPill on={r.is_active} /> },
        ]}
        fields={[
          ...names(),
          { name: 'category_id', label: t('Category'), type: 'select', options: options.categories },
          { name: 'price', label: t('Price (JOD)'), type: 'number', step: '0.001' },
          { name: 'stock', label: t('Stock'), type: 'number', default: 10 },
          {
            name: 'sort_order',
            label: t('Order in its category (lower shows first)'),
            type: 'number',
            step: '1',
            default: 0,
          },
          { name: 'is_active', label: t('Visible in the shop'), type: 'toggle', default: true },
          ...descriptions(),
          { name: 'images', label: t('Photos'), type: 'images' },
        ]}
      />
    </AdminPage>
  );
}

export function Baskets() {
  const { options } = useOutletContext();
  const sizes = ['small', 'medium', 'large'].map((s) => ({ value: s, label: codeLabel(s) }));
  return (
    <AdminPage title={t('Baskets')}>
      <Crud
        endpoint="/api/admin/baskets"
        newLabel={t('New basket')}
        filters={[{ name: 'basket_type_id', label: t('All types'), options: options.types }]}
        columns={[
          {
            label: t('Basket'),
            render: (r) => (
              <Main image={r.image} title={nameIn(r)} sub={r.type + ' · ' + codeLabel(r.size) + ' · ' + t(r.color)} />
            ),
          },
          {
            label: t('Capacity'),
            render: (r) => (
              <span className="capacity">
                {r.min_items}–{r.max_items}
              </span>
            ),
          },
          {
            label: t('Price'),
            render: (r) => (
              <span className="price">
                <Money value={r.price} />
              </span>
            ),
          },
          {
            label: t('Stock'),
            render: (r) => <span className={r.stock <= 3 ? 'stock-low' : undefined}>{r.stock}</span>,
          },
          { label: t('Orders'), render: (r) => r.sold },
          { label: t('Status'), render: (r) => <SwitchPill on={r.is_active} /> },
        ]}
        fields={[
          ...names(),
          { name: 'basket_type_id', label: t('Type'), type: 'select', options: options.types },
          { name: 'size', label: t('Size'), type: 'select', options: sizes },
          { name: 'color', label: t('Color / material') },
          { name: 'price', label: t('Price (JOD)'), type: 'number', step: '0.001' },
          { name: 'min_items', label: t('Minimum pieces'), type: 'number', default: 1 },
          { name: 'max_items', label: t('Maximum pieces'), type: 'number', default: 6 },
          { name: 'stock', label: t('Stock'), type: 'number', default: 10 },
          { name: 'is_active', label: t('Visible in the shop'), type: 'toggle', default: true },
          ...descriptions(),
          { name: 'images', label: t('Photos'), type: 'images' },
        ]}
      />
    </AdminPage>
  );
}

export function ReadyMadeAdmin() {
  const occasions = ['breakfast', 'coffee', 'get-well', 'love', 'ramadan', 'birthday', 'idea'].map((o) => ({
    value: o,
    label: codeLabel(o),
  }));
  return (
    <AdminPage title={t('Ready-made')}>
      <Crud
        endpoint="/api/admin/ready-made"
        newLabel={t('New ready-made basket')}
        columns={[
          { label: t('Gift'), render: (r) => <Main image={r.image} title={nameIn(r)} sub={codeLabel(r.occasion)} /> },
          {
            label: t('Contents'),
            render: (r) => (
              <span className="muted small-note contents-cell">
                {r.contents.map((i) => (i.quantity > 1 ? i.quantity + '× ' : '') + nameIn(i)).join(t(', '))}
              </span>
            ),
          },
          {
            label: t('Price'),
            render: (r) => (
              <span className="price">
                <Money value={r.price} />
              </span>
            ),
          },
          {
            label: t('In stock'),
            render: (r) => <span className={r.stock < 3 ? 'stock-low' : undefined}>{r.stock}</span>,
          },
          { label: t('Orders'), render: (r) => r.sold },
          { label: t('Status'), render: (r) => <SwitchPill on={r.is_active} off="Draft" /> },
        ]}
        fields={[
          ...names(),
          { name: 'occasion', label: t('Occasion'), type: 'select', options: occasions },
          { name: 'price', label: t('Package price (JOD)'), type: 'number', step: '0.001' },
          { name: 'stock', label: t('Packages in stock'), type: 'number', step: '1', default: 1 },
          { name: 'is_active', label: t('Visible on the home page'), type: 'toggle', default: true },
          { name: 'contents', label: t("What's inside"), type: 'contents' },
          ...descriptions(),
          { name: 'images', label: t('Photos'), type: 'images' },
        ]}
      />
    </AdminPage>
  );
}

export function CardsAdmin() {
  const { options } = useOutletContext();
  // "motif.balloons" → its translation, or the plain word when there is none
  const motifs = options.motifs.map((m) => ({
    value: m,
    label: t('motif.' + m) === 'motif.' + m ? codeLabel(m) : t('motif.' + m),
  }));
  const layouts = options.layouts.map((l) => ({ value: l, label: t('layout.' + l) }));
  const fonts = [
    { value: 'serif', label: t('Serif') },
    { value: 'script', label: t('Handwritten') },
    { value: 'sans', label: t('Sans') },
  ];
  return (
    <AdminPage title={t('Greeting cards')}>
      <Crud
        endpoint="/api/admin/cards"
        newLabel={t('New card design')}
        filters={[{ name: 'card_category_id', label: t('All occasions'), options: options.card_categories }]}
        columns={[
          {
            // the live animated card (the same drawing the customer sees); it moves when the row is hovered
            label: t('Card'),
            render: (r) => (
              <div className="cell-main">
                {r.design ? (
                  <span className="card-mini" dangerouslySetInnerHTML={{ __html: renderCard(r.design, '', '') }} />
                ) : (
                  <span className="card-mini">
                    <img src={r.image} alt="" />
                  </span>
                )}
                <div>
                  <b>{nameIn(r)}</b>
                  <span>{otherName(r)}</span>
                </div>
              </div>
            ),
          },
          { label: t('Occasion'), render: (r) => r.category },
          {
            label: t('Illustration'),
            render: (r) => (
              <span className="muted">
                {motifs.find((m) => m.value === r.motif)?.label ?? r.motif} · {t('layout.' + r.layout)}
              </span>
            ),
          },
          {
            label: t('Price'),
            render: (r) => (
              <span className="price">
                <Money value={r.price} />
              </span>
            ),
          },
          { label: t('Status'), render: (r) => <SwitchPill on={r.is_active} /> },
        ]}
        fields={[
          ...names(),
          { name: 'card_category_id', label: t('Occasion'), type: 'select', options: options.card_categories },
          { name: 'price', label: t('Price (JOD)'), type: 'number', step: '0.001' },
          { name: 'motif', label: t('Illustration'), type: 'select', options: motifs },
          { name: 'layout', label: t('Layout'), type: 'select', options: layouts },
          { name: 'headline', label: t('Headline (English)') },
          { name: 'headline_ar', label: t('Headline (Arabic)'), dir: 'rtl' },
          { name: 'paper_color', label: t('Paper color'), type: 'color', default: '#fffdf8' },
          { name: 'ink_color', label: t('Ink color'), type: 'color', default: '#2b1d16' },
          { name: 'accent_color', label: t('Accent color'), type: 'color', default: '#b8532f' },
          { name: 'font', label: t('Font'), type: 'select', options: fonts },
          { name: 'is_active', label: t('Visible in the shop'), type: 'toggle', default: true },
          { name: 'images', label: t('Extra images (optional)'), type: 'images' },
        ]}
      />
    </AdminPage>
  );
}
