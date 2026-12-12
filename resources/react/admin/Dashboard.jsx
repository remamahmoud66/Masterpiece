import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { AdminPage, STATUS_LABELS, StatusBadge } from './parts.jsx';
import Money from '../components/Money.jsx';
import loadScript from '../lib/loadScript.js';
import { api, t, tc } from '../lib/api.js';
import { dayText } from '../lib/format.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

const INK = '#1c1b1a',
  ACCENT = '#9b4433',
  MUTED = '#8a8580',
  LINE = '#f1e8e4';
const STATUS_COLORS = {
  pending: '#d4ab72',
  confirmed: '#a69e96',
  preparing: '#9b4433',
  out_for_delivery: '#3f6f93',
  delivered: '#1c1b1a',
  cancelled: '#e8dfdb',
};
const KPIS = [
  ['revenue', 'bi-cash-stack', 'Revenue'],
  ['orders', 'bi-bag-check', 'Orders'],
  ['average', 'bi-receipt', 'Average order'],
  ['customers', 'bi-person-plus', 'New customers'],
];

// 1,240 (a whole number of dinars) or 3.5
const number = (n, money) => Number(n).toLocaleString('en', { maximumFractionDigits: money ? 0 : 1 });

/**
 * A Chart.js chart on a <canvas>. React gives the canvas; Chart.js draws on it.
 * When the numbers change the old chart is destroyed and a new one drawn (Chart.js keeps its own state).
 */
function Chart({ config, style }) {
  const canvas = useRef(null);
  useEffect(() => {
    const chart = new window.Chart(canvas.current, config);
    return () => chart.destroy();
  }, [config]);
  return <canvas ref={canvas} style={style}></canvas>;
}

// A small ring that fills to a percentage
function Ring({ percent }) {
  const c = 2 * Math.PI * 20;
  return (
    <svg className="ring" viewBox="0 0 46 46" aria-hidden="true">
      <circle className="bg" cx="23" cy="23" r="20" />
      <circle className="fg" cx="23" cy="23" r="20" strokeDasharray={c} strokeDashoffset={c - (c * percent) / 100} />
    </svg>
  );
}

// "01 Croissant ███ 12": a ranking with a thin bar
function Rank({ list, valueKey }) {
  const max = Math.max(1, ...list.map((r) => r[valueKey]));
  if (!list.length)
    return (
      <ul className="rank">
        <li className="muted">{t('No data yet')}</li>
      </ul>
    );
  return (
    <ul className="rank">
      {list.map((r, i) => (
        <li key={r.name}>
          <span className="n">0{i + 1}</span>
          <span>{r.name}</span>
          <b>{r[valueKey]}</b>
          <span className="bar">
            <i style={{ width: (r[valueKey] / max) * 100 + '%' }}></i>
          </span>
        </li>
      ))}
    </ul>
  );
}

/** The admin's first page: the numbers of the last 7 / 30 / 90 days next to the period before. GET /api/admin/stats?days= */
export default function Dashboard() {
  const toast = useToast();
  const navigate = useNavigate();
  const [days, setDays] = useState(30);
  const [data, setData] = useState(null);
  const [charts, setCharts] = useState(false); // Chart.js is loaded

  useEffect(() => {
    loadScript('/vendor/chartjs/chart.umd.min.js')
      .then(() => {
        window.Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        window.Chart.defaults.color = MUTED;
        setCharts(true);
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    api('GET', '/api/admin/stats?days=' + days)
      .then(setData)
      .catch((err) => toast.error(err));
  }, [days]);

  const period = (
    <div className="period">
      {[7, 30, 90].map((d) => (
        <button
          key={d}
          type="button"
          className={d === days ? 'active' : undefined}
          aria-pressed={d === days}
          onClick={() => setDays(d)}
        >
          {tc(':count day|:count days', d)}
        </button>
      ))}
    </div>
  );

  if (!data)
    return (
      <AdminPage title={t('Dashboard')} actions={period}>
        <Skeleton minHeight={420} />
      </AdminPage>
    );

  const totals = data.totals;
  const statuses = Object.keys(data.statuses);
  const cities = Object.keys(data.cities);

  // the chart settings are made once per answer (a new object = the chart is drawn again)
  const spark = (key) => ({
    type: 'line',
    data: {
      labels: data.trend.map((x) => x.date),
      datasets: [
        {
          data: data.trend.map((x) => x[key]),
          borderColor: ACCENT,
          borderWidth: 1.5,
          pointRadius: 0,
          tension: 0.4,
          fill: true,
          backgroundColor: 'rgba(155,68,51,.08)',
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { enabled: false } },
      scales: { x: { display: false }, y: { display: false } },
    },
  });

  return (
    <AdminPage title={t('Dashboard')} actions={period}>
      <div className="kpis">
        {KPIS.map(([key, icon, label]) => {
          const k = data.kpis[key];
          const money = key === 'revenue' || key === 'average';
          const trend = k.change === null ? 'flat' : k.change >= 0 ? 'up' : 'down';
          return (
            <div key={key} className="a-card kpi">
              <div className="label">
                <i className={'bi ' + icon}></i>
                {t(label)}
              </div>
              <div className="value">
                {number(k.value, money)}
                {money && (
                  <>
                    {' '}
                    <small>{t('JOD')}</small>
                  </>
                )}
              </div>
              <span className={'delta ' + trend}>
                {k.change === null ? (
                  '—'
                ) : (
                  <>
                    <i className={'bi ' + (k.change >= 0 ? 'bi-arrow-up-short' : 'bi-arrow-down-short')}></i>
                    {Math.abs(k.change)}%
                  </>
                )}
              </span>
              <span className="vs">{t('vs previous period')}</span>
              {charts && (key === 'revenue' || key === 'orders') ? <Chart config={spark(key)} /> : <canvas></canvas>}
            </div>
          );
        })}
      </div>

      {/* how healthy the shop is, as four rings */}
      <div className="mini-stats">
        {[
          [totals.ready_made_share, 'Orders from ready-made'],
          [totals.qr_open_rate, 'QR cards opened by recipients'],
          [totals.card_payment_share, 'Paid online'],
          [totals.cancel_rate, 'Cancellation rate'],
        ].map(([value, label]) => (
          <div key={label} className="a-card">
            <Ring percent={value} />
            <div>
              <b>{value}%</b>
              <span>{t(label)}</span>
            </div>
          </div>
        ))}
      </div>

      <div className="grid-dash">
        <div className="a-card">
          <h2>
            {t('Revenue trend')}{' '}
            <small>
              {tc(':count customer|:count customers', totals.customers)} ·{' '}
              {tc(':count product|:count products', totals.products)}
            </small>
          </h2>
          <div className="chart-box">
            {charts && (
              <Chart
                config={{
                  type: 'bar',
                  data: {
                    labels: data.trend.map((x) => x.date.slice(5)),
                    datasets: [
                      {
                        type: 'line',
                        label: t('Orders'),
                        data: data.trend.map((x) => x.orders),
                        yAxisID: 'y1',
                        borderColor: INK,
                        borderWidth: 1.5,
                        pointRadius: 0,
                        tension: 0.35,
                      },
                      {
                        label: t('Revenue'),
                        data: data.trend.map((x) => x.revenue),
                        backgroundColor: 'rgba(155,68,51,.85)',
                        borderRadius: 4,
                        maxBarThickness: 18,
                      },
                    ],
                  },
                  options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } },
                    scales: {
                      x: { grid: { display: false }, ticks: { maxTicksLimit: 7, maxRotation: 0, autoSkipPadding: 18 } },
                      y: { grid: { color: LINE }, beginAtZero: true },
                      y1: { position: 'right', grid: { display: false }, beginAtZero: true, ticks: { precision: 0 } },
                    },
                  },
                }}
              />
            )}
          </div>
        </div>
        <div className="a-card">
          <h2>{t('Order status')}</h2>
          <div className="chart-box">
            {charts && (
              <Chart
                config={{
                  type: 'doughnut',
                  data: {
                    labels: statuses.map((s) => t(STATUS_LABELS[s])),
                    datasets: [
                      {
                        data: statuses.map((s) => data.statuses[s]),
                        backgroundColor: statuses.map((s) => STATUS_COLORS[s]),
                        borderWidth: 2,
                        borderColor: '#fff',
                      },
                    ],
                  },
                  options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } },
                  },
                }}
              />
            )}
          </div>
        </div>
      </div>

      <div className="grid-dash-3">
        <div className="a-card">
          <h2>
            {t('Best-selling products')} <small>{t('pieces')}</small>
          </h2>
          <Rank list={data.top_products} valueKey="quantity" />
        </div>
        <div className="a-card">
          <h2>
            {t('Most popular baskets')} <small>{t('orders')}</small>
          </h2>
          <Rank list={data.top_baskets} valueKey="orders" />
        </div>
        <div className="a-card">
          <h2>{t('Orders by city')}</h2>
          <div className="chart-box chart-compact">
            {charts && (
              <Chart
                config={{
                  type: 'bar',
                  data: {
                    labels: cities.map((c) => t(c)),
                    datasets: [
                      {
                        data: cities.map((c) => data.cities[c]),
                        backgroundColor: INK,
                        borderRadius: 4,
                        maxBarThickness: 16,
                      },
                    ],
                  },
                  options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { grid: { color: LINE }, ticks: { precision: 0 } }, y: { grid: { display: false } } },
                  },
                }}
              />
            )}
          </div>
        </div>
      </div>

      <div className="a-card section-gap">
        <h2>
          {t('Recent orders')}{' '}
          <Link to="/admin/orders" className="link link-sm">
            {t('All orders')} →
          </Link>
        </h2>
        <div className="table-wrap table-plain">
          <table className="t">
            <thead>
              <tr>
                <th>{t('Order')}</th>
                <th>{t('Customer')}</th>
                <th>{t('Delivery')}</th>
                <th>{t('Status')}</th>
                <th>{t('Total')}</th>
                <th>{t('Placed')}</th>
              </tr>
            </thead>
            <tbody>
              {data.recent.map((o) => (
                <tr key={o.id} className="clickable" onClick={() => navigate('/admin/orders?open=' + o.id)}>
                  <td>
                    <b>{o.reference}</b>
                  </td>
                  <td>{o.customer}</td>
                  <td>{dayText(o.delivery_date)}</td>
                  <td>
                    <StatusBadge status={o.status} />
                  </td>
                  <td className="price">
                    <Money value={o.total} />
                  </td>
                  <td className="muted">{o.created_at}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </AdminPage>
  );
}
